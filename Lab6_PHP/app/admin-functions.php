<?php

declare(strict_types=1);

function adminCredentials(): ?array
{
    return is_file(ADMIN_CONFIG) ? require ADMIN_CONFIG : null;
}

function adminIsLoggedIn(): bool
{
    return isset($_SESSION['admin_user']);
}

function signIn(array $credentials, string $username, string $password): bool
{
    $validPassword = password_verify($password, $credentials['password_hash']);
    if (!hash_equals($credentials['username'], $username) || !$validPassword) {
        return false;
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['admin_user'] = $credentials['username'];
    return true;
}

function signOut(): void
{
    unset($_SESSION['admin_user'], $_SESSION['csrf_token']);
    session_regenerate_id(true);
}

function listResponses(): array
{
    $rows = database()->query(
        'SELECT id, submitted_at, name, email, answers_json FROM responses ORDER BY id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $row['answers'] = json_decode($row['answers_json'], true, 512, JSON_THROW_ON_ERROR);
        unset($row['answers_json']);
    }
    return $rows;
}

function deleteResponse(int $id): bool
{
    $db = database();
    $db->beginTransaction();
    $stagedPath = null;
    try {
        $lookup = $db->prepare('SELECT file_name FROM responses WHERE id = ?');
        $lookup->execute([$id]);
        $fileName = $lookup->fetchColumn();
        $lookup->closeCursor();
        if ($fileName === false) {
            $db->rollBack();
            return false;
        }

        $delete = $db->prepare('DELETE FROM responses WHERE id = ?');
        $delete->execute([$id]);
        $path = DATA_DIR . '/' . $fileName;
        if (is_file($path)) {
            $backupPath = $path . '.deleting';
            if (!rename($path, $backupPath)) {
                throw new RuntimeException('Не вдалося підготувати видалення файлу анкети.');
            }
            $stagedPath = $backupPath;
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($stagedPath !== null && !rename($stagedPath, $path)) {
            error_log('Не вдалося відновити файл після невдалого видалення.');
        }
        throw $error;
    }

    if ($stagedPath !== null && !unlink($stagedPath)) {
        error_log('Не вдалося видалити тимчасову копію анкети.');
    }
    return true;
}

function exportResponses(): never
{
    $content = jsonText(listResponses());
    $fileName = 'survey-export_' . date('Y-m-d_H-i-s') . '.json';
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    echo $content . "\n";
    exit;
}

function displayTime(string $submittedAt): string
{
    return (new DateTimeImmutable($submittedAt))
        ->setTimezone(new DateTimeZone('Europe/Kyiv'))
        ->format('d.m.Y H:i:s');
}
