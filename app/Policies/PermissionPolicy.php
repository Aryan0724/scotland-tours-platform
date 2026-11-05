<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base for records that are simply "view" or "manage" by permission (routes, rates,
 * templates, pages...). Nothing is ever force-deleted from the admin panel.
 */
abstract class PermissionPolicy
{
    abstract protected function viewPermission(): string;

    /** Return null when nobody may change these records from the panel (read-only). */
    abstract protected function managePermission(): ?string;

    public function viewAny(User $user): bool
    {
        return $user->can($this->viewPermission());
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can($this->viewPermission());
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->canManage($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->canManage($user);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $this->canManage($user);
    }

    public function replicate(User $user, Model $record): bool
    {
        return $this->canManage($user);
    }

    protected function canManage(User $user): bool
    {
        $permission = $this->managePermission();

        return $permission !== null && $user->can($permission);
    }
}
