<h1>Комп’ютери та штучний інтелект</h1>
<?php if ($receipt !== null): ?>
  <section class="panel success" role="status">
    <h2>Дякуємо за відповідь!</h2>
    <p><?= e($receipt['name']) ?>, вашу анкету збережено.</p>
    <p>Дата та час заповнення за Києвом <strong><?= e($receipt['saved_at']) ?></strong></p>
    <a class="button" href="survey.php">Заповнити ще раз</a>
  </section>
<?php else: ?>
  <p class="intro">Анкета про використання комп’ютерів і ШІ в навчанні та повсякденному житті.</p>
  <form class="panel" action="survey.php" method="post">
    <?php if ($error !== ''): ?>
      <p class="notice error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <label for="name">Ім’я
        <input id="name" name="name" autocomplete="name" maxlength="100" required value="<?= e($values['name']) ?>">
      </label>
      <label for="email">Електронна пошта
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= e($values['email']) ?>">
      </label>
      <?php $number = 0; ?>
      <?php foreach ($questions as $key => [$question, $options]): ?>
        <label for="<?= e($key) ?>"<?= $options === null ? ' class="full-width"' : '' ?>><?= ++$number ?>. <?= e($question) ?>
          <?php if ($options === null): ?>
            <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="2" maxlength="500"><?= e($values[$key]) ?></textarea>
          <?php else: ?>
            <select id="<?= e($key) ?>" name="<?= e($key) ?>" required>
              <option value="">Оберіть відповідь</option>
              <?php foreach ($options as $option): ?>
                <option value="<?= e($option) ?>" <?= $values[$key] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </label>
      <?php endforeach; ?>
    </div>
    <p class="form-note">Ім’я, пошта й відповіді зберігаються для лабораторної роботи та доступні адміністратору.</p>
    <button type="submit">Надіслати анкету</button>
  </form>
<?php endif; ?>
