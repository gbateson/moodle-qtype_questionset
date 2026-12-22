# Question set (qtype_questionset)

A question type for Moodle 5.3. A question set is a stimulus (an image, a recording or a passage) with several questions about it. It is one entry in the question bank, so it stays together, can be moved as a block, and can be picked by a random question. Each sub-question takes up one question number in a quiz.

It extends the core Embedded answers (Cloze) question type, and uses the same codes for sub-questions.

Status: alpha. Try it on a test site first.

## Install

Go to Site administration > Plugins > Install plugins and upload the zip file. Or unzip it into `public/question/type/`, so that you have `public/question/type/questionset/version.php`, then visit Site administration.

## Number codes

Use these in the question text:

- `[[Q1]]`, `[[Q2]]`, ... show the number of each sub-question.
- `[[range]]` shows the range, such as 4–6. If you leave it out, a "Questions 4–6" heading is added.

Example:

    Questions [[range]] refer to the following notice.
    [[Q1]]. What is the notice about?
    {1:MCVS:=A sale~A meeting~A delivery~A repair}

## Moodle XML

Use `<question type="questionset">` with the Cloze codes in the question text. To convert a Cloze question, export it, change `type="cloze"` to `type="questionset"`, and import the file. Exports put each sub-question in its own `<subquestion index="1">` element, and these can be imported too.

## Known limits

- The question information box, the quiz navigation button and the attempt summary table use JavaScript to show the range. Without it, they show only the first number.
- On the quiz editing page, Moodle counts every random slot as one question. Numbers in the attempt are correct.
- The set has one mark and one state. Reports treat it as one question.
- There is no support for the Moodle app yet.

## Tests

    vendor/bin/phpunit --filter questionset_test public/question/type/questionset/tests/questionset_test.php

## Author

Gordon Bateson, https://github.com/gbateson

Please report problems at https://github.com/gbateson/moodle-qtype_questionset/issues

## Licence

GNU GPL v3 or later. See the LICENSE file.
