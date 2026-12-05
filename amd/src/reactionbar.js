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
 * The Reaction bar on Annotations and Replies: the add button, Picker and Chips, with keyboard support and
 * tooltips saying who reacted. Adapted from Forum Reactions (ADR 0001).
 *
 * @module     mod_annotatepdfseminars/reactionbar
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString, getStrings} from 'core/str';
import Templates from 'core/templates';
import {imageUrl} from 'core/url';
import {toggleReaction} from 'mod_annotatepdfseminars/repository';

const SELECTORS = {
    BAR: '[data-region="reactionbar"]',
    PICKER: '[data-region="mod_annotatepdfseminars-picker"]',
    PICKER_OPTION: '[data-region="mod_annotatepdfseminars-picker"] [data-action="mod_annotatepdfseminars-react"]',
    TOGGLE_PICKER: '[data-action="mod_annotatepdfseminars-toggle-picker"]',
    REACT: '[data-action="mod_annotatepdfseminars-react"]',
    CHIP: '.mod_annotatepdfseminars-chip',
};

/** Class hiding a Chip's tooltip after Escape, until the pointer or focus leaves it. */
const TOOLTIP_DISMISSED = 'mod_annotatepdfseminars-tooltip-dismissed';

/** Smallest gap, in pixels, kept between a popup and the edges of the area it can be seen in. */
const VIEWPORT_MARGIN = 8;

/** Counts above this are displayed as "{MAX_DISPLAYED_COUNT}+". */
const MAX_DISPLAYED_COUNT = 9;

/** The translated pattern of a Chip's accessible name, with {reaction} and {count} to fill in. */
let chipLabelPattern = '{reaction}: {count}';

/**
 * The horizontal bounds within which an element is visible: the viewport, narrowed by any ancestor that clips
 * its overflow (the scrolling sidebar does).
 *
 * @param {HTMLElement} element
 * @returns {{left: Number, right: Number}}
 */
const visibleBounds = (element) => {
    let left = 0;
    let right = document.documentElement.clientWidth;
    for (let ancestor = element.parentElement; ancestor && ancestor !== document.body; ancestor = ancestor.parentElement) {
        if (window.getComputedStyle(ancestor).overflowX !== 'visible') {
            const rect = ancestor.getBoundingClientRect();
            left = Math.max(left, rect.left);
            right = Math.min(right, rect.right);
        }
    }
    return {left: left + VIEWPORT_MARGIN, right: right - VIEWPORT_MARGIN};
};

/**
 * Fit a just-shown popup (Picker or tooltip) within the area it can be seen in.
 *
 * @param {HTMLElement|null} popup
 */
const keepInViewport = (popup) => {
    if (!popup) {
        return;
    }
    const bounds = visibleBounds(popup);
    popup.style.left = '';
    popup.style.maxWidth = `${Math.max(0, bounds.right - bounds.left)}px`;
    const rect = popup.getBoundingClientRect();
    const shift = Math.max(0, Math.min(rect.right - bounds.right, rect.left - bounds.left));
    if (shift > 0) {
        popup.style.left = `${-shift}px`;
    }
};

/**
 * Look up the label and image of each Reaction type.
 *
 * @param {String[]} types Reaction type keys in display order
 * @returns {Promise<Object[]>} type, label, imageurl for each, in the same order
 */
export const describeTypes = async(types) => {
    const labels = await getStrings(types.map((type) => ({key: `reaction:${type}`, component: 'mod_annotatepdfseminars'})));
    chipLabelPattern = await getString('chiplabel', 'mod_annotatepdfseminars', {reaction: '{reaction}', count: '{count}'});
    return types.map((type, index) => ({
        type,
        label: labels[index],
        imageurl: imageUrl(`reaction/${type}`, 'mod_annotatepdfseminars'),
    }));
};

/**
 * Build the template context for one post's Reaction bar.
 *
 * @param {Object[]} types Every Reaction type in display order: type, label, imageurl
 * @param {String} posttype annotation or reply
 * @param {Number} postid The post's id
 * @param {Object[]} chips The post's Chips: type, count, reacted, description
 * @param {Boolean} canreact Whether the viewer may add or remove Reactions
 * @returns {Object}
 */
export const barContext = (types, posttype, postid, chips, canreact) => {
    const held = new Map(chips.map((chip) => [chip.type, chip]));
    return {
        posttype,
        postid,
        canreact,
        picker: types.map((type, index) => ({
            ...type,
            first: index === 0,
            reacted: held.get(type.type)?.reacted ?? false,
        })),
        chips: types
            .filter((type) => held.has(type.type))
            .map((type) => {
                const {count, reacted, description} = held.get(type.type);
                return {
                    ...type,
                    count,
                    reacted,
                    description,
                    countlabel: count > MAX_DISPLAYED_COUNT ? `${MAX_DISPLAYED_COUNT}+` : String(count),
                    chiplabel: chipLabelPattern.replace('{reaction}', type.label).replace('{count}', String(count)),
                };
            }),
    };
};

