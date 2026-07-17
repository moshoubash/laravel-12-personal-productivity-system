<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Policies\Concerns\OwnedByUser;

class ConversationPolicy
{
    use OwnedByUser;
}
