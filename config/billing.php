<?php

return [
    'launch_date' => env('PLOYEEHUB_LAUNCH_DATE', '2026-12-04'),
    'promo_months' => (int) env('PLOYEEHUB_PROMO_MONTHS', 3),
    'free_job_quota' => (int) env('PLOYEEHUB_FREE_JOB_QUOTA', 5),
    'bank_accounts' => [
        [
            'bank' => 'Bank BCA',
            'number' => '8801 2345 6789',
            'holder' => 'PT PloyeeHub Indonesia',
        ],
        [
            'bank' => 'Bank Mandiri',
            'number' => '1320 0098 7654 3',
            'holder' => 'PT PloyeeHub Indonesia',
        ],
    ],
];
