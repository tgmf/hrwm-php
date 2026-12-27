<?php
class View extends Base
{
	private $siteKey;

	public function __construct(array $config)
	{
		// Вызов конструктора родительского класса
		parent::__construct($config);

		// определяем  из конфига  
		$this->siteKey = $this->getFromConfig('tokens.RecaphaSiteKey');
	}
	// получаем доступ к объекту objBots
	public function getobjBots(Bots $objBots)
	{
		if (!$objBots) {
			echo 'Передан пустой объект objBots';
		} else {
			$this->objBots = $objBots;
		}
	}

	/*****************************************************************************************************************
                                            КНОПКА КОРЗИНА (с кастомизацией стилей)
	 *****************************************************************************************************************/
	function viewBasket(
		$offsetBottom,         // отступ снизу (например, '90px')
		$offsetLeft,           // отступ слева (например, '90px')
		$tooltip,              // подсказка при наведении
		$action,               // путь до siteRouter.php (без параметров)
		$pageValue,            // значение для page (например, 'basket_delete_bots')
		$id_user,              // ID пользователя
		$status_delete,        // статус (1 — удалённый)
		$btnClass,   // CSS классы кнопки
		$iconClass,                    // CSS классы иконки
		$extraStyle = ''                               // Дополнительные inline-стили (необязательно)
	) {
		$CheckDeleteBots = $this->objBots->checkDeleteBots($id_user, $status_delete);

		if (!empty($CheckDeleteBots)) {
			echo '
        <!-- Форма с кнопкой корзины -->
        <form method="get" action="' . $action . '">
            <input type="hidden" name="page" value="' . $pageValue . '">
            <button type="submit"
                    class="' . $btnClass . ' position-fixed rounded-circle p-3"
                    style="bottom: ' . $offsetBottom . '; left: ' . $offsetLeft . '; z-index: 1055; ' . $extraStyle . '"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    title="' . $tooltip . '">
                <i class="' . $iconClass . '" style="font-size: 1.5rem;"></i>
            </button>
        </form>
        ';
		}
	}

	/*****************************************************************************************************************
											Header ЗАГОЛОВОК
											
	 *****************************************************************************************************************/
	function viewHeader($col, $position, $offset, $header, $headerSize)
	{
		// Поддержка отступа с использованием Bootstrap 5
		$offsetClass = $offset !== "" ? "ms-md-$offset" : "";
		$positionClass = $position !== "" ? $position : "";

		echo '
    <div class="row d-flex justify-content-center ' . $positionClass . '">
        <div class="col-md-' . $col . ' ' . $offsetClass . ' text-center">
            <' . $headerSize . '>' . $header . '</' . $headerSize . '>
        </div>
    </div>';
	}

	/*****************************************************************************************************************
	 *
	 *  Вывод одного поля <input> с настройками оформления для Bootstrap 5.3
	 *
	 *****************************************************************************************************************
	 *
	 *  $id_input        — ID элемента (атрибут id)
	 *  $col             — Количество колонок Bootstrap (от 1 до 12), занимаемое input'ом
	 *  $offset          — Сдвиг колонки вправо (Bootstrap offset)
	 *  $required        — Обязательно ли заполнение поля (true/false)
	 *  $label           — Название поля сверху (Label)
	 *  $small           — Маленький поясняющий текст под input'ом
	 *  $placeholder     — Подсказка внутри input'а
	 *  $position        — Дополнительный класс позиционирования (например, text-center)
	 *  $class           — Дополнительные классы для самого input'а
	 *  $disabled        — Отключённое поле или нет (true/false)
	 *  $value           — Значение по умолчанию
	 *  $type            — Тип поля (text, email, password и т.д.)
	 *  $text            — Класс для описания (например, text-muted)
	 *  $view_or_return  — Как обрабатывать: 'view' = сразу вывести, 'return' = вернуть как строку
	 *  $form            — ID формы, к которой относится поле
	 *  $name            — Название input'а (атрибут name)
	 *  $maxlength       — Максимальная длина ввода
	 *
	 *****************************************************************************************************************/
	function viewInput(
		$id_input,
		$row,
		$col,
		$offset,
		$required,
		$label,
		$small,
		$placeholder,
		$position,
		$class,
		$disabled,
		$value,
		$type,
		$text,
		$view_or_return,
		$form,
		$name,
		$maxlength
	) {
		// Класс отступа слева, если offset указан
		$offsetClass = $offset !== "" ? "offset-md-$offset" : "";

		// Класс выравнивания строки (например, text-center)
		$alignClass = $position !== "" ? $position : "";

		// Начало обёртки input'а: строка и колонка Bootstrap
		if ($row) {
			if ($col !== false && $col !== 'false') {
				// С оберткой row и col
				$output = '
			<div class="row ' . htmlspecialchars($alignClass) . '">
				<div class="mb-3 col-md-' . intval($col) . ' ' . htmlspecialchars($offsetClass) . '">
			';
			} else {
				// С оберткой row но без col
				$output = '
			<div class="row ' . htmlspecialchars($alignClass) . '">
			';
			}
		} else {
			if ($col !== false && $col !== 'false') {
				// Без обертки row, alignClass переносится на col
				$output = '
				<div class="col-md-' . intval($col) . ' ' . htmlspecialchars($offsetClass) . ' ' . htmlspecialchars($alignClass) . '">
			';
			} else {
				// Без row и без col
				$output = '';
			}
		}

		// Если задан label — выводим его жирным шрифтом
		if ($label !== "") {
			$output .= '
                <label for="' . htmlspecialchars($id_input) . '" class="form-label fw-semibold">'
				. htmlspecialchars($label) . '</label>';
		}

		// Сам input
		$inputAlignClass = ($col === false || $col === 'false') ? $alignClass : '';
		$output .= '
                <input 
                    type="' . htmlspecialchars($type) . '" 
                    class="form-control ' . htmlspecialchars($class) . ' ' . htmlspecialchars($inputAlignClass) . '" 
                    id="' . htmlspecialchars($id_input) . '" 
                    name="' . htmlspecialchars($name) . '" 
                    form="' . htmlspecialchars($form) . '" 
                    value="' . htmlspecialchars($value) . '" 
                    maxlength="' . intval($maxlength) . '" 
                    placeholder="' . htmlspecialchars($placeholder) . '" 
                    ' . ($required ? 'required' : '') . ' 
                    ' . ($disabled ? 'disabled' : '') . '
                >';

		// Маленький текст под полем через Bootstrap form-text
		if ($small !== "") {
			$output .= '
                <div class="form-text ' . htmlspecialchars($text) . '">' . $small . '</div>';
		}

		// Закрываем блоки
		if ($row) {
			if ($col !== false && $col !== 'false') {
				// С оберткой row и col
				$output .= '
            </div>
        </div>';
			} else {
				// С оберткой row но без col
				$output .= '
        </div>';
			}
		} else {
			if ($col !== false && $col !== 'false') {
				// Без обертки row
				$output .= '
            </div>';
			}
			// Без row и без col - ничего не закрываем
		}

		// Если режим 'return' — возвращаем строку, иначе выводим сразу
		if ($view_or_return === "return") {
			return $output;
		} else {
			echo $output;
		}
	}

	/*****************************************************************************************************************
	 *
	 *  Вывод одной кнопки с формой и защитой через Google Recaptcha
	 *
	 *****************************************************************************************************************/
	function veiw_one_button(
		$col,           // Сколько колонок Bootstrap занимает кнопка
		$offset,        // Сколько колонок пропустить слева (отступ)
		$textBtn,       // Текст на кнопке
		$classBtn,      // Классы для кнопки
		$id,            // ID кнопки
		$type,          // Тип кнопки (submit, button)
		$view_or_return, // Режим работы: 'view' (показать) или 'return' (вернуть строку)
		$formId,        // ID формы
		$action,        // Адрес обработки формы
		$formName,      // Название формы (атрибут name)
		$nameBtn,       // Название кнопки (атрибут name)
		$Recaptcha     // Recaptcha 1 вкл 0 выкл 
	) {
		// Получаем ключ сайта для reCAPTCHA
		$siteKey = $this->siteKey;

		$offsetClass = $offset !== "" ? "offset-md-$offset" : "";

		// Формируем HTML кнопки и формы
		$button = '
    <div class="row">
        <div class="col-md-' . intval($col) . ' ' . htmlspecialchars($offsetClass) . '">
            <form id="' . htmlspecialchars($formId) . '" action="' . htmlspecialchars($action) . '" method="POST" name="' . htmlspecialchars($formName) . '">';

		// если капча включена 
		if ($Recaptcha == 1) {
			$button .=
				' <!-- Google Recaptcha -->
                <div class="mb-2 g-recaptcha" data-sitekey="' . htmlspecialchars($siteKey) . '"></div>';
		}

		$button .= '  
                <!-- Кнопка отправки формы -->
                <button 
                    type="' . htmlspecialchars($type) . '" 
                    class="' . htmlspecialchars($classBtn) . '" 
                    id="' . htmlspecialchars($id) . '" 
                    name="' . htmlspecialchars($nameBtn) . '"
                >' . htmlspecialchars($textBtn) . '</button>	
                
            </form>
        </div>
    </div>';

		// Возвращаем или выводим результат
		if ($view_or_return === "return") {
			return $button;
		} else {
			echo $button;
		}
	}

	/*****************************************************************************************************************
											menu
	 *****************************************************************************************************************/
	function view_universal_menu(
		$brand_on_off,
		$Navbar,
		$search_on_off,
		$href_brand,
		$names_of_sect,
		$id,
		$class,
		$href,
		$classnavbar,
		$after_brand = '' // готовый HTML рядом с брендом: виден и при свёрнутом меню
	) {
		echo '
	<nav class="' . $classnavbar . '">
		<div class="container-fluid">
	';

		// Бренд и бургер
		if ($brand_on_off == 'on') {
			echo '
			<a class="navbar-brand" href="' . $href_brand . '">' . $Navbar . '</a>
			' . $after_brand . '
			<button
				class="navbar-toggler" 
				type="button" 
				data-bs-toggle="collapse" 
				data-bs-target="#navbarSupportedContent" 
				aria-controls="navbarSupportedContent" 
				aria-expanded="false" 
				aria-label="Toggle navigation"
			>
				<span class="navbar-toggler-icon"></span>
			</button>
		';
		}

		// Основное содержимое
		echo '
		<div class="collapse navbar-collapse justify-content-center" id="navbarSupportedContent">
			<ul class="navbar-nav d-flex justify-content-center align-items-center">
	';

		$count_sections = count($names_of_sect);

		for ($i = 0; $i < $count_sections; $i++) {
			$count_items = count($names_of_sect[$i]);

			// Одиночная кнопка
			if ($count_items == 1) {
				echo '
			<li class="nav-item">
				<a 
					class="nav-link ' . $class[$i] . '" 
					id="' . $id[$i][0] . '" 
					href="' . (!empty($href[$i][0]) ? $href[$i][0] : '#') . '"
				>
					' . $names_of_sect[$i][0] . '
				</a>
			</li>
			';
			}

			// Выпадающий список
			if ($count_items > 1) {
				echo '
			<li class="nav-item dropdown">
				<a 
					class="nav-link dropdown-toggle" 
					id="' . $id[$i][0] . '" 
					href="' . (!empty($href[$i][0]) ? $href[$i][0] : '#') . '" 
					role="button" 
					data-bs-toggle="dropdown" 
					aria-expanded="false"
				>
					' . $names_of_sect[$i][0] . '
				</a>
				<ul class="dropdown-menu" aria-labelledby="' . $id[$i][0] . '">
			';

				for ($x = 1; $x < $count_items; $x++) {
					echo '
				<li>
					<a 
						class="dropdown-item ' . $class[$i] . '" 
						id="' . $id[$i][$x] . '" 
						href="' . (!empty($href[$i][$x]) ? $href[$i][$x] : '#') . '"
					>
						' . $names_of_sect[$i][$x] . '
					</a>
				</li>
				';
				}
				echo '</ul></li>';
			}
		}

		echo '</ul>';
		// Поиск справа
		if ($search_on_off == 'on') {
			echo '
			<form class="d-flex ms-auto" role="search">
				<input 
					class="form-control me-2" 
					type="search" 
					placeholder="Поиск" 
					aria-label="Поиск"
				>
				<button class="btn btn-outline-light" type="submit">Найти</button>
			</form>
		';
		}
		echo '
		</div>
	</div>
</nav>
';
	}

