<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Laporan $laporan): bool
    {
        if ($laporan->isPrivate()) {
            return (int) $laporan->user_id === (int) $user->id;
        }

        return true;
    }

    public function preview(User $user, Laporan $laporan): bool
    {
        return $this->view($user, $laporan);
    }

    public function create(User $user): bool
    {
        return $user->canManageTeamReports();
    }

    public function update(User $user, Laporan $laporan): bool
    {
        if ($laporan->isPrivate()) {
            return (int) $laporan->user_id === (int) $user->id;
        }

        return $user->canManageTeamReports();
    }

    public function delete(User $user, Laporan $laporan): bool
    {
        if ($laporan->isPrivate()) {
            return (int) $laporan->user_id === (int) $user->id;
        }

        return $user->canManageTeamReports();
    }

    public function download(User $user, Laporan $laporan): bool
    {
        if ($laporan->isPrivate()) {
            return (int) $laporan->user_id === (int) $user->id;
        }

        return $user->canManageTeamReports();
    }
}
