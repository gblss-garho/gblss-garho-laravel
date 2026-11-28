<?php

return [
    // If set, every successful db:backup also e-mails the file here (needs working MAIL_* settings). Skipped above max_mb.
    'email_to' => env('BACKUP_EMAIL_TO'),
    'max_mb' => (int) env('BACKUP_EMAIL_MAX_MB', 20),
    // The admin Backups page warns when the newest backup is older than this many hours.
    'stale_hours' => 36,
];
