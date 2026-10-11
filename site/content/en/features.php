<?php
// site/content/en/features.php
// features page: all capabilities + use-case scenarios (EN)

return [
    'meta' => [
        'title' => 'Features — tgbottech',
        'description' => 'Flow editor, questionnaires and tests, AI assessment, booking, triggers, broadcasts, analytics and integrations. Example flows for hiring, onboarding and leads.',
    ],
    'hero' => [
        'title' => 'Everything your process needs to run on its own',
        'subtitle' => 'The bot asks questions, checks answers, scores, books, reminds and keeps your team informed. Below are all the features and examples of ready-made flows.',
        'cta_label' => 'Discuss your task',
    ],

    // feature groups; id is used as the anchor (#editor etc.)
    'groups' => [
        [
            'id' => 'editor',
            'title' => 'Flow editor',
            'intro' => 'A flow is a diagram of blocks on a canvas. You see all of it at once, and it is easy to change.',
            'items' => [
                ['title' => 'Blocks and links', 'text' => 'Messages with text, buttons and media (photos, video, audio, documents). Each button leads to its own next step.'],
                ['title' => 'Conditions', 'text' => 'An invisible router block picks the next step based on answers, scores or booking status. Conditions can be combined with AND and OR.'],
                ['title' => 'Draft and publish', 'text' => 'Changes are saved automatically, while the bot runs on the published version — so you can safely edit a live bot.'],
                ['title' => 'Comfortable to work with', 'text' => 'Copy and paste blocks, box selection, zoom, sticky notes for your team.'],
            ],
        ],
        [
            'id' => 'forms',
            'title' => 'Questionnaires and tests',
            'intro' => 'The bot collects data you don’t have to double-check.',
            'items' => [
                ['title' => 'Answer validation', 'text' => 'Full name, phone, email, link, hh.ru CV link, number, text only. If an answer doesn’t fit, the bot explains the error and waits for a correct one.'],
                ['title' => 'Points and verdicts', 'text' => 'Every button has its own score. The bot adds them up and shows a verdict by threshold: “Excellent”, “Try again” and so on.'],
                ['title' => 'Finished profile', 'text' => 'Questions and answers are compiled into one profile with contact details at the top. It can be sent to HR and saved to a spreadsheet.'],
                ['title' => 'Attempts', 'text' => 'A test can be retaken — results count from the latest attempt, and the attempt number is kept.'],
            ],
        ],
        [
            'id' => 'ai',
            'title' => 'Artificial intelligence',
            'intro' => 'AI takes over what used to need a person: reading a detailed answer or answering a question.',
            'items' => [
                ['title' => 'Questionnaire assessment', 'text' => 'Overall score, verdict, strengths and weaknesses, a score and comment for every question. You set the criteria — for the whole questionnaire and for individual questions.'],
                ['title' => 'AI-text check', 'text' => 'For detailed answers, the bot estimates the probability that the text was written by AI.'],
                ['title' => 'AI assistant', 'text' => 'Answers questions from candidates, employees or customers using your knowledge base, and keeps the conversation context.'],
                ['title' => 'Reliability', 'text' => 'If the AI service is overloaded, the request is retried automatically, including through another region.'],
            ],
        ],
        [
            'id' => 'logic',
            'title' => 'Variables and personalization',
            'intro' => 'Every message can take into account who reads it and what they answered before.',
            'items' => [
                ['title' => 'Variables', 'text' => 'Name, answers, scores, booking time and any custom values are inserted into text, buttons and conditions.'],
                ['title' => 'Calculations', 'text' => 'Formulas right in the text: average score, percentages, rounding.'],
                ['title' => 'Flow settings', 'text' => 'Constants such as a promo code or a manager’s contact. Load them from CSV or Google Sheets and change them with a command in the bot, without opening the editor.'],
            ],
        ],
        [
            'id' => 'triggers',
            'title' => 'Triggers and reminders',
            'intro' => 'The bot comes back to people at the right moment on its own.',
            'items' => [
                ['title' => 'Follow-ups', 'text' => 'If someone stops at a step, the bot writes again after a set time — for example after an hour, a day and three days.'],
                ['title' => 'Meeting reminders', 'text' => 'A day and an hour before the booking, and a “How did it go?” after the meeting.'],
                ['title' => 'Time zones', 'text' => 'Send times, dates and slots are calculated in the bot’s time zone.'],
            ],
        ],
        [
            'id' => 'booking',
            'title' => 'Booking',
            'intro' => 'Interviews, consultations, visits — booked without calls or back-and-forth messages.',
            'items' => [
                ['title' => 'Slots', 'text' => 'Generate a schedule by working days and hours, slot length, breaks, booking limit per slot; edit days and slots by hand.'],
                ['title' => 'Booking rules', 'text' => 'Minimum notice before booking, how far ahead slots are shown, limits on cancellations and rescheduling.'],
                ['title' => 'For your team', 'text' => 'A report of upcoming bookings in your team chat. Click a slot to see who booked it and their questionnaire.'],
            ],
        ],
        [
            'id' => 'audience',
            'title' => 'Subscribers and broadcasts',
            'intro' => 'Everyone who has messaged the bot — in one database with their answer history.',
            'items' => [
                ['title' => 'Filters', 'text' => 'By flow step, answers, scores, bookings, activity and sign-up date. An advanced query for complex conditions.'],
                ['title' => 'Groups', 'text' => 'A saved filter becomes a group whose members update automatically.'],
                ['title' => 'Broadcasts', 'text' => 'Instant or scheduled, with buttons and the flow continuing from there. Sending speed respects Telegram limits.'],
                ['title' => 'History and export', 'text' => 'Each person’s answers and scores, CSV export, blocking of abusers.'],
            ],
        ],
        [
            'id' => 'reports',
            'title' => 'Notifications, reports and integrations',
            'intro' => 'Your team learns about results where it already works.',
            'items' => [
                ['title' => 'Chat notifications', 'text' => 'A candidate or lead profile sent to a private chat, a group or a specific group topic.'],
                ['title' => 'Google Sheets', 'text' => 'Every questionnaire or event becomes a new row in your spreadsheet.'],
                ['title' => 'Analytics', 'text' => 'Funnel: started, passed, booked, cancelled. Report templates with daily updates in Telegram.'],
                ['title' => 'Leaderboards', 'text' => 'A ranking by score for a chosen period — for contests, training and motivation.'],
            ],
        ],
        [
            'id' => 'management',
            'title' => 'Management and data',
            'intro' => 'Multiple bots, clear permissions and careful handling of data.',
            'items' => [
                ['title' => 'Multiple bots', 'text' => 'All bots and flows in one panel. A flow can be cloned and switched to another bot.'],
                ['title' => 'Admin commands', 'text' => 'From Telegram: block or delete a user, change flow settings.'],
                ['title' => 'User data', 'text' => 'Any user can delete their data with the /deleteme command. Bot tokens are stored encrypted.'],
                ['title' => 'Clean chat', 'text' => 'The bot updates its own message instead of sending a new one at every step — the conversation doesn’t turn into a feed.'],
            ],
        ],
    ],

    // use-case scenarios; id is the anchor linked from the homepage
    'scenarios' => [
        [
            'id' => 'hiring-funnel',
            'title' => 'High-volume hiring',
            'problem' => 'Hundreds of applications, the same questions every time, candidates lost between calls, and HR spending the day on people who don’t fit.',
            'steps' => [
                'The candidate opens the bot from a link in the job post.',
                'The bot collects full name, phone and CV link, validating the format of each answer.',
                'Screening questions with points, plus a few open questions.',
                'AI scores the open answers against your criteria.',
                'Suitable candidates pick an interview time right away; the rest get a polite reply.',
                'HR receives a profile in the team chat: answers, scores, AI verdict, booking time. A row goes to Google Sheets.',
                'The bot reminds about the interview and follows up with those who abandoned the questionnaire.',
            ],
            'result' => 'HR talks only to screened candidates who already have an interview slot. The funnel is visible in a daily report.',
            'image' => 'img/site/scenarios/hiring-funnel.png',
        ],
        [
            'id' => 'onboarding',
            'title' => 'Employee onboarding',
            'problem' => 'New hires get the same explanations over and over, and there is no way to check the rules and instructions were actually read.',
            'steps' => [
                'The employee gets a link to the bot on day one.',
                'Step by step, the bot introduces the company, documents and rules: text, video, files.',
                'Each section ends with a short test with a passing score and a retake option.',
                'The AI assistant answers questions from the internal knowledge base.',
                'The mentor or HR gets notified when the employee completes a stage or gets stuck.',
            ],
            'result' => 'The same onboarding for everyone, without repeated explanations. You see who completed what and with what result.',
            'image' => 'img/site/scenarios/onboarding.png',
        ],
        [
            'id' => 'inbound-requests',
            'title' => 'Employee and customer requests',
            'problem' => 'Questions arrive as private messages to different people, get lost and stay unanswered.',
            'steps' => [
                'The person picks a request topic with buttons.',
                'The bot clarifies details and validates contact information.',
                'The AI assistant answers frequent questions right away.',
                'Other requests go to the right topic of your team group with a full profile.',
                'Every request is logged to a spreadsheet.',
            ],
            'result' => 'One entry point for all questions, clear routing and a request history.',
            'image' => 'img/site/scenarios/inbound-requests.png',
        ],
        [
            'id' => 'leads-booking',
            'title' => 'Leads and customer bookings',
            'problem' => 'Managers waste time on unqualified leads and on agreeing a time; customers forget about meetings.',
            'steps' => [
                'The customer comes to the bot from an ad or your website.',
                'A few questions define the task and budget; the bot scores the answers.',
                'A qualified customer picks a consultation time themselves.',
                'The manager receives the lead with answers in the team chat.',
                'The bot sends reminders a day and an hour before, and asks how it went afterwards.',
                'Rescheduling and cancellations happen in the bot, with limits.',
            ],
            'result' => 'Managers get only qualified leads with a time already booked. Fewer no-shows and less back-and-forth.',
            'image' => 'img/site/scenarios/leads-booking.png',
        ],
    ],

    'cta' => [
        'title' => 'Don’t see your process?',
        'text' => 'Describe your task — we’ll suggest how to build it on the platform and what would need custom work.',
        'label' => 'Message us on Telegram',
    ],
];
