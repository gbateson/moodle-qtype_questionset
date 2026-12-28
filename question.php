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
 * Question definition class for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_questionset\embeddable_manager;
use qtype_questionset\subquestion_attempt;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/question.php');

/**
 * Represents a question set.
 */
class qtype_questionset_question extends qtype_multianswer_question {
    /**
     * Replace the number codes in some text.
     *
     * [[Q1]], [[Q2]], ... become the number of that sub-question, and [[range]] becomes the range of numbers.
     * Codes for sub-questions that do not exist are left alone.
     *
     * @param string $text the text to process.
     * @param string|null $number the number of the first question. If this is not known, start from 1.
     * @return string the processed text.
     */
    public function replace_number_codes(string $text, ?string $number = null): string {
        return preg_replace_callback('/\[\[(?:Q(\d+)|range)\]\]/', function (array $matches) use ($number): string {
            if (!isset($matches[1])) {
                return s($this->get_number_range($number));
            }
            $index = (int) $matches[1];
            if ($index < 1 || $index > count($this->places ?? [])) {
                return $matches[0];
            }
            return s($this->get_subquestion_number($index, $number));
        }, $text);
    }

    /**
     * Get the number to display for one sub-question.
     *
     * @param int $index which sub-question, counting from 1 in the order they appear in the question text.
     * @param string|null $number the number of the first question. If this is not known, start from 1.
     * @return string the number to display.
     */
    public function get_subquestion_number(int $index, ?string $number = null): string {
        $number = $number ?? '1';
        if (ctype_digit($number)) {
            return (string) ($number + $index - 1);
        }
        // The teacher has typed in a number like '2a' in the quiz, so we cannot count on from it.
        return get_string('customnumber', 'qtype_questionset', ['number' => $number, 'index' => $index]);
    }

    /**
     * Get the range of numbers this question covers, like '4-6'.
     *
     * @param string|null $number the number of the first question. If this is not known, start from 1.
     * @return string the range to display.
     */
    public function get_number_range(?string $number = null): string {
        $number = $number ?? '1';
        $count = count($this->places ?? []);
        if ($count < 2 || !ctype_digit($number)) {
            return $number;
        }
        return get_string('numberrange', 'qtype_questionset', [
            'first' => $number,
            'last' => $this->get_subquestion_number($count, $number),
        ]);
    }

    #[\Override]
    public function get_question_summary() {
        // The parent class does not know about the embeddable question types, so replace their placeholders first.
        $originaltext = $this->questiontext;
        try {
            foreach ($this->subquestions as $i => $subq) {
                $embeddable = embeddable_manager::get($subq->qtype->name());
                if ($embeddable) {
                    $summary = s($embeddable->get_summary($subq));
                    $this->questiontext = str_replace('{#' . $i . '}', $summary, $this->questiontext);
                }
            }
            return $this->replace_number_codes(parent::get_question_summary());
        } finally {
            $this->questiontext = $originaltext;
        }
    }

    #[\Override]
    public function clear_wrong_from_response(array $response) {
        $cleared = parent::clear_wrong_from_response($response);
        foreach ($this->subquestions as $i => $subq) {
            $embeddable = embeddable_manager::get($subq->qtype->name());
            if (!$embeddable) {
                continue;
            }
            $substep = $this->get_substep(null, $i);
            $subresponse = $substep->filter_array($response);
            if ($subq->grade_response($subresponse)[1] != question_state::$gradedright) {
                foreach ($embeddable->clear_wrong($subq, $subresponse) as $name => $value) {
                    $cleared[$substep->add_prefix($name)] = $value;
                }
            }
        }
        return $cleared;
    }

    #[\Override]
    public function make_behaviour(question_attempt $qa, $preferredbehaviour) {
        if (!in_array($preferredbehaviour, ['deferredfeedback', 'immediatefeedback'])) {
            foreach ($this->subquestions as $subq) {
                $embeddable = embeddable_manager::get($subq->qtype->name());
                if ($embeddable && !$embeddable->allows_multiple_tries()) {
                    $preferredbehaviour = 'deferredfeedback';
                    break;
                }
            }
        }
        return parent::make_behaviour($qa, $preferredbehaviour);
    }

    #[\Override]
    public function get_correct_response() {
        // Same as in the parent class, but there is no correct response to some questions, such as recordings.
        $right = [];
        foreach ($this->subquestions as $i => $subq) {
            $substep = $this->get_substep(null, $i);
            foreach ($subq->get_correct_response() ?? [] as $name => $value) {
                $right[$substep->add_prefix($name)] = $value;
            }
        }
        return $right;
    }

    #[\Override]
    public function grade_response(array $response) {
        foreach ($this->subquestions as $i => $subq) {
            if (!embeddable_manager::get($subq->qtype->name())) {
                continue;
            }
            $subresponse = $this->get_substep(null, $i)->filter_array($response);
            if ($subq->is_gradable_response($subresponse) && $subq->grade_response($subresponse)[0] === null) {
                // A teacher has to mark this part, so there cannot be a mark for the set yet.
                return [null, question_state::$needsgrading];
            }
        }
        return parent::grade_response($response);
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component === 'question' && preg_match('/^response_sub(\d+)_(.+)$/', $filearea, $matches)) {
            // A file in the response to a sub-question.
            $index = (int) $matches[1];
            $filearea = 'response_' . $matches[2];
        } else if ($component !== 'question') {
            // A file that belongs to the question type of a sub-question. The first argument is the question id.
            foreach ($this->subquestions as $i => $subq) {
                if ($subq->id == reset($args) && $subq->qtype->plugin_name() === $component) {
                    $index = $i;
                }
            }
        }
        if (isset($index)) {
            $subq = $this->subquestions[$index] ?? null;
            if (!$subq || !embeddable_manager::get($subq->qtype->name())) {
                return false;
            }
            $subqa = new subquestion_attempt($qa, $index, $subq);
            return $subq->check_file_access($subqa, $options, $component, $filearea, $args, $forcedownload);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
