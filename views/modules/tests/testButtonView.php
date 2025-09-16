<?

// testButtonView.php
// футер 

// СОЗДАТЬ ТЕСТ

print'<div class="bottom-panel">
';


// создать кнопки модальные 
$objView->view_modal_buttons(
    ['Удалить', 'Создать', 'Загрузить', 'Скачать'],        // Текст на кнопках
    ['danger', 'success', 'success', 'success'],        // Цвета кнопок
    ['modalDelete', 'modalCreate', 'modalUpload', 'modalDownload'] 	// ID модальных окон
);

// id модальных окон 
$ids = ['modalDelete', 'modalCreate', 'modalUpload', 'modalDownload'];

// заголовки внутри модальных окон 
$titles = ['Удалить блок', 'Создать блок', 'Загрузить тест', 'Скачать тест'];
	
// селект для выбора типа блока 
// типы блоков  

// вопрос с вариантами ответа, в котором 1 вариант ответа правильный 
// вопрос без варианта ответа
// текстовый стори с возможностью подгрузить видео или фото с кнопкой далее 
// результаты прохождение теста с возможностью пройти заново 
// комментарий после ответа на вопрос (правильный или не правильный ответ - почему) 
// блок с получением вопроса, ответа на вопрос, и статусом правильно или неправильно 
// блок с получением только тех вопросов, по которым были даны неправильные ответы
// блок с возможностью пройти еще раз вопросы с ошибками 



$SelectFromArray = $objView->viewSelectFromArray( 
	'formCreate',                 // ID формы, к которой будет привязан select
    'type_block',                 // Имя поля select
    $options,         // Массив опций: ['value' => 'label']
    $selected = null,      // Значение по умолчанию (выбранное)
    'Тип блока',         // Название (лейбл) над селектом
    'Выберите тип...'    // Плейсхолдер — первая невыбираемая опция
);

$UploadForm = $objView->viewUploadForm(
    12,            // ширина колонки (например, 6)
    $offset,         // смещение колонки (например, 3)
    'formUpload',   	// form
    'csv_file',      // name поля input
    'Форма загрузки',      // текст лейбла   
    'return'    	// 'view' или 'return'
);
// Оборачиваем input в настоящую форму
$UploadForm = '
<form 
    id="formUpload" 
    action="https://helpseller.ru/__HR/processing/tests/Upload.php" 
    method="post" 
    enctype="multipart/form-data"
>
    ' . $UploadForm . '
</form>';

// контент внутри диалоговых окон 
$contents = ['', $SelectFromArray, $UploadForm,'' ];

// кнопки внутри модальных окон 
$buttons = [	
				$objView->btn_into_modal(
						'Удалить', 
						'submit', 
						'outline-success', 
						'formDelete', 
						'delete_test_info_block', 
						'https://helpseller.ru/__HR/processing/tests/testProc.php', 
						'formDelete'
				),
				
				$objView->btn_into_modal(
						'Создать', 
						'submit', 
						'outline-success', 
						'formCreate', 
						'create_test_info_block', 
						'https://helpseller.ru/__HR/processing/tests/testProc.php', 
						'formCreate'
				),
				
				$objView->btn_into_modal(
						'Загрузить', 
						'submit', 
						'outline-success', 
						'formUpload', 
						'upload_test', 
						'https://helpseller.ru/__HR/processing/tests/Upload.php', 
						'formUpload'
				),
				
				$objView->btn_into_modal(
						'Скачать', 
						'submit', 
						'outline-success', 
						'formDownload', 
						'download_test', 
						'https://helpseller.ru/__HR/processing/tests/testProc.php', 
						'formDownload'
				)
			];

// построить панель с кнопками и диалоговыми окнами 			
$objView->view_modal_windows($ids, $titles, $contents, $buttons);


print'</div>';