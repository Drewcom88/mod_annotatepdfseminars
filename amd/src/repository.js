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
 * Add an Annotation, a Highlight or an Area, with its comment.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} documentid The Document's id.
 * @param {object} annotation The Annotation.
 * @param {string} annotation.kind highlight or area.
 * @param {number} annotation.page The page number, from 1.
 * @param {object[]} annotation.rects The mark's rectangles, as fractions of the page; one for an Area.
 * @param {string} annotation.quote The highlighted text, or empty for an Area.
 * @param {string} annotation.comment The comment.
 * @returns {Promise<object>} The new Annotation's id.
 */
export const addAnnotation = (cmid, documentid, annotation) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_add_annotation',
    args: {
        cmid,
        documentid,
        kind: annotation.kind,
        page: annotation.page,
        rects: annotation.rects,
        quote: annotation.quote,
        comment: annotation.comment,
    },
}])[0];

/**
 * Reply to an Annotation, or to a Reply in its thread.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} annotationid The Annotation whose thread to reply in.
 * @param {string} comment The comment.
 * @param {number} parentid The Reply being responded to, or 0 for the Annotation.
 * @returns {Promise<object>} The new Reply's id.
 */
export const addReply = (cmid, annotationid, comment, parentid) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_add_reply',
    args: {cmid, annotationid, comment, parentid},
}])[0];

/**
 * Change the comment on one of the current user's Annotations.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} annotationid The post's id.
 * @param {string} comment The new comment.
 * @returns {Promise}
 */
export const editAnnotation = (cmid, annotationid, comment) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_edit_annotation',
    args: {cmid, annotationid, comment},
}])[0];

/**
 * Delete an Annotation.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} annotationid The post's id.
 * @returns {Promise}
 */
export const deleteAnnotation = (cmid, annotationid) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_delete_annotation',
    args: {cmid, annotationid},
}])[0];

/**
 * Change the comment on one of the current user's Replies.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} replyid The post's id.
 * @param {string} comment The new comment.
 * @returns {Promise}
 */
export const editReply = (cmid, replyid, comment) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_edit_reply',
    args: {cmid, replyid, comment},
}])[0];

/**
 * Delete a Reply.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {number} replyid The post's id.
 * @returns {Promise}
 */
export const deleteReply = (cmid, replyid) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_delete_reply',
    args: {cmid, replyid},
}])[0];

/**
 * Add the current user's Reaction to a post, or remove it if they already hold it.
 *
 * @param {number} cmid The Activity's course module id.
 * @param {string} posttype annotation or reply.
 * @param {number} postid The post's id.
 * @param {string} reaction The Reaction type's key.
 * @returns {Promise<object>} Whether it was added, and the post's Chips.
 */
export const toggleReaction = (cmid, posttype, postid, reaction) => fetchMany([{
    methodname: 'mod_annotatepdfseminars_toggle_reaction',
    args: {cmid, posttype, postid, reaction},
}])[0];
