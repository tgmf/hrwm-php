<?php
// site/content/en/partners.php
// Partners page (EN)
// IMPORTANT: agreement terms are confidential (clause 7.1) — publicly only "up to 50%", no breakdown by period or deadlines

return [
    'meta' => [
        'title' => 'Partner program — tgbottech',
        'description' => 'Refer clients or resell Telegram bots on your own terms. Agent and reseller models, earn up to 50% of client payments.',
    ],
    'hero' => [
        'title' => 'Earn with Telegram bots for business',
        'subtitle' => 'You find clients and manage the relationship. We set up the bots and handle the technical side and support. Earn up to 50% of client payments.',
        'cta_label' => 'Become a partner',
    ],
    'models' => [
        'title' => 'Two ways to partner',
        'items' => [
            [
                'title' => 'Agent',
                'text' => 'You refer a client; they sign the contract and pay us directly. You receive a monthly commission for as long as the client uses the platform.',
                'points' => [
                    'No invoicing or collecting payments from the client',
                    'Commission on every paid month',
                    'The client is registered to you',
                    'Open to companies, sole proprietors, self-employed and individuals',
                ],
            ],
            [
                'title' => 'Reseller',
                'text' => 'You sign the contract with the client in your own name and set your own price. You pay us a discounted partner price.',
                'points' => [
                    'Your own price and terms for the client',
                    'Offer the solution under your own name',
                    'The client stays yours for as long as your contract with them runs',
                    'You manage the client, we provide technical support',
                ],
            ],
        ],
    ],
    'commission' => [
        'title' => 'How much you can earn',
        'text' => 'Agents earn up to 50% of the client’s plan and subscriber-overage payments. Resellers get up to 50% off list prices. The model is chosen separately for each client.',
    ],
    'how' => [
        'title' => 'How it works',
        'steps' => [
            ['title' => 'Agreement', 'text' => 'We sign a partner agreement. Scanned copies are enough — no need to exchange originals.'],
            ['title' => 'Client registration', 'text' => 'Before contract talks begin, you register the client through the partner bot. Once confirmed, the client is registered to you.'],
            ['title' => 'Task and requirements', 'text' => 'Together with the client we define the requirements. Each project gets a Telegram work group: you, the client and our support.'],
            ['title' => 'Implementation', 'text' => 'We set up the flows and integrations, launch the bot and support it. You remain the client’s main contact.'],
            ['title' => 'Reports and payouts', 'text' => 'Every month you get a report on your clients’ payments, followed by your commission payout or an invoice at the partner price.'],
        ],
    ],
    'faq' => [
        ['q' => 'Do I need a company to become a partner?', 'a' => 'No. A partner can be a company, a sole proprietor, a self-employed person or an individual — closing documents follow your status.'],
        ['q' => 'Do I need to know how bots work?', 'a' => 'No. We handle setup and technical support. You need to understand the client’s task — we help with presentations and proposals and give you demo access to the platform.'],
        ['q' => 'Can I work with clients in other countries?', 'a' => 'Yes, there are no territory limits. The exception is companies and persons on sanctions lists.'],
        ['q' => 'Is the partnership exclusive?', 'a' => 'No. You can work with other products, and we work with other partners. A client registered to you stays yours.'],
        ['q' => 'Can I offer my own services to the client?', 'a' => 'Yes: consulting, content, marketing, training — in your own name and at your own expense.'],
        ['q' => 'Which currencies do you settle in?', 'a' => 'US dollars, or by agreement EUR, GEL, KZT or RUB.'],
    ],
    'cta' => [
        'title' => 'Want to become a partner?',
        'text' => 'Message us on Telegram — we’ll send the agreement and materials and open demo access.',
        'label' => 'Message us on Telegram',
    ],
];
