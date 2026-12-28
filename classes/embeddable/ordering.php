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

namespace qtype_questionset\embeddable;

use qtype_ordering_question;
use qtype_questionset\embeddable_base;
use question_automatically_gradable;
use stdClass;

/**
 * Lets the core Ordering question type be embedded in a question set.
 *
 * The items are in the correct order, for example {1:ORDERING:First~Second~Third}. They are displayed in a vertical
 * list, or in a horizontal one with ORDERING_H. There is a part mark for each item in the correct position.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ordering extends embeddable_base {
    #[\Override]
    public function get_codes(): array {
        return ['ORDERING', 'ORD', 'ORDERING_H', 'ORDH'];
    }

    #[\Override]
    public function get_example(): string {
        return '{1:ORDERING:First~Second~Third}';
    }

    #[\Override]
    public function parse(string $code, string $body): stdClass {
        $this->load_classes();
        $horizontal = in_array($code, ['ORDERING_H', 'ORDH']);
        return (object) [
            'answer' => array_map(fn($item) => $this->editor_data($item), $this->split_items($body)),
            'layouttype' => $horizontal
                ? qtype_ordering_question::LAYOUT_HORIZONTAL
                : qtype_ordering_question::LAYOUT_VERTICAL,
            'selecttype' => qtype_ordering_question::SELECT_ALL,
            'selectcount' => 0,
            'gradingtype' => qtype_ordering_question::GRADING_ABSOLUTE_POSITION,
            'showgrading' => 0,
            'numberingstyle' => qtype_ordering_question::NUMBERING_STYLE_DEFAULT,
            'correctfeedback' => $this->editor_data(),
            'partiallycorrectfeedback' => $this->editor_data(),
            'incorrectfeedback' => $this->editor_data(),
        ];
    }

    #[\Override]
    public function validate(stdClass $subquestion): array {
        $items = $this->get_preview($subquestion);
        $errors = [];
        if (count($items) < qtype_ordering_question::MIN_SUBSET_ITEMS) {
            $errors[] = get_string('notenoughanswers', 'qtype_questionset', qtype_ordering_question::MIN_SUBSET_ITEMS);
        }
        // Items are identified by their text, so two items with the same text cannot be marked.
        if (count($items) !== count(array_unique($items))) {
            $errors[] = get_string('duplicateitems', 'qtype_questionset');
        }
        return $errors;
    }

    #[\Override]
    public function get_summary(question_automatically_gradable $subq): string {
        $items = array_map(
            fn($id) => $subq->html_to_text($subq->answers[$id]->answer, $subq->answers[$id]->answerformat),
            $subq->currentresponse ?? [],
        );
        return '{' . implode('; ', $items) . '}';
    }

    #[\Override]
    public function clear_wrong(question_automatically_gradable $subq, array $response): array {
        // The items are always in some order, so there is nothing to clear.
        return $response;
    }
}
