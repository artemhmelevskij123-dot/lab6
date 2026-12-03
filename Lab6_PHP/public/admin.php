<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin-functions.php';

startWebSession();
$credentials = adminCredentials();
$error = '';
$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$rows = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        requireCsrfToken();
        $action = postField('action');

        if ($action === 'login') {
            $password = $_POST['password'] ?? '';
            if ($credentials !== null && is_string($password) && strlen($password) <= 256
                && signIn($credentials, postField('username'), $password)) {
                redirectTo('admin.php');
            }
            $error = 'Перевірте логін і пароль.';
        } elseif (!adminIsLoggedIn()) {
            http_response_code(403);
            $error = 'Спочатку увійдіть як адміністратор.';
        } elseif ($action === 'logout') {
            signOut();
            redirectTo('admin.php');
        } elseif ($action === 'export') {
            exportResponses();
        } elseif ($action === 'delete') {
            $id = filter_var(postField('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $_SESSION['admin_notice'] = $id !== false && deleteResponse($id)
                ? 'Відповідь видалено з бази та з папки survey.'
                : 'Цю відповідь уже видалено або її не знайдено.';
            redirectTo('admin.php');
        }
    }

    if (adminIsLoggedIn()) {
        $rows = listResponses();
    }
} catch (Throwable $exception) {
    recordStorageError($exception);
    http_response_code(500);
    $error = 'Не вдалося виконати операцію з відповідями. Спробуйте ще раз.';
}

$pageTitle = 'Адміністрування анкети';
require __DIR__ . '/../app/views/header.php';
require __DIR__ . '/../app/views/admin-panel.php';
require __DIR__ . '/../app/views/footer.php';
