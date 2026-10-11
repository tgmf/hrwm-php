<?php
// site/content/en/plans.php
// pricing — shared block for the Partners and Integration pages (EN)
// source: price list (Appendix 3 to the partner agreement)

return [
    'title' => 'Plans',
    'note' => 'Prices in USD, excluding VAT. Setup is a one-time payment. Work beyond the plan and extra AI token packs are quoted separately.',

    // plan card field labels
    'labels' => [
        'price_period' => 'per month',
        'setup' => 'Turnkey setup',
        'subscribers' => 'Subscribers included',
        'overage' => 'Above the limit',
        'features' => 'What’s included',
    ],

    'plans' => [
        [
            'name' => 'Minimal',
            'price' => '$0',
            'setup' => '$34',
            'subscribers' => '1,000',
            'overage' => 'not available',
            'features' => [
                'Questionnaires and data collection',
                'Points per answer',
                'Notifications and posting to groups',
                'Technical support',
            ],
        ],
        [
            'name' => 'Standard',
            'price' => '$75',
            'setup' => '$75',
            'subscribers' => '1,000',
            'overage' => '$0.075 per subscriber',
            'features' => [
                'Everything in Minimal',
                'Conditional branching',
                'Google Sheets',
                'Analytics and reports',
                'Triggers and reminders',
                'Booking',
                'Photos, video and documents',
            ],
        ],
        [
            'name' => 'Expert',
            'price' => '$149',
            'setup' => '$149',
            'subscribers' => '2,000',
            'overage' => '$0.075 per subscriber',
            'features' => [
                'Everything in Standard',
                'Automatic subscriber segmentation',
                'Broadcasts',
                'AI questionnaire assessment',
                'AI assistant',
            ],
        ],
        [
            'name' => 'Enterprise',
            'price' => 'Custom',
            'setup' => 'quoted',
            'subscribers' => 'unlimited',
            'overage' => '—',
            'features' => [
                'Everything in Expert',
                'Custom development and integrations',
                'Specific data storage requirements',
            ],
        ],
    ],
];
