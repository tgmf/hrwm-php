<?php
/* подключаем файл конфигурации */ 
$config = require(__DIR__ . '/config.php');
/* подгружаем классы */
require_once 'classes/requireClasses.php';
/* открываем сессию */
$objSession->startSession();
/* проверям пользователя в сессии */
$objSession->checkUserInSession($_SESSION['login']);

/* --- 1. Получаем ВСЕ разделы для построения дерева --- */
$allSectionsSql = "SELECT id, parent_id, title FROM help_content WHERE type = 'section' ORDER BY parent_id, sort_order, title";
$allSectionsFlat = $objData->Query($allSectionsSql, [], 1, 1);

/* --- 2. Строим дерево из плоского массива (только для разделов) --- */
$sectionsTree = [];
if (!empty($allSectionsFlat)) {
    $itemsById = [];
    foreach ($allSectionsFlat as $item) {
        $itemsById[$item['id']] = $item;
    }
    foreach ($itemsById as $id => &$item) { /* & - важна */
        if ($item['parent_id'] && isset($itemsById[$item['parent_id']])) {
            $itemsById[$item['parent_id']]['children'][] = &$item;
        } else {
            $sectionsTree[] = &$item;
        }
    }
}

/* --- 3. Рекурсивная функция для генерации <option> с отступами --- */
function buildSectionOptions($sections, $level = 0) {
    $html = '';
    $indent = str_repeat('    ', $level); /* 4 пробела на уровень */

    foreach ($sections as $section) {
        $html .= '<option value="' . $section['id'] . '">';
        $html .= $indent . htmlspecialchars($section['title']);
        $html .= '</option>';

        if (!empty($section['children'])) {
            $html .= buildSectionOptions($section['children'], $level + 1);
        }
    }
    return $html;
}

/* --- 4. Получаем все материалы для таблицы (этот запрос остается без изменений) --- */
$articlesSql = "
    SELECT a.*, p.title as parent_title 
    FROM help_content a
    LEFT JOIN help_content p ON a.parent_id = p.id
    ORDER BY a.parent_id, a.sort_order, a.title";
$allItems = $objData->Query($articlesSql, [], 1, 1);
?>


<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админка Справочника</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<script src="https://cdn.tiny.cloud/1/o5n7hncrkzwx4pzhm4towlar5cngkhmze86c4fyd2zhjfs5u/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Управление справочником</h1>
        <a href="help.php" target="_blank" class="btn btn-outline-secondary">Посмотреть справочник</a>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h3>Добавить новый материал</h3>
        </div>
        <div class="card-body">
            <form action="admin_proc.php?action=create" method="post">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="title" class="form-label">Заголовок *</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="col-md-6 mb-3">
					<label for="parent_id" class="form-label">Родительский раздел</label>
					<select class="form-select" id="parent_id" name="parent_id">
					<option value="0">-- Корневой раздел --</option>
					<?php
					/* Используем нашу новую функцию для вывода дерева */
					echo buildSectionOptions($sectionsTree);
					?>
					</select>
					</div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="type" class="form-label">Тип *</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="section">Раздел</option>
                            <option value="article" selected>Статья</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="sort_order" class="form-label">Порядок сортировки</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order" value="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="content" class="form-label">Содержимое (для статей)</label>
                    <textarea class="form-control" id="content" name="content" rows="8"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Создать</button>
            </form>
        </div>
    </div>

    <h3>Все материалы</h3>
    <table class="table table-bordered table-striped table-hover">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Заголовок</th>
                <th>Тип</th>
                <th>Родитель</th>
                <th>Сорт.</th>
                <th style="width: 150px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($allItems)): ?>
                <?php foreach ($allItems as $item): ?>
                    <tr>
                        <td><?php echo $item['id']; ?></td>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><span class="badge bg-<?php echo $item['type'] === 'section' ? 'info' : 'secondary'; ?>"><?php echo $item['type']; ?></span></td>
                        <td><?php echo $item['parent_title'] ? htmlspecialchars($item['parent_title']) : '<em>(Корень)</em>'; ?></td>
                        <td><?php echo $item['sort_order']; ?></td>
                        <td>
                            <a href="edit_article.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-warning">Изм.</a>
                            <a href="admin_proc.php?action=delete&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Вы уверены, что хотите удалить \'<?php echo htmlspecialchars(addslashes($item['title'])); ?>\'? Все дочерние элементы также будут удалены!');">Уд.</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center">Материалов пока нет.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>