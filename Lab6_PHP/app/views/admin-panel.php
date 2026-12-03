<h1>Адміністрування анкети</h1>
<?php if ($error !== ''): ?>
  <p class="notice error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<?php if ($notice !== ''): ?>
  <p class="notice" role="status"><?= e($notice) ?></p>
<?php endif; ?>

<?php if (!adminIsLoggedIn()): ?>
  <?php if ($credentials === null): ?>
    <p class="panel">Щоб створити адміністратора, виконайте <code>php setup-admin.php</code> з папки проєкту.</p>
  <?php else: ?>
    <form class="panel login" action="admin.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="login">
      <label for="username">Логін
        <input id="username" name="username" autocomplete="username" maxlength="40" required>
      </label>
      <label for="password">Пароль
        <input id="password" name="password" type="password" autocomplete="current-password" required>
      </label>
      <button type="submit">Увійти</button>
    </form>
  <?php endif; ?>
<?php else: ?>
  <section class="panel toolbar" aria-label="Керування відповідями">
    <p>Відповідей <strong><?= count($rows) ?></strong></p>
    <form action="admin.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <button name="action" value="export">Експортувати JSON</button>
      <button class="secondary" name="action" value="logout">Вийти</button>
    </form>
  </section>
  <?php if ($rows === [] && $error === ''): ?>
    <p class="intro">Поки немає відповідей.</p>
  <?php endif; ?>
  <?php foreach ($rows as $row): ?>
    <article class="panel response">
      <header>
        <div>
          <h2><?= e($row['name']) ?></h2>
          <p><?= e($row['email']) ?></p>
        </div>
        <time datetime="<?= e($row['submitted_at']) ?>"><?= e(displayTime($row['submitted_at'])) ?></time>
      </header>
      <dl>
        <?php foreach ($row['answers'] as $label => $answer): ?>
          <dt><?= e($label) ?></dt>
          <dd><?= $answer === '' ? '—' : e($answer) ?></dd>
        <?php endforeach; ?>
      </dl>
      <form action="admin.php" method="post" onsubmit="return confirm('Видалити цю відповідь?')">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <button class="danger" name="action" value="delete">Видалити відповідь</button>
      </form>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
