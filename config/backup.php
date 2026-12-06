<?php

return [
    // Name of a filesystem disk to copy backups to (e.g. "backups", set up in config/filesystems.php). Empty = keep them on this server only.
    'disk' => env('BACKUP_DISK'),
    // Where the nightly copies are written on this server.
    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),
];
