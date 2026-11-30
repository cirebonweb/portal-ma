<?php

namespace App\Controllers\User;

/** Menegakkan kontrak satu group APP tanpa menyalin CRUD pengguna CORE. */
class UserList extends \Cirebonweb\Controllers\User\UserList
{
    protected function grupYangBolehDitetapkan(): array
    {
        return array_values(array_intersect(parent::grupYangBolehDitetapkan(), config('AuthGroups')->assignableGroups));
    }

    protected function normalisasiGrupDiminta($input): array
    {
        if (is_array($input) && (! array_is_list($input) || count($input) !== 1 || ! is_string(reset($input)))) {
            return ['__invalid_multiple_groups__'];
        }
        if (! is_string($input) && ! is_array($input) && $input !== null) {
            return ['__invalid_group_input__'];
        }
        $groups = parent::normalisasiGrupDiminta($input);
        if (count($groups) > 1) {
            // Marker invalid diteruskan ke validator CORE; jangan mengambil group pertama.
            return ['__invalid_multiple_groups__'];
        }

        return $groups;
    }

    protected function terapkanGrup($target, array $groups): void
    {
        if (count($groups) !== 1 || ! in_array($groups[0], $this->grupTerdaftar(), true)) {
            throw new \InvalidArgumentException('Akun wajib memiliki tepat satu group terdaftar.');
        }

        // Shield mengganti himpunan group sekaligus, bukan remove/add bertahap.
        $target->syncGroups($groups[0]);
    }
}