	/*****************************************************************************************************************
											textarea
	 *****************************************************************************************************************/
	// Метод для вывода или возврата текстового поля <textarea> с параметрами оформления под Bootstrap 5.3
	function viewTextarea(
		$id_area,         // ID элемента
		$row,      // Обернуть ли в div.row (по умолчанию true)
		$col,             // Сколько колонок Bootstrap будет занимать весь блок (контейнер) с полем, или false чтобы пропустить col
		$offset,          // Сколько колонок пропустить слева (отступ) у контейнера
		$rows,            // Количество строк высоты текстового поля
		$form,            // Название формы, к которой принадлежит текстовое поле
		$name,            // Название текстового поля (атрибут name для отправки в POST)
		$required,        // Атрибут required (обязательное заполнение или нет)
		$label,           // Подпись над полем
		$small,           // Маленький поясняющий текст под textarea
		$placeholder,     // Текст-подсказка внутри поля
		$position,        // Класс позиционирования (например, text-center)
		$class,           // Дополнительный класс для оформления текстового поля
		$disabled,        // Отключённое поле или нет (true/false)
		$text_class,            // Класс для описания (например, text-muted)
		$return_or_view,  // Режим работы: сразу вывести (view) или вернуть строку HTML (return)
		$value            // Значение текстового поля
	) {
		// Класс отступа слева, если offset указан
		$offsetClass = $offset !== "" ? "offset-md-$offset" : "";

		// Класс выравнивания строки (например, text-center)
		$alignClass = $position !== "" ? $position : "";

		// Начало обёртки textarea: строка и колонка Bootstrap
		if ($row) {
			if ($col !== false && $col !== 'false') {
				// С оберткой row и col
				$output = '
			<div class="row ' . htmlspecialchars($alignClass) . '">
				<div class="mb-3 col-md-' . intval($col) . ' ' . htmlspecialchars($offsetClass) . '">
			';
			} else {
				// С оберткой row но без col
				$output = '
			<div class="row ' . htmlspecialchars($alignClass) . '">
			';
			}
		} else {
			if ($col !== false && $col !== 'false') {
				// Без обертки row, alignClass переносится на col
				$output = '
				<div class="col-md-' . intval($col) . ' ' . htmlspecialchars($offsetClass) . ' ' . htmlspecialchars($alignClass) . '">
			';
			} else {
				// Без row и без col
				$output = '';
			}
		}

		// Если задан label — выводим его жирным шрифтом
		if ($label !== "") {
			$output .= '
                <label for="' . htmlspecialchars($id_area) . '" class="form-label fw-semibold">'
				. htmlspecialchars($label) . '</label>';
		}

		// Само textarea
		$textareaAlignClass = ($col === false || $col === 'false') ? $alignClass : '';
		$output .= '
        <textarea
            class="form-control ' . htmlspecialchars($class) . ' ' . htmlspecialchars($textareaAlignClass) . '"
            id="' . htmlspecialchars($id_area) . '"
            name="' . htmlspecialchars($name) . '"
            placeholder="' . htmlspecialchars($placeholder) . '"
            rows="' . intval($rows) . '"
            form="' . htmlspecialchars($form) . '" 
            ' . ($required ? 'required' : '') . ' 
            ' . ($disabled ? 'disabled' : '') . '
        >' . htmlspecialchars($value) . '</textarea>';

		// Маленький текст под полем через Bootstrap form-text
		if ($small !== "") {
			$output .= '
                <div class="form-text ' . htmlspecialchars($text_class) . '">' . $small . '</div>';
		}

		// Закрываем блоки
		if ($row) {
			if ($col !== false && $col !== 'false') {
				// С оберткой row и col
				$output .= '
            </div>
        </div>';
			} else {
				// С оберткой row но без col
				$output .= '
        </div>';
			}
		} else {
			if ($col !== false && $col !== 'false') {
				// Без обертки row
				$output .= '
            </div>';
			}
			// Без row и без col - ничего не закрываем
		}

		// Возвращаем или выводим результат в зависимости от параметра
		if ($return_or_view === "return") {
			return $output;
		} elseif ($return_or_view === "view") {
			echo $output;
		}
	}

	/**
	 * Вывод кнопки с текстом, открывающей модальное окно.
	 *
	 * @param string $text Текст кнопки
	 * @param string $btn_class Класс Bootstrap-кнопки (например, 'danger', 'primary')
	 * @param string $modal_id ID модального окна
	 * @param string $title Заголовок модального окна
	 * @param string $content HTML-содержимое модального окна
	 * @param string $footer_buttons HTML-кнопки для футера модального окна (например, форма или <button>)
	 * @param string $tooltip Подсказка при наведении
	 * @param bool $disabled Отключена ли кнопка
	 */
	function view_modal_text_button(
		$text,
		$btn_class,
		$modal_id,
		$title,
		$content,
		$footer_buttons,
		$tooltip = '',
		$disabled = false
	) {
		// Преобразуем булево в атрибут disabled
		$disabled_attr = $disabled ? 'disabled' : '';

		// Кнопка с текстом, тултипом и возможным disabled
		echo '
    <button 
        type="button" 
        class="btn btn-' . $btn_class . '" 
        data-bs-toggle="modal" 
        data-bs-target="#' . $modal_id . '" 
        data-bs-toggle="tooltip"
        data-bs-placement="top"
        title="' . htmlspecialchars($tooltip) . '" 
        ' . $disabled_attr . '
    >' . htmlspecialchars($text) . '</button>';

		// Модальное окно
		echo '
    <div class="modal fade" id="' . $modal_id . '" tabindex="-1" aria-labelledby="' . $modal_id . 'Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="' . $modal_id . 'Label">' . $title . '</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    ' . $content . '
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    ' . $footer_buttons . '
                </div>
            </div>
        </div>
    </div>';
	}

	/**
	 * Вывод одной иконки-кнопки, открывающей модальное окно.
	 *
	 * @param string $icon_class Класс иконки Bootstrap Icons (например, 'bi bi-trash')
	 * @param string $btn_class Класс Bootstrap-кнопки (например, 'danger', 'primary')
	 * @param string $modal_id ID модального окна
	 * @param string $title Заголовок модального окна
	 * @param string $content HTML-содержимое модального окна
	 * @param string $footer_buttons HTML-кнопки для футера модального окна (например, форма или <button>)
	 * @param string $tooltip Подсказка при наведении
	 */
	function view_modal_icon_button(
		$icon_class,
		$btn_class,
		$modal_id,
		$title,
		$content,
		$footer_buttons,
		$tooltip = '',
		$disabled = false,
		$size = 'default' // Добавлен параметр размера
	) {
		// Преобразуем булево в атрибут disabled
		$disabled_attr = $disabled ? 'disabled' : '';

		// Определяем CSS-класс размера модального окна
		$size_class = '';
		if ($size === 'large' || $size === 'lg') {
			$size_class = 'modal-lg';
		} elseif ($size === 'xl') {
			$size_class = 'modal-xl';
		}

		// Кнопка-иконка с тултипом
		echo '
    <button 
        type="button" 
        class="btn btn-link text-' . $btn_class . ' p-0" 
        data-bs-toggle="modal" 
        data-bs-target="#' . $modal_id . '" 
        data-bs-toggle="tooltip"
        data-bs-placement="top"
        title="' . htmlspecialchars($tooltip) . '" 
        ' . $disabled_attr . '
    >
        <i class="' . $icon_class . '" style="font-size: 1.2rem;"></i>
    </button>';

		// Модальное окно
		echo '
    <div class="modal fade" id="' . $modal_id . '" tabindex="-1" aria-labelledby="' . $modal_id . 'Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered ' . $size_class . '">
            <div class="modal-content" style="white-space: normal;">
                <div class="modal-header">
                    <h5 class="modal-title" id="' . $modal_id . 'Label">' . $title . '</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    ' . $content . '
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    ' . $footer_buttons . '
                </div>
            </div>
        </div>
    </div>';
	}

	/***********************************************************************************************************************************************************************
											
											ПАНЕЛЬ МАДАЛЬНЫХ КНОПОК В ПОДВАЛЕ  
											
	 ***********************************************************************************************************************************************************************/
	function view_modal_buttons(
		$names,
		$classes,
		$targets
	) {
		// Считаем сколько кнопок нужно создать
		$count = count($names);

		// Контейнер кнопок, можно закрепить стилями снизу если нужно
		echo '
    <div class="fixed-bottom bg-light p-3 border-top shadow">
        <div class="container">
            <div class="d-flex justify-content-center gap-2">';

		// Генерация каждой кнопки
		for ($i = 0; $i < $count; $i++) {
			echo '
            <button 
                type="button" 
                class="btn btn-' . $classes[$i] . '" 
                data-bs-toggle="modal" 
                data-bs-target="#' . $targets[$i] . '"
            >' . $names[$i] . '</button>';
		}
		echo '
            </div>
        </div>
    </div>';
	}

	function view_modal_buttons_not_nav(
		$names,
		$classes,
		$targets
	) {
		$count = count($names);

		echo '
    <div class="container my-3">
        <div class="d-flex flex-wrap gap-2 justify-content-start">';

		for ($i = 0; $i < $count; $i++) {
			echo '
            <button 
                type="button" 
                class="btn btn-' . $classes[$i] . '" 
                data-bs-toggle="modal" 
                data-bs-target="#' . $targets[$i] . '"
            >' . $names[$i] . '</button>';
		}

		echo '
        </div>
    </div>';
	}

	function view_modal_windows(
		$ids,
		$titles,
		$contents,
		$buttons
	) {
		$count = count($ids);

		for ($i = 0; $i < $count; $i++) {
			echo '
        <!-- Модальное окно -->
        <div class="modal fade" id="' . $ids[$i] . '" tabindex="-1" aria-labelledby="' . $ids[$i] . 'Label" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">

                    <!-- Заголовок окна -->
                    <div class="modal-header">
                        <h5 class="modal-title" id="' . $ids[$i] . 'Label">' . $titles[$i] . '</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                    </div>

                    <!-- Тело окна -->
                    <div class="modal-body">
                        ' . $contents[$i] . '
                    </div>

                    <!-- Футер с кнопками -->
                    <div class="modal-footer">
                        <!-- Кнопка отмены -->
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>

                        <!-- Пользовательская кнопка (ОК, Сохранить и т.д.) -->
                        ' . $buttons[$i] . '
                    </div>
                </div>
            </div>
        </div>';
		}
	}

	function btn_into_modal(
		$text,
		$type,
		$class,
		$form,
		$name,
		$action,
		$form_id
	) {
		// Генерируем форму и кнопку, которую можно разместить внутри модального окна
		return '
        <!-- Форма, которой принадлежит кнопка -->
        <form 
		method="POST" 
			id="' . $form_id . '" 
			action="' . $action . '">
		</form>

        <!-- Кнопка, которая будет использовать эту форму -->
        <button 
            type="' . $type . '" 
            class="btn btn-' . $class . '" 
            form="' . $form . '" 
            name="' . $name . '"
        >' . $text . '
		</button>
		';
	}

