<?php

namespace App\Policies;

use App\Models\PomodoroSession;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class PomodoroSessionPolicy
{
    use OwnedByUser;
}
