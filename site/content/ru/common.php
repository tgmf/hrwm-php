<?php
// site/content/ru/common.php
// общие строки интерфейса публичного сайта (RU)

return [
    'brand' => '8rook',
    'nav' => [
        ['label' => 'Возможности', 'route' => 'features'],
        ['label' => 'Партнёрам', 'route' => 'partners'],
        ['label' => 'Интеграция', 'route' => 'integration'],
        ['label' => 'Блог', 'route' => 'blog'],
    ],
    'footer_text' => 'Telegram-ассистенты для HR и бизнес-процессов.',
    // дополнительные ссылки в подвале после меню, например ['label' => 'Политика конфиденциальности', 'route' => 'privacy']
    'footer_links' => [],
    // кнопка в шапке (Telegram-ссылка 'default'); собственная кнопка страницы заменяет её
    'header_cta' => 'Написать нам',
    'lang_switch_label' => 'EN',
    'cta_default_label' => 'Написать в Telegram',

    // блог
    'read_more' => 'Читать',
    'tags' => 'Теги',
    'prev' => '← Назад',
    'next' => 'Дальше →',
    'no_posts' => 'Публикаций пока нет.',
    'translation_link' => 'Read in English',
    'date_format' => 'd.m.Y',
];
