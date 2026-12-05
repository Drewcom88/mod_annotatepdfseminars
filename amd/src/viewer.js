// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Shows a Document's pages one at a time with PDF.js, its Annotations' marks and sidebar,
 * and lets people highlight a passage and comment on it.
 *
 * @module     mod_annotatepdfseminars/viewer
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';
import {
    addAnnotation, addReply, deleteAnnotation, deleteReply, editAnnotation, editReply, getAnnotations,
} from 'mod_annotatepdfseminars/repository';
import AreaDrawer from 'mod_annotatepdfseminars/areadrawer';
import {attach as attachReactions, barContext, describeTypes} from 'mod_annotatepdfseminars/reactionbar';

/** The module name PDF.js's UMD build defines itself under; its path is configured by document.php. */
const PDFJS_MODULE = 'pdfjs-dist/build/pdf';

/**
 * Load PDF.js through RequireJS.
 *
 * @returns {Promise<object>} The PDF.js library.
 */
const loadPdfjs = () => new Promise((resolve, reject) => {
    window.require([PDFJS_MODULE], resolve, reject);
});

/**
 * The rectangles a selection covers, as fractions of the page, merging the pieces of each line.
 *
 * @param {Range} range The selected range.
 * @param {HTMLElement} page The page element the fractions are relative to.
 * @returns {object[]} Rectangles with x, y, width and height.
 */
const selectionRects = (range, page) => {
    const bounds = page.getBoundingClientRect();
    const lines = [];
    for (const r of range.getClientRects()) {
        if (r.width < 1 || r.height < 1) {
            continue;
        }
        const line = lines.find(l => Math.abs(l.top - r.top) < r.height / 2 && Math.abs(l.bottom - r.bottom) < r.height / 2);
        if (line) {
            line.left = Math.min(line.left, r.left);
            line.right = Math.max(line.right, r.right);
            line.top = Math.min(line.top, r.top);
            line.bottom = Math.max(line.bottom, r.bottom);
        } else {
            lines.push({left: r.left, right: r.right, top: r.top, bottom: r.bottom});
        }
    }
    const clamp = value => Math.min(1, Math.max(0, value));
    return lines.map(l => {
        const x = clamp((l.left - bounds.left) / bounds.width);
        const y = clamp((l.top - bounds.top) / bounds.height);
        return {
            x,
            y,
            width: clamp((l.right - bounds.left) / bounds.width) - x,
            height: clamp((l.bottom - bounds.top) / bounds.height) - y,
        };
    }).filter(r => r.width > 0 && r.height > 0);
};

/**
 * Run some asynchronous work, reporting any error, and tell Moodle (and so Behat) it is in progress until it ends.
 *
 * @param {Function} work A function returning a promise.
 * @returns {Promise} Settles when the work has ended.
 */
const track = (work) => {
    const pending = new Pending('mod_annotatepdfseminars/viewer');
    return Promise.resolve().then(work).catch(Notification.exception).finally(() => pending.resolve());
};

/**
 * Start the viewer.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} documentid The Document's id.
 * @param {string} pdfUrl The Document's PDF.
 * @param {string} workerUrl PDF.js's worker script.
 * @param {string[]} reactionTypes The Reaction types' keys, in display order.
 * @param {number} openAnnotationId An Annotation to open the Document at, or 0 for the first page.
 */
