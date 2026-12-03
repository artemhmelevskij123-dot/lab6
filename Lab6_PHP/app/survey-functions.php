<?php

declare(strict_types=1);

function surveyQuestions(): array
{
    return [
        'device' => [
            'Яким пристроєм ви користуєтеся найчастіше?',
            ['Ноутбук', 'Стаціонарний комп’ютер', 'Смартфон', 'Планшет'],
        ],
        'frequency' => [
            'Як часто ви користуєтеся штучним інтелектом?',
            ['Щодня', 'Кілька разів на тиждень', 'Рідко', 'Ніколи'],
        ],
        'purpose' => [
            'Для чого ви найчастіше використовуєте комп’ютер?',
            ['Навчання', 'Робота', 'Ігри', 'Спілкування та розваги'],
        ],
        'opinion' => [
            'Чи вважаєте ви штучний інтелект корисним для навчання?',
            ['Так', 'Частково', 'Ні', 'Важко відповісти'],
        ],
        'comment' => ['Як би ви хотіли використовувати ШІ для навчання? (необов’язково)', null],
    ];
}

function validateSurvey(array $questions, array $values): array
{
    $name = $values['name'];
    $email = $values['email'];
    if ($name === '' || strlen($name) > 400 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
        throw new InvalidArgumentException('Введіть коректне ім’я.');
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Введіть коректну електронну пошту.');
    }

    $answers = [];
    foreach ($questions as $key => [$question, $options]) {
        $answer = $values[$key];
        if ($options === null) {
            if (preg_match('/\A.{0,500}\z/su', $answer) !== 1) {
                throw new InvalidArgumentException('Коментар може містити до 500 символів.');
            }
        } elseif (!in_array($answer, $options, true)) {
            throw new InvalidArgumentException('Оберіть відповідь на кожне запитання.');
        }
        $answers[$question] = $answer;
    }
    return $answers;
}

function writeResponseFile(string $path, string $content): void
{
    $temporary = tempnam(DATA_DIR, '.response-');
    if ($temporary === false) {
        throw new RuntimeException('Не вдалося створити тимчасовий файл анкети.');
    }
    try {
        if (file_put_contents($temporary, $content) !== strlen($content)) {
            throw new RuntimeException('Не вдалося записати повну відповідь.');
        }
        if (!rename($temporary, $path)) {
            throw new RuntimeException('Не вдалося створити файл анкети.');
        }
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
}

function saveResponse(string $name, string $email, array $answers): string
{
    $now = new DateTimeImmutable();
    $submittedAt = $now->format('Y-m-d\TH:i:s.uP');
    $fileName = $now->format('Y-m-d_H-i-s_u') . '_' . bin2hex(random_bytes(6)) . '.json';
    $path = DATA_DIR . '/' . $fileName;
    $content = jsonText([
        'submitted_at' => $submittedAt,
        'name' => $name,
        'email' => $email,
        'answers' => $answers,
    ]) . "\n";

    $db = database();
    $fileCreated = false;
    $db->beginTransaction();
    try {
        $insert = $db->prepare(
            'INSERT INTO responses (submitted_at, name, email, answers_json, file_name)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$submittedAt, $name, $email, jsonText($answers), $fileName]);
        // Підтверджуємо запис у SQLite після того, як готовий файл анкети.
        writeResponseFile($path, $content);
        $fileCreated = true;
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($fileCreated && !unlink($path)) {
            error_log('Не вдалося прибрати файл після невдалого запису.');
        }
        throw $error;
    }

    return $now->format('d.m.Y H:i:s');
}
