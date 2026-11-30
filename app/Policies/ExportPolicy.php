<?php

namespace App\Policies;

use App\Enums\ExportStatus;
use App\Models\Export;
use App\Models\User;

class ExportPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    /**
     * Only the admin who asked for a finished export may take it.
     */
    public function download(User $user, Export $export): bool
    {
        return $user->isAdmin()
            && $export->user_id === $user->id
            && $export->status === ExportStatus::Ready;
    }
}
