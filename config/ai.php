<?php

return [
    // Keywords for AI services per locale
    'locales' => [
        'ar' => [
            'keywords' => [
                'order' => ['طلب', 'أمر', 'طلبية'],
                'date' => ['موعد', 'تاريخ'],
                'priority' => ['أولوية', 'درجة الأهمية'],
            ],
        ],
        'en' => [
            'keywords' => [
                'order' => ['order', 'request'],
                'date' => ['date', 'deadline'],
                'priority' => ['priority', 'importance'],
            ],
        ],
    ],
    // Default cache TTL (minutes) for AI‑assistant heavy calculations
    'cache_ttl' => env('AI_CACHE_TTL', 5),
];