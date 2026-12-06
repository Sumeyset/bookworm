<?php

return [
    // Name of a filesystem disk to copy backups to (e.g. "backups", set up in config/filesystems.php). Empty = keep them on this server only.
    'disk' => env('BACKUP_DISK'),
    // Where the nightly copies are written on this server.
    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),
    // Optional passphrase: database backups are then encrypted (AES-256, openssl) and end in .enc.
    // Keep a copy somewhere safe off the server, or the backups can't be restored.
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
];
