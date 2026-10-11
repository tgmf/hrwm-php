<?php
// site/content/en/hr.php
// standalone HR-service landing (EN) — no product/bot wording, no links to the rest of the site
// ASSUMPTIONS (confirm): blue-collar and high-volume hiring + onboarding; final interview and decision stay with the client;
// focus — construction, industry, rotational work, Kazakhstan; pricing on request

return [
    'brand' => '[HR service name]',
    'meta' => [
        'title' => 'Blue-collar hiring and onboarding',
        'description' => 'We handle the flow of applications, screening, interview booking and onboarding of new hires. You only meet suitable candidates.',
    ],
    'hero' => [
        'title' => 'Blue-collar hiring and onboarding',
        'subtitle' => 'We take care of applications, initial screening, interview booking and a new employee’s first weeks. You meet only suitable candidates and decide who to hire.',
        'cta_label' => 'Discuss your vacancies',
    ],
    'pains' => [
        'title' => 'Sound familiar?',
        'items' => [
            'Plenty of applications, few suitable ones, and days spent on phone calls.',
            'Half of the candidates don’t show up for the interview.',
            'New hires leave in the first weeks before they settle in.',
            'Rotational and seasonal hiring rounds repeat again and again.',
            'HR is stuck with routine instead of working with people.',
        ],
    ],
    'service' => [
        'title' => 'What we do',
        'items' => [
            ['title' => 'Sourcing and applications', 'text' => 'We post vacancies and accept applications around the clock, in a messenger candidates already use.'],
            ['title' => 'Initial screening', 'text' => 'We check requirements, experience and documents against your criteria. Every candidate gets a score.'],
            ['title' => 'Interview booking', 'text' => 'Suitable candidates pick a convenient time themselves. We send reminders, so fewer people miss the interview.'],
            ['title' => 'Onboarding', 'text' => 'New employees get information about the company, rules and documents step by step and take short tests. You see who is at which stage.'],
            ['title' => 'Reporting', 'text' => 'All candidates, scores and statuses in one shared spreadsheet. A regular hiring funnel report.'],
        ],
    ],
    'process' => [
        'title' => 'How we work',
        'steps' => [
            ['title' => 'Brief', 'text' => 'We discuss vacancies, volumes, requirements and deadlines.'],
            ['title' => 'Criteria', 'text' => 'We agree on screening questions, must-have requirements and the interview process.'],
            ['title' => 'Launch', 'text' => 'We publish the vacancies and start accepting applications.'],
            ['title' => 'Screening', 'text' => 'We pass you screened candidates with their profile and score and book them for an interview.'],
            ['title' => 'First day and beyond', 'text' => 'We support new hires during their first weeks and keep you updated.'],
        ],
    ],
    'results' => [
        'title' => 'What you get',
        'items' => [
            ['value' => '24/7', 'label' => 'applications accepted, no days off'],
            ['value' => '1 profile', 'label' => 'per candidate: answers, score, interview time'],
            ['value' => '1 spreadsheet', 'label' => 'with all candidates and statuses'],
            ['value' => 'Daily', 'label' => 'an up-to-date hiring funnel summary'],
        ],
    ],
    'faq' => [
        ['q' => 'Which roles do you hire for?', 'a' => 'Blue-collar and high-volume roles: skilled trades, drivers, general workers, rotational crews, seasonal hiring. Engineering and management roles by agreement.'],
        ['q' => 'Who makes the hiring decision?', 'a' => 'You do. We screen and prepare candidates; the interview and the decision are yours.'],
        ['q' => 'How much does it cost?', 'a' => 'It depends on the number and type of vacancies, deadlines and whether you need onboarding. We will quote after a short call.'],
        ['q' => 'Which regions do you cover?', 'a' => 'Our main focus is Kazakhstan. Other regions are discussed individually.'],
        ['q' => 'Can we get onboarding only, without hiring?', 'a' => 'Yes. We can onboard employees you hire yourself.'],
    ],
    'cta' => [
        'title' => 'Tell us about your vacancies',
        'text' => 'Let us know who and how many people you need to hire — we will suggest a format and price.',
        'label' => 'Message us on Telegram',
    ],
];
