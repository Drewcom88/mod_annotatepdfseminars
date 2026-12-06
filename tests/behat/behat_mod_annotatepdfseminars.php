<?php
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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps and selectors for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_annotatepdfseminars extends behat_base {
    /**
     * Resolve "the X Document page", where X is a Document's title.
     *
     * @param string $type The page type: Document.
     * @param string $identifier The Document's title.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;

        if (strtolower($type) !== 'document') {
            throw new Exception("Unknown page type '{$type}'.");
        }
        $record = $DB->get_record_sql(
            "SELECT d.id, cm.id AS cmid
               FROM {annotatepdfseminars_document} d
               JOIN {course_modules} cm ON cm.instance = d.activityid
               JOIN {modules} m ON m.id = cm.module AND m.name = 'annotatepdfseminars'
              WHERE d.title = :title",
            ['title' => $identifier],
            MUST_EXIST
        );
        return new moodle_url('/mod/annotatepdfseminars/document.php', ['id' => $record->cmid, 'documentid' => $record->id]);
    }

    /**
     * Selectors for parts of the viewer.
     *
     * @return behat_component_named_selector[]
     */
    public static function get_partial_named_selectors(): array {
        return [
            new behat_component_named_selector('Annotation', [
                ".//*[@data-region='annotationbody'][.//*[@data-region='author'][normalize-space(.)=%locator%]]",
            ]),
            new behat_component_named_selector('Reply', [
                ".//*[@data-region='reply'][./*[@data-region='replybody']//*[@data-region='author'][normalize-space(.)=%locator%]]",
            ]),
            new behat_component_named_selector('Document in the list', [
                ".//*[@data-region='documentrow'][.//*[@data-region='documenttitle'][normalize-space(.)=%locator%]]",
            ]),
            new behat_component_named_selector('Page group', [
                ".//*[@data-region='pagegroup'][./*[@data-region='pageheading'][starts-with(normalize-space(.), %locator%)]]",
            ]),
        ];
    }

    /**
     * Select a passage of text on the Document's current page, as a reader would with the mouse.
     *
     * @When /^I select "(?P<text_string>(?:[^"]|\\")*)" in the Document$/
     * @param string $text The passage, which must lie within one line of the page.
     */
    public function i_select_in_the_document(string $text): void {
        $this->ensure_element_exists('.mod_annotatepdfseminars-textlayer span', 'css_element');
        $script = <<<'JS'
            (function(text) {
                const spans = document.querySelectorAll('.mod_annotatepdfseminars-textlayer span');
                for (const span of spans) {
                    const node = span.firstChild;
                    const start = node && node.textContent.indexOf(text);
                    if (start === null || start < 0) {
                        continue;
                    }
                    const range = document.createRange();
                    range.setStart(node, start);
                    range.setEnd(node, start + text.length);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                    span.dispatchEvent(new MouseEvent('mouseup', {bubbles: true}));
                    return true;
                }
                return false;
            })(TEXT)
            JS;
        $found = $this->evaluate_script(str_replace('(TEXT)', '(' . json_encode($text) . ')', $script));
        if (!$found) {
            throw new \Behat\Mink\Exception\ExpectationException("'{$text}' is not on the Document's page.", $this->getSession());
        }
    }

    /**
     * Drag out an Area on the Document's current page with the mouse, after choosing "Mark an area".
     *
     * Corners are given as percentages of the page's width and height, such as "10% 40%".
     *
     * @When /^I draw an Area from "(?P<from_string>\d+% \d+%)" to "(?P<to_string>\d+% \d+%)" on the page$/
     * @param string $from The first corner.
     * @param string $to The opposite corner.
     */
    public function i_draw_an_area_on_the_page(string $from, string $to): void {
        $this->ensure_element_exists('.mod_annotatepdfseminars-drawlayer', 'css_element');
        [$fromx, $fromy] = array_map('floatval', explode(' ', str_replace('%', '', $from)));
        [$tox, $toy] = array_map('floatval', explode(' ', str_replace('%', '', $to)));
        $script = <<<'JS'
            (function(fromx, fromy, tox, toy) {
                const layer = document.querySelector('.mod_annotatepdfseminars-drawlayer');
                const bounds = layer.getBoundingClientRect();
                const point = (x, y) => ({
                    clientX: bounds.left + bounds.width * x / 100,
                    clientY: bounds.top + bounds.height * y / 100,
                    bubbles: true,
                    pointerId: 1,
                    isPrimary: true,
                });
                layer.dispatchEvent(new PointerEvent('pointerdown', point(fromx, fromy)));
                layer.dispatchEvent(new PointerEvent('pointermove', point((fromx + tox) / 2, (fromy + toy) / 2)));
                layer.dispatchEvent(new PointerEvent('pointermove', point(tox, toy)));
                layer.dispatchEvent(new PointerEvent('pointerup', point(tox, toy)));
                return true;
            })(ARGS)
            JS;
        $this->evaluate_script(str_replace('(ARGS)', '(' . implode(', ', [$fromx, $fromy, $tox, $toy]) . ')', $script));
    }
}
