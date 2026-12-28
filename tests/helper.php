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
 * Test helper for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Makes example question sets for tests.
 */
class qtype_questionset_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['three', 'withrange', 'withordering'];
    }

    /**
     * Form data for a set with three multiple choice sub-questions.
     *
     * @return stdClass
     */
    public function get_questionset_question_form_data_three(): stdClass {
        $form = new stdClass();
        $form->name = 'Set of three';
        $form->questiontext = [
            'text' => '<p>Notice</p><p>[[Q1]]. First {1:MCV:=Right1#Good~Wrong1#Bad}</p>' .
                '<p>[[Q2]]. Second {1:MCV:Wrong2~=Right2}</p><p>[[Q3]]. Third {1:MCV:=Right3~Wrong3}</p>',
            'format' => FORMAT_HTML,
        ];
        $form->generalfeedback = ['text' => 'General feedback', 'format' => FORMAT_HTML];
        $form->penalty = 0.3333333;
        $form->hint = [
            ['text' => 'Hint 1', 'format' => FORMAT_HTML],
        ];
        $form->hintclearwrong = [0];
        $form->hintshownumcorrect = [1];
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        return $form;
    }

    /**
     * Form data for a set that uses the range code, and a short answer sub-question.
     *
     * @return stdClass
     */
    public function get_questionset_question_form_data_withrange(): stdClass {
        $form = $this->get_questionset_question_form_data_three();
        $form->name = 'Set with range';
        $form->questiontext['text'] = '<p>Questions [[range]] refer to this.</p>' .
            '<p>[[Q1]] {1:SA:=frog}</p><p>[[Q2]] {1:MC:=Yes~No} [[Q9]]</p>';
        return $form;
    }

    /**
     * Form data for a set that has an ordering question between two standard sub-questions.
     *
     * @return stdClass
     */
    public function get_questionset_question_form_data_withordering(): stdClass {
        $form = $this->get_questionset_question_form_data_three();
        $form->name = 'Set with ordering';
        $form->questiontext['text'] = '<p>[[Q1]] {1:SA:=frog}</p><p>[[Q2]] {3:ORDERING:Alpha~Beta \\} \\~ B~Gamma}</p>' .
            '<p>[[Q3]] {1:MCV:=Yes~No}</p>';
        return $form;
    }
}
