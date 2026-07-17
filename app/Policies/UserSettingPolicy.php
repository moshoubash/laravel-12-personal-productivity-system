<?php

namespace App\Policies;

use App\Models\UserSetting;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class UserSettingPolicy
{
    use OwnedByUser;
}
