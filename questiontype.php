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

use qtype_questionset\embeddable_manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/questiontype.php');

/**
 * The question set question type.
 *
 * This is an embedded answers (Cloze) question that takes up one question number for each of its sub-questions.
 * Sub-questions are stored exactly as Cloze stores them, including the use of the question_multianswer table.
 * As well as the types that Cloze allows, they can be of any type that has an {@see \qtype_questionset\embeddable_base} class.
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

    /**
     * Extract the sub-questions from some question text.
     *
     * This does the same as qtype_multianswer_extract_question(), and also understands the codes of the
     * question types from {@see embeddable_manager}.
     *
     * @param array $questiontext with element 'text', and perhaps 'format' and 'itemid'.
     * @return stdClass question data, like that from qtype_multianswer_extract_question().
     */
    public static function extract_question(array $questiontext): stdClass {
        $codes = embeddable_manager::get_codes();
        $embedded = [];
        if ($codes) {
            // Hide the embedded questions from Cloze. The standard codes are in the pattern, so that they have priority,
            // and so that nothing inside them is replaced.
            $marker = 'questionset' . random_string(20) . 'n';
            $pattern = '/' . ANSWER_REGEX . '|\{(?<mark>[0-9]*):(?<code>' . implode('|', array_keys($codes)) . '):' .
                '(?<body>.*?)(?<!\\\\)\}/s';
            $text = preg_replace_callback($pattern, function (array $matches) use ($codes, $marker, &$embedded): string {
                if (!isset($matches['code'])) {
                    return $matches[0];
                }
                $qtype = $codes[$matches['code']];
                $subquestion = embeddable_manager::get($qtype)->parse($matches['code'], $matches['body']);
                $subquestion->qtype = $qtype;
                $subquestion->defaultmark = $matches['mark'] === '' ? '1' : $matches['mark'];
                $subquestion->questiontext = ['text' => $matches[0], 'format' => FORMAT_HTML, 'itemid' => ''];
                $subquestion->generalfeedback = ['text' => '', 'format' => FORMAT_HTML, 'itemid' => ''];
                $embedded[] = $subquestion;
                return '{' . $marker . (count($embedded) - 1) . '}';
            }, $questiontext['text'], -1, $count, PREG_UNMATCHED_AS_NULL);
            $questiontext['text'] = $text ?? $questiontext['text'];
        }

        $question = qtype_multianswer_extract_question($questiontext);
        $question->qtype = 'questionset';
        if (!$embedded) {
            return $question;
        }

        // Number all the sub-questions again, in the order that they appear in the text.
        $standard = $question->options->questions;
        $question->options->questions = [];
        $question->questiontext['text'] = preg_replace_callback(
            '/\{(#|' . $marker . ')(\d+)\}/',
            function (array $matches) use ($question, &$standard, $embedded): string {
                if ($matches[1] !== '#') {
                    $subquestion = $embedded[$matches[2]];
                    $question->defaultmark += $subquestion->defaultmark;
                } else if (isset($standard[$matches[2]])) {
                    $subquestion = $standard[$matches[2]];
                    unset($standard[$matches[2]]);
                } else {
                    return $matches[0];
                }
                $index = count($question->options->questions) + 1;
                $question->options->questions[$index] = $subquestion;
                return '{#' . $index . '}';
            },
            $question->questiontext['text'],
        );
        return $question;
    }

    /**
     * Check the sub-questions of a question set.
     *
     * @param stdClass $question the question data from {@see extract_question()}.
     * @return string[] error messages. The array keys are names of fields on the editing form.
     */
    public static function validate_question(stdClass $question): array {
        if (empty($question->options->questions)) {
            return ['questiontext' => get_string('questionsmissing', 'qtype_multianswer')];
        }
        $errors = [];
        foreach ($question->options->questions as $index => $subquestion) {
            $embeddable = embeddable_manager::get($subquestion->qtype);
            if ($embeddable) {
                $messages = $embeddable->validate($subquestion);
                if ($messages) {
                    $errors["sub_{$index}_answer[0]"] = implode(' ', $messages);
                }
                continue;
            }
            // Cloze can only check its own types, so give it one sub-question at a time.
            $single = (object) ['options' => (object) ['questions' => [1 => $subquestion]]];
            foreach (qtype_multianswer_validate_question($single) as $field => $message) {
                $errors[preg_replace('/^sub_1_/', "sub_{$index}_", $field)] = $message;
            }
        }
        return $errors;
    }

    #[\Override]
    public function actual_number_of_questions($question) {
        return max(1, self::count_subquestions($question->questiontext ?? ''));
    }

    #[\Override]
    public function save_question($authorizedquestion, $form) {
        // Same as in the parent class, except for how the sub-questions are extracted.
        $question = self::extract_question($form->questiontext);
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
        global $OUTPUT;
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }

        $replacements = [];
        foreach ($data['#']['subquestion'] ?? [] as $subquestion) {
            $index = (int) ($subquestion['@']['index'] ?? 0);
            $replacements['{#' . $index . '}'] = $format->getpath($subquestion, ['#', 'text', 0, '#'], '', true);
        }
        $text = $format->getpath($data, ['#', 'questiontext', 0, '#', 'text', 0, '#'], '', true);
        $extracted = self::extract_question(['text' => strtr($text, $replacements), 'format' => FORMAT_HTML]);
        $errors = self::validate_question($extracted);
        if ($errors) {
            echo $OUTPUT->notification(get_string('invalidmultianswerquestion', 'qtype_multianswer', implode(' ', $errors)));
            return false;
        }

        $data['#']['questiontext'][0]['#']['text'][0]['#'] = $extracted->questiontext['text'];
        if (!isset($data['#']['name'])) {
            $name = $format->create_default_question_name($extracted->questiontext['text'], get_string('questionname', 'question'));
            $data['#']['name'][0]['#']['text'][0]['#'] = $name;
        }
        $imported = $format->import_headers($data);
        $format->import_hints($imported, $data, true, false, $format->get_format($imported->questiontextformat));
        $imported->qtype = $this->name();
        $imported->options = $extracted->options;
        $imported->defaultmark = $extracted->defaultmark;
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

    /**
     * Get the names of the response variables that can have files.
     *
     * The question engine uses these to back up, export and delete the files.
     *
     * @return string[] for example sub1_recording, sub2_recording.
     */
    #[\Override]
    public function response_file_areas() {
        global $DB;
        $names = [];
        foreach (array_keys(embeddable_manager::get_all()) as $qtype) {
            $names = array_merge($names, question_bank::get_qtype($qtype)->response_file_areas());
        }
        if (!$names) {
            return [];
        }
        $areas = [];
        $max = (int) $DB->get_field('question', 'MAX(length)', ['qtype' => $this->name()]);
        for ($index = 1; $index <= $max; $index++) {
            foreach (array_unique($names) as $name) {
                $areas[] = "sub{$index}_{$name}";
            }
        }
        return $areas;
    }
}
