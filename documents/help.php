<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Справочник</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .nav-tree .nav-link { cursor: pointer; color: #212529; }
        .nav-tree .nav-link:hover { color: #0d6efd; }
        .nav-tree .nav-link .toggle-icon { transition: transform 0.2s; display: inline-block; width: 20px; text-align: center; }
        .nav-tree .nav-link.expanded .toggle-icon { transform: rotate(90deg); }
        .nav-tree .children { margin-left: 20px; display: none; border-left: 1px solid #ddd; padding-left: 10px; }
        #content-area { padding: 1.5rem; }
        #content-area h2 { border-bottom: 2px solid #eee; padding-bottom: 0.5rem; margin-bottom: 1rem; }
   /* Устанавливаем для основного контейнера высоту на весь экран и отключаем его прокрутку */
.main-layout-row {
    height: 100vh; /* 100% высоты видимой области экрана */
    overflow: hidden; /* Запрещаем прокрутку всего ряда */
}

/* Стили для левой колонки (навигация) */
.sidebar-nav {
    height: 100vh; /* Высота на весь экран */
    position: sticky; /* "Прилипает" при прокрутке */
    top: 0;
    padding-top: 1rem;
    background-color: #f8f9fa; /* Добавим фон для наглядности */
    border-right: 1px solid #dee2e6;
}

.sidebar-nav-inner {
    height: calc(100vh - 2rem); /* Высота минус отступы */
    overflow-y: auto; /* ✨ Вот она, магия! Добавляем вертикальную прокрутку ТОЛЬКО для этого блока */
}

/* Стили для правой колонки (контент) */
.content-pane {
    height: 100vh; /* Высота на весь экран */
    overflow-y: auto; /* ✨ И здесь тоже добавляем внутреннюю прокрутку */
    padding: 1.5rem;
}

/* --- Стили для изящной полосы прокрутки --- */

/* Задаем стиль для всех скроллбаров на странице */
::-webkit-scrollbar {
    width: 8px;  /* Ширина вертикального скроллбара */
    height: 8px; /* Высота горизонтального скроллбара */
}

/* Фон дорожки, по которой бегает ползунок */
::-webkit-scrollbar-track {
    background: transparent; /* Делаем дорожку невидимой */
}

/* Сам ползунок скроллбара */
::-webkit-scrollbar-thumb {
    background-color: #ced4da; /* Светло-серый цвет */
    border-radius: 10px;       /* Полностью скругляем углы */
    border: 2px solid #f8f9fa; /* Добавляем отступ от края, цвет фона левой колонки */
}

/* Ползунок при наведении на него курсора */
::-webkit-scrollbar-thumb:hover {
    background-color: #adb5bd; /* Делаем его чуть темнее */
}

/* Для Firefox (у него свой синтаксис) */
* {
  scrollbar-width: thin;
  scrollbar-color: #ced4da #f8f9fa;
}



   </style>
</head>
<body>
<div class="container-fluid">
    <div class="row main-layout-row">
        <!-- Левая колонка (Навигация) -->
        <nav class="col-md-4 col-lg-3 d-md-block sidebar-nav">
            <div class="sidebar-nav-inner">
                <h3>Содержание</h3>
                <ul id="nav-root" class="nav flex-column nav-tree">
                    <!-- Сюда JS будет загружать корневые разделы -->
                </ul>
            </div>
        </nav>

        <!-- Правая колонка (Контент) -->
        <main class="col-md-8 ms-sm-auto col-lg-9 content-pane">
            <div id="content-area">
                <h2 id="content-title">Справочные материалы</h2>
                <p class="lead" id="content-lead">Выберите раздел или статью в меню слева.</p>
                <div id="article-content" class="mt-4"></div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const navRoot = document.getElementById('nav-root');
    const articleContent = document.getElementById('article-content');
    const contentArea = document.getElementById('content-area');
    const contentTitle = contentArea.querySelector('h2');

    // ФУНКЦИЯ ДЛЯ СОЗДАНИЯ ЭЛЕМЕНТА НАВИГАЦИИ
    function createNavItem(item, isExpandedByDefault = false) {
        const li = document.createElement('li');
        li.dataset.id = item.id;
        li.dataset.type = item.type;

        const a = document.createElement('a');
        a.className = 'nav-link d-flex justify-content-between align-items-center';
        
        const titleSpan = document.createElement('span');
        titleSpan.textContent = item.title;
        a.appendChild(titleSpan);

        if (item.type === 'section') {
            const icon = document.createElement('i');
            icon.className = 'fas fa-chevron-right toggle-icon';
            a.appendChild(icon);
            const childrenContainer = document.createElement('ul');
            childrenContainer.className = 'nav flex-column children';
            
            if (isExpandedByDefault) {
                a.classList.add('expanded');
                childrenContainer.style.display = 'block';
            }
            li.appendChild(childrenContainer);
        }

        li.prepend(a);
        return li;
    }

    // ФУНКЦИЯ ДЛЯ ЗАПРОСА ДАННЫХ С СЕРВЕРА
    async function fetchData(parentId) {
        try {
            const response = await fetch(`fetch_children.php?parent_id=${parentId || 0}`);
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            const result = await response.json();
            return result.success ? result.data : null;
        } catch (error) {
            console.error("Ошибка загрузки дочерних элементов:", error);
            return null;
        }
    }

    // ФУНКЦИЯ ДЛЯ ОТОБРАЖЕНИЯ КОНТЕНТА СПРАВА
    async function loadArticleContent(id) {
        contentTitle.textContent = 'Загрузка...';
        articleContent.innerHTML = '';
        try {
            const response = await fetch(`fetch_article.php?id=${id}`);
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            const result = await response.json();

            if (result.success) {
                const item = result.data;
                contentTitle.textContent = item.title;
                articleContent.innerHTML = item.content ? item.content : '<p class="text-muted">Для этого элемента нет отдельного описания.</p>';
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error("Ошибка загрузки контента:", error);
            contentTitle.textContent = 'Ошибка';
            articleContent.innerHTML = '<p class="text-danger">Не удалось загрузить содержимое.</p>';
        }
    }
    
    // ✨ НОВАЯ РЕКУРСИВНАЯ ФУНКЦИЯ ДЛЯ ПОЛНОЙ ЗАГРУЗКИ ✨
    async function loadAndExpandAll(parentId, containerElement) {
        const children = await fetchData(parentId);
        if (!children || children.length === 0) {
            if (parentId !== null) { // Убираем индикатор "пусто", если это не корень
                 const emptyIndicator = document.createElement('li');
                 emptyIndicator.innerHTML = '<span class="nav-link text-muted fst-italic">-- Пусто --</span>';
                 containerElement.appendChild(emptyIndicator);
            }
            return; 
        }

        containerElement.innerHTML = ''; // Очищаем индикатор "загрузка..."

        for (const item of children) {
            const navItem = createNavItem(item, true); // true - раскрыть по умолчанию
            containerElement.appendChild(navItem);

            // При любом клике на новый элемент - показываем его контент
            navItem.querySelector('a.nav-link').addEventListener('click', (e) => {
                e.preventDefault();
                loadArticleContent(item.id);
            });

            if (item.type === 'section') {
                const childrenContainer = navItem.querySelector('.children');
                await loadAndExpandAll(item.id, childrenContainer);
            }
        }
    }

    // ✨ ОДИН ЕДИНСТВЕННЫЙ ВЫЗОВ ПРИ ЗАГРУЗКЕ СТРАНИЦЫ ✨
    (async () => {
        navRoot.innerHTML = '<li><span class="nav-link text-muted">Загрузка дерева...</span></li>';
        await loadAndExpandAll(null, navRoot);
    })();
});
</script>
</body>
</html>