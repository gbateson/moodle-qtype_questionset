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

## Moodle XML

Use `<question type="questionset">` with the Cloze codes in the question text. To convert a Cloze question, export it, change `type="cloze"` to `type="questionset"`, and import the file. Exports put each sub-question in its own `<subquestion index="1">` element, and these can be imported too.

## Generate question sets with AI

This is optional. It needs two other plugins: the [AI bridge](https://github.com/gbateson/moodle-tool_aibridge) (tool_aibridge) and the [Vocabulary activity](https://github.com/gbateson/moodle-mod_vocab) (mod_vocab).

This plugin adds a prompt, "TOEIC R&L (Part 3): Conversations as question sets", and an output format to the AI bridge's library. The question bank tool of the Vocabulary activity can use them to write conversations with three questions each, and make the audio with a different voice for each speaker. If "Question set" is not in the tool's list of question types, an administrator can add it in the settings of the Vocabulary activity.

AI makes mistakes, so check the questions and listen to the audio before students use them. To change the prompt or the format, copy them in the AI bridge's library, and edit the copy.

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
