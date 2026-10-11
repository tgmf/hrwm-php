<?php
// site/content/en/integration.php
// Integration page — direct bot implementation for a company (EN)
// support figures come from clause 5.2 of the partner agreement (still bracketed there — confirm)

return [
    'meta' => [
        'title' => 'Telegram bot implementation for your company — tgbottech',
        'description' => 'We set up a Telegram bot for your process: hiring, onboarding, requests, customer bookings. Flows, integrations, launch and support.',
    ],
    'hero' => [
        'title' => 'We build the bot around your process',
        'subtitle' => 'We analyze the task, build the flow, connect your chats and spreadsheets, launch it and keep supporting it. You just use the result.',
        'cta_label' => 'Discuss your task',
    ],
    'what' => [
        'title' => 'What we do',
        'items' => [
            ['title' => 'Process analysis', 'text' => 'We find out who comes to the bot and why, what data your team needs and where time is being lost today.'],
            ['title' => 'Flow design', 'text' => 'We write the texts, questions, conditions and assessment criteria, and agree the requirements with you.'],
            ['title' => 'Setup and integrations', 'text' => 'We build the flow and connect your team chats, Google Sheets, AI assessment, scheduling and reports.'],
            ['title' => 'Panel access', 'text' => 'You get a web panel: subscribers, answers, broadcasts, reports. You can edit texts and the flow yourself.'],
        ],
    ],
    'process' => [
        'title' => 'How implementation works',
        'steps' => [
            ['title' => 'Intro', 'text' => 'We discuss the task on Telegram and show similar flows.'],
            ['title' => 'Requirements', 'text' => 'We describe the flow and integrations and pick a plan.'],
            ['title' => 'Setup', 'text' => 'After the setup fee is paid, we build the bot and test it together with you.'],
            ['title' => 'Launch', 'text' => 'The bot goes live; your team starts receiving notifications and reports.'],
            ['title' => 'Support and growth', 'text' => 'We answer questions, monitor the bot and extend the flow on request.'],
        ],
    ],
    'support' => [
        'title' => 'Support',
        'items' => [
            ['title' => 'Platform availability', 'text' => 'Target: 99% of the time each month.'],
            ['title' => 'Working hours', 'text' => 'Mon–Fri, 9:00–17:00 Moscow time (GMT+3).'],
            ['title' => 'Critical failure', 'text' => 'If the bot is down, we respond within 2 hours during working hours.'],
            ['title' => 'Other requests', 'text' => 'First response within 8 working hours.'],
            ['title' => 'Planned maintenance', 'text' => 'Announced at least 24 hours in advance.'],
        ],
    ],
    'faq' => [
        ['q' => 'Who owns the bot?', 'a' => 'The bot is created in Telegram for your company and runs under your name. Content and data belong to you.'],
        ['q' => 'Can we edit the flow ourselves?', 'a' => 'Yes. The panel has a visual editor: texts, buttons and conditions can be changed without a developer. We can also make changes for you.'],
        ['q' => 'What does setup include?', 'a' => 'Setting up flows and integrations according to the agreed requirements, within your plan. Work beyond the plan is quoted separately.'],
        ['q' => 'Do you integrate with a CRM or HR system?', 'a' => 'Ready-made connections are Telegram chats and Google Sheets. Other systems are connected individually on the Enterprise plan.'],
        ['q' => 'How is personal data handled?', 'a' => 'Your company is the data controller; we process data on your behalf. Users can delete their data with a command in the bot. Data storage location requirements are agreed before launch.'],
        ['q' => 'Is there a free plan?', 'a' => 'Yes, Minimal: free per month, you only pay for setup. It suits simple questionnaires without branching.'],
    ],
    'cta' => [
        'title' => 'Describe your task — we’ll propose a flow',
        'text' => 'Tell us on Telegram what your company does and which process you want the bot to take over.',
        'label' => 'Message us on Telegram',
    ],
];
