<?php

namespace App\Libraries;

use CodeIgniter\Shield\Entities\User;

final class PrintingDevelopmentAccess
{
    public function allows(?User $user): bool
    {
        return $this->allowsInEnvironment(ENVIRONMENT, config('PrintingDevelopment')->accountIds, $user);
    }

    /** Parameter eksplisit agar larangan production diuji tanpa mengubah konstanta runtime. */
    public function allowsInEnvironment(string $environment, string $allowlist, ?User $user): bool
    {
        if (! in_array($environment, ['development', 'testing'], true) || $user === null
            || ! $user->active || $user->id === null) {
            return false;
        }

        $groups = $user->getGroups();
        if (! array_is_list($groups) || count($groups) !== 1 || ! is_string($groups[0])
            || ! isset(config('AuthGroups')->groups[$groups[0]])) {
            return false;
        }

        $ids = array_map('trim', explode(',', $allowlist));
        foreach ($ids as $id) {
            if (! preg_match('/\A[1-9][0-9]*\z/', $id)) {
                return false; // Salah konfigurasi tidak membuka sebagian allowlist.
            }
        }

        return in_array((string) $user->id, $ids, true);
    }
}