<?php

namespace App\Libraries;

use CodeIgniter\Shield\Entities\User;

/**
 * Batas kewenangan group Audit H; bukan pengganti validasi keadaan transaksi.
 * Sumber izin tetap AuthGroups Shield, tanpa tabel atau role engine tambahan.
 */
final class PrintingAccess
{
    public function allows(string $permission, ?User $user): bool
    {
        $config = config('AuthGroups');
        if (! preg_match('/\Aprinting\.h(?:0[1-9]|1[0-9]|20)\z/', $permission)
            || ! isset($config->permissions[$permission]) || $user === null) {
            return false;
        }

        $groups = $user->getGroups();
        if (! is_array($groups) || ! array_is_list($groups) || count($groups) !== 1
            || ! is_string($groups[0]) || ! isset($config->groups[$groups[0]])) {
            return false;
        }

        $permissions = $config->matrix[$groups[0]] ?? null;
        // Tidak menerima wildcard atau permission individual sebagai perluasan H.
        if (! is_array($permissions) || ! array_is_list($permissions)
            || ! in_array($permission, $permissions, true)) {
            return false;
        }
        foreach ($permissions as $configured) {
            if (! is_string($configured) || ! isset($config->permissions[$configured])) {
                return false;
            }
        }

        return $user->can($permission);
    }
}