/**
 * Handle Reaction bars inside a container.
 *
 * @param {HTMLElement} container The element holding the bars, such as the sidebar
 * @param {Number} cmid The Activity's course module id
 * @param {Object[]} types Every Reaction type in display order: type, label, imageurl
 * @param {HTMLElement} announcer A live region for announcing changes to screen readers
 * @param {Function} onToggled Called with the post type, post id and new Chips after a Reaction changes
 */
export const attach = (container, cmid, types, announcer, onToggled) => {
    const setPickerOpen = (bar, open, moveFocus = false) => {
        const picker = bar.querySelector(SELECTORS.PICKER);
        const button = bar.querySelector(SELECTORS.TOGGLE_PICKER);
        if (!picker || !button || picker.hidden === !open) {
            return;
        }
        picker.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            keepInViewport(picker);
        }
        if (moveFocus) {
            (open ? picker.querySelector('[tabindex="0"]') : button)?.focus();
        }
    };

    const closeOtherPickers = (keep) => {
        container.querySelectorAll(SELECTORS.BAR).forEach((bar) => {
            if (bar !== keep) {
                setPickerOpen(bar, false);
            }
        });
    };

    const react = async(bar, type, fromPicker) => {
        const posttype = bar.dataset.posttype;
        const postid = Number(bar.dataset.postid);
        const result = await toggleReaction(cmid, posttype, postid, type);
        const {html, js} = await Templates.renderForPromise('mod_annotatepdfseminars/reaction_bar',
            barContext(types, posttype, postid, result.chips, true));
        const [newbar] = Templates.replaceNode(bar, html, js);
        onToggled(posttype, postid, result.chips);

        // Return focus to where the user was: the add button after picking, else the same Chip if it remains.
        const chip = fromPicker ? null : newbar.querySelector(`${SELECTORS.CHIP}[data-reaction="${type}"]`);
        (chip || newbar.querySelector(SELECTORS.TOGGLE_PICKER))?.focus();

        const held = result.chips.find((item) => item.type === type);
        const label = types.find((item) => item.type === type)?.label ?? type;
        announcer.textContent = await getString(result.added ? 'reactionadded' : 'reactionremoved',
            'mod_annotatepdfseminars', {reaction: label, count: held?.count ?? 0});
    };

    document.addEventListener('click', (event) => {
        const bar = event.target.closest(SELECTORS.BAR);
        closeOtherPickers(container.contains(bar) ? bar : null);
        if (!bar || !container.contains(bar)) {
            return;
        }
        const toggle = event.target.closest(SELECTORS.TOGGLE_PICKER);
        if (toggle) {
            setPickerOpen(bar, toggle.getAttribute('aria-expanded') !== 'true', true);
            return;
        }
        const option = event.target.closest(SELECTORS.REACT);
        if (option && option.getAttribute('aria-disabled') !== 'true') {
            const fromPicker = !!option.closest(SELECTORS.PICKER);
            setPickerOpen(bar, false);
            const pending = new Pending('mod_annotatepdfseminars/reactionbar:react');
            react(bar, option.dataset.reaction, fromPicker).catch(Notification.exception).finally(() => pending.resolve());
        }
    });

    container.addEventListener('keydown', (event) => {
        const bar = event.target.closest(SELECTORS.BAR);
        if (!bar) {
            return;
        }
        if (event.key === 'Escape') {
            const chip = event.target.closest(SELECTORS.CHIP);
            if (chip) {
                // Let the user dismiss a Chip's tooltip without moving focus.
                chip.classList.add(TOOLTIP_DISMISSED);
            }
            const picker = bar.querySelector(SELECTORS.PICKER);
            if (picker && !picker.hidden) {
                event.preventDefault();
                setPickerOpen(bar, false, true);
            }
            return;
        }
        if (!event.target.closest(SELECTORS.PICKER)) {
            return;
        }
        const options = [...bar.querySelectorAll(SELECTORS.PICKER_OPTION)];
        const current = options.indexOf(event.target.closest(SELECTORS.REACT));
        const targets = {
            ArrowRight: current + 1,
            ArrowDown: current + 1,
            ArrowLeft: current - 1,
            ArrowUp: current - 1,
            Home: 0,
            End: options.length - 1,
        };
        if (!(event.key in targets) || current === -1) {
            return;
        }
        event.preventDefault();
        const next = options[(targets[event.key] + options.length) % options.length];
        options.forEach((option) => option.setAttribute('tabindex', option === next ? '0' : '-1'));
        next.focus();
    });

    const fitTooltip = (event) => {
        const chip = event.target.closest?.(SELECTORS.CHIP);
        if (chip) {
            keepInViewport(chip.querySelector('[role="tooltip"]'));
        }
    };
    const resetTooltip = (event) => {
        const chip = event.target.closest?.(SELECTORS.CHIP);
        if (chip && !chip.contains(event.relatedTarget)) {
            chip.classList.remove(TOOLTIP_DISMISSED);
        }
    };
    container.addEventListener('mouseover', fitTooltip);
    container.addEventListener('focusin', fitTooltip);
    container.addEventListener('mouseout', resetTooltip);
    container.addEventListener('focusout', resetTooltip);
};
