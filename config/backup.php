<?php

return [
    // Name of a filesystem disk to copy backups to (e.g. "backups", set up in config/filesystems.php). Empty = keep them on this server only.
    'disk' => env('BACKUP_DISK'),
];
