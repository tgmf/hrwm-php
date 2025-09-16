<?php

class Router
{
    // Основная функция для распределения логики по состоянию FSM
    public function dispatch($state, $update, $fsm)
    {
        // Список заранее известных состояний и их обработчиков
        $handlers = array(
            'start'    => 'handle_start',
            'schedule' => 'handle_schedule',
            'done'     => 'handle_done',
            'restart'  => 'handle_restart'
        );

        // 🔍 Если пользователь пишет сообщение вместо нажатия кнопки
        if (isset($update['message']['text']) && strpos($state, 'question_') === 0) {
            // Назначаем специальный обработчик для неправильного ввода
            $handler_name = 'handle_invalid_input';
            $handler_file = __DIR__ . '/../handlers/handle_invalid_input.php';
        }

        // 🟩 Если состояние — это вопрос (question_1, question_2 и т.д.)
        elseif (strpos($state, 'question_') === 0) {
            $handler_name = 'handle_answer';
            $handler_file = __DIR__ . '/../handlers/handle_answer.php';
        }

        // 🔄 Если состояние есть в списке стандартных — выбираем нужный обработчик
        elseif (isset($handlers[$state])) {
            $handler_name = $handlers[$state];
            $handler_file = __DIR__ . "/../handlers/{$handler_name}.php";
        }

        // ❌ Если состояние не найдено ни в одном варианте — логируем ошибку
        else {
            file_put_contents(__DIR__ . '/../log.txt', "Нет обработчика для состояния: $state\n", FILE_APPEND);
            return;
        }

        // ✅ Подключаем файл обработчика, если он существует
        if (file_exists($handler_file)) {
            require_once($handler_file);

            // Проверяем, есть ли функция с таким именем
            if (function_exists($handler_name)) {
                // Запускаем обработчик
                call_user_func($handler_name, $update, $fsm);
            } else {
                // Логируем, если функция не найдена
                file_put_contents(__DIR__ . '/../log.txt', "Функция {$handler_name} не найдена\n", FILE_APPEND);
            }

        } else {
            // Логируем, если файл обработчика не найден
            file_put_contents(__DIR__ . '/../log.txt', "Файл {$handler_file} не найден\n", FILE_APPEND);
        }
    }
}
