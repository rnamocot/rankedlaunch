<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/** When the hourly job last ran. Kept in the database, because every deploy clears the cache. */
class Heartbeat
{
    private const KEY = 'system.scheduler_last_run';

    /** The job runs hourly; two missed runs means something is wrong. */
    private const LATE_AFTER_HOURS = 2;

    public function beat(): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => self::KEY],
            ['value' => json_encode(now()->toIso8601String()), 'updated_at' => now(), 'created_at' => now()],
        );
    }

    public function lastRun(): ?Carbon
    {
        try {
            $value = DB::table('settings')->where('key', self::KEY)->value('value');
        } catch (Throwable) {
            return null; // the System page must still open when the database is down
        }

        return $value ? Carbon::parse(json_decode($value)) : null;
    }

    public function healthy(): bool
    {
        return (bool) $this->lastRun()?->gt(now()->subHours(self::LATE_AFTER_HOURS));
    }
}
