<?php

namespace App\Policies;

use App\Models\LifeArea;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class LifeAreaPolicy
{
    use OwnedByUser;
}