	/*****************************************************************************************************************
											
											ТАБЛИЦА С БОТАМИ //  
											
	 *****************************************************************************************************************/
	function viewBotsTable(
		$MassBots, 	// массив с ботами
		$header,	// заголовок
		$styleTread, // класс шапки таблицы table-success sticky-top
		$typeTable	// basket or workBots

	) {
		// Проверяем, есть ли в массиве данные о ботах
		if (empty($MassBots)) {
			// Если массив пустой — выводим сообщение об отсутствии данных

			return; // Выход из функции
		}

		// Начинаем вывод HTML-контейнера для таблицы
		echo '
			<div class="table-responsive border rounded shadow mb-4"> 
				<!-- Заголовок блока -->
				<div class="text-center p-3 border-bottom fw-bold"><h3>' . $header . '</h3></div>
				
				<!-- Начало таблицы -->
				<table class="table table-hover table-bordered mb-0">
					<!-- Заголовок таблицы -->
					<thead class="' . $styleTread . '">
						<tr>
							<th>Имя в Telegram</th>  
							<th>Название в Telegram</th>  
							<th>Статус</th> 
							<th>Действия</th>
						</tr>
					</thead>
					<tbody>
		';

		// Проходимся по массиву ботов
		foreach ($MassBots as $row) {
			// Получаем значения полей, экранируем для безопасности (htmlspecialchars)

			// id бота 
			$id_bot = htmlspecialchars($row['id_bot']);

			// статус подключения бота (Создан, Подключен, Отключен, Ошибка)		
			$status = htmlspecialchars($row['status']);
			if ($status === 'Создан') {
				$style_status = 'secondary';
			}
			if ($status === 'Подключен') {
				$style_status = 'success';
			}
			if ($status === 'Отключен') {
				$style_status = 'secondary';
			}
			if ($status === 'Ошибка') {
				$style_status = 'danger';
			}
			if ($status === 'Удален') {
				$style_status = 'danger';
			}
			if ($status === 'Восстановлен') {
				$style_status = 'primary';
			}

			$bot_name_user = htmlspecialchars($row['bot_name_user']);

			$bot_discription = htmlspecialchars($row['bot_discription']);

			$bot_name_tg = htmlspecialchars($row['bot_name_tg']);

			$token = htmlspecialchars($this->objBots->maskToken($row['token']));

			// date_time_created 
			$date_time_created = htmlspecialchars($row['date_time_created']);

			// comment  
			$comment = htmlspecialchars($row['comment']);

			$zone = htmlspecialchars($row['timezone']);
			// echo 'zone '.$zone.'<br>';	 

			// basket or workBots проверяем тип таблицы 
			if ($typeTable === 'workBots') {
				// webhook_Info  
				$webhook_Info = $row['webhook_Info'];
				$webhook_Info = json_decode($webhook_Info, true);

				if ($webhook_Info !== "Not Found") {
					$url = $webhook_Info['url'];
					$has_custom_certificate = $webhook_Info['has_custom_certificate'];
					$pending_update_count = $webhook_Info['pending_update_count'];
					$max_connections = $webhook_Info['max_connections'];
					$ip_address = $webhook_Info['ip_address'];
				}

				// bot_info  
				$bot_info = $row['bot_info'];
				$bot_info = json_decode($bot_info, true);

				if ($bot_info !== "Not Found") {
					$id = $bot_info['id'];
					$is_bot = $bot_info['is_bot'];
					$first_name = $bot_info['first_name'];
					$username = $bot_info['username'];
					$can_join_groups = $bot_info['can_join_groups'];
					$can_read_all_group_messages = $bot_info['can_read_all_group_messages'];
					$supports_inline_queries = $bot_info['supports_inline_queries'];
					$can_connect_to_business = $bot_info['can_connect_to_business'];
					$has_main_web_app = $bot_info['has_main_web_app'];
				}

				$infoBot = '
					<p> 
						<b>WebhookInfo</b><br>
						<b>URL:</b> ' . $url . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="URL, на который Telegram отправляет все входящие обновления."></i><br>

						<b>has_custom_certificate:</b> ' . $has_custom_certificate . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Используется ли свой SSL-сертификат (true/false)."></i><br>

						<b>pending_update_count:</b> ' . $pending_update_count . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Сколько обновлений ещё не обработано ботом."></i><br>

						<b>max_connections:</b> ' . $max_connections . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Максимальное количество одновременных соединений с Telegram сервером."></i><br>

						<b>ip_address:</b> ' . $ip_address . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="IP адрес сервера, на который Telegram отправляет обновления."></i>
					</p>

					<p><b>BotInfo</b><br>
						<b>id:</b> ' . $id . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Уникальный идентификатор Telegram-бота."></i><br>

						<b>is_bot:</b> ' . $is_bot . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Всегда true — это подтверждает, что это бот."></i><br>

						<b>first_name:</b> ' . $first_name . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Имя бота, заданное в BotFather."></i><br>

						<b>username:</b> ' . $username . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Юзернейм бота, начинается с @."></i><br>

						<b>can_join_groups:</b> ' . $can_join_groups . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Может ли бот вступать в группы."></i><br>

						<b>can_read_all_group_messages:</b> ' . $can_read_all_group_messages . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Может ли бот читать все сообщения в группах (если назначен админом)."></i><br>

						<b>supports_inline_queries:</b> ' . $supports_inline_queries . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Поддерживает ли бот инлайн-режим (@бот в чате)."></i><br>

						<b>can_connect_to_business:</b> ' . $can_connect_to_business . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Можно ли подключить бота к Telegram Business."></i><br>

						<b>has_main_web_app:</b> ' . $has_main_web_app . ' 
						<i class="bi bi-question-circle" data-bs-toggle="tooltip" title="Есть ли у бота подключенное Web App-приложение."></i>
					</p>						
				';
			}

			// Выводим одну строку таблицы с данными бота
			echo '	
				<tr>
					<!-- Имя в Telegram -->
					<td>
						[' . $id_bot . '] 
						<a href="https://t.me/' . $bot_name_tg . '" target="_blank">@' . $bot_name_tg . '</a>
					</td>
						<!-- Название в Telegram -->
					<td>' . $bot_name_user . '</td>

					<!-- Статус -->
						<td><span class="badge bg-' . $style_status . '">' . $status . '</span></td>
					<!-- Действия -->
					<td>
				';

			// basket or workBots проверяем тип таблицы 
			// если страница с действующими ботами, то 
			if ($typeTable === 'workBots') {

				// формируем инпут с токеном 
				$token_ınp_play_bot = $this->viewInput(
					'token',      // ID элемента
					true,			// row включен
					12,           	// Сколько колонок Bootstrap будет занимать контейнер
					0,        // Сколько колонок пропустить слева (отступ)
					'required',      // Атрибут required (обязательно к заполнению или нет)
					'Ключ бота в ТГ',         // Название над полем (Label)
					'APItoken',         // Маленький текст под полем (описание)
					'Например, 7821696011:AAEXpbXAOBhgNVtXWReLYRt3lAW8ak4xEdc',   // Подсказка внутри поля
					'',      // Позиционирование (например, text-center)
					'',         // Дополнительные классы для input
					false,      // Атрибут disabled (отключено или нет)
					$token,         // Значение input
					'text',          // Тип поля (text, password, email и т.д.)
					'text-muted',          // Класс для описания (например, text-muted)
					'return',		// Режим работы: 'view' (показать) или 'return' (вернуть строку)
					'play_bot' . $id_bot,          // Название формы (атрибут form)
					'token',          // Название поля (атрибут name)
					100      // Максимальная длина ввода
				);


				// Получаем список всех идентификаторов часовых поясов
				$timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);

				// Готовим массив для функции viewSelectFromArray
				$cities_for_select = array();
				$offsets = array();

				foreach ($timezones as $timezone) {
					// Создаем объекты DateTimeZone и DateTime для получения смещения
					$tz = new DateTimeZone($timezone);
					$dt = new DateTime("now", $tz);

					// Получаем смещение в формате +HH:MM или -HH:MM
					$offset = $dt->format('P'); //

					// Формируем новую строку для значения (label) в селекте
					$label = $timezone . ' (GMT' . $offset . ')';

					// Ключ - сам идентификатор, значение - идентификатор + смещение
					$cities_for_select[$timezone] = $label;
					$offsets[$timezone] = $tz->getOffset($dt);
				}

				// Сортируем по смещению (от GMT-12 к GMT+14), внутри одного смещения - по названию
				uksort($cities_for_select, function ($a, $b) use ($offsets) {
					return [$offsets[$a], $a] <=> [$offsets[$b], $b];
				});

				// селект часовых зон 	
				$timezones_bot = $this->viewSelectFromArray(
					'play_bot' . $id_bot,
					'timezones_bot',
					$cities_for_select, //$options = ['Asia/Almaty' => 'Asia/Almaty Алма-Ата, Казахстан +06:00'],   // ['value' => 'label']
					$zone,
					'Часовой пояс (обязательно для триггеров)',
					'Выберите часовой пояс'
				);

				// Смена часового пояса: что она означает, решает редактор (TimezoneChangeService). Блок виден,
				// только когда выбранный пояс отличается от текущего; нужен ли режим, проверяет сервер
				// (расписания или напоминания у бота)
				$tz_form = 'play_bot' . $id_bot;
				$tz_change_block = '
					<div id="tz_change_block' . $id_bot . '" class="d-none border rounded p-3 mb-3">
						<div class="fw-bold mb-1">Вы меняете часовой пояс бота</div>
						<div class="form-text mb-2">Если у бота есть расписания или напоминания, выберите, что это значит:</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="tz_change_mode" id="tz_fix' . $id_bot . '" value="fix" form="' . $tz_form . '">
							<label class="form-check-label" for="tz_fix' . $id_bot . '"><b>Исправить часовой пояс</b> — он был указан неверно: время слотов остаётся прежним на часах пользователей</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="tz_change_mode" id="tz_move' . $id_bot . '" value="move" form="' . $tz_form . '">
							<label class="form-check-label" for="tz_move' . $id_bot . '"><b>Бот переезжает</b> — сохранить реальные моменты времени (например, колл-центр остаётся в Москве); рабочее время расписаний пересчитывается</label>
						</div>
					</div>
					<script>
					(function () {
						var form = "' . $tz_form . '";
						var select = document.querySelector("select[name=timezones_bot][form=" + form + "]");
						var block = document.getElementById("tz_change_block' . $id_bot . '");
						if (!select || !block) { return; }
						var current = "";
						for (var i = 0; i < select.options.length; i++) {
							if (select.options[i].defaultSelected) { current = select.options[i].value; }
						}
						select.addEventListener("change", function () {
							block.classList.toggle("d-none", !(current !== "" && select.value !== current));
						});
					})();
					</script>';

				//if( $status === 'Подключен' ){$play_bot_disabled = 'disabled';}
				$this->view_modal_icon_button(
					'bi bi-play-fill',           // Иконка
					'success',                // Цвет
					'play_bot_.' . $id_bot,           // ID модалки
					'Подключить бота',          // Заголовок
					$token_ınp_play_bot . $timezones_bot . $tz_change_block,  // Содержимое

					'<form method="POST" action="../../siteRouter.php?page=play_bot" id = "play_bot' . $id_bot . '">
							<input type="hidden" name="play_bot_hidden" value="' . $id_bot . '">
							<input type="hidden" name="play_bot_name_tg_hidden" value="' . $bot_name_tg . '">
							<button type="submit" class="btn btn-success" name = "play_bot" form = "play_bot' . $id_bot . '">Подключить</button>
						</form>',
					'Подключить бота',           // Подсказка при наведении
					false,
				);

				// формируем инпут с токеном 
				$token_ınp_refresh_bot = $this->viewInput(
					'token',      // ID элемента
					true,			// row включен
					12,           	// Сколько колонок Bootstrap будет занимать контейнер
					0,        // Сколько колонок пропустить слева (отступ)
					'required',      // Атрибут required (обязательно к заполнению или нет)
					'Ключ бота в ТГ',         // Название над полем (Label)
					'APItoken',         // Маленький текст под полем (описание)
					'Например, 7821696011:AAEXpbXAOBhgNVtXWReLYRt3lAW8ak4xEdc',   // Подсказка внутри поля
					'',      // Позиционирование (например, text-center)
					'',         // Дополнительные классы для input
					true,      // Атрибут disabled (отключено или нет)
					$token,         // Значение input
					'text',          // Тип поля (text, password, email и т.д.)
					'text-muted',          // Класс для описания (например, text-muted)
					'return',		// Режим работы: 'view' (показать) или 'return' (вернуть строку)
					'refresh_bot' . $id_bot,          // Название формы (атрибут form)
					'token',          // Название поля (атрибут name)
					100      // Максимальная длина ввода
				);


				// обновить бота 
				$this->view_modal_icon_button(
					'bi bi-arrow-repeat',           // Иконка
					'success',                // Цвет
					'refresh_bot_.' . $id_bot,           // ID модалки
					'Обновить бота',          // Заголовок
					$token_ınp_refresh_bot .		// Содержимое
						$infoBot,

					'<form method="POST" action="../../siteRouter.php?page=refresh_bot" id = "refresh_bot' . $id_bot . '">
							<input type="hidden" name="refresh_bot_hidden" value="' . $id_bot . '">
							<input type="hidden" name="refresh_bot_name_tg_hidden" value="' . $bot_name_tg . '">
							<button type="submit"
							class="btn btn-success"
							name="refresh_bot"
							form="refresh_bot' . $id_bot . '"
							data-bs-toggle="tooltip"
							title="Обновить информацию о боте">
							Обновить
						</button>
						</form>',
					'Обновить информацию о боте'           // Подсказка при наведении
				);


				$this->view_modal_icon_button(
					'bi bi-stop-fill',           // Иконка
					'secondary',                // Цвет
					'stop_bot_.' . $id_bot,           // ID модалки
					'Отключить бота',          // Заголовок
					'<p>Отключить бота <strong>' . $bot_name_tg . '</strong>?</p>',  // Содержимое
					'<form method="POST" action="../../siteRouter.php?page=stop_bot" id = "stop_bot' . $id_bot . '">
							<input type="hidden" name="stop_bot_hidden" value="' . $id_bot . '">
							<input type="hidden" name="stop_bot_name_tg_hidden" value="' . $bot_name_tg . '">
							<button type="submit" class="btn btn-secondary" name = "stop_bot" form = "stop_bot' . $id_bot . '">Отключить</button>
						</form>',
					'Отключить бота'           // Подсказка при наведении 
				);

				$this->view_modal_icon_button(
					'bi bi-trash',           // Иконка
					'danger',                // Цвет
					'delete_bot_.' . $id_bot,           // ID модалки
					'Удалить бота',          // Заголовок
					'<p>Удалить бота <strong>' . $bot_name_tg . '</strong>?</p>',  // Содержимое
					'<form method="POST" action="../../siteRouter.php?page=delete_bot" id = "delete_bot' . $id_bot . '">
							<input type="hidden" name="delete_bot_hidden" value="' . $id_bot . '">
							<input type="hidden" name="delete_bot_name_tg_hidden" value="' . $bot_name_tg . '">
							<button type="submit" class="btn btn-danger" name = "delete_bot" form = "delete_bot' . $id_bot . '">Удалить</button>
						</form>',
					'Удалить бота'           // Подсказка при наведении
				);
			}

			// basket or workBots проверяем тип таблицы 
			if ($typeTable === 'basket') {
				// восстановить бот 
				$this->view_modal_icon_button(
					'bi-arrow-return-left',           // Иконка
					'success',                // Цвет
					'restore_bot_.' . $id_bot,           // ID модалки
					'Восстановить бота',          // Заголовок
					'<p>Восстановить бота <strong>' . $bot_name_tg . '</strong>?</p>',  // Содержимое
					'<form method="POST" action="../../siteRouter.php?page=restore_bot" id = "' . $id_bot . '">
							<input type="hidden" name="restore_bot_hidden" value="' . $id_bot . '">
							<input type="hidden" name="restore_bot_name_tg_hidden" value="' . $bot_name_tg . '">
							<button type="submit" class="btn btn-success" name = "restore_bot" form = "' . $id_bot . '">Восстановить</button>
						</form>',
					'Восстановить бота'           // Подсказка при наведении
				);
			}
			echo '</td>
            	</tr>';
		}