export const init = async(cmid, documentid, pdfUrl, workerUrl, reactionTypes, openAnnotationId) => {
    const root = document.querySelector('[data-region="viewer"]');
    const page = root.querySelector('[data-region="page"]');
    const canvas = root.querySelector('[data-region="canvas"]');
    const marks = root.querySelector('[data-region="marks"]');
    const textLayer = root.querySelector('[data-region="textlayer"]');
    const status = root.querySelector('[data-region="pagestatus"]');
    const previous = root.querySelector('[data-action="previous"]');
    const next = root.querySelector('[data-action="next"]');
    const list = root.querySelector('[data-region="annotations"]');
    const annotateButton = root.querySelector('[data-action="annotate"]');
    const form = root.querySelector('[data-region="annotationform"]');
    const markAreaButton = root.querySelector('[data-action="markarea"]');
    const drawLayer = root.querySelector('[data-region="drawlayer"]');
    const drawStatus = root.querySelector('[data-region="drawstatus"]');
    const newestFirst = root.querySelector('[data-region="newestfirst"]');

    let pdfjs = null;
    let pdf = null;
    let current = 1;
    let renderTask = null;
    let annotations = [];
    let pending = null;
    let drawer = null;
    let selectedId = null;
    let listVersion = 0;
    let types = [];

    const drawMarks = () => {
        marks.replaceChildren(...annotations.filter(a => a.page === current && !a.isdeleted).flatMap(a => a.rects.map(rect => {
            const mark = document.createElement('div');
            mark.className = 'mod_annotatepdfseminars-mark' + (a.isown ? ' mod_annotatepdfseminars-mark-own' : '')
                + (a.kind === 'area' ? ' mod_annotatepdfseminars-mark-area' : '')
                + (a.id === selectedId ? ' mod_annotatepdfseminars-mark-selected' : '');
            mark.dataset.id = a.id;
            Object.assign(mark.style, {
                left: `${rect.x * 100}%`,
                top: `${rect.y * 100}%`,
                width: `${rect.width * 100}%`,
                height: `${rect.height * 100}%`,
            });
            return mark;
        })));
    };

    /**
     * List the Annotations in the sidebar: by page in reading order, or newest first.
     */
    const renderList = async() => {
        // Renders can overlap (a page turn and a refresh, say); only the most recently requested one is shown.
        const version = ++listVersion;
        const canannotate = root.dataset.canannotate === '1';
        const candeleteany = root.dataset.candeleteany === '1';
        const permissions = post => ({
            canreply: canannotate && !post.isdeleted,
            canedit: canannotate && post.isown,
            candelete: (canannotate && post.isown) || (candeleteany && !post.isdeleted),
        });
        const entries = annotations.map(a => {
            const authors = new Map(a.replies.map(r => [r.id, r.author]));
            const replies = a.replies.map(r => ({
                ...r,
                ...permissions(r),
                bar: r.isdeleted ? null : barContext(types, 'reply', r.id, r.reactions, canannotate),
                annotationid: a.id,
                indent: Math.min(r.depth, 3),
                replyto: r.depth > 1 ? authors.get(r.parentid) : '',
            }));
            return {
                ...a,
                ...permissions(a),
                bar: a.isdeleted ? null : barContext(types, 'annotation', a.id, a.reactions, canannotate),
                isarea: a.kind === 'area',
                replies,
                hasreplies: replies.length > 0,
            };
        });
        const groups = [];
        for (const entry of entries) {
            const last = groups[groups.length - 1];
            if (last && last.page === entry.page) {
                last.annotations.push(entry);
            } else {
                groups.push({page: entry.page, iscurrent: entry.page === current, annotations: [entry]});
            }
        }
        const {html, js} = await Templates.renderForPromise('mod_annotatepdfseminars/annotations', {
            hasannotations: entries.length > 0,
            newestfirst: newestFirst.checked,
            groups,
            annotations: [...entries].sort((a, b) => b.id - a.id),
        });
        if (version !== listVersion) {
            return;
        }
        Templates.replaceNodeContents(list, html, js);

        // Bring the current page's Annotations into view within the sidebar, without scrolling the page.
        const group = list.querySelector('[data-region="pagegroup"][aria-current="page"]');
        if (group && list.scrollHeight > list.clientHeight) {
            list.scrollTop = group.offsetTop - list.offsetTop;
        }
    };

    const refreshAnnotations = async() => {
        annotations = await getAnnotations(cmid, documentid);
        await renderList();
        drawMarks();
    };

    const show = async(number) => {
        current = number;
        previous.disabled = current <= 1;
        next.disabled = current >= pdf.numPages;
        hideAnnotateButton();
        if (drawer?.active) {
            drawer.clear();
            closeForm();
        }

        const pdfPage = await pdf.getPage(current);
        const unscaled = pdfPage.getViewport({scale: 1});
        const scale = Math.min(2, page.parentElement.clientWidth / unscaled.width);
        const viewport = pdfPage.getViewport({scale});
        if (renderTask) {
            renderTask.cancel();
        }
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        page.style.width = `${viewport.width}px`;
        page.style.height = `${viewport.height}px`;
        page.style.setProperty('--scale-factor', viewport.scale);
        renderTask = pdfPage.render({canvasContext: canvas.getContext('2d'), viewport});
        try {
            await renderTask.promise;
        } catch (error) {
            if (error.name !== 'RenderingCancelledException') {
                throw error;
            }
        }
        textLayer.replaceChildren();
        await pdfjs.renderTextLayer({textContentSource: pdfPage.streamTextContent(), container: textLayer, viewport})
            .promise;
        drawMarks();
        await renderList();

        const label = await getString('pagexofy', 'mod_annotatepdfseminars', {page: current, pages: pdf.numPages});
        status.textContent = label;
        canvas.setAttribute('aria-label', label);
    };

    const hideAnnotateButton = () => {
        if (annotateButton) {
            annotateButton.hidden = true;
        }
    };

    const offerToAnnotate = () => {
        if (!annotateButton) {
            return;
        }
        const selection = window.getSelection();
        const range = selection.rangeCount ? selection.getRangeAt(0) : null;
        const quote = selection.toString().replace(/\s+/g, ' ').trim();
        if (!range || !quote || !textLayer.contains(range.commonAncestorContainer)) {
            hideAnnotateButton();
            return;
        }
        const rects = selectionRects(range, page);
        if (!rects.length) {
            hideAnnotateButton();
            return;
        }
        pending = {kind: 'highlight', page: current, rects, quote};
        const last = rects[rects.length - 1];
        annotateButton.style.left = `${(last.x + last.width) * 100}%`;
        annotateButton.style.top = `${(last.y + last.height) * 100}%`;
        annotateButton.hidden = false;
    };

    const openForm = async() => {
        form.querySelector('[data-region="formquote"]').textContent = pending.kind === 'area'
            ? await getString('areaonpage', 'mod_annotatepdfseminars', pending.page)
            : pending.quote;
        form.hidden = false;
        hideAnnotateButton();
        form.querySelector('[data-region="comment"]').focus();
    };

    const closeForm = () => {
        form.reset();
        form.querySelector('[data-action="save"]').disabled = true;
        form.hidden = true;
        pending = null;
        drawer?.clear();
    };

    if (annotateButton) {
        textLayer.addEventListener('mouseup', offerToAnnotate);
        textLayer.addEventListener('keyup', offerToAnnotate);
        annotateButton.addEventListener('click', () => track(openForm));
        drawer = new AreaDrawer(page, drawLayer, drawStatus, box => {
            pending = {kind: 'area', page: current, rects: [box], quote: ''};
            track(openForm);
        }, () => markAreaButton.focus());
        markAreaButton.addEventListener('click', () => {
            window.getSelection().removeAllRanges();
            hideAnnotateButton();
            closeForm();
            track(() => drawer.start());
        });
        const comment = form.querySelector('[data-region="comment"]');
        const save = form.querySelector('[data-action="save"]');
        comment.addEventListener('input', () => {
            save.disabled = comment.value.trim() === '';
        });
        form.querySelector('[data-action="cancel"]').addEventListener('click', closeForm);
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!pending || comment.value.trim() === '') {
                return;
            }
            save.disabled = true;
            track(async() => {
                try {
                    await addAnnotation(cmid, documentid, {...pending, comment: comment.value});
                } catch (error) {
                    save.disabled = false;
                    throw error;
                }
                window.getSelection().removeAllRanges();
                closeForm();
                await refreshAnnotations();
            });
        });
    }

    newestFirst.addEventListener('change', () => track(renderList));

    /**
     * Show the reply form beneath an Annotation or Reply, replacing any other reply form.
     *
     * @param {HTMLElement} button The Reply button that was pressed.
     */
    const openReplyForm = async(button) => {
        list.querySelector('[data-region="replyform"]')?.remove();
        const {html, js} = await Templates.renderForPromise('mod_annotatepdfseminars/replyform', {
            annotationid: button.dataset.annotationid,
            parentid: button.dataset.parentid,
        });
        const [replyForm] = Templates.appendNodeContents(button.parentElement, html, js);
        const text = replyForm.querySelector('[data-region="replycomment"]');
        const post = replyForm.querySelector('[data-action="postreply"]');
        text.addEventListener('input', () => {
            post.disabled = text.value.trim() === '';
        });
        replyForm.querySelector('[data-action="cancelreply"]').addEventListener('click', () => {
            replyForm.remove();
            button.focus();
        });
        replyForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (text.value.trim() === '') {
                return;
            }
            post.disabled = true;
            track(async() => {
                try {
                    await addReply(cmid, Number(replyForm.dataset.annotationid), text.value, Number(replyForm.dataset.parentid));
                } catch (error) {
                    post.disabled = false;
                    throw error;
                }
                await refreshAnnotations();
            });
        });
        text.focus();
    };
    /**
     * Find a listed post's details.
     *
     * @param {string} type annotation or reply.
     * @param {number} id The post's id.
     * @returns {object} The post.
     */
    const findPost = (type, id) => type === 'annotation'
        ? annotations.find(a => a.id === id)
        : annotations.flatMap(a => a.replies).find(r => r.id === id);

    /**
     * Replace a post's comment with a form for editing it.
     *
     * @param {HTMLElement} button The Edit button that was pressed.
     */
    const openEditForm = async(button) => {
        const type = button.dataset.type;
        const id = Number(button.dataset.id);
        const body = button.closest(type === 'annotation' ? '[data-region="annotationbody"]' : '[data-region="replybody"]');
        const shown = body.querySelector('[data-region="comment"]');
        const {html, js} = await Templates.renderForPromise('mod_annotatepdfseminars/editform', {
            comment: findPost(type, id).comment,
        });
        const [editForm] = Templates.appendNodeContents(body, html, js);
        body.insertBefore(editForm, shown);
        shown.hidden = true;
        const text = editForm.querySelector('[data-region="editcomment"]');
        const save = editForm.querySelector('[data-action="saveedit"]');
        text.addEventListener('input', () => {
            save.disabled = text.value.trim() === '';
        });
        editForm.querySelector('[data-action="canceledit"]').addEventListener('click', () => {
            editForm.remove();
            shown.hidden = false;
            button.focus();
        });
        editForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (text.value.trim() === '') {
                return;
            }
            save.disabled = true;
            track(async() => {
                try {
                    await (type === 'annotation' ? editAnnotation : editReply)(cmid, id, text.value);
                } catch (error) {
                    save.disabled = false;
                    throw error;
                }
                await refreshAnnotations();
            });
        });
        text.focus();
    };

    /**
     * Ask for confirmation, then delete a post.
     *
     * @param {HTMLElement} button The Delete button that was pressed.
     */
    const confirmDelete = (button) => {
        const type = button.dataset.type;
        const id = Number(button.dataset.id);
        // The deletion is tracked from the moment it is confirmed, so nothing races it; the dialog itself is not.
        return Notification.deleteCancel(
            getString(type === 'annotation' ? 'deleteannotation' : 'deletereply', 'mod_annotatepdfseminars'),
            getString(type === 'annotation' ? 'deleteannotationconfirm' : 'deletereplyconfirm', 'mod_annotatepdfseminars'),
            getString('delete', 'core'),
            () => track(async() => {
                await (type === 'annotation' ? deleteAnnotation : deleteReply)(cmid, id);
                await refreshAnnotations();
            }),
            () => null,
            {triggerElement: button},
        );
    };

    list.addEventListener('click', e => {
        const edit = e.target.closest('[data-action="edit"]');
        if (edit) {
            track(() => openEditForm(edit));
            return;
        }
        const remove = e.target.closest('[data-action="delete"]');
        if (remove) {
            // Not tracked while the confirmation waits for an answer, only once deleting starts.
            confirmDelete(remove).catch(Notification.exception);
        }
    });
    list.addEventListener('click', e => {
        const button = e.target.closest('[data-action="reply"]');
        if (button) {
            track(() => openReplyForm(button));
        }
    });
    list.addEventListener('click', e => {
        const button = e.target.closest('[data-action="showannotation"]');
        if (!button) {
            return;
        }
        selectedId = Number(button.dataset.id);
        const target = Number(button.dataset.page);
        track(async() => {
            if (target === current) {
                drawMarks();
            } else {
                await show(target);
            }
            page.scrollIntoView({block: 'nearest'});
        });
    });

    const loading = new Pending('mod_annotatepdfseminars/viewer:load');
    attachReactions(list, cmid, types, root.querySelector('[data-region="reactionannouncer"]'), (posttype, postid, chips) => {
        const post = posttype === 'annotation'
            ? annotations.find(a => a.id === postid)
            : annotations.flatMap(a => a.replies).find(r => r.id === postid);
        if (post) {
            post.reactions = chips;
        }
    });
    try {
        types.push(...await describeTypes(reactionTypes));
        pdfjs = await loadPdfjs();
        pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;
        // Never let a PDF's fonts compile code (CVE-2024-4367).
        pdf = await pdfjs.getDocument({url: pdfUrl, isEvalSupported: false}).promise;
        previous.addEventListener('click', () => track(() => show(current - 1)));
        next.addEventListener('click', () => track(() => show(current + 1)));
        await refreshAnnotations();
        // Opened from a notification: turn to that Annotation's page, point out its mark and bring its thread into view.
        const opened = annotations.find(a => a.id === openAnnotationId);
        selectedId = opened ? opened.id : null;
        await show(opened ? opened.page : 1);
        list.querySelector(`[data-region="annotation"][data-id="${selectedId}"]`)?.scrollIntoView({block: 'nearest'});
    } catch (error) {
        status.textContent = await getString('documentcouldnotload', 'mod_annotatepdfseminars');
        Notification.exception(error);
    } finally {
        loading.resolve();
    }
};
