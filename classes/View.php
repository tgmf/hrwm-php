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
		$classnavbar
	) {
		echo '
	<nav class="' . $classnavbar . '">
		<div class="container-fluid">
	';

		// Бренд и бургер
		if ($brand_on_off == 'on') {
			echo '
			<a class="navbar-brand" href="' . $href_brand . '">' . $Navbar . '</a>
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

			$token = htmlspecialchars($row['token']);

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

				foreach ($timezones as $timezone) {
					// Фильтруем "служебные" и устаревшие идентификаторы
					if (preg_match('/^(America|Asia|Atlantic|Europe|Indian|Pacific)\//', $timezone)) {

						// Создаем объекты DateTimeZone и DateTime для получения смещения
						$tz = new DateTimeZone($timezone);
						$dt = new DateTime("now", $tz);

						// Получаем смещение в формате +HH:MM или -HH:MM
						$offset = $dt->format('P'); //

						// Формируем новую строку для значения (label) в селекте
						$label = $timezone . ' (GMT' . $offset . ')';

						// Ключ - сам идентификатор, значение - идентификатор + смещение
						$cities_for_select[$timezone] = $label;
					}
				}

				// Сортируем массив по ключам (идентификаторы часовых поясов)
				ksort($cities_for_select);

				// Теперь в $cities_for_select находится полный и отсортированный список
				// с указанием смещения GMT для каждого часового пояса.

				// селект часовых зон 	
				$timezones_bot = $this->viewSelectFromArray(
					'play_bot' . $id_bot,
					'timezones_bot',
					$cities_for_select, //$options = ['Asia/Almaty' => 'Asia/Almaty Алма-Ата, Казахстан +06:00'],   // ['value' => 'label']
					$zone,
					'Часовой пояс (обязательно для триггеров)',
					'UTC'
				);

				//if( $status === 'Подключен' ){$play_bot_disabled = 'disabled';} 
				$this->view_modal_icon_button(
					'bi bi-play-fill',           // Иконка
					'success',                // Цвет
					'play_bot_.' . $id_bot,           // ID модалки
					'Подключить бота',          // Заголовок
					$token_ınp_play_bot . $timezones_bot,  // Содержимое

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
					false,      // Атрибут disabled (отключено или нет)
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
		$typeTable				// basket or work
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
            <tr> 	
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
				<td>';

			// ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ модальное окно с кнопкой и иконкой  
			$this->view_modal_icon_button(
				'bi bi-eraser',           // Иконка
				'success',                // Цвет
				'delete_history_tg_user.' . $chat_id,           // ID модалки
				'Очистить историю взамодействия пользователя с ботом',          // Заголовок
				"Очистить историю взамодействия пользователя с ботом <b>$chat_id $first_name $last_name $display_username</b>?",  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php">
							<input type="hidden" name="id_bot_delete_history_tg_user" value="' . $id_bot . '"> 
							<input type="hidden" name="page" value="delete_history_tg_user"> 
							<input type="hidden" name="chat_id_delete_history_tg" value="' . $chat_id . '"> 
							<button type="submit" class="btn btn-success" name = "delete_history_tg_user">Очистить</button>
						</form>',
				'Очистить',           // Подсказка при наведении 
				false
			);

			// модальное окно с кнопкой и иконкой  
			$this->view_modal_icon_button(
				'bi bi-lock',           // Иконка
				'success',                // Цвет
				'lock_tg_user.' . $chat_id,           // ID модалки
				'Блокировка пользователя',          // Заголовок
				"Блокировать пользователя <b>$chat_id $first_name $last_name $display_username</b>?",  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php">
							<input type="hidden" name="id_bot_lock_tg_user" value="' . $id_bot . '"> 
							<input type="hidden" name="page" value="lock_tg_user"> 
							<input type="hidden" name="chat_id_lock_tg_user" value="' . $chat_id . '"> 
							<button type="submit" class="btn btn-success" name = "lock_tg_user">Подтвердить</button>
						</form>',
				'Блокировка',           // Подсказка при наведении 
				false
			);

			// модальное окно с кнопкой и иконкой  
			$this->view_modal_icon_button(
				'bi-list-ul',           // Иконка
				'success',                // Цвет
				'history_tg_user.' . $chat_id,           // ID модалки
				'История взаимодествия с пользователем',          // Заголовок
				"Перейти к истории взаимодействия с пользователем <b>$chat_id $first_name $last_name $display_username</b>?",  // Содержимое

				'<form method="GET" action="https://tgbot.tech/siteRouter.php">
							<input type="hidden" name="id_bot_history_tg_user" value="' . $id_bot . '"> 
							<input type="hidden" name="page" value="history_tg_user"> 
							<input type="hidden" name="chat_id_history_tg_user" value="' . $chat_id . '"> 
							<button type="submit" class="btn btn-success" name = "history_tg_user">Перейти</button>
						</form>',
				'История',           // Подсказка при наведении 
				false
			);

			echo '					
				</td>
            </tr>';
		}
		// Закрываем таблицу и контейнер
		echo '
            </tbody>
        </table>
    </div>';
	}

	/*****************************************************************************************************************
											ТАБЛИЦА С ИСТОРИЕЙ ВЗАИМОДЕЙСТВИЯ С ПОДПИСЧИКОМ
	 *****************************************************************************************************************/
	function viewHistoryTGUser(
		$MassHistoryData, 	// получить из истории взаимодействия пользователя ТГ данные по боту id_bot_history_tg_user и chat_id
		$header,				// заголовок
		$styleTread			// класс шапки таблицы table-success sticky-top
	) {
		// Проверяем, есть ли в массиве данные
		if (empty($MassHistoryData)) {
			// Если массив пустой — выводим сообщение об отсутствии данных

			return; // Выход из функции
		}
		// Начинаем вывод HTML-контейнера для таблицы

		echo '
			<div class="table-container border rounded shadow mb-4"> 

				<!-- Заголовок блока -->
				<div class="text-center p-3 border-bottom fw-bold"><h3>' . $header . '</h3></div>

				<!-- Прокручиваемая таблица -->
				<div class="table-wrapper" style="max-height: 650px; overflow-y: auto;">
					<table class="table table-hover table-bordered mb-0">
						<thead class="' . $styleTread . ' sticky-top bg-dark text-white">
						<tr> 
							<th>Вопрос</th>
							<th>Ответ</th>
							<th>Балл</th>
						</tr>
					</thead>
					<tbody>
		';

		// Проходимся по массиву
		foreach ($MassHistoryData as $row) {
			// Получаем значения полей, экранируем для безопасности (htmlspecialchars)
			// // id   
			// $id = htmlspecialchars($row['id']);
			// // id_user   
			// $id_user = htmlspecialchars($row['id_user']);
			// // id_bot   
			// $id_bot = htmlspecialchars($row['id_bot']);
			// // id_scenario   
			// $id_scenario = htmlspecialchars($row['id_scenario']);
			// // module_key   
			// $module_key = htmlspecialchars($row['module_key']);
			// // module_id   
			// $module_id = htmlspecialchars($row['module_id']);
			// // chat_id   
			// $chat_id = htmlspecialchars($row['chat_id']);
			// // type_text   
			// $type_text = htmlspecialchars($row['type_text']);
			// // id_info_block   
			// $id_info_block = htmlspecialchars($row['id_info_block']);
			// // state_key   
			// $state_key = htmlspecialchars($row['state_key']);

			// text_info_block   
			$text_info_block = $row['text_info_block'];
			//echo 'text_info_block '.$text_info_block.'<br>';

			// Ищем содержимое внутри тега <b>
			if (preg_match('/<b>(.*?)<\/b>/', $text_info_block, $matches)) {
				$text_info_block = trim($matches[1]); // $matches[1] содержит текст между <b> и </b>
			}

			// text_answer   
			$text_answer = $row['text_answer'];
			//echo 'text_answer '.$text_answer.'<br>';
			// Убираем \n (двойной обратный слэш)
			$text_answer = str_replace(["\\n", "\n"], '', $text_answer);
			$text_answer = str_replace(["\\"], '', $text_answer);

			// answer   
			$answer = $row['answer'];
			// score   
			$score = $row['score'];
			// date_time_created   
			$date_time_created = $row['date_time_created'];

			// Выводим одну строку таблицы с данными бота
			echo '	
            <tr> 
				<td>' . $text_info_block . '</td> 
				<td>' . $text_answer . '</td>  
				<td>' . $score . '</td> 
				 			 
            </tr>';
		}

		// Закрываем таблицу и контейнер
		echo '
				</tbody>
			</table>
		</div></div>';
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
		$typeTable				// 
	) {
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

		// Начинаем вывод HTML-контейнера для таблицы
		echo '
			<style>
			@media (min-width: 576px) {
				.modal-dialog {
					min-width: 75vw!important;
				}
			}
			</style>
			<div class="table-responsive border rounded shadow mb-4"> 
				<!-- Заголовок блока -->
				<div class="text-center p-3 border-bottom fw-bold"><h3>' . $header . '</h3></div>
				
				<!-- Начало таблицы -->
				<table class="table table-hover table-bordered mb-0">
					<!-- Заголовок таблицы -->
					<thead class="' . $styleTread . '">
						<tr>
							<th>Связанный бот</th>
							<th>Название сценария</th> 
							<th>Статус</th> 
							<th>Действия</th>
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
			// date_time_created   
			$date_time_created = htmlspecialchars($row['date_time_created']);
			$date_time_created =  formatHumanDate($date_time_created);

			// Load ALL settings from JSON column
			$settings_json = isset($row['settings']) ? $row['settings'] : '{}';
			$all_settings = json_decode($settings_json, true);
			if (!is_array($all_settings)) {
				$all_settings = [];
			}

			$known_system_keys = ['chat_ids', 'group_chat_id', 'thread_ids', 'google_credentials', 'google_location', 'save_all_steps_to_history'];

			// Extract system settings from JSON (with fallback to old columns for migration)
			$value_chat_ids = htmlspecialchars($all_settings['chat_ids'] ?? $row['chat_ids'] ?? '');
			$value_group_chat_id = htmlspecialchars($all_settings['group_chat_id'] ?? $row['group_chat_id'] ?? '');
			$value_thread_ids = $all_settings['thread_ids'] ?? $row['thread_ids'] ?? '';
			$value_google_credentials = $all_settings['google_credentials'] ?? $row['google_credentials'] ?? '';
			$value_google_location = htmlspecialchars($all_settings['google_location'] ?? $row['google_location'] ?? '');
			$value_save_all_steps_to_history = (isset($row['save_all_steps_to_history']) ? (int)$row['save_all_steps_to_history'] : 0);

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
			}        // Выводим одну строку таблицы с данными бота 
			echo '	
            <tr>';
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

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=redact_info_scenario" id = "formredact_info_scenario' . $id_scenario . '">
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
				<td>';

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
			$this->view_modal_icon_button(
				'fa fa-link',           // Иконка
				'success',                // Цвет
				'connect_bot.' . $id_scenario,           // ID модалки
				'Связать [' . $id_scenario . '] ' . $name . ' с ботом',          // Заголовок
				$choiceBotSelect,  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=connect_bot" id = "formconnect_bot' . $id_scenario . '">
							<input type="hidden" name="id_scenario" value="' . $id_scenario . '">
							<input type="hidden" name="id_bot" value="' . $id_bot . '">
							<button type="submit" class="btn btn-success" name = "connect_bot" form = "formconnect_bot' . $id_scenario . '">Выполнить</button>
						</form>',
				'Связать с ботом',           // Подсказка при наведении 
				false
			);

			// инпут ЛС chat_ids модальное окно НАСТРОЙКИ (chat_id группы, chat_id ЛС и т.д.) 
			$chat_ids = $this->viewInput(
				'chat_ids',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				false,      		// Атрибут required (обязательно к заполнению или нет)
				'chat_ids',     	// Название над полем (Label)
				'Напишите chat_ids ЛС в Telegram, кому постит бот',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$value_chat_ids,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'settings_scenario' . $id_scenario,           // Название формы (атрибут form)
				'chat_ids',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);

			// инпут группа group_chat_id модальное окно НАСТРОЙКИ (chat_id группы, chat_id ЛС и т.д.) 
			$group_chat_id = $this->viewInput(
				'group_chat_id',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				false,      		// Атрибут required (обязательно к заполнению или нет)
				'group_chat_id',     	// Название над полем (Label)
				'Напишите chat_id группы в Telegram, куда постит бот',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$value_group_chat_id,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'settings_scenario' . $id_scenario,           // Название формы (атрибут form)
				'group_chat_id',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);

			$thread_ids = $this->viewTextarea(
				'thread_ids',
				true,  // row
				12,  // col
				0,   // offset
				4,   // rows
				'settings_scenario' . $id_scenario,  // form
				'thread_ids',  // name
				false,  // required
				'Thread IDs (JSON, опционально)',  // label
				'', 	// small
				'Формат: {"analytics": "-100123:42", "schedule": ":42", "default": "-100123"}',  // placeholder
				'', // position
				'font-monospace',  // class
				false,  // disabled
				'',  // text_class
				'return',  // view_or_return
				$value_thread_ids  // value
			);

			// инпут Google Credentials (JSON)
			$google_credentials = $this->viewTextarea(
				'google_credentials',
				true,
				12,
				0,
				8,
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
				'Регион API (например: us-central1, europe-west1)', // $small
				'europe-west1',   		            // $placeholder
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

			// Build custom variables section
			$custom_vars_html = '<div class="mb-4">';
			$custom_vars_html .= '<hr class="my-4">';
			$custom_vars_html .= '<h6 class="text-success mb-3"><i class="fa-solid fa-code me-2"></i>Пользовательские переменные</h6>';
			$custom_vars_html .= '<small class="form-text text-muted d-block mb-3">Создайте переменные для использования в сценарии через {variable_name}</small>';
			$custom_vars_html .= '<div id="custom-vars-list-' . $id_scenario . '">';

			// Add existing custom variables using viewInput()
			foreach ($all_settings as $key => $value) {
				if (!in_array($key, $known_system_keys)) {
					$custom_vars_html .= '<div class="mb-2 custom-var-row input-group input-group-sm">';
					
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
						'custom_var_keys[]',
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
					'custom_var_values[]', // name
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
					
					$custom_vars_html .= '</div>'; // Close row
				}
			}

			$custom_vars_html .= '</div>'; // Close list
			$custom_vars_html .= '<button type="button" class="btn btn-secondary btn-sm mt-2 add-var-btn" data-scenario="' . $id_scenario . '"><i class="fa-solid fa-plus me-1"></i>Добавить переменную</button>';
			$custom_vars_html .= '</div>'; // Close section

			// JavaScript for dynamic add/remove
			$custom_vars_html .= '
			<script>
			(function() {
				const sid = ' . $id_scenario . ';
				const list = document.getElementById("custom-vars-list-" + sid);
				const addBtn = document.querySelector(\'.add-var-btn[data-scenario="\' + sid + \'"]\');
				
				if (addBtn) {
					addBtn.addEventListener("click", function(e) {
						e.preventDefault();
						const row = document.createElement("div");
						row.className = "mb-2 custom-var-row input-group input-group-sm";
						row.innerHTML = `
								<input class="form-control form-control-sm" type="text" name="custom_var_keys[]" placeholder="variable_name" maxlength="100" form="settings_scenario' . $id_scenario . '">
								<textarea class="form-control form-control-sm" name="custom_var_values[]" placeholder="value" rows="2" form="settings_scenario' . $id_scenario . '"></textarea>
								<button type="button" class="btn btn-outline-danger btn-sm delete-var-btn"><i class="fa-solid fa-trash"></i></button>
						`;
						list.appendChild(row);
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
				$chat_ids . $group_chat_id . $thread_ids . $google_credentials . $google_location_input . $save_all_steps_to_history_checkbox . $custom_vars_html, // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=settings_scenario" id = "settings_scenario' . $id_scenario . '">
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

				'<a href="https://tgbot.tech/controllers/scenarios/scenarioController.php?id_scenario=' . $id_scenario . '" class="btn btn-primary">Редактировать</a>',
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

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=clone_scenario" id = "clone_scenario' . $id_scenario . '">
							<input type="hidden" name="id_scenario" value="' . $id_scenario . '">
							<button type="submit" class="btn btn-success" name = "clone_scenario" form = "clone_scenario' . $id_scenario . '">Клонировать</button>
						</form>',
				'Клонировать сценарий',           // Подсказка при наведении 
				false
			);

			// модальное окно Удалить сценарий
			$this->view_modal_icon_button(
				'bi bi-trash',           // Иконка
				'danger',                // Цвет
				'delete_scenario.' . $id_scenario,           // ID модалки
				'Удалить сценарий',          // Заголовок
				"Вы действительно хотите удалить сценарий <b>[$id_scenario] $name </b>?",  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=delete_scenario" id = "delete_scenario' . $id_scenario . '">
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
            </tbody>
        </table>
    </div>';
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
            <!-- form method="post" action="https://tgbot.tech/controllers/modules/tests/testsController.php">
                <button type="submit" class="list-group-item list-group-item-action">Тесты</button>
            </form -->
            <form method="post" action="https://tgbot.tech/controllers/modules/schedules/schedulesListController.php">
                <button type="submit" class="list-group-item list-group-item-action">Расписание</button>
            </form>
			<form method="post" action="https://tgbot.tech/controllers/modules/bulk_messages/bulkMessagesListController.php">
				<button type="submit" class="list-group-item list-group-item-action">Рассылки</button>
			
        </div>
    ';
	}

	/*****************************************************************************************************************
											
											ТАБЛИЦА С ТЕСТАМИ 
											
	 *****************************************************************************************************************/
	function viewTestsListTable(
		$Tests, 			// массив всех тестов по id_user
		$AllFromTest, 			//массив всех тестов из таблицы test
		$AllGetScenarios, 	// массив со сценариями
		$header,			// заголовок
		$styleTread,		// класс шапки таблицы table-success sticky-top
		$typeTable			// 
	) {
		// Проверяем, есть ли в массиве данные о ботах
		if (empty($Tests)) {
			// Если массив пустой — выводим сообщение об отсутствии данных

			return; // Выход из функции
		}

		function formatHumanDate($date_time_created)
		{
			setlocale(LC_TIME, 'ru_RU.UTF-8'); // для Linux
			// setlocale(LC_TIME, 'russian'); // для Windows
			$timestamp = strtotime($date_time_created);
			return strftime('%e %B %Y года в %H:%M', $timestamp);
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
						<th>Связанные боты</th> 
						<th>Связанные сценарии</th> 
						<th>Название теста</th>
						<th>Статус</th>
						<th>Действия</th>
						<th>Прогресс-бар</th>
					</tr>
				</thead>
				<tbody>
		';

		// Проходимся по массиву тем
		foreach ($Tests as $row) {
			// обнулим переменную со списком сценариев в чекбоксах 
			$Checkboxes = '';

			// Получаем значения полей, экранируем для безопасности (htmlspecialchars)

			// id_test   
			$id_test = htmlspecialchars($row['id_test']);
			// id_user   
			$id_user = htmlspecialchars($row['id_user']);
			// id_scenario   
			$id_scenario_by_test = htmlspecialchars($row['id_scenario']);
			// echo 'id_scenario_by_test '.$id_scenario_by_test.'<br>';
			// progress_bar   
			$progress_bar = htmlspecialchars($row['progress_bar']);
			// echo 'progress_bar '.$progress_bar.'<br>';

			// name_scenario   
			$name_scenario = $row['name_scenario'];
			//print_r($name_scenario);

			// Получаем и раскодируем JSON-поля
			$id_bot         = $row['id_bot'];
			$bot_name_tg    = $row['bot_name_tg'];
			$bot_name_user  = $row['bot_name_user'];

			$score_system  = $row['score_system'];
			//print_r($score_system);


			if ($bot_name_tg !== '-') {
				// НЕ используем htmlspecialchars на теге <a>
				$tg = '<a href="https://t.me/' . $bot_name_tg . '" target="_blank">@' . $bot_name_user . '</a>';
				$result = "[{$id_bot}] {$tg} ({$bot_name_user})";
			} else {
				$result = '-';
			}

			// name   
			$name = htmlspecialchars($row['name']);
			// status   
			$status = htmlspecialchars($row['status']);
			if ($status === 'Не связан') {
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

			// date_time_created   
			$date_time_created = htmlspecialchars($row['date_time_created']);
			$date_time_created =  formatHumanDate($date_time_created);

			// comment   
			$comment = htmlspecialchars($row['comment']);

			// Выводим одну строку таблицы с данными теста ['.$id_test.'] '.$name.'   '.$bot_name_user.' '.$bot_name_tg.'
			echo '	
				<tr> 
					<td>' . $result . '</td>  
					<td>' . $name_scenario . '</td>  
					<td
						data-bs-toggle="tooltip" 
						data-bs-placement="top" 
						title="Комментарий: ' . $comment . '"				
					>';

			$test_name = $this->viewInput(
				'test_name',      	// ID элемента
				true,			// row включен
				12,           			// Сколько колонок Bootstrap будет занимать контейнер
				0,        				// Сколько колонок пропустить слева (отступ)
				'required',      		// Атрибут required (обязательно к заполнению или нет)
				'Имя теста',     	// Название над полем (Label)
				'Напишите название теста',         // Маленький текст под полем (описание)
				'',   					// Подсказка внутри поля
				'',      		// Позиционирование (например, text-center)
				'',        			// Дополнительные классы для input
				false,      		// Атрибут disabled (отключено или нет)
				$name,         			// Значение input
				'text',          		// Тип поля (text, password, email и т.д.)
				'text-muted',           // Класс для описания (например, text-muted)
				'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
				'formredact_info_test' . $id_test,           // Название формы (атрибут form)
				'test_name',    	// Название поля (атрибут name)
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
				'formredact_info_test' . $id_test,           // Название формы (атрибут form)
				'comment',    	// Название поля (атрибут name)
				100      				// Максимальная длина ввода
			);


			// модальное окно с кнопкой и иконкой 
			$this->view_modal_text_button(
				'[' . $id_test . '] ' . $name,           // Иконка
				'',                // Цвет
				'redact_info_test.' . $id_test,           // ID модалки
				'Отредактировать',          // Заголовок
				$test_name . $comment,  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=redact_info_test" id = "formredact_info_test' . $id_test . '">
								<input type="hidden" name="id_test" value="' . $id_test . '"> 
								<button type="submit" class="btn btn-success" name = "redact_info_test" form = "formredact_info_test' . $id_test . '">Выполнить</button>
							</form>',
				'Отредактировать',           // Подсказка при наведении 
				false
			);

			echo '	</td>

					<td 
						data-bs-toggle="tooltip" 
						data-bs-placement="top" 
						title="Создан ' . $date_time_created . '"
						><span class="badge bg-' . $style_status . '">' . $status . '</span>
					</td> 
					
					<td>';

			// расфетчим массив со сценариями 
			foreach ($AllGetScenarios as $row) {
				$id_scenario = $row['id_scenario'];
				$id_bot = $row['id_bot'];
				$id_user = $row['id_user'];
				$name_scenario = $row['name'];

				if ($id_scenario_by_test === $id_scenario) {
					$checked = 'checked';

					$Checkboxes .= $this->viewCheckbox(
						12,             // ширина колонки (например, 4)
						0,          // смещение колонки (например, 2)
						'id_scenario[]',            // имя чекбокса
						'connect_test_scenario' . $id_test,            // ID формы
						'[' . $id_scenario . '] ' . $name_scenario,            // текст рядом с чекбоксом
						$id_scenario,              // ID чекбокса
						'[' . $id_scenario . '] ' . $name_scenario,           // значение
						'',           // дополнительные классы
						$checked,         // 'checked' если выбран
						'return'     		// 'view' или 'return'
					);
				} else {
					$checked = '';

					$Checkboxes .= $this->viewCheckbox(
						12,             // ширина колонки (например, 4)
						0,          // смещение колонки (например, 2)
						'id_scenario[]',            // имя чекбокса
						'connect_test_scenario' . $id_test,            // ID формы
						'[' . $id_scenario . '] ' . $name_scenario,            // текст рядом с чекбоксом
						$id_scenario,              // ID чекбокса
						'[' . $id_scenario . '] ' . $name_scenario,           // значение
						'',           // дополнительные классы
						$checked,         // 'checked' если выбран
						'return'     		// 'view' или 'return'
					);
				}
			}

			$this->view_modal_icon_button(
				'fa fa-link',           // Иконка
				'success',                // Цвет
				'connect_test_scenario.' . $id_test,           // ID модалки
				'Связать со сценарием',          // Заголовок
				$Checkboxes,  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=connect_test_scenario" id = "connect_test_scenario' . $id_test . '">
								<input type="hidden" name="id_test" value="' . $id_test . '">
								<button type="submit" class="btn btn-success" name = "connect_test_scenario">Выполнить</button>
							</form>',
				'Связать со сценарием',           // Подсказка при наведении 
				false
			);

			// модальное окно Редактировать тест
			$this->view_modal_icon_button(
				'bi bi-pencil-square',           // Иконка
				'success',                // Цвет
				'redact_test.' . $id_test,           // ID модалки
				'Редактировать тест',          // Заголовок
				"Перейти к редактированию теста <b>[$id_test] $name </b>?",  // Содержимое


				'<form method="GET" action="https://tgbot.tech/siteRouter.php">
								<input type="hidden" name="page" value="redact_test"> 
								<input type="hidden" name="id_test" value="' . $id_test . '"> 
								<button type="submit" class="btn btn-success" name="redact_test">Редактировать</button>
							</form>',
				'Редактировать тест',           // Подсказка при наведении 
				false
			);

			$MassContentTest = '';
			$MassContentTest .= '
				<div class="maps_table position-relative"> <!-- фиксированный контейнер -->
					<div class="scrollable-questions pe-2">
						<ul id="sortable-list-' . $id_test . '" class="list-group sortable-list" data-idtest="' . $id_test . '">';

			foreach ($AllFromTest as $rowAllFromTest) {
				if ($id_test == $rowAllFromTest['id_test']) {
					$id = $rowAllFromTest['id'];
					$type_text = $rowAllFromTest['type_text'];
					if ($type_text === 'QuestionVar') {
						$type_text = 'Вопрос';
					}
					if ($type_text === 'Story') {
						$type_text = 'История';
					}

					$state_key = $rowAllFromTest['state_key'];
					$message_text = $rowAllFromTest['message_text'];

					// Удаляем управляющие символы и двойные обратные слэши
					$message_text = str_replace(['\\n', "\n", "\r", "\\"], '', $message_text);
					$message_text = strip_tags($message_text); // если вдруг в тексте есть HTML

					// Обрезаем до 100 символов, добавляем троеточие
					$preview_text = mb_strlen($message_text) > 200
						? mb_substr($message_text, 0, 200) . '...'
						: $message_text;

					// Добавляем элемент списка
					$MassContentTest .= '<li class="list-group-item text-truncate" data-id="' . $id . '" title="' . htmlspecialchars($message_text) . '">';
					$MassContentTest .= '[' . $state_key . '] <b>' . $type_text . '</b> ' . $preview_text;
					$MassContentTest .= '</li>';
				}
			}
			$MassContentTest .= '</ul></div></div>';

			// модальное окно установить порядок элементов в тесте
			$this->view_modal_icon_button(
				'bi-compass',           // Иконка
				'success',                // Цвет
				'order_test.' . $id_test,   // ID модалки
				"Установить порядок элементов в тесте <b>[$id_test] $name </b>", // Заголовок
				$MassContentTest,         // Содержимое (ваш UL/LI список)

				// --- ИЗМЕНЕНИЕ ЗДЕСЬ: ДОБАВЛЯЕМ id="form-order-ID" ---
				'<form id="form-order-' . $id_test . '" method="POST" action="https://tgbot.tech/processing/tests/testProc.php">
			<!-- Мы будем отправлять данные в наш универсальный обработчик -->
			<input type="hidden" name="action" value="update_order_with_redirect"> <!-- Новый action! -->
			<input type="hidden" name="id_test" value="' . $id_test . '"> 
			<!-- Сюда JS добавит скрытое поле с порядком -->
			<button type="submit" class="btn btn-success">Установить</button>
		</form>',
				'Установить порядок элементов в тесте', // Подсказка
				false,
				'xl'
			);

			/*
					Баллы проходные 
					2 варианта подсчета
					- счет % правильных ответов и ошибок, где 0 балов ошибка, 1 бал правильный ответ. считается доля правильных ответов от всего кол-ва вопросов
					- счет суммы балов, когда считается сумма баллов по всем ответам и сравнивается с проходным балом 
					
					соответственно должно быть так, что есть чекбоксы или радио, которые для выбора системы подсчета 
					а также должны быть инпуты для ввода значений проходного бала или % правильных ответов
				
	$score_system
	stdClass Object ( [type] => percent [value] => 33 ) stdClass Object ( [type] => sum [value] => 55 ) stdClass Object ( [type] => none [value] => 0 )
	*/
			// Преобразуем JSON-строку в объект stdClass
			$decoded = json_decode($score_system);

			// Если удалось декодировать, берём значения из объекта, иначе устанавливаем значения по умолчанию
			$selected_type = isset($decoded->type) ? $decoded->type : 'none'; // Тип подсчёта: none, percent или sum
			$selected_value = isset($decoded->value) ? $decoded->value : 0;   // Значение (процент или сумма)

			$form_id = 'set_score_form_' . $id_test; // Уникальный ID формы по ID теста

			$cont = '
			<form method="POST" action="https://tgbot.tech/siteRouter.php" id="' . $form_id . '">
				<input type="hidden" name="page" value="score_test"> 
				<input type="hidden" name="id_test" value="' . $id_test . '"> 
				<input type="hidden" name="score_test" value="1">	

				<div class="mb-3">
					<label class="form-label"><strong>Выберите систему подсчета проходного балла:</strong></label>

					<!-- Радиокнопка: Без проходной оценки -->
					<div class="form-check">
					<input class="form-check-input" type="radio" 
							name="score_config[' . $id_test . '][score_type]" 
							id="none_type_' . $id_test . '" value="none" ' . ($selected_type === 'none' ? 'checked' : '') . '>
					<label class="form-check-label" for="none_type_' . $id_test . '">Без проходной оценки</label>
					</div>

					<!-- Радиокнопка: По проценту -->
					<div class="form-check">
					<input class="form-check-input" type="radio" 
							name="score_config[' . $id_test . '][score_type]" 
							id="percent_type_' . $id_test . '" value="percent" ' . ($selected_type === 'percent' ? 'checked' : '') . '>
					<label class="form-check-label" for="percent_type_' . $id_test . '">По проценту правильных ответов</label>
					</div>

					<!-- Радиокнопка: По сумме -->
					<div class="form-check">
					<input class="form-check-input" type="radio" 
							name="score_config[' . $id_test . '][score_type]" 
							id="sum_type_' . $id_test . '" value="sum" ' . ($selected_type === 'sum' ? 'checked' : '') . '>
					<label class="form-check-label" for="sum_type_' . $id_test . '">По сумме баллов</label>
					</div>
				</div>

				<!-- Блок для процента -->
				<div class="mb-3 ' . ($selected_type === 'percent' ? '' : 'd-none') . '" id="percent_block_' . $id_test . '">
					<label for="pass_percent_' . $id_test . '" class="form-label">Процент правильных ответов (%)</label>
					<input type="number" class="form-control" id="pass_percent_' . $id_test . '" 
						name="score_config[' . $id_test . '][pass_percent]" min="1" max="100" 
						placeholder="Например, 70" value="' . ($selected_type === 'percent' ? $selected_value : '') . '">
				</div>

				<!-- Блок для суммы -->
				<div class="mb-3 ' . ($selected_type === 'sum' ? '' : 'd-none') . '" id="sum_block_' . $id_test . '">
					<label for="pass_score_' . $id_test . '" class="form-label">Минимальная сумма баллов</label>
					<input type="number" class="form-control" id="pass_score_' . $id_test . '" 
						name="score_config[' . $id_test . '][pass_score]" min="1" 
						placeholder="Например, 15" value="' . ($selected_type === 'sum' ? $selected_value : '') . '">
				</div>
			</form>
			<script>
				document.addEventListener("DOMContentLoaded", function () {
				const formId = "' . $form_id . '";
				const radios = document.querySelectorAll("input[name=\'score_config[' . $id_test . '][score_type]\']");
				const percentBlock = document.getElementById("percent_block_' . $id_test . '");
				const sumBlock = document.getElementById("sum_block_' . $id_test . '");
				const percentInput = document.getElementById("pass_percent_' . $id_test . '");
				const sumInput = document.getElementById("pass_score_' . $id_test . '");
				const form = document.getElementById(formId);
				const submitBtn = document.getElementById("submit_btn_' . $id_test . '");

				function toggleBlocks() {
					const selected = document.querySelector("input[name=\'score_config[' . $id_test . '][score_type]\']:checked");
					const value = selected ? selected.value : null;

					percentInput.required = false;
					sumInput.required = false;

					if (value === "percent") {
					percentBlock.classList.remove("d-none");
					sumBlock.classList.add("d-none");
					percentInput.required = true;
					} else if (value === "sum") {
					percentBlock.classList.add("d-none");
					sumBlock.classList.remove("d-none");
					sumInput.required = true;
					} else {
					percentBlock.classList.add("d-none");
					sumBlock.classList.add("d-none");
					}
				}

				radios.forEach(r => r.addEventListener("change", toggleBlocks));
				toggleBlocks();

				submitBtn.addEventListener("click", function () {
					const selected = document.querySelector("input[name=\'score_config[' . $id_test . '][score_type]\']:checked");
					if (!selected) {
					alert("Выберите систему подсчета проходного балла.");
					return;
					}

					if (selected.value === "percent" && (!percentInput.value || percentInput.value <= 0 || percentInput.value > 100)) {
					alert("Введите корректный процент проходного балла.");
					return;
					} else if (selected.value === "sum" && (!sumInput.value || sumInput.value <= 0)) {
					alert("Введите корректную сумму баллов.");
					return;
					}

					form.submit();
				});
				});
			</script>';

			$this->view_modal_icon_button(
				'bi-trophy',
				'success',
				'score_test.' . $id_test,
				"Установить проходной балл <b>[$id_test] $name</b>",
				$cont,
				// Кнопка "Отправить" в футере рядом с "Отмена"
				'<button type="button" class="btn btn-success" id="submit_btn_' . $id_test . '">Установить</button>',
				'Установить проходной балл',
				false,
				'lg'
			);

			// модальное окно Удалить тест delete_test
			$this->view_modal_icon_button(
				'bi bi-trash',           // Иконка
				'danger',                // Цвет
				'delete_test.' . $id_test,           // ID модалки
				'Удалить тест',          // Заголовок
				"Вы действительно хотите удалить тест <b>[$id_test] $name </b>?",  // Содержимое

				'<form method="POST" action="https://tgbot.tech/siteRouter.php?page=delete_test" id = "delete_test' . $id_test . '">
								<input type="hidden" name="id_test" value="' . $id_test . '">
								<button type="submit" class="btn btn-danger" name = "delete_test" form = "delete_test' . $id_test . '">Удалить</button>
							</form>',
				'Удалить тест',           // Подсказка при наведении 
				false
			);

			echo '		
					</td>';

			if ($progress_bar === 'checked') {
				$checkedProgress = 'checked';

				// предполагаем, что $checkedProgress содержит 'checked' или пустую строку
				echo '
						<td>
							<div class="form-check form-switch">
								<input 
									class="form-check-input text-success Progress" 
									type="checkbox" 
									role="switch" 
									id="progressToggle.' . $id_test . '"  
									' . $checkedProgress . '
								>
							</div>
						</td>
					';
			}

			if ($progress_bar !== 'checked') {
				$checkedProgress = '';

				// предполагаем, что $checkedProgress содержит 'checked' или пустую строку
				echo '
						<td>
							<div class="form-check form-switch">
								<input 
									class="form-check-input text-success Progress" 
									type="checkbox" 
									role="switch" 
									id="progressToggle.' . $id_test . '"  
									' . $checkedProgress . '
								>
							</div>
						</td>
					';
			}

			echo '</tr>';
		}

		// Закрываем таблицу и контейнер
		echo '
				</tbody>
			</table>
		</div>';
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

	public function viewInfoBlock(
		$DataTest = [],
		$options = [],
		$index = 0
	) {
		if (!empty($DataTest)) {
			foreach ($DataTest as $row) {
				$id = $row['id'];
				$type_text = $row['type_text'];
				$state_key = $row['state_key'];
				$text = $row['text'];
				$include_status = $row['include_status'];
				$keyboard_json = json_decode($row['keyboard_json'], true);
				$IncludeStatusChecked = ($include_status == 1) ? 'checked' : '';

				// --- ОБЩАЯ "ШАПКА" БЛОКА ---
				echo '
				<div class="card mb-4 question-block" data-question-id="' . $state_key . '">
					<div class="card-header d-flex justify-content-between align-items-center">
						<div><strong>#' . $state_key . '</strong></div>
						<div class="form-check">
							<input class="form-check-input testCheck" type="checkbox" name="include.' . $id . '" id="include.' . $id . '" ' . $IncludeStatusChecked . '>
							<label class="form-check-label" for="include.' . $id . '">Включить в тест</label>
						</div>
					</div>
					<div class="card-body">';

				// --- СОДЕРЖИМОЕ В ЗАВИСИМОСТИ ОТ ТИПА ---
				if ($type_text === 'QuestionVar') {
					echo '
						<div class="mb-3">
							<label class="form-label"><b>' . htmlspecialchars($options[$type_text]) . '</b></label>
							<!-- ИЗМЕНЕНИЕ: name="text" -->
							<textarea class="form-control testInputs" name="text" rows="3" placeholder="Введите текст">' . htmlspecialchars($text) . '</textarea>
						</div>
						<div class="mb-3"> 
							<div class="row g-2 mb-1">
								<div class="col-md-8"><b>Текст ответа</b></div>
								<div class="col-md-1"><b>Баллы</b></div>
								<div class="col-md-2"><b>Текст кнопки</b></div>
								<div class="col-md-1"></div>
							</div>					
							<div class="answers-wrapper">';

					for ($i = 1; $i <= 10; $i++) {
						$key = 'var' . $i;
						if (!empty($row[$key])) {
							$value = json_decode($row[$key], true);
							if (!empty($value['text'])) {
								$varIndex = $i - 1;
								$buttonText = isset($keyboard_json['inline_keyboard'][0][$varIndex]['text'])
									? $keyboard_json['inline_keyboard'][0][$varIndex]['text']
									: $i;
								echo '
								<div class="row g-2 mb-2 answer-button-item"> 
									<div class="col-md-8">
										<!-- ИЗМЕНЕНИЕ: name="varX" -->
										<input type="text" class="form-control testInputs" name="' . $key . '" value="' . htmlspecialchars($value['text']) . '">
									</div>
									<div class="col-md-1">
										<!-- ИЗМЕНЕНИЕ: name="Score.varX" -->
										<input type="number" class="form-control testInputs" name="Score.' . $key . '" value="' . htmlspecialchars($value['score']) . '">
									</div>	
									<div class="col-md-2">
										<!-- ИЗМЕНЕНИЕ: name="textBtn.varX" -->
										<input type="text" class="form-control testInputs" name="textBtn.' . $key . '" value="' . htmlspecialchars($buttonText) . '" title="' . htmlspecialchars(isset($keyboard_json['inline_keyboard'][0][$varIndex]['callback_data']) ? $keyboard_json['inline_keyboard'][0][$varIndex]['callback_data'] : '') . '" data-bs-toggle="tooltip" data-bs-placement="top">
									</div>
									<div class="col-md-1">
										<form method="POST" action="https://tgbot.tech/processing/tests/testProc.php" style="display:inline;">
											<input type="hidden" name="keyVar" value="' . $key . '">
											<button class="btn btn-sm btn-outline-danger" type="submit" name="btnDelVar">×</button>
										</form> 
									</div>	
								</div>';
							}
						}
					}
					echo '
							</div>
							<form method="POST" action="https://tgbot.tech/processing/tests/testProc.php" style="display:inline;">
								<button class="btn btn-sm btn-outline-success add-answer" type="submit" name="btnAddVar">Добавить ответ</button>
							</form> 
						</div>
						<div class="row g-2 mb-3">
							<div class="col-md-2">
								<label class="form-label"><b>Кнопки:</b></label>
								<select class="form-select testSelects" name="groupingButtons"><option value="AdaptAll">Адаптировать</option><option value="OneToRow">По 1 в ряд</option></select>
							</div>
							<div class="col-md-2">
								<label class="form-label"><b>Перемешивать:</b></label>
								<select class="form-select testSelects" name="shuffleAnswers"><option value="Yes">Да</option><option value="No">Нет</option></select>
							</div>
						</div>';
				} else if ($type_text === 'Story') {
					// --- БЛОК ДЛЯ ТИПА "ИСТОРИЯ" ---
					echo '
						<div class="mb-3">
							<label class="form-label"><b>' . htmlspecialchars($options[$type_text]) . '</b></label>
							<textarea class="form-control testInputs" name="text" rows="12" placeholder="Введите текст истории">' . htmlspecialchars($text) . '</textarea>
						</div>
						<div class="mb-3">
							<label class="form-label">Кнопка:</label><br>
							<button type="button" class="btn btn-secondary" disabled>' . (isset($keyboard_json['inline_keyboard'][0][0]['text']) ? htmlspecialchars($keyboard_json['inline_keyboard'][0][0]['text']) : 'Далее') . '</button>
						</div>';
				} else if ($type_text === 'QuestionNotVar') {
					// --- БЛОК ДЛЯ ТИПА "ВОПРОС БЕЗ ВАРИАНТОВ" ---
					echo '
						<div class="mb-3">
							<label class="form-label"><b>' . htmlspecialchars($options[$type_text]) . '</b></label>
							<textarea class="form-control testInputs" name="text" rows="12" placeholder="Введите текст вопроса">' . htmlspecialchars($text) . '</textarea>
						</div>';
				} else if ($type_text === 'Results') {
					// --- БЛОК ДЛЯ ТИПА "РЕЗУЛЬТАТЫ" ---
					echo '
						<div class="mb-3">
							<label class="form-label"><b>' . htmlspecialchars($options[$type_text]) . '</b></label>
							<div class="alert alert-info" role="alert">
								Это финальный блок. Текст будет сгенерирован автоматически. Кнопки ниже нередактируемы.
							</div>
						</div>
						<div class="mb-3">
							<label class="form-label">Кнопки:</label><br>';

					// Проверяем, что клавиатура и кнопки существуют
					if (isset($keyboard_json['inline_keyboard']) && is_array($keyboard_json['inline_keyboard'])) {
						// Цикл напрямую перебирает кнопки из массива inline_keyboard
						foreach ($keyboard_json['inline_keyboard'] as $button) {
							if (isset($button['text'])) {
								// Выводим неактивную кнопку
								echo '<button type="button" class="btn btn-secondary me-2" disabled>' . htmlspecialchars($button['text']) . '</button>';
							}
						}
					}

					echo '</div>';
				}

				// --- ОБЩИЙ "ПОДВАЛ" ДЛЯ ВСЕХ БЛОКОВ ---
				echo '
					</div>
				</div>';
			} // конец foreach
		} // конец if
	}

	// нумерация страниц 
	public function viewPageNav(
		$Mass = [],		// массив элементов для отображения  
		$ViewAll = 0	// 1 показать 0 не показывать 
	) {
		// если нужно показать массив 
		if ($ViewAll === 1) {
			echo '<pre>';
			print_r($Mass);
			echo '<pre>';
		}

		// проверим массив 
		if (!empty($Mass)) {
			// посчитаем массив 
			$count = count($Mass);

			// напечатаем начало на бара
			print '
				<nav aria-label="...">
				<ul class="pagination pagination-sm justify-content-center">
			';
			// расфетчим массив 		
			for ($i = 0; $i < $count; $i++) {
				// получим state_key строки  
				$state_key = $Mass[$i]['state_key'];
				//echo 'state_key '.$state_key.'<br>';

				// получим choice_status записи 
				$choice_status = $Mass[$i]['choice_status'];

				// в зависмости от того какой choice_status печатаем элемент 
				// если choice_status = Active 
				if ($choice_status === 'Active') {
					// напечатаем элемент Active 
					print '
						<li class="page-item active" aria-current="page">
							<span class="page-link">' . $state_key . '</span>
						</li>
					';
				}

				// если choice_status = DeActive 
				if ($choice_status === 'DeActive') {
					// напечатаем элемент DeActive 
					print '
						<li class="page-item">
						  <form method="POST" action="https://tgbot.tech/processing/tests/testProc.php">
							<input type="hidden" name="state_key" value="' . $state_key . '">
							<button type="submit" class="page-link" >
							  ' . $state_key . '
							</button>
						  </form>
						</li>
					';
				}
			}

			// напечатаем конец на бара
			print '
				  </ul>
				</nav>
			';
		} else {
			// если пустой то вернем false 
			return false;
			exit;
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