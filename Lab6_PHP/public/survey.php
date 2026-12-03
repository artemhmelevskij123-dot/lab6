<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/survey-functions.php';

startWebSession();
$questions = surveyQuestions();
$values = array_fill_keys(['name', 'email', ...array_keys($questions)], '');
$error = '';
$receipt = $_SESSION['receipt'] ?? null;
unset($_SESSION['receipt']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    foreach (array_keys($values) as $field) {
        $values[$field] = postField($field);
    }

    try {
        $answers = validateSurvey($questions, $values);
        $savedAt = saveResponse($values['name'], $values['email'], $answers);
        $_SESSION['receipt'] = ['name' => $values['name'], 'saved_at' => $savedAt];
        redirectTo('survey.php');
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        recordStorageError($exception);
        http_response_code(500);
        $error = 'Зараз не вдалося зберегти відповідь. Спробуйте ще раз.';
    }
}

$pageTitle = 'Комп’ютери та штучний інтелект';
require __DIR__ . '/../app/views/header.php';
require __DIR__ . '/../app/views/survey-form.php';
require __DIR__ . '/../app/views/footer.php';
