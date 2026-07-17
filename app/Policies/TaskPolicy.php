<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class TaskPolicy
{
    use OwnedByUser;
}
