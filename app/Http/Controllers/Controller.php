<?php

namespace App\Http\Controllers;

use App\Models\Team;

abstract class Controller
{
    protected function role(Team $team, bool $admin = false): string
    {
        $role = $team->roleOf(auth()->user());
        abort_unless($role && (! $admin || in_array($role, ['owner', 'admin'])), 403, 'You do not have access to this action.');

        return $role;
    }
}
