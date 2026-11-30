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
 * Draws an Area on a page, by dragging with the mouse or by moving and resizing a box with the keyboard.
 *
 * @module     mod_annotatepdfseminars/areadrawer
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/** How far one arrow key press moves or resizes the box, as a fraction of the page. */
const STEP = 0.02;

/** The smallest box, as a fraction of the page. */
const MINIMUM = 0.02;

/**
 * Keep a value between limits.
 *
 * @param {number} value The value.
 * @param {number} min The lower limit.
 * @param {number} max The upper limit.
 * @returns {number}
 */
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

/**
 * Draws one Area at a time over a page.
 */
export default class AreaDrawer {
    /**
     * Prepare to draw over a page.
     *
     * @param {HTMLElement} page The page element; the box is positioned in fractions of it.
     * @param {HTMLElement} layer The layer over the page that receives the mouse while drawing.
     * @param {HTMLElement} status A live region where keyboard changes are announced.
     * @param {Function} onConfirm Called with the box ({x, y, width, height}) when drawing is confirmed.
     * @param {Function} onCancel Called when drawing is cancelled.
     */
    constructor(page, layer, status, onConfirm, onCancel) {
        this.page = page;
        this.layer = layer;
        this.status = status;
        this.onConfirm = onConfirm;
        this.onCancel = onCancel;
        this.box = null;
        this.element = null;
        this.dragStart = null;

        this.layer.addEventListener('pointerdown', e => this.startDrag(e));
        this.layer.addEventListener('pointermove', e => this.continueDrag(e));
        this.layer.addEventListener('pointerup', e => this.endDrag(e));
    }

    /**
     * Whether a box is being drawn or awaits a comment.
     *
     * @returns {boolean}
     */
    get active() {
        return this.element !== null;
    }

    /**
     * Start drawing: show a box in the middle of the page and give it focus.
     */
    async start() {
        this.clear();
        this.box = {x: 0.3, y: 0.375, width: 0.4, height: 0.25};
        this.element = document.createElement('div');
        this.element.className = 'mod_annotatepdfseminars-areadraft';
        this.element.tabIndex = 0;
        this.element.setAttribute('role', 'application');
        this.element.setAttribute('aria-label', await getString('areadrafthelp', 'mod_annotatepdfseminars'));
        this.element.addEventListener('keydown', e => this.handleKey(e));
        this.page.appendChild(this.element);
        this.layer.hidden = false;
        this.draw();
        this.element.focus();
    }

    /**
     * Stop drawing and remove the box.
     */
    clear() {
        this.element?.remove();
        this.element = null;
        this.box = null;
        this.dragStart = null;
        this.layer.hidden = true;
    }

    /**
     * Position the box element.
     */
    draw() {
        Object.assign(this.element.style, {
            left: `${this.box.x * 100}%`,
            top: `${this.box.y * 100}%`,
            width: `${this.box.width * 100}%`,
            height: `${this.box.height * 100}%`,
        });
    }

    /**
     * Confirm the box: stop drawing, keep it showing, and hand it on.
     */
    confirm() {
        this.layer.hidden = true;
        this.element.removeAttribute('tabindex');
        this.onConfirm({...this.box});
    }

    /**
     * Cancel drawing.
     */
    cancel() {
        this.clear();
        this.onCancel();
    }

    /**
     * Move, resize, confirm or cancel with the keyboard.
     *
     * @param {KeyboardEvent} e The key press.
     */
    async handleKey(e) {
        const moves = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]};
        if (e.key === 'Enter') {
            e.preventDefault();
            this.confirm();
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            this.cancel();
            return;
        }
        if (!moves[e.key]) {
            return;
        }
        e.preventDefault();
        const [dx, dy] = moves[e.key];
        const b = this.box;
        if (e.shiftKey) {
            b.width = clamp(b.width + dx * STEP, MINIMUM, 1 - b.x);
            b.height = clamp(b.height + dy * STEP, MINIMUM, 1 - b.y);
        } else {
            b.x = clamp(b.x + dx * STEP, 0, 1 - b.width);
            b.y = clamp(b.y + dy * STEP, 0, 1 - b.height);
        }
        this.draw();
        this.status.textContent = await getString('areadraftposition', 'mod_annotatepdfseminars', {
            left: Math.round(b.x * 100),
            top: Math.round(b.y * 100),
            width: Math.round(b.width * 100),
            height: Math.round(b.height * 100),
        });
    }

    /**
     * The pointer's position as fractions of the page.
     *
     * @param {PointerEvent} e The pointer event.
     * @returns {number[]} x and y.
     */
    pointAt(e) {
        const bounds = this.page.getBoundingClientRect();
        return [clamp((e.clientX - bounds.left) / bounds.width, 0, 1), clamp((e.clientY - bounds.top) / bounds.height, 0, 1)];
    }

    /**
     * Begin dragging out a box.
     *
     * @param {PointerEvent} e The pointer event.
     */
    startDrag(e) {
        e.preventDefault();
        this.dragStart = this.pointAt(e);
        this.layer.setPointerCapture?.(e.pointerId);
    }

    /**
     * Follow the drag.
     *
     * @param {PointerEvent} e The pointer event.
     */
    continueDrag(e) {
        if (!this.dragStart) {
            return;
        }
        const [x0, y0] = this.dragStart;
        const [x1, y1] = this.pointAt(e);
        this.box = {x: Math.min(x0, x1), y: Math.min(y0, y1), width: Math.abs(x1 - x0), height: Math.abs(y1 - y0)};
        this.draw();
    }

    /**
     * Finish the drag, confirming the box if it has any size.
     *
     * @param {PointerEvent} e The pointer event.
     */
    endDrag(e) {
        if (!this.dragStart) {
            return;
        }
        this.continueDrag(e);
        this.dragStart = null;
        if (this.box.width >= MINIMUM && this.box.height >= MINIMUM) {
            this.confirm();
        }
    }
}
