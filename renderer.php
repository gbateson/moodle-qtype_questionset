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
 * Renderer for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_questionset\embeddable_manager;
use qtype_questionset\later_grades;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/renderer.php');

/**
 * Generates the output for question sets.
 */
class qtype_questionset_renderer extends qtype_multianswer_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_questionset_question $question */
        $question = $qa->get_question();
        $number = $this->get_question_number($options);

        // Only change the author's text, never the finished HTML, because that also contains the student's responses.
        $originalfragments = $question->textfragments;
        $hasrangecode = str_contains(implode('', $originalfragments), '[[range]]');
        try {
            $question->textfragments = array_map(
                fn($fragment) => $question->replace_number_codes($fragment ?? '', $number),
                $originalfragments,
            );
            $output = parent::formulation_and_controls($qa, $options);
        } finally {
            $question->textfragments = $originalfragments;
        }

        if (!$hasrangecode && count($question->places ?? []) > 1) {
            $heading = get_string('questionsx', 'qtype_questionset', s($question->get_number_range($number)));
            $output = html_writer::div($heading, 'questionset-range') . $output;
        }
        return $output;
    }

    #[\Override]
    public function subquestion(
        question_attempt $qa,
        question_display_options $options,
        $index,
        question_automatically_gradable $subq,
    ) {
        $number = $this->get_question_number($options);
        if ($number !== null) {
            // Make screen readers announce the number of this sub-question, not the number of the whole set.
            $position = array_search($index, $qa->get_question()->places);
            $options = clone($options);
            $options->questionidentifier = get_string(
                'questionx',
                'question',
                s($qa->get_question()->get_subquestion_number((int) $position, $number)),
            );
        }
        $embeddable = embeddable_manager::get($subq->qtype->name());
        if ($embeddable) {
            return $embeddable->render($qa, $options, (int) $index, $subq);
        }
        return parent::subquestion($qa, $options, $index, $subq);
    }

    /**
     * Display the results in the comment, but only if they are not already shown beside each part.
     *
     * Core calls this just before it displays the comment, with the same display options, which it has cloned for this
     * question. So hiding the comment here only affects this question.
     *
     * @param question_attempt $qa the attempt at the question set.
     * @param question_display_options $options the display options.
     * @return string HTML.
     */
    #[\Override]
    public function manual_comment(question_attempt $qa, question_display_options $options) {
        $output = parent::manual_comment($qa, $options);
        $results = later_grades::get_results_from_comment($qa);
        if ($results === null || $options->manualcomment != question_display_options::VISIBLE) {
            return $output;
        }
        $options->manualcomment = question_display_options::HIDDEN;
        if (!later_grades::has_all_results($qa)) {
            if ($options->marks < question_display_options::MARK_AND_MAX) {
                $results = preg_replace('~<div class="questionset-mark">[^<]*</div>~', '', $results);
            }
            $output .= html_writer::div($results, later_grades::COMMENT_CLASS);
        }
        if ($options->manualcommentlink) {
            // Core shows this link after the comment, so it is hidden too.
            $url = new moodle_url($options->manualcommentlink, ['slot' => $qa->get_slot()]);
            $popup = new popup_action('click', $url, 'commentquestion', ['width' => 600, 'height' => 800]);
            $link = $this->output->action_link($url, get_string('commentormark', 'question'), $popup);
            $output .= html_writer::div($link, 'commentlink');
        }
        return $output;
    }

    /**
     * Work out the number of the question that is being displayed.
     *
     * Question types are not told the number, only an identifier like 'Question 4', so get it out of that.
     *
     * @param question_display_options $options the display options.
     * @return string|null the number, or null if it is not known.
     */
    protected function get_question_number(question_display_options $options): ?string {
        if (!$options->has_question_identifier()) {
            return null;
        }
        $pattern = preg_quote(get_string('questionx', 'question', '@@NUMBER@@'), '/');
        $pattern = str_replace(preg_quote('@@NUMBER@@', '/'), '(.+)', $pattern);
        if (!preg_match('/^' . $pattern . '$/su', $options->questionidentifier, $matches)) {
            return null;
        }
        return trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5));
    }
}
