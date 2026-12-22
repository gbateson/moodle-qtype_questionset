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
 * Question type class for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/questiontype.php');

/**
 * The question set question type.
 *
 * This is an embedded answers (Cloze) question that takes up one question number for each of its sub-questions.
 * Sub-questions are stored exactly as Cloze stores them, including the use of the question_multianswer table.
 */
class qtype_questionset extends qtype_multianswer {
    /**
     * Count the {#1}, {#2}, ... placeholders in some question text.
     *
     * @param string|array|null $questiontext the text, or an array with a 'text' element, as used by editing forms.
     * @return int the number of sub-questions.
     */
    public static function count_subquestions(string|array|null $questiontext): int {
        $text = is_array($questiontext) ? ($questiontext['text'] ?? '') : ($questiontext ?? '');
        return preg_match_all('/\{#\d+\}/', $text);
    }

    #[\Override]
    public function actual_number_of_questions($question) {
        return max(1, self::count_subquestions($question->questiontext ?? ''));
    }

    #[\Override]
    public function save_question($authorizedquestion, $form) {
        // Same as in the parent class, except for the qtype. The parent class always sets that to multianswer.
        $question = qtype_multianswer_extract_question($form->questiontext);
        $question->qtype = $this->name();
        if (isset($authorizedquestion->id)) {
            $question->id = $authorizedquestion->id;
        }

        $question->category = $form->category;
        $form->defaultmark = $question->defaultmark;
        $form->questiontext = $question->questiontext;
        $form->questiontextformat = 0;
        $form->options = clone($question->options);
        unset($question->options);

        // Deliberately skip qtype_multianswer::save_question().
        return question_type::save_question($question, $form);
    }

    /**
     * Import a question set from Moodle XML.
     *
     * The Cloze codes can be directly in the question text, or in separate subquestion elements that
     * replace the {#1}, {#2}, ... placeholders. The export uses the second form.
     *
     * @param array $data the parsed XML of one question.
     * @param stdClass|null $question not used.
     * @param qformat_xml $format the importer.
     * @param mixed $extra not used.
     * @return stdClass|false the question data, or false if this is not a valid question set.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }

        $replacements = [];
        foreach ($data['#']['subquestion'] ?? [] as $subquestion) {
            $index = (int) ($subquestion['@']['index'] ?? 0);
            $replacements['{#' . $index . '}'] = $format->getpath($subquestion, ['#', 'text', 0, '#'], '', true);
        }
        $text = $format->getpath($data, ['#', 'questiontext', 0, '#', 'text', 0, '#'], '', true);
        $data['#']['questiontext'][0]['#']['text'][0]['#'] = strtr($text, $replacements);

        $imported = $format->import_multianswer($data);
        if (!$imported) {
            return false;
        }
        $imported->qtype = $this->name();
        // Imported questions do not go through save_question(), so the length must be set here.
        $imported->length = $this->actual_number_of_questions($imported);
        return $imported;
    }

    /**
     * Export the part of a question set that is specific to this question type to Moodle XML.
     *
     * @param stdClass $question the question data.
     * @param qformat_xml $format the exporter.
     * @param mixed $extra not used.
     * @return string XML fragment.
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $output = '';
        foreach ($question->options->questions as $index => $subquestion) {
            if (!isset($subquestion->questiontext)) {
                // The sub-question is missing from the database.
                continue;
            }
            $output .= "    <subquestion index=\"{$index}\">\n";
            $output .= $format->writetext($subquestion->questiontext, 3);
            $output .= "    </subquestion>\n";
        }
        return $output;
    }
}
