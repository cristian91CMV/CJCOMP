<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PasswordSessionService
{
    public function invalidateOtherSessions(User $user, ?string $currentSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table', 'sessions');
        if (! Schema::hasTable($table)) {
            return;
        }

        $sessions = DB::table($table)->where('user_id', $user->getAuthIdentifier());

        if ($currentSessionId !== null) {
            $sessions->where('id', '!=', $currentSessionId);
        }

        $sessions->delete();
    }
}
