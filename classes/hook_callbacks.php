<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Hook callbacks for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_questionset;

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks for the question set question type.
 */
class hook_callbacks {
    /** @var string[] the pages that show question numbers. */
    const QUIZ_PAGES = [
        'mod-quiz-attempt',
        'mod-quiz-summary',
        'mod-quiz-review',
        'mod-quiz-reviewquestion',
        'mod-quiz-comment',
    ];

    /**
     * Make quiz pages show the range of numbers for question sets, like '2-4'.
     *
     * Quiz navigation shows every question in the attempt, so this cannot be done by the question renderer,
     * which only runs on pages that display a question set.
     *
     * @param before_footer_html_generation $hook the hook.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        $page = $hook->renderer->get_page();
        if (!in_array($page->pagetype, self::QUIZ_PAGES)) {
            return;
        }
        $lengths = self::get_set_lengths(optional_param('attempt', 0, PARAM_INT));
        if ($lengths) {
            $page->requires->js_call_amd('qtype_questionset/navigation', 'init', [$lengths]);
        }
    }

    /**
     * Get the slots in a quiz attempt that have a question set with more than one sub-question.
     *
     * @param int $attemptid the quiz attempt.
     * @return array[] each with elements int slot, int length.
     */
    public static function get_set_lengths(int $attemptid): array {
        global $DB;
        $records = $DB->get_records_sql("
                SELECT qa.slot, q.length
                  FROM {quiz_attempts} quiza
                  JOIN {question_attempts} qa ON qa.questionusageid = quiza.uniqueid
                  JOIN {question} q ON q.id = qa.questionid
                 WHERE quiza.id = :attemptid AND q.qtype = :qtype AND q.length > 1
              ORDER BY qa.slot", ['attemptid' => $attemptid, 'qtype' => 'questionset']);
        return array_values(array_map(
            fn($record) => ['slot' => (int) $record->slot, 'length' => (int) $record->length],
            $records,
        ));
    }
}
