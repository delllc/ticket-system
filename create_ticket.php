<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Создать заявку'; // заголовок страницы (string)
// подключаем общий шаблон (проверка входа + $currentUser)
require_once __DIR__ . '/includes/layout.php';
$db = getDB(); // соединение с БД (PDO)

$error = '';   // текст ошибки валидации (string)
$success = ''; // текст успеха (string, в этой странице не используется напрямую)

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // обработка отправки формы создания заявки
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $error = 'Ошибка безопасности.';
    } else {
        $title    = trim($_POST['title'] ?? '');          // тема заявки (string)
        $desc     = trim($_POST['description'] ?? '');    // описание заявки (string)
        $priority = $_POST['priority'] ?? 'medium';       // приоритет, по умолчанию средний (string)
        $catId    = (int)($_POST['category_id'] ?? 0);    // id категории, 0 = не выбрана (int)

        // последовательная валидация полей перед сохранением
        if (strlen($title) < 5) {
            $error = 'Тема должна быть не менее 5 символов.';
        } elseif (strlen($desc) < 10) {
            $error = 'Описание должно быть не менее 10 символов.';
        } elseif (!in_array($priority, ['low','medium','high','critical'])) {
            $error = 'Некорректный приоритет.';
        } else {
            // вставляем новую заявку от имени текущего пользователя
            $stmt = $db->prepare("
                INSERT INTO tickets (title, description, priority, category_id, user_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $desc, $priority, $catId ?: null, $currentUser['id']]); // 0 → NULL для категории
            $newId = $db->lastInsertId(); // id созданной заявки (string)
            // переходим на страницу заявки с пометкой об успешном создании
            header("Location: ticket_detail.php?id=$newId&created=1");
            exit;
        }
    }
}

// список категорий для выпадающего меню формы (array)
$cats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Создать заявку</h1>
    <div class="page-subtitle">Опишите вашу проблему или вопрос</div>
  </div>
  <a href="tickets.php" class="btn btn-secondary">← Назад</a>
</div>

<?php if ($error): ?>
  <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width:720px">
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
    <div class="form-group">
      <label class="form-label">Тема <span style="color:var(--danger)">*</span></label>
      <input class="form-control" type="text" name="title"
             value="<?= sanitize($_POST['title'] ?? '') ?>"
             placeholder="Кратко опишите суть проблемы" required>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div class="form-group">
        <label class="form-label">Категория</label>
        <select class="form-control" name="category_id">
          <option value="">— Не выбрана —</option>
          <?php foreach ($cats as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($_POST['category_id'] ?? '')==$cat['id']?'selected':'' ?>>
              <?= sanitize($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Приоритет</label>
        <select class="form-control" name="priority">
          <option value="low"      <?= ($_POST['priority']??'medium')==='low'?'selected':'' ?>>🟢 Низкий</option>
          <option value="medium"   <?= ($_POST['priority']??'medium')==='medium'?'selected':'' ?>>🔵 Средний</option>
          <option value="high"     <?= ($_POST['priority']??'medium')==='high'?'selected':'' ?>>🟡 Высокий</option>
          <option value="critical" <?= ($_POST['priority']??'medium')==='critical'?'selected':'' ?>>🔴 Критический</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Описание <span style="color:var(--danger)">*</span></label>
      <textarea class="form-control" name="description" rows="6"
                placeholder="Подробно опишите проблему: что происходит, шаги воспроизведения, ожидаемый результат..." required><?= sanitize($_POST['description'] ?? '') ?></textarea>
    </div>
    <div style="display:flex;gap:10px">
      <button type="submit" class="btn btn-primary">🚀 Отправить заявку</button>
      <a href="tickets.php" class="btn btn-secondary">Отмена</a>
    </div>
  </form>
</div>

</main></div>
</body>
</html>