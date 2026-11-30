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
import Templates from 'core/templates';
import {addAnnotation, getAnnotations} from 'mod_annotatepdfseminars/repository';
import AreaDrawer from 'mod_annotatepdfseminars/areadrawer';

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
 * Start the viewer.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} documentid The Document's id.
 * @param {string} pdfUrl The Document's PDF.
 * @param {string} workerUrl PDF.js's worker script.
 */
export const init = async(cmid, documentid, pdfUrl, workerUrl) => {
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

    let pdfjs = null;
    let pdf = null;
    let current = 1;
    let renderTask = null;
    let annotations = [];
    let pending = null;
    let drawer = null;

    const drawMarks = () => {
        marks.replaceChildren(...annotations.filter(a => a.page === current).flatMap(a => a.rects.map(rect => {
            const mark = document.createElement('div');
            mark.className = 'mod_annotatepdfseminars-mark' + (a.isown ? ' mod_annotatepdfseminars-mark-own' : '')
                + (a.kind === 'area' ? ' mod_annotatepdfseminars-mark-area' : '');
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

    const refreshAnnotations = async() => {
        annotations = await getAnnotations(cmid, documentid);
        const {html, js} = await Templates.renderForPromise('mod_annotatepdfseminars/annotations', {
            annotations: annotations.map(a => ({...a, isarea: a.kind === 'area'})),
            hasannotations: annotations.length > 0,
        });
        Templates.replaceNodeContents(list, html, js);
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
        annotateButton.addEventListener('click', () => openForm().catch(Notification.exception));
        drawer = new AreaDrawer(page, drawLayer, drawStatus, box => {
            pending = {kind: 'area', page: current, rects: [box], quote: ''};
            openForm().catch(Notification.exception);
        }, () => markAreaButton.focus());
        markAreaButton.addEventListener('click', () => {
            window.getSelection().removeAllRanges();
            hideAnnotateButton();
            closeForm();
            drawer.start().catch(Notification.exception);
        });
        const comment = form.querySelector('[data-region="comment"]');
        const save = form.querySelector('[data-action="save"]');
        comment.addEventListener('input', () => {
            save.disabled = comment.value.trim() === '';
        });
        form.querySelector('[data-action="cancel"]').addEventListener('click', closeForm);
        form.addEventListener('submit', async(e) => {
            e.preventDefault();
            if (!pending || comment.value.trim() === '') {
                return;
            }
            save.disabled = true;
            try {
                await addAnnotation(cmid, documentid, {...pending, comment: comment.value});
                window.getSelection().removeAllRanges();
                closeForm();
                await refreshAnnotations();
            } catch (error) {
                save.disabled = false;
                Notification.exception(error);
            }
        });
    }

    try {
        pdfjs = await loadPdfjs();
        pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;
        // Never let a PDF's fonts compile code (CVE-2024-4367).
        pdf = await pdfjs.getDocument({url: pdfUrl, isEvalSupported: false}).promise;
        previous.addEventListener('click', () => show(current - 1).catch(Notification.exception));
        next.addEventListener('click', () => show(current + 1).catch(Notification.exception));
        await Promise.all([show(1), refreshAnnotations()]);
    } catch (error) {
        status.textContent = await getString('documentcouldnotload', 'mod_annotatepdfseminars');
        Notification.exception(error);
    }
};
