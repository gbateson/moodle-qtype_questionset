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

use question_attempt_step_subquestion_adapter;
use question_engine;
use question_state;

/**
 * Marks question sets that contain parts that are graded in the background, for example by AI.
 *
 * Until the grades of these parts are known, the whole set needs grading. Then the set gets its mark in the same way as
 * if a teacher had graded it, so a teacher can change it.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class later_grades {
    /** @var int the number of seconds to wait for another process that is marking the same set. */
    const LOCK_TIMEOUT = 120;

    /**
     * Mark a question set, if the grades of all its parts are known.
     *
     * Question types that grade in the background call this each time that they have saved the grade of a part.
     * If a part cannot be graded, or if a teacher has already marked the set, nothing is changed.
     *
     * @param int $usageid the id of the question usage.
     * @param int $slot the slot of the question set in the usage.
     * @return bool true if the set was marked.
     */
    public static function post(int $usageid, int $slot): bool {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');

        // Two parts can be graded at the same time, by different processes. One of them must see both grades.
        $factory = \core\lock\lock_config::get_lock_factory('qtype_questionset_grades');
        $lock = $factory->get_lock('usage' . $usageid . 'slot' . $slot, self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $quba = question_engine::load_questions_usage_by_activity($usageid);
            $qa = $quba->get_question_attempt($slot);
            if ($qa->get_state() !== question_state::$needsgrading) {
                // The attempt is not finished, or the set already has a mark.
                return false;
            }
            $fraction = self::get_fraction($qa);
            if ($fraction === null) {
                return false;
            }
            $qa->manual_grade('', $fraction * $qa->get_max_mark(), FORMAT_HTML);
            question_engine::save_questions_usage_by_activity($quba);
        } finally {
            $lock->release();
        }
        self::update_quiz($usageid);
        return true;
    }

    /**
     * Get the grade for a question set, from the grades of all its parts.
     *
     * @param \question_attempt $qa the attempt at the question set.
     * @return float|null from 0 to 1, or null if the grade of any part is not known.
     */
    protected static function get_fraction(\question_attempt $qa): ?float {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $sum = 0;
        $max = 0;
        foreach ($question->subquestions as $index => $subq) {
            $embeddable = embeddable_manager::get($subq->qtype->name());
            if ($embeddable) {
                $fraction = $embeddable->get_fraction(new subquestion_attempt($qa, $index, $subq));
            } else {
                $substep = new question_attempt_step_subquestion_adapter(null, 'sub' . $index . '_');
                $subresponse = $substep->filter_array($response);
                $fraction = $subq->is_gradable_response($subresponse) ? $subq->grade_response($subresponse)[0] : 0;
            }
            if ($fraction === null) {
                return null;
            }
            $sum += $fraction * $subq->defaultmark;
            $max += $subq->defaultmark;
        }
        return $max > 0 ? $sum / $max : null;
    }

    /**
     * Update the totals of a quiz attempt, and the gradebook, after the mark of a question has changed.
     *
     * @param int $usageid the id of the question usage. If it does not belong to a quiz attempt, nothing is done.
     */
    protected static function update_quiz(int $usageid): void {
        global $DB;
        $attempt = $DB->get_record('quiz_attempts', ['uniqueid' => $usageid], 'id, quiz, userid');
        if ($attempt) {
            $calculator = \mod_quiz\quiz_settings::create((int) $attempt->quiz)->get_grade_calculator();
            $calculator->recompute_all_attempt_sumgrades();
            $calculator->recompute_final_grade((int) $attempt->userid);
        }
    }
}
