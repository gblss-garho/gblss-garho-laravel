<?php

return [
    // Where health alerts go. Set MONITOR_EMAIL_TO in the server .env (never commit an address).
    // If empty, the command falls back to BACKUP_EMAIL_TO.
    'email_to' => env('MONITOR_EMAIL_TO'),

    'backup_max_hours' => 36,
    'disk_min_percent' => 10,
    'ssl_warn_days' => 14,
    'error_threshold' => 10,
];
