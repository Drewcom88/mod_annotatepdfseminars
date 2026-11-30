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
 * Shows a Document's pages one at a time, using PDF.js.
 *
 * @module     mod_annotatepdfseminars/viewer
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import Notification from 'core/notification';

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
 * Start the viewer.
 *
 * @param {string} pdfUrl The Document's PDF.
 * @param {string} workerUrl PDF.js's worker script.
 */
export const init = async(pdfUrl, workerUrl) => {
    const root = document.querySelector('[data-region="viewer"]');
    const canvas = root.querySelector('[data-region="canvas"]');
    const status = root.querySelector('[data-region="pagestatus"]');
    const previous = root.querySelector('[data-action="previous"]');
    const next = root.querySelector('[data-action="next"]');

    try {
        const pdfjs = await loadPdfjs();
        pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;
        // Never let a PDF's fonts compile code (CVE-2024-4367).
        const pdf = await pdfjs.getDocument({url: pdfUrl, isEvalSupported: false}).promise;

        let current = 1;
        let renderTask = null;

        const show = async(number) => {
            current = number;
            previous.disabled = current <= 1;
            next.disabled = current >= pdf.numPages;

            const page = await pdf.getPage(current);
            const unscaled = page.getViewport({scale: 1});
            const scale = Math.min(2, canvas.parentElement.clientWidth / unscaled.width);
            const viewport = page.getViewport({scale});
            if (renderTask) {
                renderTask.cancel();
            }
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            renderTask = page.render({canvasContext: canvas.getContext('2d'), viewport});
            try {
                await renderTask.promise;
            } catch (error) {
                if (error.name !== 'RenderingCancelledException') {
                    throw error;
                }
            }

            const label = await getString('pagexofy', 'mod_annotatepdfseminars', {page: current, pages: pdf.numPages});
            status.textContent = label;
            canvas.setAttribute('aria-label', label);
        };

        previous.addEventListener('click', () => show(current - 1).catch(Notification.exception));
        next.addEventListener('click', () => show(current + 1).catch(Notification.exception));
        await show(1);
    } catch (error) {
        status.textContent = await getString('documentcouldnotload', 'mod_annotatepdfseminars');
        Notification.exception(error);
    }
};
