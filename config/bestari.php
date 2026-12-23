<?php

return [
    'pipeline_mode' => env('BESTARI_PIPELINE_MODE', 'queue'),
    'cpanel_cron_queue' => (bool) env('BESTARI_CPANEL_CRON_QUEUE', false),
    'stage_time_limit' => (int) env('BESTARI_STAGE_TIME_LIMIT', 120),
    'usd_to_idr' => (int) env('BESTARI_USD_TO_IDR', 16000),
    'llm_pricing' => [
        'default' => ['input_per_1m' => 0.15, 'output_per_1m' => 0.60],
        'deepseek-v4-flash' => ['input_per_1m' => 0.14, 'output_per_1m' => 0.28],
        'deepseek-v4.1-flash:netra' => ['input_per_1m' => 0.27, 'output_per_1m' => 1.10],
        'gemini-2.5-flash' => ['input_per_1m' => 0.15, 'output_per_1m' => 0.60],
    ],
];
