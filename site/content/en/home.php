<?php
// site/content/en/home.php
// homepage (EN)

return [
    'meta' => [
        'title' => 'tgbottech — Telegram bots for hiring, onboarding and bookings',
        'description' => 'Telegram bots that walk candidates, employees and customers through your process: questionnaires, AI assessment, booking, reminders and reports.',
    ],
    'hero' => [
        'badge' => 'Telegram assistants for business',
        'title' => 'Any process in Telegram. Live in days,',
        'title_accent' => 'not months.',
        'subtitle' => 'Telegram assistants that run hiring, onboarding, client requests and bookings. Results land in your team chat and spreadsheets.',
        'chips' => ['Hiring', 'Onboarding', 'Leads', 'Bookings', 'Broadcasts'],
        'cta_label' => 'Discuss your task',
        'secondary_label' => 'See how it works',
        // the chat on the phone: messages from the bot, the user's replies and keyboard buttons
        'chat' => [
            'name' => 'NordLog Hiring',
            'status' => 'bot',
            'input' => 'Message',
            'messages' => [
                ['from' => 'bot', 'text' => 'Hi! I’m the NordLog hiring assistant. Applying for Warehouse operator?'],
                ['buttons' => ['Yes, apply']],
                ['from' => 'user', 'text' => 'Yes, apply'],
                ['from' => 'bot', 'text' => 'Do you have forklift experience?'],
                ['from' => 'user', 'text' => '2 years'],
                ['from' => 'bot', 'text' => 'Great, you’re a match. Pick a time for the interview:'],
                ['buttons' => ['Tue 10:00', 'Wed 15:30']],
            ],
        ],
        // the cards around the phone: where the results land (up to three)
        'results' => [
            ['label' => 'GOOGLE SHEETS', 'text' => '+1 row added'],
            ['label' => 'HR CHAT', 'title' => 'Candidate profile', 'text' => 'Warehouse operator · match'],
            ['label' => 'BOOKED', 'title' => 'Tue, 10:00', 'text' => 'Reminder set'],
        ],
    ],
    'why' => [
        'eyebrow' => 'Why 8rook',
        'title' => 'Why teams choose 8rook',
        'lead' => 'An assistant takes the routine off your team, in the messenger people already use.',
        'items' => [
            ['title' => 'Fast launch', 'text' => 'A working assistant within days. Your team installs nothing new.'],
            ['title' => 'Nothing to install', 'text' => 'People already have Telegram, so more of them finish the process.'],
            ['title' => 'Changes the same day', 'text' => 'Edit questions or steps in minutes, without developers.'],
            ['title' => 'AI does the first pass', 'text' => 'Screens answers, flags strong candidates and answers routine questions 24/7.'],
            ['title' => 'Results where you work', 'text' => 'Profiles in your team chat, data in Google Sheets, a daily report.'],
            ['title' => 'One assistant, many processes', 'text' => 'Add onboarding or sales later, with the same assistant.'],
        ],
    ],
    'use_cases' => [
        'eyebrow' => 'Use cases',
        'title' => 'One platform, different jobs',
        'items' => [
            ['title' => 'High-volume hiring', 'text' => 'Screens large applicant pools, so HR only talks to people who fit.', 'route' => 'features#hiring-funnel'],
            ['title' => 'Employee onboarding', 'text' => 'New hires learn at their own pace, and mentors stop answering the same questions.', 'route' => 'features#onboarding'],
            ['title' => 'Leads and bookings', 'text' => 'Qualifies requests, books them with reminders and passes warm leads to managers.', 'route' => 'features#leads-booking'],
        ],
    ],
    'how' => [
        'eyebrow' => 'How it works',
        'title' => 'From idea to launch',
        'lead' => 'Three steps. You only need to do the first one.',
        'steps' => [
            ['title' => 'Tell us your process', 'text' => 'A short call or a few Telegram messages is enough.'],
            ['title' => 'We build and connect', 'text' => 'We set up the flows, your chats and spreadsheets for you.'],
            ['title' => 'Launch and fine-tune', 'text' => 'The assistant goes live, and we adjust it based on real results.'],
        ],
    ],
    'offers' => [
        'eyebrow' => 'Ways to work with us',
        'title' => 'Pick your seat at the table',
        // the button opens the Telegram link 'cta' of the settings, or the page 'route'
        'company' => [
            'eyebrow' => 'For companies',
            'title' => 'An assistant for your company',
            'text' => 'We build it around your process, connect your chats and spreadsheets, and stay with you after launch.',
            'label' => 'Discuss your task',
            'cta' => 'integration',
        ],
        'partners' => [
            'eyebrow' => 'Partner program',
            'figure' => 'up to 50%',
            'title' => 'Refer or resell, on your terms',
            'text' => 'Bring clients or resell assistants under your own brand. Earn up to 50% of client payments.',
            'label' => 'Become a partner',
            'route' => 'partners',
        ],
    ],
    'blog' => [
        'eyebrow' => 'Blog',
        'title' => 'From the blog',
        'all_label' => 'All posts',
        'series' => [
            'eyebrow' => 'Series',
            'title' => 'Raising interview show-up rates',
            'text' => 'Lessons from one hiring funnel of about 4,500 candidates, post by post.',
            'label' => 'Read the series',
            'route' => 'blog',
        ],
    ],
    'cta' => [
        'title' => 'Which process should we launch first?',
        'text' => 'Message us on Telegram. We’ll show a similar flow and suggest a suitable plan.',
        'label' => 'Message us on Telegram',
    ],
];
