<?php

namespace App\Policies;

use App\Models\Paper;
use App\Models\User;

class PaperPolicy
{
    public function view(User $user, Paper $paper): bool
    {
        return $paper->added_by === $user->getKey();
    }

    public function update(User $user, Paper $paper): bool
    {
        return $paper->added_by === $user->getKey();
    }

    public function delete(User $user, Paper $paper): bool
    {
        return $paper->added_by === $user->getKey();
    }
}
