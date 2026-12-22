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
        return $this->replace_number_codes(parent::get_question_summary());
    }
}