		// Закрываем таблицу и контейнер
		echo '
				</tbody>
			</table>
		</div>';
	}

	/*****************************************************************************************************************
											ТАБЛИЦА С ПОДПИСЧИКАМИ  
	 *****************************************************************************************************************/
	function viewSubscribersTable(
		$AllIdUserSubscribers, 	// массив с подписчиками
		$AllGetBots, 			// массив с ботами
		$header,				// заголовок
		$styleTread,			// класс шапки таблицы table-success sticky-top
		$typeTable,				// basket or work
		$can_manage = null		// function($id_bot): можно ли блокировать и очищать историю в этом боте (null — везде)
	) {
		// Проверяем, есть ли в массиве данные о ботах
		if (empty($AllIdUserSubscribers) or empty($AllGetBots)) {
			// Если массив пустой — выводим сообщение об отсутствии данных
			return; // Выход из функции
		}

		// Начинаем вывод HTML-контейнера для таблицы
		echo '
    <div class="table-responsive border rounded shadow mb-4"> 
        <!-- Заголовок блока -->
        <div class="text-center p-3 border-bottom fw-bold"><h3>' . $header . '</h3></div> 
		
        <!-- Начало таблицы -->
        <table class="table table-hover table-bordered mb-0">
            <!-- Заголовок таблицы -->
            <thead class="' . $styleTread . '">
                <tr>
					<th>
						<input type="checkbox" id="selectAllCheckbox" title="Все">
					</th>
					<th>chat_id</th> 
					<th>Имя</th>
					<th>Фамилия</th>
					<th>Никнейм</th>
					<th>Дата подписки</th>
					<th>Блокировка</th>
					<th>Отписался</th>
					<th>Действия</th>
                </tr>
            </thead>
            <tbody>
    ';

		// Проходимся по массиву ботов
		foreach ($AllIdUserSubscribers as $row) {
			// Получаем значения полей, экранируем для безопасности (htmlspecialchars)
			// id_bot   
			$id_bot = htmlspecialchars($row['id_bot']);
			// subscribers id
			$subscriber_id = htmlspecialchars($row['id']);
			// chat_id   
			$chat_id = htmlspecialchars($row['chat_id']);
			// first_name   
			$first_name = !empty($row['first_name']) ? htmlspecialchars($row['first_name']) : '';
			// last_name   
			$last_name = !empty($row['last_name']) ? htmlspecialchars($row['last_name']) : '';
			// user_name   
			$user_name = !empty($row['user_name']) ? htmlspecialchars($row['user_name']) : '';
			$display_username = !empty($user_name) ? '@' . $user_name : '';
			// date_time_created   
			$date_time_created = htmlspecialchars($row['date_time_created']);
			// is_banned   
			$is_banned = (!empty($row['is_banned']) && $row['is_banned'] ? 'Заблокирован' : 'Активен');

			// Проверяем, выбран ли этот подписчик в сессии
			$is_selected = '';
			if (!empty($_SESSION['selected_subscribers']) && in_array($subscriber_id, $_SESSION['selected_subscribers'])) {
				$is_selected = 'checked';
			}

			// Выводим одну строку таблицы с данными бота
			echo '	
            <tr data-subscriber-id="' . $subscriber_id . '" style="cursor: pointer;">
				<td>';
			// Чекбокс для выбора подписчика
			$this->viewCheckbox(
				'',                    // ширина колонки
				'',                    // смещение колонки
				'selected_subscribers[]', // имя чекбокса
				'',                    // ID формы (пустой - чекбоксы не в форме)
				'',                    // текст рядом с чекбоксом
				'subscriber_' . $subscriber_id, // уникальный ID
				$subscriber_id,              // значение
				'subscriber-checkbox', // дополнительные классы (для JS)
				$is_selected,          // 'checked' если выбран в сессии
				'view'                 // 'view' или 'return'
			);

			echo '</td> 	
				<td>' . $chat_id . '</td> 
				<td>' . $first_name . '</td>
				<td>' . $last_name . '</td>
				<td>' . $display_username . '</td>
				<td>' . $date_time_created . '</td>
				<td>' . $is_banned . '</td>
				<td>' . htmlspecialchars($row['bot_blocked_at'] ?? '—') . '</td>
				<td>';

			$manageable = $can_manage === null || $can_manage($row['id_bot']);
			// ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ модальное окно с кнопкой и иконкой  
			if ($manageable) $this->view_modal_icon_button(
				'bi bi-eraser',           // Иконка
				'success',                // Цвет
				'delete_history_tg_user.' . $subscriber_id,           // ID модалки (не chat_id: он повторяется у подписчика нескольких ботов)
				'Очистить историю взамодействия пользователя с ботом',          // Заголовок
				"Очистить историю взамодействия пользователя с ботом <b>$chat_id $first_name $last_name $display_username</b>?",  // Содержимое

				'<form method="POST" action="/siteRouter.php">
							<input type="hidden" name="id_bot_delete_history_tg_user" value="' . $id_bot . '">
							<input type="hidden" name="page" value="delete_history_tg_user"> 
							<input type="hidden" name="chat_id_delete_history_tg" value="' . $chat_id . '"> 
							<button type="submit" class="btn btn-success" name = "delete_history_tg_user">Очистить</button>
						</form>',
				'Очистить',           // Подсказка при наведении 
				false
			);

			// модальное окно с кнопкой и иконкой  
			if ($manageable) $this->view_modal_icon_button(
				'bi bi-lock',           // Иконка
				'success',                // Цвет
				'lock_tg_user.' . $subscriber_id,           // ID модалки
				'Блокировка пользователя',          // Заголовок
				"Блокировать пользователя <b>$chat_id $first_name $last_name $display_username</b>?",  // Содержимое

				'<form method="POST" action="/siteRouter.php">
							<input type="hidden" name="id_bot_lock_tg_user" value="' . $id_bot . '">
							<input type="hidden" name="page" value="lock_tg_user"> 
							<input type="hidden" name="chat_id_lock_tg_user" value="' . $chat_id . '"> 
							<button type="submit" class="btn btn-success" name = "lock_tg_user">Подтвердить</button>
						</form>',
				'Блокировка',           // Подсказка при наведении 
				false
			);

			// карточка подписчика: модальное окно одно на страницу, открывается скриптом в subscribersContentView.php
			echo '
				<button type="button" class="btn btn-link text-success p-0 subscriber-card-btn" title="Карточка подписчика">
					<i class="bi bi-person-lines-fill" style="font-size: 1.2rem;"></i>
				</button>
				</td>
            </tr>';
		}
		// Закрываем таблицу и контейнер
		echo '
            </tbody>
        </table>
    </div>';
	}

	/**
	 * Генерирует HTML-код select (выпадающий список) из любого массива данных.
	 *
	 * @param string $name - Атрибут 'name' и 'id' для тега <select>.
	 * @param array $data - Массив с данными (например, результат запроса к БД).
	 * @param string $value_column - Название колонки, которую использовать для <option value="...">.
	 * @param string|callable $label_column - Название колонки для текста <option> ИЛИ функция для его форматирования.
	 * @param string|null $label - Текст <label> над селектом.
	 * @param string|null $selected_value - Значение, которое должно быть выбрано по умолчанию.
	 * @param string|null $form_id - ID формы, к которой относится селект.
	 * @param string|null $default_option_text - Текст для первой, "пустой" опции (например, "Все тесты").
	 * @return string - Готовый HTML-код.
	 */
	public function generateSelect(
		$name,
		$data,
		$value_column,
		$label_column,
		$label = null,
		$selected_value = null,
		$form_id = null,
		$default_option_text = null
	) {
		$html = '<div class="mb-3">';

		if ($label) {
			$html .= '<label for="' . htmlspecialchars($name) . '" class="form-label fw-bold">' . htmlspecialchars($label) . '</label>';
		}

		$html .= '<select id="' . htmlspecialchars($name) . '" name="' . htmlspecialchars($name) . '" class="form-select"';
		if ($form_id) {
			$html .= ' form="' . htmlspecialchars($form_id) . '"';
		}
		//$html .= ' onchange="this.form.submit()">'; // <<< Автоматическая отправка формы при выборе

		// Добавляем первую "пустую" или "все" опцию, если нужно
		if ($default_option_text !== null) {
			$html .= '<option value="">' . htmlspecialchars($default_option_text) . '</option>';
		}

		// Добавляем опции из массива данных
		foreach ($data as $row) {
			$value = htmlspecialchars($row[$value_column]);
			$isSelected = ($value == $selected_value) ? ' selected' : '';

			// Определяем текст опции: либо из колонки, либо через функцию
			if (is_callable($label_column)) {
				$text = $label_column($row); // Вызываем функцию и передаем ей всю строку
			} else {
				$text = htmlspecialchars($row[$label_column]);
			}

			$html .= '<option value="' . $value . '"' . $isSelected . '>' . $text . '</option>';
		}

		$html .= '</select></div>';
		return $html;
	}

	/**
	 * Генерирует HTML-код select (выпадающий список) с Bootstrap 5.3
	 *
	 * @param string $name - имя и ID для поля select
	 * @param array $options - массив значений (value => label)
	 * @param string|null $selected - выбранное значение (если нужно)
	 * @param string|null $label - текст над полем (если нужно)
	 * @return string - HTML код select блока
	 */
	public function ViewSelect(
		$form,						//
		$name, 						//
		$AllGetBots = [], 			//
		$AllIdUserSubscribers = [],	//
		$selected = null, 			//
		$label = null				//
	) {
		// Начинаем формировать HTML
		$html = '<div class="mb-3">';

		// Добавляем label, если задан
		if ($label) {
			$html .= '<label for="' . htmlspecialchars($name) . '" class="form-label fw-bold">'
				. htmlspecialchars($label)
				. '</label>';
		}

		// Начало тега select
		$html .= '<select 
				id="' . htmlspecialchars($name) . '" 
				name="' . htmlspecialchars($name) . '" 
				class="form-select"
				form="' . htmlspecialchars($form) . '"
				>';

		// проверяем есть ли боты ввобще 
		if (empty($AllGetBots)) {
			exit();
		}

		// Добавляем каждую опцию
		foreach ($AllGetBots as $row) {
			// id_bot   
			$id_bot = isset($row['id_bot']) ? htmlspecialchars($row['id_bot']) : '';
			// bot_name_user   
			$bot_name_user = isset($row['bot_name_user']) ? htmlspecialchars($row['bot_name_user']) : '';
			// bot_name_tg   
			$bot_name_tg = isset($row['bot_name_tg']) ? htmlspecialchars($row['bot_name_tg']) : '';
			// status   
			$status = isset($row['status']) ? htmlspecialchars($row['status']) : '';

			$html .= '<option value="' . $id_bot . '">'
				. '[' . $id_bot . '] ' . $bot_name_user . ' (@' . $bot_name_tg . ', ' . $status . ')'
				. '</option>';
		}

		// Закрываем select и контейнер
		$html .= '</select>';
		$html .= '</div>';

		return $html;
	}

	public function ViewSelectBots(
		$form,
		$name,
		$AllGetBots = [],
		$AllScenarios = [],
		$selected = null,
		$label = null
	) {
		// Соберем список уже использованных id_bot из сценариев
		$used_bot_ids = [];
		foreach ($AllScenarios as $scenario) {
			if (!empty($scenario['id_bot'])) {
				$used_bot_ids[] = $scenario['id_bot'];
			}
		}

		// Начинаем формировать HTML
		$html = '<div class="mb-3">';

		// Добавляем label, если задан
		if ($label) {
			$html .= '<label for="' . htmlspecialchars($name) . '" class="form-label fw-bold">'
				. htmlspecialchars($label)
				. '</label>';
		}

		// Начало select
		$html .= '<select 
                id="' . htmlspecialchars($name) . '" 
                name="' . htmlspecialchars($name) . '" 
                class="form-select"
                form="' . htmlspecialchars($form) . '">';

		// Пункт "Отвязать"
		$html .= '<option value="disconnect"'
			. ($selected === 'disconnect' || $selected === null ? ' selected' : '')
			. '>Отвязать от всех ботов</option>';

		// Список ботов
		foreach ($AllGetBots as $row) {
			$id_bot = isset($row['id_bot']) ? $row['id_bot'] : '';
			$bot_name_user = isset($row['bot_name_user']) ? $row['bot_name_user'] : '';
			$bot_name_tg = isset($row['bot_name_tg']) ? $row['bot_name_tg'] : '';
			$status = isset($row['status']) ? $row['status'] : '';

			// Определим, выбран ли
			$is_selected = ($selected == $id_bot) ? ' selected' : '';

			// Определим, должен ли быть заблокирован
			$is_disabled = (in_array($id_bot, $used_bot_ids) && $selected != $id_bot) ? ' disabled' : '';

			$title = '[' . $id_bot . '] ' . $bot_name_user . ' (@' . $bot_name_tg . ', ' . $status . ')';

			$html .= '<option value="' . htmlspecialchars($id_bot) . '"'
				. $is_selected
				. $is_disabled
				. '>'
				. htmlspecialchars($title)
				. '</option>';
		}

		$html .= '</select>';
		$html .= '</div>';

		return $html;
	}

	// Универсальный селект из произвольного массива
	public function viewSelectFromArray(
		$form,
		$name,
		$options = [],   // ['value' => 'label']
		$selected = null,
		$label = null,
		$placeholder = null
	) {
		// Начинаем HTML
		$html = '<div class="mb-3">';

		// Label, если указан
		if ($label) {
			$html .= '<label for="' . htmlspecialchars($name) . '" class="form-label fw-bold">'
				. htmlspecialchars($label)
				. '</label>';
		}

		// Select
		$html .= '<select 
                id="' . htmlspecialchars($name) . '" 
                name="' . htmlspecialchars($name) . '" 
                class="form-select"
                form="' . htmlspecialchars($form) . '">';

		// Placeholder, если указан
		if ($placeholder !== null) {
			$html .= '<option value="" disabled'
				. ($selected === null ? ' selected' : '')
				. '>'
				. htmlspecialchars($placeholder)
				. '</option>';
		}

		// Проходим по массиву и выводим опции
		foreach ($options as $value => $text) {
			$is_selected = ($value == $selected) ? ' selected' : '';
			$html .= '<option value="' . htmlspecialchars($value) . '"' . $is_selected . '>'
				. htmlspecialchars($text)
				. '</option>';
		}

		$html .= '</select>';
		$html .= '</div>';

		return $html;
	}

	public function ViewRadio(
		$form,
		$name,
		$AllGetBots = [],
		$AllScenarios = [],
		$selected = null,
		$label = null,
		$disabled_ids = [] // массив id_bot, которые нужно заблокировать
	) {
		$html = '<div class="mb-3">';

		// Добавляем label
		if ($label) {
			$html .= '<label class="form-label fw-bold">' . htmlspecialchars($label) . '</label>';
		}

		// Добавляем "пустой" вариант (для отвязки)
		$is_selected = (empty($selected)) ? 'checked' : '';
		$html .= '
        <div class="form-check">
            <input class="form-check-input"
                   type="radio"
                   name="' . htmlspecialchars($name) . '"
                   id="radio_none"
                   value="dissconnect"
                   form="' . htmlspecialchars($form) . '"
                   ' . $is_selected . '>
            <label class="form-check-label" for="radio_none">
                Отвязать от всех ботов 
            </label>
        </div>
    ';

		// Основной список ботов
		foreach ($AllGetBots as $row) {
			$id_bot = htmlspecialchars($row['id_bot']);
			$bot_name_user = htmlspecialchars($row['bot_name_user']);
			$bot_name_tg = htmlspecialchars($row['bot_name_tg']);
			$status = htmlspecialchars($row['status']);

			$is_selected = ($selected == $id_bot) ? 'checked' : '';
			$is_disabled = in_array($id_bot, $disabled_ids) ? 'disabled' : '';

			$html .= '
            <div class="form-check">
                <input class="form-check-input"
                       type="radio"
                       name="' . htmlspecialchars($name) . '"
                       id="radio_' . $id_bot . '"
                       value="' . $id_bot . '"
                       form="' . htmlspecialchars($form) . '"
                       ' . $is_selected . '
                       ' . $is_disabled . '>
                <label class="form-check-label" for="radio_' . $id_bot . '">
                    [' . $id_bot . '] ' . $bot_name_user . ' (@' . $bot_name_tg . ', ' . $status . ')
                </label>
            </div>
        ';
		}

		$html .= '</div>';
		return $html;
	}

	/*****************************************************************************************************************
											ТАБЛИЦА СО СЦЕНАРИЯМИ 
	 *****************************************************************************************************************/

	function viewScenariosTable(
		$AllScenarios, 			// массив СО СЦЕНАРИЯМИ
		$AllGetBots, 			// массив с ботами
		$header,				// заголовок
		$styleTread,			// класс шапки таблицы table-success sticky-top
		$typeTable,				//
		$tabs = [],				// вкладки пользователя (Scenarios::getTabs)
		$allowed = []			// что можно этому человеку: connect_bot, owner_settings, delete, tabs (по умолчанию всё)
	) {
		$allowed += ['connect_bot' => true, 'owner_settings' => true, 'delete' => true, 'tabs' => true];

		// Проверяем, есть ли в массиве данные о ботах
		if (empty($AllScenarios)) {
			// Если массив пустой — выводим сообщение об отсутствии данных

			return; // Выход из функции
		}

		function formatHumanDate($date_time_created)
		{
			$date = new DateTime($date_time_created);
			$formatter = new IntlDateFormatter(
				'ru_RU',
				IntlDateFormatter::LONG,
				IntlDateFormatter::SHORT,
				null,
				null,
				'd MMMM y \'года в\' HH:mm'
			);
			return $formatter->format($date);
		}

		// Стили полоски вкладок (как в браузере); сами вкладки рисует скрипт в конце функции
		echo '
			<style>
			.scenario-tabs { display: flex; align-items: flex-end; gap: 2px; padding: 6px 8px 0; background: #e9ecef; overflow-x: auto; scrollbar-width: thin; position: sticky; top: var(--admin-header-h, 0px); z-index: 1010; box-shadow: 0 1px 0 #dee2e6; }
			.scenario-tab { display: flex; align-items: center; gap: 6px; max-width: 220px; padding: 7px 8px 7px 14px; border-radius: 8px 8px 0 0; color: #3c4043; cursor: pointer; user-select: none; white-space: nowrap; }
			.scenario-tab:hover { background: rgba(255,255,255,.6); }
			/* активная вкладка того же цвета, что шапка таблицы (.table thead th в style1.css), и переходит в неё */
			.scenario-tab.active { background: #343a40; color: #fff; font-weight: 600; }
			.scenario-tab.active .scenario-tab-count { background: rgba(255,255,255,.2); color: #fff; }
			.scenario-tab.active .scenario-tab-close { color: #fff; }
			.scenario-tab.drop-target { background: #cfe2ff; outline: 2px dashed #0d6efd; outline-offset: -2px; }
			.scenario-tab-name { overflow: hidden; text-overflow: ellipsis; }
			.scenario-tab-count { font-size: .75rem; font-weight: normal; color: #5f6368; background: rgba(0,0,0,.07); border-radius: 10px; padding: 0 6px; }
			.scenario-tab-close { border: 0; background: none; width: 20px; height: 20px; line-height: 1; border-radius: 50%; color: #5f6368; opacity: .5; }
			.scenario-tab:hover .scenario-tab-close, .scenario-tab.active .scenario-tab-close { opacity: 1; }
			.scenario-tab-close:hover { background: rgba(0,0,0,.12); }
			.scenario-tab.active .scenario-tab-close:hover { background: rgba(255,255,255,.2); }
			.scenario-tab input { width: 160px; border: 1px solid #0d6efd; border-radius: 4px; padding: 0 4px; font-weight: normal; }
			.scenario-tab-add { border: 0; background: none; font-size: 1.3rem; line-height: 1; width: 32px; height: 32px; margin: 0 0 3px 4px; color: #3c4043; border-radius: 50%; }
			.scenario-tab-add:hover { background: rgba(0,0,0,.08); }
			.scenario-drag { cursor: grab; color: #adb5bd; font-size: 1.1rem; }
			.scenario-drag:hover { color: #495057; }
			tr.dragging { opacity: .4; }
			tr.moved > td { animation: scenario-moved 1.2s; }
			@keyframes scenario-moved { from { background: #d1e7dd; } }
			</style>';

		// Начинаем вывод HTML-контейнера для таблицы
		echo '
			<style>
			@media (min-width: 576px) {
				.modal-dialog {
					min-width: 75vw!important;
				}
			}
			</style>
			<div class="border rounded shadow mb-4 bg-white">
				<!-- Заголовок блока -->
				<div class="text-center p-3 border-bottom fw-bold"><h3>' . $header . '</h3></div>
				<!-- Вкладки: вне table-responsive (overflow: hidden в style1.css), иначе не прилипают -->
				<div class="scenario-tabs" id="scenario-tabs" role="tablist"></div>
				<div class="table-responsive" style="border-radius: 0 0 var(--bs-border-radius) var(--bs-border-radius);">

				<!-- Начало таблицы (верхние углы прямые: сверху вкладки) -->
				<table class="table table-hover table-bordered mb-0" style="border-top-left-radius: 0; border-top-right-radius: 0;">
					<!-- Заголовок таблицы -->
					<thead class="' . $styleTread . '">
						<tr>
							<th style="width: 1%;"></th>
							<th>Связанный бот</th>
							<th>Название сценария</th> 
							<th>Статус</th>
							<th style="width: 190px; white-space: nowrap;">Действия</th>
						</tr>
					</thead>
					<tbody>
		';

		// Проходимся по массиву ботов
		foreach ($AllScenarios as $row) {
			// Получаем значения полей, экранируем для безопасности (htmlspecialchars)

			// id_scenario   
			$id_scenario = htmlspecialchars($row['id_scenario']);
			// id_user   
			$id_user = htmlspecialchars($row['id_user']);
			// id_bot   
			$id_bot = htmlspecialchars($row['id_bot']);
			// status   
			$status = htmlspecialchars($row['status']);
			if ($status === 'Создан') {
				$style_status = 'secondary';
			}
			if ($status === 'Подключен') {
				$style_status = 'success';
			}
			if ($status === 'Не связан') {
				$style_status = 'secondary';
			}
			if ($status === 'Ошибка') {
				$style_status = 'danger';
			}
			if ($status === 'Удален') {
				$style_status = 'danger';
			}
			if ($status === 'Восстановлен') {
				$style_status = 'primary';
			}

			// name   
			$name = htmlspecialchars($row['name']);
			// comment   
			$comment = htmlspecialchars($row['comment']);
			// вкладка: id или none (берем здесь — ниже $row перезаписывается в цикле по ботам)
			$row_tab = !empty($row['id_tab']) ? (string)(int)$row['id_tab'] : 'none';
			// date_time_created   
			$date_time_created = htmlspecialchars($row['date_time_created']);
			$date_time_created =  formatHumanDate($date_time_created);

			// Load ALL settings from JSON column
			$settings_json = isset($row['settings']) ? $row['settings'] : '{}';
			$all_settings = json_decode($settings_json, true);
			if (!is_array($all_settings)) {
				$all_settings = [];
			}

			$known_system_keys = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', 'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'];

			// Extract system settings from JSON
			$value_administrators = htmlspecialchars($all_settings['administrators'] ?? '');
			$value_destinations = htmlspecialchars($all_settings['destinations'] ?? '');
			$value_google_credentials = $all_settings['google_credentials'] ?? '';
			$value_google_location = htmlspecialchars($all_settings['google_location'] ?? '');
			$value_save_all_steps_to_history = (int)($all_settings['save_all_steps_to_history'] ?? 0);
			$value_forward_user_messages = (int)($all_settings['forward_user_messages'] ?? 0);
			$value_forward_user_messages_destinations = htmlspecialchars($all_settings['forward_user_messages_destinations'] ?? '');

			// reset per row: otherwise a scenario whose bot is not in the list shows the previous row's bot
			$t = '';
			$id_bot_ = '';
			$bot_name_tg = '';
			$bot_name_user = '';

			if (!empty($AllGetBots) && is_array($AllGetBots)) {
				foreach ($AllGetBots as $row) {
					$bot_name_user_by_bots = htmlspecialchars($row['bot_name_user']);
					$bot_name_tg_by_bots = htmlspecialchars($row['bot_name_tg']);
					$id_bot_by_bots = htmlspecialchars($row['id_bot']);

					if ($id_bot_by_bots === $id_bot && $id_bot !== 'disconnect') {
						$id_bot_ = '[' . $id_bot_by_bots . ']';
						$bot_name_tg = $bot_name_tg_by_bots;
						$bot_name_user = '(' . $bot_name_user_by_bots . ')';
						$t = 1;
					}

					if ($id_bot === 'disconnect') {
						$t = '';
					}
				}
			}
			// linked to a bot id that is not in the list (deleted bot): say so instead of showing another bot
			if ($t !== 1 && $id_bot !== 'disconnect' && $id_bot !== '') {
				$t = 'deleted';
			}        // Выводим одну строку таблицы с данными бота
			echo '
            <tr data-scenario-id="' . $id_scenario . '" data-tab="' . $row_tab . '">
				<td class="text-center align-middle"><i class="bi bi-grip-vertical scenario-drag" draggable="true" title="Перетащите на вкладку"></i></td>';
			if ($t === 'deleted') {
				echo '<td>[' . $id_bot . '] <span class="text-muted">(бот удалён)</span></td>';
			}
			if ($t == 1) {
				echo '<td>' . $id_bot_ . '<a href="https://t.me/' . $bot_name_tg . '" target="_blank">@' . $bot_name_tg . ' </a> ' . $bot_name_user . '</td>';
			}
			if ($t == '') {
				echo '<td> - </td>';
			}

			echo '<td
					data-bs-toggle="tooltip" 
					data-bs-placement="top" 
					title="Комментарий: ' . $comment . '"				
				>';

			$scenario_name = $this->viewInput(
				'scenario_name',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				'required',      		// Атрибут required (обязательно к заполнению или нет)
				'Имя сценария',     	// Название над полем (Label)
				'Напишите название сценария',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$name,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'formredact_info_scenario' . $id_scenario,           // Название формы (атрибут form)
				'scenario_name',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);


			$comment = $this->viewInput(
				'comment',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				false,      		// Атрибут required (обязательно к заполнению или нет)
				'Комментарий',     	// Название над полем (Label)
				'Напишите комментарий',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$comment,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'formredact_info_scenario' . $id_scenario,           // Название формы (атрибут form)
				'comment',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);


			// модальное окно Отредактировать  
			$this->view_modal_text_button(
				'[' . $id_scenario . '] ' . $name,           // Иконка
				'',                // Цвет
				'redact_info_scenario.' . $id_scenario,           // ID модалки
				'Отредактировать',          // Заголовок
				$scenario_name . $comment,  // Содержимое

				'<form method="POST" action="/siteRouter.php?page=redact_info_scenario" id = "formredact_info_scenario' . $id_scenario . '">
							<input type="hidden" name="id_scenario" value="' . $id_scenario . '"> 
							<button type="submit" class="btn btn-success" name = "redact_info_scenario" form = "formredact_info_scenario' . $id_scenario . '">Выполнить</button>
						</form>',
				'Отредактировать',           // Подсказка при наведении 
				false
			);

			echo '	</td> 
		
				<td 
					data-bs-toggle="tooltip" 
					data-bs-placement="top" 
					title="Создан: ' . $date_time_created . '"
				>
					<span class="badge bg-' . $style_status . '">' . $status . '</span>
				</td>';


			echo '
				<td style="white-space: nowrap;">';

			// Переместить во вкладку: меню заполняет скрипт вкладок; fixed, чтобы меню не обрезал table-responsive
			echo '
					<div class="dropdown d-inline-block">
						<button type="button" class="btn btn-link text-success p-0" data-bs-toggle="dropdown" data-bs-popper-config=\'{"strategy":"fixed"}\' title="Переместить во вкладку">
							<i class="bi bi-folder-symlink" style="font-size: 1.2rem;"></i>
						</button>
						<ul class="dropdown-menu scenario-move-menu"></ul>
					</div>';

			// селекст с ботами для фильтрации списка кандидатов
			$choiceBotSelect = $this->ViewSelectBots(
				'formconnect_bot' . $id_scenario,				//
				'choice_bot', 		//
				$AllGetBots, 					//
				$AllScenarios,			//
				$id_bot,						// 
				'Выберите бота'					// label
			);

			// модальное окно Связать с ботом
			if ($allowed['connect_bot']) $this->view_modal_icon_button(
				'fa fa-link',           // Иконка
				'success',                // Цвет
				'connect_bot.' . $id_scenario,           // ID модалки
				'Связать [' . $id_scenario . '] ' . $name . ' с ботом',          // Заголовок
				$choiceBotSelect,  // Содержимое

				'<form method="POST" action="/siteRouter.php?page=connect_bot" id = "formconnect_bot' . $id_scenario . '">
							<input type="hidden" name="id_scenario" value="' . $id_scenario . '">
							<input type="hidden" name="id_bot" value="' . $id_bot . '">
							<button type="submit" class="btn btn-success" name = "connect_bot" form = "formconnect_bot' . $id_scenario . '">Выполнить</button>
						</form>',
				'Связать с ботом',           // Подсказка при наведении 
				false
			);

			// инпут Администраторы в модальном окне НАСТРОЙКИ сценария (chat_id группы, chat_id ЛС и т.д.) 
			$administrators  = $this->viewInput(
				'administrators',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				false,      		// Атрибут required (обязательно к заполнению или нет)
				'Администраторы',     	// Название над полем (Label)
				'chat_id через запятую. Группы: -100123 или -100123:42 (с thread). Личные чаты: 123456',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$value_administrators,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'settings_scenario' . $id_scenario,           // Название формы (атрибут form)
				'administrators',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);

			// инпут Группы для уведомлений в модальном окне НАСТРОЙКИ сценария(chat_id группы, chat_id ЛС и т.д.) 
			$destinations = $this->viewInput(
				'destinations',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				false,      		// Атрибут required (обязательно к заполнению или нет)
				'Группы для уведомлений',     	// Название над полем (Label)
				'Назначения по умолчанию для отчётов и уведомлений. Формат: -100123,-100456:42,789012',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$value_destinations,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'settings_scenario' . $id_scenario,           // Название формы (атрибут form)
				'destinations',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);

			// инпут Google Credentials (JSON)
			$google_credentials = $this->viewTextarea(
				'google_credentials',
				true,
				12,
				0,
				3,
				'settings_scenario' . $id_scenario,
				'google_credentials',
				false,
				'Google Service Account Credentials (JSON)',
				'Создайте сервисный аккаунт в Google Cloud Console и вставьте сюда его JSON-ключ.',
				'Вставьте содержимое JSON-файла сервисного аккаунта Google',
				'',
				'font-monospace',
				false,
				'',
				'return',
				$value_google_credentials
			);

			// инпут Google Location
			$google_location_input = $this->viewInput(
				'google_location',      	        // $id_input
				true,			// row включен
				12,           			            // $col
				0,        				            // $offset
				false,      		                    // $required
				'Google API Location',     	        // $label
				'Регион API (например: global, europe-west3). По умолчанию global', // $small
				'global',   		            // $placeholder
				'',      		            // $position
				'',        			            // $class
				false,      		            // $disabled
				$value_google_location,             // $value
				'text',          		            // $type
				'text-muted',                       // $text
				'return',				            // $view_or_return
				'settings_scenario' . $id_scenario,   // $form
				'google_location',    	            // $name
				50      				            // $maxlength
			);

			// Checkbox для save_all_steps_to_history
			$checked_save_all_steps_to_history = ($value_save_all_steps_to_history == 1) ? 'checked' : '';
			$save_all_steps_to_history_checkbox = $this->viewCheckbox(
				12,                                          // $col - ширина колонки
				0,                                           // $offset - смещение
				'save_all_steps_to_history',                 // $name - имя чекбокса
				'settings_scenario' . $id_scenario,            // $form - ID формы
				'Сохранять все шаги в историю',              // $label - текст рядом с чекбоксом
				'save_all_steps_to_history' . $id_scenario,    // $id - ID чекбокса
				'1',                                         // $value - значение
				'',                                          // $class - дополнительные классы
				$checked_save_all_steps_to_history,          // $checked - 'checked' если выбран
				'return'                                     // $viewOrReturn - вернуть строку
			);
			// Добавляем helptext после checkbox
			$save_all_steps_to_history_checkbox = str_replace(
				'</div></div>',
				'<small class="form-text text-muted d-block mt-1">Если включено, все шаги будут сохраняться в историю. Если выключено, сохраняются только шаги с действием "Сохранить ответ пользователя".</small></div></div>',
				$save_all_steps_to_history_checkbox
			);

			// Checkbox + destinations for forward_user_messages
			$checked_forward_user_messages = ($value_forward_user_messages == 1) ? 'checked' : '';
			$forward_user_messages_checkbox = $this->viewCheckbox(
				12,                                          // $col - ширина колонки
				0,                                           // $offset - смещение
				'forward_user_messages',                     // $name - имя чекбокса
				'settings_scenario' . $id_scenario,            // $form - ID формы
				'Пересылать все сообщения пользователей в группу', // $label - текст рядом с чекбоксом
				'forward_user_messages' . $id_scenario,        // $id - ID чекбокса
				'1',                                         // $value - значение
				'',                                          // $class - дополнительные классы
				$checked_forward_user_messages,              // $checked - 'checked' если выбран
				'return'                                     // $viewOrReturn - вернуть строку
			);
			$forward_user_messages_checkbox = str_replace(
				'</div></div>',
				'<small class="form-text text-muted d-block mt-1">Сообщения в личке боту, которые не принял ни один блок (блок с кнопками, расписание, последний блок), пересылаются администраторам.</small></div></div>',
				$forward_user_messages_checkbox
			);
			$forward_user_messages_destinations = $this->viewInput(
				'forward_user_messages_destinations',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				false,      		// Атрибут required (обязательно к заполнению или нет)
				'Куда пересылать сообщения пользователей',     	// Название над полем (Label)
				'Формат: -100123,-100456:42. Пусто — «Группы для уведомлений»',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$value_forward_user_messages_destinations,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'settings_scenario' . $id_scenario,           // Название формы (атрибут form)
				'forward_user_messages_destinations',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);

			// Build custom variables section
			$custom_vars_html = '<div class="mb-4">';
			$custom_vars_html .= '<hr class="my-4">';
			$custom_vars_html .= '<h6 class="text-success mb-3"><i class="fa-solid fa-code me-2"></i>Пользовательские переменные</h6>';
			$custom_vars_html .= '<small class="form-text text-muted d-block mb-3">Создайте переменные для использования в сценарии через {variable_name}</small>';
			$custom_vars_html .= '<div id="custom-vars-list-' . $id_scenario . '">';

			// Add existing custom variables using viewInput()
			$var_meta = $all_settings['_var_meta'] ?? [];
			$var_index = 0;
			foreach ($all_settings as $key => $value) {
				if (!in_array($key, $known_system_keys)) {
					$comment = $var_meta[$key]['comment'] ?? '';
					$hide_from_list = !empty($var_meta[$key]['hide_from_list']);

					$custom_vars_html .= '<div class="mb-2 custom-var-row border border-secondary rounded p-2">';
					$custom_vars_html .= '<div class="input-group input-group-sm mb-1">';

					// Key input
					$custom_vars_html .= $this->viewInput(
						'custom_var_key_' . $id_scenario . '_' . $key,
						false,
						false,
						0,
						false,
						'',
						'',
						'variable_name',
						'',
						'form-control-sm',
						false,
						$key,
						'text',
						'',
						'return',
						'settings_scenario' . $id_scenario,
						'custom_var_keys[' . $var_index . ']',
						100
					);

				// Value textarea
				$custom_vars_html .= $this->viewTextarea(
					'custom_var_value_' . $id_scenario . '_' . $key, // ID элемента
					false, 			// row включен
					false, 			// col
					0, 	  		// offset
					2, 			// rows
					'settings_scenario' . $id_scenario, 	// form
					'custom_var_values[' . $var_index . ']', // name
					false,	 		// required
					'',  				// label
					'', 			// small
					'value', 		// placeholder
					'', 				// position
					'form-control-sm', 	// class
					false, 		// disabled
					'',
					'return',
					$value
					);

					// Delete button
					$custom_vars_html .= '<button type="button" class="btn btn-outline-danger btn-sm delete-var-btn"><i class="fa-solid fa-trash"></i></button>';

					$custom_vars_html .= '</div>'; // Close input-group

					// Comment + hide-from-list checkbox
					$custom_vars_html .= '<div class="input-group input-group-sm">';
					$custom_vars_html .= '<span class="input-group-text">Комментарий</span>';
					$custom_vars_html .= '<textarea class="form-control form-control-sm" name="custom_var_comments[' . $var_index . ']" form="settings_scenario' . $id_scenario . '" placeholder="Пояснение (необязательно)" maxlength="255" rows="1">' . htmlspecialchars($comment) . '</textarea>';
					$custom_vars_html .= '<span class="input-group-text"><input class="form-check-input mt-0" type="checkbox" name="custom_var_hide_from_list[' . $var_index . ']" form="settings_scenario' . $id_scenario . '" value="1" title="Скрыть из /list_settings"' . ($hide_from_list ? ' checked' : '') . '></span>';
					$custom_vars_html .= '<span class="input-group-text">Скрыть из /list_settings</span>';
					$custom_vars_html .= '</div>'; // Close comment row

					$custom_vars_html .= '</div>'; // Close custom-var-row
					$var_index++;
				}
			}

			$custom_vars_html .= '</div>'; // Close list
			$custom_vars_html .= '<button type="button" class="btn btn-secondary btn-sm mt-2 add-var-btn" data-scenario="' . $id_scenario . '"><i class="fa-solid fa-plus me-1"></i>Добавить переменную</button>';

			// Bulk import (CSV / Google Sheets): fills the rows above, saved with the regular submit button
			$custom_vars_html .= '
			<div class="mt-2" id="import-vars-' . $id_scenario . '">
				<button type="button" class="btn btn-outline-secondary btn-sm import-csv-btn"><i class="fa-solid fa-file-csv me-1"></i>Импорт из CSV</button>
				<button type="button" class="btn btn-outline-secondary btn-sm import-sheets-toggle"><i class="fa-solid fa-table me-1"></i>Импорт из Google Sheets</button>
				<input type="file" class="d-none import-csv-file" accept=".csv,.txt,text/csv">
				<div class="input-group input-group-sm mt-2 d-none import-sheets-form">
					<input type="text" class="form-control import-sheets-id" placeholder="ID или ссылка на таблицу">
					<input type="text" class="form-control import-sheets-name" placeholder="Лист (по умолчанию Sheet1)">
					<button type="button" class="btn btn-secondary import-sheets-run">Загрузить</button>
				</div>
				<small class="form-text text-muted d-block mt-1">Колонки: имя, значение, комментарий, скрыть (1/да). Первая строка может быть заголовком. Существующие переменные с тем же именем обновляются, остальные не меняются. Для Google Sheets откройте таблицу для email сервисного аккаунта (или для всех по ссылке); используется ключ, сохранённый в настройках.</small>
				<div class="small mt-1 import-result"></div>
			</div>';
			$custom_vars_html .= '</div>'; // Close section

			// JavaScript for dynamic add/remove
			$custom_vars_html .= '
			<script>
			(function() {
				const sid = ' . $id_scenario . ';
				const list = document.getElementById("custom-vars-list-" + sid);
				const addBtn = document.querySelector(\'.add-var-btn[data-scenario="\' + sid + \'"]\');
				let nextIndex = list ? list.querySelectorAll(".custom-var-row").length : 0;

				function addRow(key, value, comment, hidden) {
					const idx = nextIndex++;
					const row = document.createElement("div");
					row.className = "mb-2 custom-var-row border rounded p-2";
					row.innerHTML = `
								<div class="input-group input-group-sm mb-1">
									<input class="form-control form-control-sm" type="text" name="custom_var_keys[${idx}]" placeholder="variable_name" maxlength="100" form="settings_scenario' . $id_scenario . '">
									<textarea class="form-control form-control-sm" name="custom_var_values[${idx}]" placeholder="value" rows="2" form="settings_scenario' . $id_scenario . '"></textarea>
									<button type="button" class="btn btn-outline-danger btn-sm delete-var-btn"><i class="fa-solid fa-trash"></i></button>
								</div>
								<div class="input-group input-group-sm">
									<span class="input-group-text">Комментарий</span>
									<textarea class="form-control form-control-sm" name="custom_var_comments[${idx}]" placeholder="Пояснение (необязательно)" maxlength="255" rows="1" form="settings_scenario' . $id_scenario . '"></textarea>
									<span class="input-group-text"><input class="form-check-input mt-0" type="checkbox" name="custom_var_hide_from_list[${idx}]" value="1" title="Скрыть из /list_settings" form="settings_scenario' . $id_scenario . '"></span>
									<span class="input-group-text">Скрыть из /list_settings</span>
								</div>
						`;
					// Values go through .value, never innerHTML
					row.querySelector("input[name^=custom_var_keys]").value = key || "";
					row.querySelector("textarea[name^=custom_var_values]").value = value || "";
					row.querySelector("textarea[name^=custom_var_comments]").value = comment || "";
					row.querySelector("input[type=checkbox]").checked = !!hidden;
					list.appendChild(row);
					return row;
				}

				if (addBtn) {
					addBtn.addEventListener("click", function(e) {
						e.preventDefault();
						addRow();
					});
				}

				// --- Bulk import: merge rows into the form (same name = update, new name = add) ---
				const importBox = document.getElementById("import-vars-" + sid);
				if (importBox && list) {
					const csvBtn = importBox.querySelector(".import-csv-btn");
					const csvFile = importBox.querySelector(".import-csv-file");
					const sheetsToggle = importBox.querySelector(".import-sheets-toggle");
					const sheetsForm = importBox.querySelector(".import-sheets-form");
					const resultBox = importBox.querySelector(".import-result");

					function showResult(html, isError) {
						resultBox.className = "small mt-1 import-result " + (isError ? "text-danger" : "text-success");
						resultBox.innerHTML = html;
					}

					function escapeHtml(s) {
						return String(s).replace(/[&<>"]/g, c => ({"&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;"}[c]));
					}

					function applyImport(data) {
						const existing = {};
						list.querySelectorAll(".custom-var-row").forEach(function(row) {
							const key = row.querySelector("input[name^=custom_var_keys]").value.trim();
							if (key) existing[key] = row;
						});

						let added = 0, updated = 0;
						data.rows.forEach(function(item) {
							const row = existing[item.name];
							if (row) {
								row.querySelector("textarea[name^=custom_var_values]").value = item.value;
								row.querySelector("textarea[name^=custom_var_comments]").value = item.comment;
								row.querySelector("input[type=checkbox]").checked = item.hidden;
								updated++;
							} else {
								existing[item.name] = addRow(item.name, item.value, item.comment, item.hidden);
								added++;
							}
						});

						let html = "Добавлено: " + added + ", обновлено: " + updated + ", пропущено: " + data.skipped.length + ". Нажмите «Выполнить», чтобы сохранить.";
						if (data.skipped.length) {
							html += "<br>Пропущены: " + data.skipped.map(s => "строка " + s.row + " (" + escapeHtml(s.reason) + ")").join(", ");
						}
						showResult(html, false);
					}

					function runImport(formData) {
						formData.append("id_scenario", sid);
						showResult("Загрузка...", false);
						fetch("/processing/scenarios/importSettingsVars.php", {method: "POST", body: formData})
							.then(r => r.json())
							.then(function(data) {
								if (data.status === "success") applyImport(data);
								else showResult(escapeHtml(data.message || "Ошибка импорта"), true);
							})
							.catch(function() { showResult("Ошибка соединения", true); });
					}

					csvBtn.addEventListener("click", function() { csvFile.click(); });
					csvFile.addEventListener("change", function() {
						if (!csvFile.files.length) return;
						const fd = new FormData();
						fd.append("source", "csv");
						fd.append("csvFile", csvFile.files[0]);
						csvFile.value = "";
						runImport(fd);
					});

					sheetsToggle.addEventListener("click", function() { sheetsForm.classList.toggle("d-none"); });
					importBox.querySelector(".import-sheets-run").addEventListener("click", function() {
						const fd = new FormData();
						fd.append("source", "sheets");
						fd.append("spreadsheet", importBox.querySelector(".import-sheets-id").value);
						fd.append("sheet", importBox.querySelector(".import-sheets-name").value);
						runImport(fd);
					});
				}

				if (list) {
					list.addEventListener("click", function(e) {
						if (e.target.closest(".delete-var-btn")) {
							e.preventDefault();
							e.target.closest(".custom-var-row").remove();
						}
					});
				}
			})();
			</script>';

			// модальное окно НАСТРОЙКИ (chat_id группы, chat_id ЛС и т.д.)
			$this->view_modal_icon_button(
				'fa fa-cog',           // Иконка
				'success',                // Цвет
				'settings_scenario.' . $id_scenario,           // ID модалки
				'Настройки сценария [' . $id_scenario . '] ' . $name,          // Заголовок
				($allowed['owner_settings'] ? $administrators : '') . $destinations . ($allowed['owner_settings'] ? $google_credentials : '') . $google_location_input . $save_all_steps_to_history_checkbox . $forward_user_messages_checkbox . $forward_user_messages_destinations . $custom_vars_html, // Содержимое

				'<form method="POST" action="/siteRouter.php?page=settings_scenario" id = "settings_scenario' . $id_scenario . '">
						<input type="hidden" name="id_scenario" value="' . $id_scenario . '">
						<input type="hidden" name="id_bot" value="' . $id_bot . '">
						<button type="submit" class="btn btn-success" name = "settings_scenario" form = "settings_scenario' . $id_scenario . '">Выполнить</button>
					</form>',
				'Настройки сценария',           // Подсказка при наведении 
				false
			);			// модальное окно Редактировать сценарий
			$this->view_modal_icon_button(
				'bi bi-pencil-square',           // Иконка
				'success',                // Цвет
				'redact_scenario.' . $id_scenario,           // ID модалки
				'Редактировать сценарий',          // Заголовок
				"Перейти к редактированию сценария <b>[$id_scenario] $name </b>?",  // Содержимое

				'<a href="/controllers/scenarios/scenarioController.php?id_scenario=' . $id_scenario . '" class="btn btn-primary">Редактировать</a>',
				'Редактировать сценарий',           // Подсказка при наведении 
				false,
				'xl'
			);

			// модальное окно Клонировать сценарий
			$this->view_modal_icon_button(
				'bi bi-files',           // Иконка
				'success',                // Цвет
				'clone_scenario.' . $id_scenario,           // ID модалки
				'Клонировать сценарий',          // Заголовок
				"Вы действительно хотите Клонировать сценарий <b>[$id_scenario] $name </b>?",  // Содержимое

				'<form method="POST" action="/siteRouter.php?page=clone_scenario" id = "clone_scenario' . $id_scenario . '">
							<input type="hidden" name="id_scenario" value="' . $id_scenario . '">
							<button type="submit" class="btn btn-success" name = "clone_scenario" form = "clone_scenario' . $id_scenario . '">Клонировать</button>
						</form>',
				'Клонировать сценарий',           // Подсказка при наведении 
				false
			);

			// модальное окно Удалить сценарий
			if ($allowed['delete']) $this->view_modal_icon_button(
				'bi bi-trash',           // Иконка
				'danger',                // Цвет
				'delete_scenario.' . $id_scenario,           // ID модалки
				'Удалить сценарий',          // Заголовок
				"Вы действительно хотите удалить сценарий <b>[$id_scenario] $name </b>?",  // Содержимое

				'<form method="POST" action="/siteRouter.php?page=delete_scenario" id = "delete_scenario' . $id_scenario . '">
							<input type="hidden" name="id_scenario" value="' . $id_scenario . '">
							<button type="submit" class="btn btn-danger" name = "delete_scenario" form = "delete_scenario' . $id_scenario . '">Удалить</button>
						</form>',
				'Удалить сценарий',           // Подсказка при наведении 
				false
			);

			echo '		
				</td>
				
            </tr>';
		}

		// Закрываем таблицу и контейнер
		echo '
				<tr id="scenario-tabs-empty" style="display: none;">
					<td colspan="5" class="text-center text-muted py-4">Во вкладке пока нет сценариев. Перетащите сюда сценарий за <i class="bi bi-grip-vertical"></i> или создайте новый.</td>
				</tr>
            </tbody>
        </table>
				</div>
    </div>';

		// Скрипт вкладок: фильтр, создание (+), переименование (двойной клик), закрытие (×),
		// перенос сценария перетаскиванием на вкладку или через меню. Сохраняет через processing/scenarios/scenarioTabs.php
		$tabs_json = json_encode(
			array_map(fn($tab) => ['id_tab' => (string)(int)$tab['id_tab'], 'name' => $tab['name'], 'system' => $tab['system_key'] ?? null], $tabs),
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		);
		$tabs_script = <<<'JS'
	const API = "/processing/scenarios/scenarioTabs.php";
	const strip = document.getElementById("scenario-tabs");
	const rows = Array.from(document.querySelectorAll("tr[data-scenario-id]"));
	const emptyRow = document.getElementById("scenario-tabs-empty");

	const addBtn = document.createElement("button");
	addBtn.type = "button";
	addBtn.className = "scenario-tab-add";
	addBtn.title = "Новая вкладка";
	addBtn.textContent = "+";

	// "all" — все сценарии, "none" — без вкладки, иначе id вкладки
	let active = localStorage.getItem("scenariosTab") || "all";
	if (active !== "none" && !tabs.some(t => t.id_tab === active)) active = "all";

	function api(data) {
		const fd = new FormData();
		Object.entries(data).forEach(([k, v]) => fd.append(k, v));
		return fetch(API, {method: "POST", body: fd})
			.then(r => r.json().catch(() => ({message: "Ошибка сервера"})))
			.then(res => {
				if (res.status !== "success") throw new Error(res.message || "Ошибка");
				return res;
			})
			.catch(e => {
				alert(e instanceof TypeError ? "Ошибка соединения" : e.message);
				throw e;
			});
	}

	// иконки системных вкладок (Scenarios::SYSTEM_TABS): их нельзя закрыть и переименовать
	const SYSTEM_ICONS = {templates: "bi-collection"};

	function tabEl(key, name, closable, icon) {
		const el = document.createElement("div");
		el.className = "scenario-tab";
		el.setAttribute("role", "tab");
		el.tabIndex = 0;
		el.dataset.tab = key;
		if (icon) {
			const i = document.createElement("i");
			i.className = "bi " + icon;
			el.append(i);
		}
		const label = document.createElement("span");
		label.className = "scenario-tab-name";
		label.textContent = name;
		const count = document.createElement("span");
		count.className = "scenario-tab-count";
		el.append(label, count);
		if (closable) {
			el.title = "Двойной клик — переименовать";
			const close = document.createElement("button");
			close.type = "button";
			close.className = "scenario-tab-close";
			close.title = "Закрыть вкладку (сценарии останутся в «Без вкладки»)";
			close.textContent = "×";
			el.append(close);
		}
		return el;
	}

	function render() {
		strip.replaceChildren(
			tabEl("all", "Все"),
			tabEl("none", "Без вкладки"),
			...tabs.map(t => tabEl(t.id_tab, t.name, canEditTabs && !t.system, SYSTEM_ICONS[t.system])),
			addBtn
		);
		refresh();
	}

	// счетчики, активная вкладка и видимость строк
	function refresh() {
		strip.querySelectorAll(".scenario-tab").forEach(el => {
			const key = el.dataset.tab;
			el.classList.toggle("active", key === active);
			el.setAttribute("aria-selected", key === active);
			el.querySelector(".scenario-tab-count").textContent = rows.filter(r => key === "all" || r.dataset.tab === key).length;
		});
		let visible = 0;
		rows.forEach(r => {
			const show = active === "all" || r.dataset.tab === active;
			r.style.display = show ? "" : "none";
			if (show) visible++;
		});
		emptyRow.style.display = visible ? "none" : "";
		// новый сценарий создается в открытой вкладке (поле в модалке «Создать», она выводится после таблицы)
		const createTabInput = document.getElementById("create-scenario-tab");
		if (createTabInput) createTabInput.value = (active === "all" || active === "none") ? "" : active;
		localStorage.setItem("scenariosTab", active);
	}

	// поле названия прямо во вкладке: Enter или клик мимо — сохранить, Esc — отменить
	function editName(el, initial, onSave, onCancel) {
		const input = document.createElement("input");
		input.maxLength = 100;
		input.value = initial;
		input.placeholder = "Название вкладки";
		el.querySelector(".scenario-tab-name").replaceWith(input);
		input.focus();
		input.select();
		let done = false;
		function finish(save) {
			if (done) return;
			done = true;
			const name = input.value.trim();
			if (save && name !== "" && name !== initial) onSave(name);
			else onCancel();
		}
		input.addEventListener("keydown", e => {
			e.stopPropagation();
			if (e.key === "Enter") finish(true);
			if (e.key === "Escape") finish(false);
		});
		input.addEventListener("blur", () => finish(true));
		input.addEventListener("click", e => e.stopPropagation());
		input.addEventListener("dblclick", e => e.stopPropagation());
	}

	function startCreate() {
		const el = tabEl("new", "", false);
		el.classList.add("active");
		strip.insertBefore(el, addBtn);
		editName(el, "", name => {
			api({action: "create", name: name})
				.then(res => {
					tabs.push({id_tab: String(res.id_tab), name: res.name});
					active = String(res.id_tab);
					render();
				})
				.catch(render);
		}, render);
	}

	function startRename(el) {
		const tab = tabs.find(t => t.id_tab === el.dataset.tab);
		editName(el, tab.name, name => {
			api({action: "rename", id_tab: tab.id_tab, name: name})
				.then(res => { tab.name = res.name; render(); })
				.catch(render);
		}, render);
	}

	function closeTab(key) {
		const tab = tabs.find(t => t.id_tab === key);
		const count = rows.filter(r => r.dataset.tab === key).length;
		if (count && !confirm(`Закрыть вкладку «${tab.name}»? Сценарии (${count}) не удалятся, они перейдут в «Без вкладки».`)) return;
		api({action: "delete", id_tab: key})
			.then(() => {
				tabs.splice(tabs.indexOf(tab), 1);
				rows.forEach(r => { if (r.dataset.tab === key) r.dataset.tab = "none"; });
				if (active === key) active = "all";
				render();
			})
			.catch(() => {});
	}

	function move(row, key) {
		if (row.dataset.tab === key) return;
		api({action: "move", id_scenario: row.dataset.scenarioId, id_tab: key === "none" ? "" : key})
			.then(() => {
				row.dataset.tab = key;
				refresh();
				row.classList.remove("moved");
				void row.offsetWidth; // перезапуск анимации подсветки
				row.classList.add("moved");
			})
			.catch(() => {});
	}

	// --- клики по полоске вкладок ---
	addBtn.addEventListener("click", startCreate);
	strip.addEventListener("click", e => {
		const el = e.target.closest(".scenario-tab");
		if (!el || el.dataset.tab === "new") return;
		if (e.target.closest(".scenario-tab-close")) {
			closeTab(el.dataset.tab);
			return;
		}
		active = el.dataset.tab;
		refresh();
	});
	strip.addEventListener("keydown", e => {
		const el = e.target.closest(".scenario-tab");
		if (el && el.dataset.tab !== "new" && (e.key === "Enter" || e.key === " ")) {
			e.preventDefault();
			active = el.dataset.tab;
			refresh();
		}
	});
	strip.addEventListener("dblclick", e => {
		const el = e.target.closest(".scenario-tab");
		if (el && tabs.some(t => t.id_tab === el.dataset.tab && !t.system) && !e.target.closest(".scenario-tab-close")) startRename(el);
	});

	// --- перетаскивание сценария за ручку на вкладку ---
	let dragRow = null;
	function clearDropTargets() {
		strip.querySelectorAll(".drop-target").forEach(x => x.classList.remove("drop-target"));
	}
	document.querySelectorAll(".scenario-drag").forEach(handle => {
		handle.addEventListener("dragstart", e => {
			dragRow = handle.closest("tr");
			e.dataTransfer.effectAllowed = "move";
			e.dataTransfer.setData("text/plain", dragRow.dataset.scenarioId);
			e.dataTransfer.setDragImage(dragRow, 20, 20);
			dragRow.classList.add("dragging");
		});
		handle.addEventListener("dragend", () => {
			if (dragRow) dragRow.classList.remove("dragging");
			dragRow = null;
			clearDropTargets();
		});
	});
	function dropTab(e) {
		const el = dragRow && e.target.closest(".scenario-tab");
		return el && el.dataset.tab !== "all" && el.dataset.tab !== "new" ? el : null;
	}
	strip.addEventListener("dragover", e => {
		const el = dropTab(e);
		if (!el) return;
		e.preventDefault();
		e.dataTransfer.dropEffect = "move";
		if (!el.classList.contains("drop-target")) {
			clearDropTargets();
			el.classList.add("drop-target");
		}
	});
	strip.addEventListener("dragleave", e => {
		if (!strip.contains(e.relatedTarget)) clearDropTargets();
	});
	strip.addEventListener("drop", e => {
		const el = dropTab(e);
		if (!el) return;
		e.preventDefault();
		clearDropTargets();
		move(dragRow, el.dataset.tab);
	});

	// --- меню «Переместить во вкладку» в колонке действий ---
	document.addEventListener("show.bs.dropdown", e => {
		const menu = e.target.parentElement.querySelector(".scenario-move-menu");
		if (!menu) return;
		const row = e.target.closest("tr");
		const header = document.createElement("li");
		header.innerHTML = '<h6 class="dropdown-header">Переместить во вкладку</h6>';
		const items = [["none", "Без вкладки"]].concat(tabs.map(t => [t.id_tab, t.name]));
		menu.replaceChildren(header, ...items.map(([key, name]) => {
			const li = document.createElement("li");
			const btn = document.createElement("button");
			btn.type = "button";
			btn.className = "dropdown-item" + (row.dataset.tab === key ? " active" : "");
			btn.textContent = name;
			btn.addEventListener("click", () => move(row, key));
			li.append(btn);
			return li;
		}));
		if (!tabs.length) {
			const hint = document.createElement("li");
			hint.innerHTML = '<span class="dropdown-item-text text-muted small">Создайте вкладку кнопкой +</span>';
			menu.append(hint);
		}
	});

	render();
	document.addEventListener("DOMContentLoaded", refresh);
JS;
		echo '
		<script>
		(function() {
			const tabs = ' . $tabs_json . ';
			const canEditTabs = ' . json_encode((bool)$allowed['tabs']) . ';
' . $tabs_script . '
		})();
		</script>';
	}

	// универсальный метод для вывода любой таблицы с любыми данными 
	function viewAnyTable(
		$table,			// название таблицы
		$namesColumns	// имена колонок 
	) {
		/*
			массив с данными из таблицы которые нужно вывести 
			массив с названиями колонок в таблице 
			Массив с именами столбцов на русском 
			массив с порядковыми номерами столбцов 
			массив с колонками которые нужно или не нужно показывать 
			заголовок таблицы 
			массив со стилями таблицы, отступами, сколько в сетке блоков занимает, цвет и т.д. 
			добавлять или не добавлять первой колонкой чекбоксы для выбора каждой строки 
		*/
	}

	// подменю слева в виде list  
	function viewList()
	{
		print '
        <div class="list-group">
            <form method="post" action="/controllers/modules/schedules/schedulesListController.php">
                <button type="submit" class="list-group-item list-group-item-action">Расписание</button>
            </form>
			<form method="post" action="/controllers/modules/bulk_messages/bulkMessagesListController.php">
				<button type="submit" class="list-group-item list-group-item-action">Рассылки</button>
			
        </div>
    ';
	}

	/**
	 * Генерация формы загрузки файла на Bootstrap 5.3
	 */
	function viewUploadForm(
		$col,            // ширина колонки (например, 6)
		$offset,         // смещение колонки (например, 3)
		$form,         // ID формы
		$inputName,      // name поля input
		$labelText,      // текст лейбла  
		$viewOrReturn    // 'view' или 'return'
	) {
		// Класс смещения колонки
		$offsetClass = $offset > 0 ? ' offset-md-' . intval($offset) : '';

		$form = '
		<div class="col-md-' . intval($col) . $offsetClass . '">
			<div class="mb-3">
					<label for="' . htmlspecialchars($inputName) . '" class="form-label">' . htmlspecialchars($labelText) . '</label>
					<input 
					class="form-control" 
					type="file" 
					id="' . htmlspecialchars($inputName) . '" 
					name="' . htmlspecialchars($inputName) . '" 
					form="' . htmlspecialchars($form) . '"
					required>
			</div>  
		</div>
		';

		if ($viewOrReturn === 'return') {
			return $form;
		} else {
			echo $form;
		}
	}

	// чекбокс 
	/**
	 * Генерация чекбокса с Bootstrap 5.3
	 */
	function viewCheckbox(
		$col,             // ширина колонки (например, 4)
		$offset,          // смещение колонки (например, 2)
		$name,            // имя чекбокса
		$form,            // ID формы
		$label,           // текст рядом с чекбоксом
		$id,              // ID чекбокса
		$value,           // значение
		$class,           // дополнительные классы
		$checked,         // 'checked' если выбран
		$viewOrReturn     // 'view' или 'return'
	) {
		// offset через offset-md-* (Bootstrap 5.3)
		$offsetClass = $offset > 0 ? ' offset-md-' . intval($offset) : '';

		$check = '
			<div class="col-md-' . intval($col) . $offsetClass . '">
				<div class="form-check">
					<input 
						class="form-check-input ' . htmlspecialchars($class) . '" 
						type="checkbox" 
						id="' . htmlspecialchars($id) . '" 
						name="' . htmlspecialchars($name) . '" 
						form="' . htmlspecialchars($form) . '" 
						value="' . htmlspecialchars($value) . '" 
						' . $checked . '
					>
					<label class="form-check-label" for="' . htmlspecialchars($id) . '">
						' . htmlspecialchars($label) . '
					</label>
				</div>
			</div>
		';

		if ($viewOrReturn === 'return') {
			return $check;
		} else {
			echo $check;
		}
	}

	// вывести массив со сценарием 
	function  viewScenario(
		$DataScenario 			// массив СО СЦЕНАРИЯМИ
	) {
		// проверяем массив 
		if (!empty($DataScenario)) {
			echo '<pre>';
			print_r($DataScenario);
			echo '</pre>';
		}
	}

	/*****************************************************************************************************************
											ТАБЛИЦА С ИСТОРИЕЙ АНКЕТИРОВАНИЯ
	 *****************************************************************************************************************/
	function viewAnketsTable(
		$AllAnketsByIdBot
	) {
		// Если массив с данными пуст, ничего не выводим и выходим из функции
		if (empty($AllAnketsByIdBot)) {
			return;
		}

		// Выводим основной HTML-контейнер, который обеспечивает прокрутку и содержит таблицу.
		echo '
		<div class="sticky-table-container border rounded shadow mb-4"> 
			
			<table class="table table-bordered mb-0">
				
				<!-- Заголовок таблицы. Стили для него (включая "прилипание") применяются из CSS -->
				<thead>
					<tr>
						<th class="px-3">Шаг</th> 
						<th class="px-3">Ответ</th>
					</tr>
				</thead>

				<tbody>
		';

		// Начинаем перебирать все строки с ответами в цикле
		foreach ($AllAnketsByIdBot as $row) {

			// --- 1. ПОДГОТОВКА ДАННЫХ ---

			// Безопасно получаем все нужные данные из текущей строки массива
			$id              = isset($row['id']) ? htmlspecialchars($row['id']) : '';
			$id_user         = isset($row['id_user']) ? htmlspecialchars($row['id_user']) : '';
			$id_bot          = isset($row['id_bot']) ? htmlspecialchars($row['id_bot']) : '';
			$id_scenario     = isset($row['id_scenario']) ? htmlspecialchars($row['id_scenario']) : '';
			$module_key      = isset($row['module_key']) ? htmlspecialchars($row['module_key']) : '';
			$module_id       = isset($row['module_id']) ? htmlspecialchars($row['module_id']) : '';
			$chat_id         = isset($row['chat_id']) ? htmlspecialchars($row['chat_id']) : '';
			$type_text       = isset($row['type_text']) ? htmlspecialchars($row['type_text']) : '';
			$id_info_block   = isset($row['id_info_block']) ? htmlspecialchars($row['id_info_block']) : '';
			$state_key       = isset($row['state_key']) ? htmlspecialchars($row['state_key']) : '';
			$text_info_block = isset($row['text_info_block']) ? $row['text_info_block'] : ''; // Исходный текст вопроса
			$text_answer     = isset($row['text_answer']) ? htmlspecialchars($row['text_answer']) : ''; // Текст ответа
			$answer          = isset($row['answer']) ? htmlspecialchars($row['answer']) : '';
			$score           = isset($row['score']) ? htmlspecialchars($row['score']) : '';
			$date_time_created = isset($row['date_time_created']) ? htmlspecialchars($row['date_time_created']) : '';
			$num_try         = isset($row['num_try']) ? htmlspecialchars($row['num_try']) : '';


			// Извлекаем чистый текст вопроса из тегов <b>...</b>
			$extracted_text = '';
			if (preg_match('/<b>(.*?)<\/b>/s', $text_info_block, $matches)) {
				$extracted_text = $matches[1];
			} else {
				// Если тегов нет, экранируем исходную строку для безопасности
				$extracted_text = htmlspecialchars($text_info_block);
			}

			// --- 2. ЛОГИКА ОТОБРАЖЕНИЯ ---

			// Инициализируем переменную для CSS-класса строки.
			$row_class = '';
			$phone_pattern = '/телефон/iu'; // Проверка на слово "телефон"

			if (preg_match($phone_pattern, $extracted_text)) {
				// Если совпадение найдено — присваиваем класс для фона строки
				$row_class = 'table-success'; // Вы просили зеленый фон в последнем коде
			}

			// Определяем иконку и СТИЛЬ ТЕКСТА в зависимости от балла
			$scoreEmodji = '';
			if (is_numeric($score)) {
				if ($score < 0) {
					// Ставим красный крестик
					$scoreEmodji = '<i class="bi bi-x-lg text-danger bi-bold"></i>';

					// === ИЗМЕНЕНИЕ ЗДЕСЬ ===
					// Оборачиваем текст ответа в тег для жирности и красного цвета
					$text_answer = '<b class="text-danger">' . $text_answer . '</b>';
				}
				if ($score >= 0) {
					// Ставим зеленую галочку
					$scoreEmodji = '<i class="bi bi-check-lg text-success bi-bold"></i>';
				}
			}

			// --- 3. ВЫВОД СТРОКИ ТАБЛИЦЫ (TR) ---

			// Выводим HTML-код строки, подставляя переменные
			echo '	
				<tr class="' . $row_class . '"> 
					<td class="px-3">' . $extracted_text . '</td> 
					<td class="px-3">' . $scoreEmodji . ' ' . $text_answer . ' [Балл ' . $score . '] [Дата ' . $date_time_created . ']</td>
				</tr>';
		}

		// Закрываем теги tbody, table и div
		echo '
				</tbody>
			</table>
		</div>';
	}

	/**
	 * Генерирует HTML-код select (выпадающий список) с Bootstrap 5.3
	 *
	 */
	public function ViewUniversalSelect(
		$form,						//
		$name, 						//
		$MassOpinions = [], 		//
		$selected = null, 			//
		$label = null,				// 
		$gridClasses = 'col-12'     // Количество колонок, по умолчанию 12 (вся ширина)
	) {
		// Формируем классы для внешнего div.
		// htmlspecialchars используется для безопасности, чтобы предотвратить XSS-атаки.
		$wrapperClasses = htmlspecialchars($gridClasses) . ' mb-3';

		// Начинаем формировать HTML с правильными классами
		$html = '<div class="' . $wrapperClasses . '">';

		// Добавляем label, если задан
		if ($label) {
			$html .= '<label for="' . htmlspecialchars($name) . '" class="form-label fw-bold">'
				. htmlspecialchars($label)
				. '</label>';
		}

		// Начало тега select
		$html .= '  <select
					id="' . htmlspecialchars($name) . '"
					name="' . htmlspecialchars($name) . '"
					class="form-select"
					form="' . htmlspecialchars($form) . '"
					>';

		// Проверяем, есть ли опции вообще
		if (empty($MassOpinions)) {
			// Можно вернуть пустой селект или добавить заглушку
			$html .= '<option value="">Нет данных</option>';
		} else {
			// Добавляем каждую опцию
			foreach ($MassOpinions as $row) {
				// Предполагаем, что в массиве есть ключи 'id' для значения и 'Opinion' для текста.
				// Это исправляет ошибку с неопределенной переменной $id_bot
				$optionValue = htmlspecialchars($row['id']);
				$optionText = htmlspecialchars($row['Opinion']);

				// Проверяем, нужно ли сделать эту опцию выбранной
				// Теперь параметр $selected используется по назначению!
				$isSelected = ($optionValue == $selected) ? ' selected' : '';

				$html .= '<option value="' . $optionValue . '"' . $isSelected . '>
					' . $optionText . '
					</option>';
			}
		}

		// Закрываем select и контейнер
		$html .= '</select>';
		$html .= '</div>';

		return $html;
	}
}