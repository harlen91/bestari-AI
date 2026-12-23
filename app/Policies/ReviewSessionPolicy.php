<?php

namespace App\Policies;

use App\Models\ReviewSession;
use App\Models\User;

class ReviewSessionPolicy
{
    public function view(User $user, ReviewSession $session): bool
    {
        if ($session->user_id === $user->id) {
            return true;
        }

        return $session->organization_id !== null
            && $session->organization !== null
            && $session->organization->hasMember($user);
    }

    public function update(User $user, ReviewSession $session): bool
    {
        if ($session->user_id === $user->id) {
            return true;
        }

        return $session->organization_id !== null
            && $session->organization !== null
            && $session->organization->isEditor($user);
    }

    public function delete(User $user, ReviewSession $session): bool
    {
        if ($session->user_id === $user->id) {
            return true;
        }

        return $session->organization_id !== null
            && $session->organization !== null
            && $session->organization->isEditor($user);
    }

    public function export(User $user, ReviewSession $session): bool
    {
        return $this->view($user, $session);
    }

    public function purge(User $user, ReviewSession $session): bool
    {
        return $this->update($user, $session);
    }
}
