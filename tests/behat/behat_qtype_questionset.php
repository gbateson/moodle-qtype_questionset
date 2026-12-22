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
 * Behat steps for the question set question type.
 *
 * @package   qtype_questionset
 * @category  test
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

/**
 * Behat steps for the question set question type.
 */
class behat_qtype_questionset extends behat_base {
    /**
     * Add a question to the end of a quiz.
     *
     * Before Moodle 5.3, the core step cannot do this, because the sub-questions have the same name as the set.
     *
     * @Given quiz :quizname contains the main question :name on page :page
     * @param string $quizname the name of the quiz.
     * @param string $name the name of the question, which may have sub-questions.
     * @param int $page the page number.
     */
    public function quiz_contains_the_main_question(string $quizname, string $name, int $page): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $quiz = $DB->get_record('quiz', ['name' => $quizname], '*', MUST_EXIST);
        $quiz->cmid = get_coursemodule_from_instance('quiz', $quiz->id, 0, false, MUST_EXIST)->id;
        $questionid = $DB->get_field('question', 'id', ['name' => $name, 'parent' => 0], MUST_EXIST);
        quiz_add_quiz_question($questionid, $quiz, $page);
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    }
}
