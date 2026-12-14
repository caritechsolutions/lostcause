<?php
declare(strict_types=1);

// Quiz data shared by the admin and the visitor pages.

const QUIZ_TYPES = ['single' => 'One correct answer', 'multiple' => 'Several correct answers'];
const QUIZ_MAX_OPTIONS = 6;

/**
 * Questions for an exhibit with their options. Text comes in $language,
 * falling back to $fallback where a translation is empty.
 */
function quiz_questions(int $exhibitId, string $language, string $fallback): array
{
    $questions = [];
    $rows = q(
        "SELECT qq.id, qq.type, qq.points, qq.sort_order,
                COALESCE(NULLIF(t.prompt, ''), d.prompt, '') AS prompt
           FROM quiz_questions qq
           LEFT JOIN quiz_question_translations t ON t.question_id = qq.id AND t.language = ?
           LEFT JOIN quiz_question_translations d ON d.question_id = qq.id AND d.language = ?
          WHERE qq.exhibit_id = ?
          ORDER BY qq.sort_order, qq.id",
        [$language, $fallback, $exhibitId]
    );
    foreach ($rows as $row) {
        $questions[(int) $row['id']] = [
            'id'      => (int) $row['id'],
            'type'    => $row['type'],
            'points'  => (int) $row['points'],
            'sort_order' => (int) $row['sort_order'],
            'prompt'  => $row['prompt'],
            'options' => [],
        ];
    }
    if (!$questions) {
        return [];
    }

    $in = implode(',', array_fill(0, count($questions), '?'));
    $options = q(
        "SELECT o.id, o.question_id, o.is_correct,
                COALESCE(NULLIF(t.label, ''), d.label, '') AS label
           FROM quiz_options o
           LEFT JOIN quiz_option_translations t ON t.option_id = o.id AND t.language = ?
           LEFT JOIN quiz_option_translations d ON d.option_id = o.id AND d.language = ?
          WHERE o.question_id IN ($in)
          ORDER BY o.sort_order, o.id",
        array_merge([$language, $fallback], array_keys($questions))
    );
    foreach ($options as $option) {
        $questions[(int) $option['question_id']]['options'][] = [
            'id'         => (int) $option['id'],
            'is_correct' => (bool) $option['is_correct'],
            'label'      => $option['label'],
        ];
    }
    return array_values($questions);
}

/**
 * Saves a question with its translations and options. $data:
 *   type, points, sort_order, prompts [lang => text],
 *   options [ ['correct' => bool, 'labels' => [lang => text]], ... ]
 * Existing options are replaced. Returns the question id.
 */
function quiz_save_question(int $exhibitId, ?int $questionId, array $data): int
{
    $pdo = db();
    $pdo->beginTransaction();
    if ($questionId === null) {
        q(
            'INSERT INTO quiz_questions (exhibit_id, type, points, sort_order) VALUES (?, ?, ?, ?)',
            [$exhibitId, $data['type'], $data['points'], $data['sort_order']]
        );
        $questionId = (int) $pdo->lastInsertId();
    } else {
        q(
            'UPDATE quiz_questions SET type = ?, points = ?, sort_order = ? WHERE id = ? AND exhibit_id = ?',
            [$data['type'], $data['points'], $data['sort_order'], $questionId, $exhibitId]
        );
        q('DELETE FROM quiz_question_translations WHERE question_id = ?', [$questionId]);
        q('DELETE FROM quiz_options WHERE question_id = ?', [$questionId]);
    }
    foreach ($data['prompts'] as $language => $prompt) {
        q('INSERT INTO quiz_question_translations (question_id, language, prompt) VALUES (?, ?, ?)', [$questionId, $language, $prompt]);
    }
    foreach ($data['options'] as $position => $option) {
        q('INSERT INTO quiz_options (question_id, is_correct, sort_order) VALUES (?, ?, ?)', [$questionId, $option['correct'] ? 1 : 0, $position]);
        $optionId = (int) $pdo->lastInsertId();
        foreach ($option['labels'] as $language => $label) {
            q('INSERT INTO quiz_option_translations (option_id, language, label) VALUES (?, ?, ?)', [$optionId, $language, $label]);
        }
    }
    $pdo->commit();
    return $questionId;
}
