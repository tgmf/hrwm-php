<?php
/* подключаем файл конфигурации */ 
$config = require(__DIR__ . '/config.php');
/* подгружаем классы */
require_once 'classes/requireClasses.php';
/* открываем сессию */
$objSession->startSession();
/* проверям пользователя в сессии */
$objSession->checkUserInSession($_SESSION['login']);

/* Проверяем, что ID передан и он корректен */
$id = 0;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}
if ($id <= 0) {
    die("Ошибка: Некорректный ID.");
}

/* Получаем данные редактируемого элемента */
$sql = "SELECT * FROM help_content WHERE id = :id";
$item = $objData->Query($sql, [':id' => $id], 0, 1); 

if (!$item) {
    die("Ошибка: Материал с ID {$id} не найден.");
}

/* --- 1. Получаем ВСЕ разделы для построения дерева --- */
$allSectionsSql = "SELECT id, parent_id, title FROM help_content WHERE type = 'section' AND id != :current_id ORDER BY parent_id, sort_order, title";
$allSectionsFlat = $objData->Query($allSectionsSql, [':current_id' => $id], 1, 1);

/* --- 2. Строим дерево из плоского массива --- */
$sectionsTree = [];
if (!empty($allSectionsFlat)) {
    $itemsById = [];
    foreach ($allSectionsFlat as $s) {
        $itemsById[$s['id']] = $s;
    }
    foreach ($itemsById as $s_id => &$s_item) { 
        if ($s_item['parent_id'] && isset($itemsById[$s_item['parent_id']])) {
            $itemsById[$s_item['parent_id']]['children'][] = &$s_item;
        } else {
            $sectionsTree[] = &$s_item;
        }
    }
}

/* --- 3. Рекурсивная функция для генерации <option> --- */
function buildSectionOptions($sections, $level = 0, $selectedParentId = 0) {
    $html = '';
    $indent = str_repeat('    ', $level); 

    foreach ($sections as $section) {
        $isSelected = ($section['id'] == $selectedParentId) ? 'selected' : '';
        $html .= '<option value="' . $section['id'] . '" ' . $isSelected . '>';
        $html .= $indent . htmlspecialchars($section['title']);
        $html .= '</option>';

        if (!empty($section['children'])) {
            $html .= buildSectionOptions($section['children'], $level + 1, $selectedParentId);
        }
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование материала</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<script src="https://cdn.tiny.cloud/1/o5n7hncrkzwx4pzhm4towlar5cngkhmze86c4fyd2zhjfs5u/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body>
<div class="container mt-4">
    <h1>Редактирование: "<?php echo htmlspecialchars($item['title']); ?>"</h1>
    <a href="admin.php" class="btn btn-secondary mb-3">Назад к списку</a>

    <div class="card">
        <div class="card-body">
            <form action="admin_proc.php?action=update&id=<?php echo $id; ?>" method="post">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="title" class="form-label">Заголовок *</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($item['title']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="parent_id" class="form-label">Родительский раздел</label>
                        <select class="form-select" id="parent_id" name="parent_id">
                            <option value="0">-- Корневой раздел --</option>
                            <?php 
                            /* Используем нашу новую функцию, передавая ID текущего родителя для выбора */
                            echo buildSectionOptions($sectionsTree, 0, $item['parent_id']); 
                            ?>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="type" class="form-label">Тип *</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="section" <?php if ($item['type'] == 'section') echo 'selected'; ?>>Раздел</option>
                            <option value="article" <?php if ($item['type'] == 'article') echo 'selected'; ?>>Статья</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="sort_order" class="form-label">Порядок сортировки</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?php echo $item['sort_order']; ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="content" class="form-label">Содержимое</label>
                    <textarea class="form-control" id="content" name="content" rows="30"><?php echo $item['content']; ?></textarea>
                </div>
                <button type="submit" class="btn btn-success">Сохранить изменения</button>
            </form>
        </div>
    </div>
</div>

<script>
  tinymce.init({
    selector: 'textarea#content', // ✨ Указываем, что нужно превратить textarea с id="content"
    language: 'ru', // Включаем русский язык
    
    plugins: 'preview importcss searchreplace autolink autosave save directionality code visualblocks visualchars fullscreen image link media template codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount help charmap quickbars emoticons',
    
    menubar: 'file edit view insert format tools table help',
    
    toolbar: 'undo redo | bold italic underline strikethrough | fontfamily fontsize blocks | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist | forecolor backcolor removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media template link anchor codesample | ltr rtl',
    
    autosave_ask_before_unload: true,
    autosave_interval: '30s',
    autosave_prefix: '{path}{query}-{id}-',
    autosave_restore_when_empty: false,
    autosave_retention: '2m',

    image_advtab: true,
    
    /* ✨ ВАЖНАЯ ЧАСТЬ: Настройка загрузки изображений ✨ */
    // Мы будем использовать простой загрузчик, который конвертирует картинки в Base64
    // Это самый простой способ, не требующий написания бэкенда для загрузки файлов.
    image_title: true,
    automatic_uploads: true,
    file_picker_types: 'image',
    file_picker_callback: (cb, value, meta) => {
      const input = document.createElement('input');
      input.setAttribute('type', 'file');
      input.setAttribute('accept', 'image/*');

      input.addEventListener('change', (e) => {
        const file = e.target.files[0];
        const reader = new FileReader();
        
        reader.addEventListener('load', () => {
          const id = 'blobid' + (new Date()).getTime();
          const blobCache =  tinymce.activeEditor.editorUpload.blobCache;
          const base64 = reader.result.split(',')[1];
          const blobInfo = blobCache.create(id, file, base64);
          blobCache.add(blobInfo);
          cb(blobInfo.blobUri(), { title: file.name });
        });
        reader.readAsDataURL(file);
      });
      input.click();
    },
    
    height: 400, // Высота редактора
    content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:16px }'
  });
</script>
</body>
</html>