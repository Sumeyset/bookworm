<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** A record of what admins did (suspensions, removals, replies, shop changes), shown on the dashboard. */
class AdminLog
{
    public static function record(string $action, ?string $target = null, ?string $details = null): void
    {
        $request = request();
        DB::table('admin_actions')->insert([
            'admin_id' => $request->user()?->id,
            'action' => $action,
            'target' => $target ? mb_substr($target, 0, 120) : null,
            'details' => $details ? mb_substr($details, 0, 500) : null,
            'ip' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
