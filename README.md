# Question set (qtype_questionset)

A question type for Moodle 4.5 to 5.3. A question set is a stimulus (an image, a recording or a passage) with several questions about it. It is one entry in the question bank, so it stays together, can be moved as a block, and can be picked by a random question. Each sub-question takes up one question number in a quiz.

It extends the core Embedded answers (Cloze) question type, and uses the same codes for sub-questions.

Status: alpha. Try it on a test site first.

## Install

Go to Site administration > Plugins > Install plugins and upload the zip file. Or unzip it into `public/question/type/`, so that you have `public/question/type/questionset/version.php`, then visit Site administration. In Moodle 4.5 and 5.0, there is no `public` folder, so use `question/type/`.

## Number codes

Use these in the question text:

- `[[Q1]]`, `[[Q2]]`, ... show the number of each sub-question.
- `[[range]]` shows the range, such as 4–6. If you leave it out, a "Questions 4–6" heading is added.

Example:

    Questions [[range]] refer to the following notice.
    [[Q1]]. What is the notice about?
    {1:MCVS:=A sale~A meeting~A delivery~A repair}

## Other question types

As well as the standard Cloze codes, a question set can contain any question type that has an "embeddable" class. This plugin includes one for the core Ordering question type:

- `{1:ORDERING:First~Second~Third}` (or `ORD`) shows the items in a vertical list. Type them in the correct order. Moodle shuffles them.
- `{1:ORDERING_H:The~cat~sat}` (or `ORDH`) shows them in a horizontal list.

There is a part mark for each item in the correct position. Put a backslash before any `}` or `~` that is part of an item.

The SpeakUp question type (qtype_speakup) has an embeddable class of its own, so students can record a spoken response in a question set, which can be graded by AI. See its Readme.

### Make your question type embeddable

Add one class to your plugin, in `classes/questionset/embeddable.php`:

    namespace qtype_example\questionset;

    class embeddable extends \qtype_questionset\embeddable_base {
        public function get_codes(): array {
            return ['EXAMPLE', 'EX'];
        }

        public function get_example(): string {
            return '{1:EXAMPLE:First~Second}';
        }

        public function parse(string $code, string $body): \stdClass {
            // Return the same data as your question editing form.
            return (object) ['answer' => $this->split_items($body)];
        }
    }

Your plugin does not need to depend on this one, because the class is only loaded by this plugin. The other methods of `embeddable_base` have defaults that you can override: `validate()`, `get_preview()`, `get_summary()`, `allows_multiple_tries()`, `clear_wrong()`, `render()`, and the methods for grading in the background (see below). See `classes/embeddable/ordering.php` for a complete example.

- The question definition class must implement `question_automatically_gradable`.
- By default, the ordinary renderer of your question type is used. It must get field names from `$qa->get_qt_field_name()`, and responses from `$qa->get_last_qt_var()` or `$qa->get_last_qt_data()`.
- Responses can contain files. If so, `response_file_areas()` in your question type class must list them, or else they are not backed up or deleted.
- If `grade_response()` returns `null` instead of a mark, a teacher has to mark the whole set, unless your question type grades in the background.
- JavaScript can find the sub-question with `$qa->get_outer_question_div_unique_id()`.

If your question type grades responses in the background, for example with AI:

1. Override `is_graded_later()` to return `true` for these questions. Their `grade_response()` must return `null` as the fraction.
2. Override `response_submitted()` to queue a background task. It is called when a student submits a quiz, but not for previews. Save `$subqa->get_usage_id()`, `$subqa->get_slot()` and `$subqa->get_subquestion_index()` in the task, and get the response back with `\qtype_questionset\subquestion_attempt::create()`.
3. In the task, save the grade in a table of your own, with one row for each question attempt and sub-question. Then call `\qtype_questionset\later_grades::post($usageid, $slot)`.
4. Override `get_later_fraction()` to return the grade that you saved, from 0 to 1, or `null` if there is none.

5. Override `get_later_feedback()` if there is feedback. Return safe HTML, without anything that students are not allowed to see.

The set needs grading until the grades of all its parts are known. Then it gets its mark automatically. If a part cannot be graded, a teacher marks the whole set. If a teacher marks the set first, that mark is kept.

## Moodle XML

Use `<question type="questionset">` with the Cloze codes in the question text. To convert a Cloze question, export it, change `type="cloze"` to `type="questionset"`, and import the file. Exports put each sub-question in its own `<subquestion index="1">` element, and these can be imported too.

## Generate question sets with AI

This is optional. It needs two other plugins: the [AI bridge](https://github.com/gbateson/moodle-tool_aibridge) (tool_aibridge) and the [Vocabulary activity](https://github.com/gbateson/moodle-mod_vocab) (mod_vocab).

This plugin adds a prompt, "TOEIC R&L (Part 3): Conversations as question sets", and an output format to the AI bridge's library. The question bank tool of the Vocabulary activity can use them to write conversations with three questions each, and make the audio with a different voice for each speaker. If "Question set" is not in the tool's list of question types, an administrator can add it in the settings of the Vocabulary activity.

AI makes mistakes, so check the questions and listen to the audio before students use them. To change the prompt or the format, copy them in the AI bridge's library, and edit the copy.

## Backup and restore

Course backups contain question sets with all their parts, and students' answers, files and marks. The marks and feedback of parts that were graded in the background, such as by AI, are saved in the comment on the set. The comment is only shown if they are missing beside the parts, as they are after a restore, or if a teacher has changed the comment.

## Known limits

- The question information box, the quiz navigation button and the attempt summary table use JavaScript to show the range. Without it, they show only the first number.
- On the quiz editing page, Moodle counts every random slot as one question. Numbers in the attempt are correct.
- The set has one mark and one state. Reports treat it as one question.
- There is no support for the Moodle app yet.

## Tests

In Moodle 4.5 and 5.0, leave out `public/`.

    vendor/bin/phpunit --filter questionset_test public/question/type/questionset/tests/questionset_test.php

## Author

Gordon Bateson, https://github.com/gbateson

Please report problems at https://github.com/gbateson/moodle-qtype_questionset/issues

## Licence

GNU GPL v3 or later. See the LICENSE file.
