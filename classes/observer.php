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

namespace qtype_questionset;

/**
 * Event observer for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * When a quiz attempt is submitted, tell the embedded question types about the responses to them.
     *
     * @param \mod_quiz\event\attempt_submitted $event
     */
    public static function quiz_attempt_submitted(\mod_quiz\event\attempt_submitted $event): void {
        global $DB;
        $attempt = $DB->get_record('quiz_attempts', ['id' => $event->objectid], 'id, uniqueid, userid');
        if (!$attempt) {
            return;
        }
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        foreach ($quba->get_slots() as $slot) {
            $question = $quba->get_question($slot);
            if (!($question instanceof \qtype_questionset_question)) {
                continue;
            }
            foreach ($question->subquestions as $index => $subq) {
                $embeddable = embeddable_manager::get($subq->qtype->name());
                if (!$embeddable) {
                    continue;
                }
                $subqa = new subquestion_attempt($quba->get_question_attempt($slot), $index, $subq);
                if ($subq->is_gradable_response($subqa->get_last_qt_data())) {
                    $embeddable->response_submitted($subqa, (int) $attempt->userid, (int) $event->contextid);
                }
            }
        }
    }
}
