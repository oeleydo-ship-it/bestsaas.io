<?php

namespace App\Policies;

use App\Domain\Identity\Models\Role;
use App\Domain\Owner\Models\ProductEditRequest;
use App\Models\User;

/** Moderators and admins review; nobody reviews their own change. (Super Admin is allowed earlier by Gate::before.) */
class ProductEditRequestPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasAnyRole([Role::MODERATOR, Role::ADMIN]);
    }

    public function decide(User $u, ProductEditRequest $request): bool
    {
        return $this->viewAny($u) && $request->user_id !== $u->id;
    }
}
