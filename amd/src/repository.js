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
 * Calls to the server for a Document's Annotations.
 *
 * @module     mod_annotatepdfseminars/repository
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';

/**
 * Get the Annotations on a Document.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} documentid The Document's id.
 * @returns {Promise<object[]>} The Annotations.
 */
export const getAnnotations = (cmid, documentid) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_get_annotations',
    args: {cmid, documentid},
}])[0].then(result => result.annotations);

/**
 * Add a Highlight with its comment.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} documentid The Document's id.
 * @param {object} highlight The Highlight.
 * @param {number} highlight.page The page number, from 1.
 * @param {object[]} highlight.rects The passage's rectangles, as fractions of the page.
 * @param {string} highlight.quote The highlighted text.
 * @param {string} highlight.comment The comment.
 * @returns {Promise<object>} The new Annotation's id.
 */
export const addAnnotation = (cmid, documentid, highlight) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_add_annotation',
    args: {
        cmid,
        documentid,
        page: highlight.page,
        rects: highlight.rects,
        quote: highlight.quote,
        comment: highlight.comment,
    },
}])[0];
