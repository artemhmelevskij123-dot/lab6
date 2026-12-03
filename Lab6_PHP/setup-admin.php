<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$username = $argv[1] ?? 'admin';
if (!preg_match('/\A[a-zA-Z0-9_-]{3,40}\z/', $username)) {
    fwrite(STDERR, "Логін має містити 3–40 латинських літер, цифр, дефісів або підкреслень.\n");
    exit(1);
}
if (is_file(ADMIN_CONFIG)) {
    fwrite(STDERR, "Адміністратор уже налаштований у app/admin.local.php.\n");
    exit(1);
}

$password = bin2hex(random_bytes(12));
$config = [
    'username' => $username,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
];
$configText = "<?php\nreturn " . var_export($config, true) . ";\n";
$oldMask = umask(0077);
$handle = @fopen(ADMIN_CONFIG, 'xb');
umask($oldMask);
if ($handle === false) {
    fwrite(STDERR, "Не вдалося створити app/admin.local.php. Перевірте права запису.\n");
    exit(1);
}
$written = fwrite($handle, $configText);
fclose($handle);
if ($written !== strlen($configText)) {
    unlink(ADMIN_CONFIG);
    fwrite(STDERR, "Не вдалося повністю записати налаштування адміністратора.\n");
    exit(1);
}

echo "Логін: $username\nПароль: $password\nЗбережіть пароль. Він показується один раз.\n";
