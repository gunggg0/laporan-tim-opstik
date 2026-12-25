<?php

namespace App\Policies;

use App\Models\Agenda;
use App\Models\User;

class AgendaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Agenda $agenda): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManageAgendas();
    }

    public function update(User $user, Agenda $agenda): bool
    {
        return $user->canManageAgendas();
    }

    public function delete(User $user, Agenda $agenda): bool
    {
        return $user->canManageAgendas();
    }
}
