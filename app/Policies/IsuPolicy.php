<?php

namespace App\Policies;

use App\Models\Isu;
use App\Models\User;

/**
 * Debottlenecking isu. Melihat: risiko.lihat (pengguna terbatas hanya PSN yang diampu).
 * Mengubah analisis & tindak lanjut: risiko.input (peran ubah terbatas hanya PSN yang diampu). Super Admin lewat Gate::before.
 */
class IsuPolicy
{
    public function view(User $user, Isu $isu): bool
    {
        return $user->can('risiko.lihat') && (! $user->lihatTerbatas() || $user->mengampuPsn($isu->psn_id));
    }

    public function update(User $user, Isu $isu): bool
    {
        return $user->can('risiko.input') && (! $user->ubahTerbatas() || $user->mengampuPsn($isu->psn_id));
    }
}
