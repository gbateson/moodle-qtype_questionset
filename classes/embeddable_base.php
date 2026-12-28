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

use html_writer;
use question_attempt;
use question_automatically_gradable;
use question_bank;
use question_display_options;
use question_state;
use ReflectionMethod;
use stdClass;

/**
 * Base class for the classes that let other question types be embedded in a question set.
 *
 * To make a question type embeddable, add a subclass called \qtype_xxx\questionset\embeddable to that plugin,
 * in the file classes/questionset/embeddable.php. No other registration is needed. For core question types,
 * the subclass can be \qtype_questionset\embeddable\xxx in this plugin instead.
 *
 * The question definition class of the question type must implement question_automatically_gradable.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class embeddable_base {
    /**
     * Create the object. Use {@see embeddable_manager} instead of calling this directly.
     *
     * @param string $qtype the name of the question type, without the 'qtype_' prefix.
     */
    final public function __construct(
        /** @var string the name of the question type, without the 'qtype_' prefix. */
        protected string $qtype,
    ) {
    }

    /**
     * Get the codes for this question type, such as ORDERING in {1:ORDERING:First~Second}.
     *
     * Codes contain only capital letters, digits and underscores, and start with a letter.
     * The standard Cloze codes cannot be replaced.
     *
     * @return string[] the full code and any aliases.
     */
    abstract public function get_codes(): array;

    /**
     * Get an example, to show to teachers on the editing form.
     *
     * @return string for example '{1:ORDERING:First~Second~Third}'.
     */
    abstract public function get_example(): string;

    /**
     * Convert the text after the code into the data that the editing form of this question type would submit.
     *
     * The mark, question text and general feedback are added afterwards, so leave them out.
     * This is also called for text with mistakes in it, so it must not throw exceptions.
     *
     * @param string $code the code that was used, one of those from {@see get_codes()}.
     * @param string $body the text between the code and the closing bracket. It is still escaped.
     * @return stdClass the form data.
     */
    abstract public function parse(string $code, string $body): stdClass;

    /**
     * Check the data from {@see parse()}.
     *
     * @param stdClass $subquestion the form data.
     * @return string[] error messages. Empty if there are no mistakes.
     */
    public function validate(stdClass $subquestion): array {
        return [];
    }

    /**
     * Get the answers to show on the editing form, after "Decode and verify the question text".
     *
     * @param stdClass $subquestion the form data.
     * @return string[] the answers.
     */
    public function get_preview(stdClass $subquestion): array {
        return array_map(fn($answer) => is_array($answer) ? $answer['text'] : $answer, array_values($subquestion->answer ?? []));
    }

    /**
     * Get plain text to stand for this sub-question in the summary of the question set, which is used in reports.
     *
     * @param question_automatically_gradable $subq the sub-question, after the attempt has started.
     * @return string plain text.
     */
    public function get_summary(question_automatically_gradable $subq): string {
        return '_____';
    }

    /**
     * Can students try this type of question several times, with feedback after each try?
     *
     * If not, question sets that contain it are marked when the student finishes, as with deferred feedback.
     *
     * @return bool
     */
    public function allows_multiple_tries(): bool {
        return true;
    }

    /**
     * Get the response to keep when wrong answers are cleared for another try.
     *
     * @param question_automatically_gradable $subq the sub-question.
     * @param array $response a response to it that is not right.
     * @return array the response to start the next try from.
     */
    public function clear_wrong(question_automatically_gradable $subq, array $response): array {
        return array_fill_keys(array_keys($response), '');
    }

    /**
     * Is this sub-question graded in the background after the attempt is finished, for example by AI?
     *
     * If so, grade_response() of the question must return null as the fraction. Start the background task in
     * {@see response_submitted()}. When it has saved the grade, it must call {@see later_grades::post()}.
     *
     * @param question_automatically_gradable $subq the sub-question.
     * @return bool
     */
    public function is_graded_later(question_automatically_gradable $subq): bool {
        return false;
    }

    /**
     * Get the grade that a background task has saved.
     *
     * This is only called if {@see is_graded_later()} is true.
     *
     * @param subquestion_attempt $subqa the attempt at this sub-question.
     * @return float|null from 0 to 1, or null if there is no grade, or not yet.
     */
    public function get_later_fraction(subquestion_attempt $subqa): ?float {
        return null;
    }

    /**
     * Get the feedback that a background task has saved, to keep in the comment on the question set.
     *
     * Students only see it there if the results of this part are missing, because the attempt was restored from a backup.
     * It must be safe to display, and must not contain anything that students are not allowed to see.
     *
     * @param subquestion_attempt $subqa the attempt at this sub-question.
     * @return string HTML, or an empty string if there is no feedback.
     */
    public function get_later_feedback(subquestion_attempt $subqa): string {
        return '';
    }

    /**
     * Do something when a student has submitted a quiz attempt with a response to this sub-question.
     *
     * This is not called for previews.
     *
     * @param subquestion_attempt $subqa the attempt at this sub-question.
     * @param int $userid the student.
     * @param int $contextid the context of the quiz.
     */
    public function response_submitted(subquestion_attempt $subqa, int $userid, int $contextid): void {
    }

    /**
     * Get the grade for the response to this sub-question.
     *
     * @param subquestion_attempt $subqa the attempt at this sub-question.
     * @return float|null from 0 to 1, or null if a teacher or a background task has to grade it.
     */
    final public function get_fraction(subquestion_attempt $subqa): ?float {
        $subq = $subqa->get_question();
        $response = $subqa->get_last_qt_data();
        if (!$subq->is_gradable_response($response)) {
            return 0;
        }
        return $this->is_graded_later($subq) ? $this->get_later_fraction($subqa) : $subq->grade_response($response)[0];
    }

    /**
     * Display the sub-question.
     *
     * By default, use the ordinary renderer of the question type. That works if the renderer gets its field names and
     * responses from the question attempt.
     *
     * @param question_attempt $qa the attempt at the whole question set.
     * @param question_display_options $options the display options.
     * @param int $index the key of this sub-question.
     * @param question_automatically_gradable $subq the sub-question.
     * @return string HTML.
     */
    public function render(
        question_attempt $qa,
        question_display_options $options,
        int $index,
        question_automatically_gradable $subq,
    ): string {
        global $PAGE;
        $subqa = new subquestion_attempt($qa, $index, $subq);
        $renderer = $PAGE->get_renderer('qtype_' . $this->qtype);
        $output = $renderer->formulation_and_controls($subqa, $options);

        // If the set still needs grading, show the marks of the parts that have been graded.
        if ($qa->get_state()->is_graded() || $qa->get_state() === question_state::$needsgrading) {
            $fraction = $this->get_fraction($subqa);
            // This method is only public in the renderers that have made it so.
            $haspublicmethod = (new ReflectionMethod($renderer, 'correct_response'))->isPublic();
            if ($haspublicmethod && $options->rightanswer && ($fraction ?? 0) < 1) {
                $output .= html_writer::nonempty_tag('div', $renderer->correct_response($subqa), ['class' => 'rightanswer']);
            }
            // There is no mark for this part if a teacher has to mark it, or if a background task has not finished.
            if ($fraction !== null && $options->marks >= question_display_options::MARK_AND_MAX && $subq->defaultmark > 0) {
                $output .= html_writer::div(get_string('markoutofmax', 'question', [
                    'mark' => format_float($fraction * $subq->defaultmark, $options->markdp),
                    'max' => format_float($subq->defaultmark, $options->markdp),
                ]), 'questionset-mark');
            }
        }

        // The classes make the styles of the question type apply.
        return html_writer::div($output, 'que ' . $this->qtype . ' questionset-embedded', [
            'id' => $subqa->get_outer_question_div_unique_id(),
        ]);
    }

    /**
     * Split text at every ~ that does not have a backslash before it, and remove the escaping from each part.
     *
     * @param string $body the text from {@see parse()}.
     * @return string[] the parts that are not empty.
     */
    protected function split_items(string $body): array {
        $items = array_map(fn($item) => trim($this->unescape($item)), preg_split('/(?<!\\\\)~/', $body));
        return array_values(array_filter($items, fn($item) => $item !== ''));
    }

    /**
     * Remove the escaping from some text, in the same way as Cloze.
     *
     * @param string $text the escaped text.
     * @return string the text.
     */
    protected function unescape(string $text): string {
        // Undo quoting done by the HTML editor.
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        return str_replace(['\}', '\#', '\~'], ['}', '#', '~'], $text);
    }

    /**
     * Get form data for a text field that has a format, and no files.
     *
     * @param string $text the text.
     * @return array the form data.
     */
    protected function editor_data(string $text = ''): array {
        return ['text' => $text, 'format' => FORMAT_HTML, 'itemid' => ''];
    }

    /**
     * Load the question and renderer classes of the question type, for example to use their constants.
     */
    protected function load_classes(): void {
        question_bank::load_question_definition_classes($this->qtype);
    }
}
