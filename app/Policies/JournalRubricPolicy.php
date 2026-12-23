<?php

namespace App\Policies;

use App\Models\JournalRubric;
use App\Models\User;

class JournalRubricPolicy
{
    public function view(User $user, JournalRubric $rubric): bool
    {
        if ($rubric->is_system_preset || $rubric->user_id === $user->id || $user->isSuperAdmin()) {
            return true;
        }

        return $rubric->organization_id !== null
            && $rubric->organization !== null
            && $rubric->organization->hasMember($user);
    }

    public function update(User $user, JournalRubric $rubric): bool
    {
        if ($rubric->is_system_preset) {
            return $user->isSuperAdmin();
        }

        if ($rubric->user_id === $user->id) {
            return true;
        }

        return $rubric->organization_id !== null
            && $rubric->organization !== null
            && $rubric->organization->isEditor($user);
    }

    public function delete(User $user, JournalRubric $rubric): bool
    {
        return $this->update($user, $rubric);
    }
}
