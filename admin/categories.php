<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Категории'; // заголовок страницы (string)
// подключаем шаблон админ-панели (проверка прав админа + $currentUser)
require_once __DIR__ . '/includes/admin_layout.php';
// раздел доступен только супер-администратору
if (!isSuperAdmin()) { header('Location: index.php?error=access'); exit; }
$db = getDB(); // соединение с БД (PDO)

$success = $error = ''; // сообщения об успехе/ошибке (string)

// --- Добавление новой категории ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cat'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $error = 'Ошибка безопасности.';
    } else {
        $name  = trim($_POST['name'] ?? '');         // название категории (string)
        $desc  = trim($_POST['description'] ?? '');  // описание (string)
        $color = $_POST['color'] ?? '#6366f1';       // цвет бейджа в HEX, по умолчанию фиолетовый (string)
        if (strlen($name) < 2) { // название минимум 2 символа
            $error = 'Название слишком короткое.';
        } else {
            $db->prepare("INSERT INTO categories (name, description, color) VALUES (?,?,?)")
               ->execute([$name, $desc, $color]); // создаём категорию
            $success = "Категория «$name» добавлена.";
        }
    }
}

// --- Удаление категории (по ссылке с GET-параметром) ---
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete']; // id удаляемой категории (int)
    if (verifyCsrf($_GET['csrf'] ?? '')) { // CSRF-токен передаётся в самой ссылке
        $db->prepare("DELETE FROM categories WHERE id=?")->execute([$delId]); // удаляем категорию
        $success = 'Категория удалена.';
    }
}

// список категорий с числом привязанных заявок (array)
$cats = $db->query("
    SELECT c.*, COUNT(t.id) as ticket_count
    FROM categories c LEFT JOIN tickets t ON t.category_id = c.id
    GROUP BY c.id ORDER BY c.name
")->fetchAll();
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Категории заявок</h1>
    <div class="page-subtitle">Управление категориями</div>
  </div>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
  <!-- Форма добавления -->
  <div class="card">
    <div class="card-header"><h2 class="card-title">➕ Добавить категорию</h2></div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
      <div class="form-group">
        <label class="form-label">Название <span style="color:var(--danger)">*</span></label>
        <input class="form-control" type="text" name="name" placeholder="Название категории" required>
      </div>
      <div class="form-group">
        <label class="form-label">Описание</label>
        <textarea class="form-control" name="description" rows="2" placeholder="Краткое описание..."></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Цвет</label>
        <div style="display:flex;gap:8px;align-items:center">
          <input type="color" name="color" value="#6366f1"
                 style="width:40px;height:36px;border:none;background:none;cursor:pointer">
          <span style="font-size:13px;color:var(--text-muted)">Выберите цвет бейджа</span>
        </div>
      </div>
      <button type="submit" name="add_cat" class="btn btn-primary">Добавить</button>
    </form>
  </div>

  <!-- Список категорий -->
  <div class="card">
    <div class="card-header"><h2 class="card-title">Текущие категории</h2></div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php foreach ($cats as $cat): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;
                    padding:10px 12px;background:var(--bg-input);border-radius:var(--radius-sm)">
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:10px;height:10px;border-radius:50%;background:<?= sanitize($cat['color']) ?>"></div>
            <div>
              <div style="font-weight:500;font-size:14px"><?= sanitize($cat['name']) ?></div>
              <?php if ($cat['description']): ?>
                <div style="font-size:12px;color:var(--text-muted)"><?= sanitize($cat['description']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:8px">
            <span style="font-size:12px;color:var(--text-muted)"><?= $cat['ticket_count'] ?> заявок</span>
            <?php if ($cat['ticket_count'] == 0): ?>
              <a href="?delete=<?= $cat['id'] ?>&csrf=<?= csrf() ?>"
                 onclick="return confirm('Удалить категорию?')"
                 class="btn btn-danger btn-sm">🗑️</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

</main></div>
</body>
</html>