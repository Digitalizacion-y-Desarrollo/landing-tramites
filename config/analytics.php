<?php

return [
    'retention_days' => max(30, (int) env('ANALYTICS_RETENTION_DAYS', 365)),
];
