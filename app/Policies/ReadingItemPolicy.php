<?php

namespace App\Policies;

use App\Models\ReadingItem;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class ReadingItemPolicy
{
    use OwnedByUser;
}
