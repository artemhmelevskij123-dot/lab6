<?php

declare(strict_types=1);

const DATA_DIR = __DIR__ . '/../survey';
const ADMIN_CONFIG = __DIR__ . '/admin.local.php';

date_default_timezone_set('Europe/Kyiv');

function startWebSession(): void
{
    ini_set('session.use_strict_mode', '1');
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
    header('Cache-Control: no-store');
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postField(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function requireCsrfToken(): void
{
    if (!hash_equals(csrfToken(), postField('csrf_token'))) {
        http_response_code(403);
        exit('Сесію форми завершено. Оновіть сторінку й спробуйте ще раз.');
    }
}

function redirectTo(string $page): never
{
    header('Location: ' . $page, true, 303);
    exit;
}

function database(): PDO
{
    if (!is_dir(DATA_DIR) || !is_writable(DATA_DIR)) {
        throw new RuntimeException('Папка survey має існувати й бути доступною для запису.');
    }

    $db = new PDO('sqlite:' . DATA_DIR . '/responses.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec(
        'CREATE TABLE IF NOT EXISTS responses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            submitted_at TEXT NOT NULL,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            answers_json TEXT NOT NULL,
            file_name TEXT NOT NULL UNIQUE
        )'
    );
    return $db;
}

function jsonText(array $data): string
{
    return json_encode(
        $data,
        JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
}

function recordStorageError(Throwable $error): void
{
    error_log('Лабораторна №6, помилка збереження: ' . $error->getMessage());
}
