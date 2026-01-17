<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PredictionSession;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Policy for PredictionSession authorization.
 */
class PredictionSessionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PredictionSession $session): bool
    {
        return $session->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the model.
     * Only allowed before verification.
     */
    public function update(User $user, PredictionSession $session): bool
    {
        return $session->user_id === $user->id && $session->canBeEdited();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PredictionSession $session): bool
    {
        return $session->user_id === $user->id;
    }
}
