<?php

namespace App\Policies;

use App\Models\Habit;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class HabitPolicy
{
    use OwnedByUser;
}
