<?php
// site/content/en/home.php
// homepage (EN)

return [
    'meta' => [
        'title' => 'tgbottech — Telegram bots for hiring, onboarding and bookings',
        'description' => 'Telegram bots that walk candidates, employees and customers through your process: questionnaires, AI assessment, booking, reminders and reports.',
    ],
    'hero' => [
        'title' => 'A Telegram bot that walks people through your process',
        'subtitle' => 'Candidates fill in a questionnaire and book an interview, new hires go through onboarding, customers submit requests — all in a messenger everyone already has. You get ready-made profiles, reports and spreadsheets.',
        'cta_label' => 'Discuss your task',
    ],
    'capabilities' => [
        'title' => 'What the bot can do',
        'items' => [
            [
                'icon' => 'editor',
                'title' => 'Visual editor',
                'text' => 'Build the flow from blocks on a canvas: messages, buttons, media, conditions. One click on “Publish” sends changes to the bot.',
            ],
            [
                'icon' => 'form',
                'title' => 'Questionnaires and tests',
                'text' => 'Answer validation (full name, phone, email, CV link), points per answer, verdicts and a finished profile with contact details.',
            ],
            [
                'icon' => 'ai',
                'title' => 'AI assessment and AI assistant',
                'text' => 'AI scores open answers, lists strengths and weaknesses, estimates the chance an answer was written by AI, and answers questions from your knowledge base.',
            ],
            [
                'icon' => 'calendar',
                'title' => 'Booking and reminders',
                'text' => 'Time-slot schedules, booking right in the bot, rescheduling and cancellations, reminders before and after the meeting.',
            ],
            [
                'icon' => 'broadcast',
                'title' => 'Segments and broadcasts',
                'text' => 'Filters by answers, scores and activity, saved groups, broadcasts sent instantly or on a schedule.',
            ],
            [
                'icon' => 'chart',
                'title' => 'Notifications and reports',
                'text' => 'Candidate profiles in your team chat, rows in Google Sheets, a daily funnel report in Telegram.',
            ],
        ],
    ],
    'scenarios' => [
        'title' => 'How it is used',
        'items' => [
            [
                'title' => 'High-volume hiring',
                'text' => 'The bot takes each applicant through a questionnaire and AI assessment, books suitable ones for an interview, and sends HR the candidate profile.',
                'route' => 'features#hiring-funnel',
            ],
            [
                'title' => 'Employee onboarding',
                'text' => 'New hires get information step by step, take short tests on the rules and ask the AI assistant questions. Mentors see who has completed what.',
                'route' => 'features#onboarding',
            ],
            [
                'title' => 'Leads and customer bookings',
                'text' => 'The bot clarifies the request, qualifies the lead and books a consultation with reminders. The manager receives a ready-to-work lead.',
                'route' => 'features#leads-booking',
            ],
        ],
    ],
    'offers' => [
        'title' => 'Ways to work with us',
        'items' => [
            [
                'title' => 'A bot for your company',
                'text' => 'We build the flows around your process, connect your chats and spreadsheets, and support the bot after launch.',
                'route' => 'integration',
            ],
            [
                'title' => 'Partner program',
                'text' => 'Refer clients or resell bots on your own terms. Earn up to 50% of client payments.',
                'route' => 'partners',
            ],
        ],
    ],
    'blog' => [
        'title' => 'From the blog',
    ],
    'cta' => [
        'title' => 'Tell us which process you want to automate',
        'text' => 'We will reply on Telegram, show a similar flow and suggest a suitable plan.',
        'label' => 'Message us on Telegram',
    ],
];
