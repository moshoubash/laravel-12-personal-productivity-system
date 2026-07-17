<?php

namespace App\Policies;

use App\Models\Goal;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class GoalPolicy
{
    use OwnedByUser;
}
