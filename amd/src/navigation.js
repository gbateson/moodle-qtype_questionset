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
 * Show the range of numbers for question sets in the quiz navigation block, the question information box,
 * and the table on the attempt summary page.
 *
 * @module    qtype_questionset/navigation
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/**
 * Find the text node that contains only a question number.
 *
 * Custom numbers, like '2a', have no range, so they are not matched, and are left alone.
 *
 * @param {Element} element the element to search.
 * @returns {Node|null} the text node, or null if there is none.
 */
const findNumber = (element) => {
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
        if (/^\d+$/.test(walker.currentNode.textContent.trim())) {
            return walker.currentNode;
        }
    }
    return null;
};

/**
 * Change the number of one question set to a range, everywhere it appears on the page.
 *
 * @param {number} slot the slot of the question set.
 * @param {number} length how many numbers the question set takes up.
 */
const showRange = async(slot, length) => {
    const elements = document.querySelectorAll([
        // The button in the quiz navigation block.
        `#quiznavbutton${slot}`,
        // The question information box. The id of the question is question-{usage id}-{slot}.
        `.que.questionset[id^="question-"][id$="-${slot}"] .info .qno`,
        // The first cell of the row in the attempt summary table.
        `.quizsummaryofattempt .quizsummary${slot} > :first-child`,
    ].join(', '));

    for (const element of elements) {
        const node = findNumber(element);
        if (!node) {
            continue;
        }
        const first = node.textContent.trim();
        const range = await getString('numberrange', 'qtype_questionset', {
            first: first,
            last: Number(first) + length - 1,
        });
        node.textContent = range;
        if (element.matches('.qnbutton')) {
            element.title = element.title.replace(first, range);
            element.classList.add('questionset-navbutton');
        }
    }
};

/**
 * Change the numbers of all question sets in the attempt.
 *
 * @param {Array} sets objects with the slot and length of each question set.
 * @returns {Promise}
 */
export const init = (sets) => Promise.all(sets.map(({slot, length}) => showRange(slot, length)));
