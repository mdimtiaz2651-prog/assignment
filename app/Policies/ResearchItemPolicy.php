<?php

namespace App\Policies;

use App\Models\ResearchItem;
use App\Models\User;

class ResearchItemPolicy
{
    /**
     * Visibility is transitive: a supervisor reaches an item through the
     * researcher's supervisor_id, never through a column on the item.
     */
    public function view(User $user, ResearchItem $item): bool
    {
        if ($user->isSupervisor()) {
            return $item->researcher()
                ->where('supervisor_id', $user->getKey())
                ->exists();
        }

        return $item->researcher_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->isSupervisor() || $user->isResearcher();
    }

    public function update(User $user, ResearchItem $item): bool
    {
        return $this->view($user, $item);
    }

    public function delete(User $user, ResearchItem $item): bool
    {
        if ($user->isSupervisor()) {
            return $this->view($user, $item);
        }

        return $item->researcher_id === $user->getKey()
            && $item->created_by === $user->getKey();
    }

    /**
     * Only the person doing the work records the hours.
     */
    public function logProgress(User $user, ResearchItem $item): bool
    {
        return $user->isResearcher() && $item->researcher_id === $user->getKey();
    }

    public function attachPapers(User $user, ResearchItem $item): bool
    {
        return $this->view($user, $item);
    }
}
