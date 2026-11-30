<?php

use App\Libraries\PrintingAccess;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class PrintingAccessTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Unit policy memakai konfigurasi nyata tanpa handler database Settings.
        $settings = new \CodeIgniter\Settings\Config\Settings();
        $settings->handlers = [];
        \Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
    }

    /** Matriks ekspektasi independen, ditranskripsi dari 05 H01–H20. */
    private const EXPECTED = [
        1 => ['admin_keuangan', 'manajemen'],
        2 => ['admin_keuangan', 'manajemen', 'supervisor'],
        3 => ['cs', 'supervisor', 'desainer', 'admin_keuangan'],
        4 => ['cs', 'supervisor', 'admin_keuangan'],
        5 => ['supervisor', 'cs'],
        6 => ['cs', 'supervisor', 'manajemen', 'admin_keuangan'],
        7 => ['supervisor', 'manajemen'],
        8 => ['cs', 'manajemen'],
        9 => ['admin_keuangan', 'cs'],
        10 => ['cs', 'admin_keuangan'],
        11 => ['admin_keuangan', 'manajemen'],
        12 => ['kepala_produksi', 'supervisor', 'cs'],
        13 => ['cs', 'operator', 'kepala_produksi', 'supervisor'],
        14 => ['kepala_produksi', 'supervisor', 'cs'],
        15 => ['cs', 'supervisor'],
        16 => ['admin_keuangan', 'manajemen'],
        17 => ['supervisor', 'manajemen'],
        18 => ['admin_keuangan', 'manajemen'],
        19 => ['supervisor', 'admin_keuangan', 'manajemen', 'cs'],
        20 => ['supervisor', 'manajemen'],
    ];

    private function user(array $groups, array $permissions = []): User
    {
        $user = new User();
        $user->setGroupsCache($groups);
        $user->setPermissionsCache($permissions);

        return $user;
    }

    public function testAllActionsForEveryRegisteredGroup(): void
    {
        $policy = new PrintingAccess();
        foreach (array_keys(config('AuthGroups')->groups) as $group) {
            $user = $this->user([$group]);
            foreach (self::EXPECTED as $number => $groups) {
                $permission = sprintf('printing.h%02d', $number);
                $expected = in_array($group, $groups, true);
                $this->assertSame($expected, $policy->allows($permission, $user), "$group $permission policy");
                $this->assertSame($expected, $user->can($permission), "$group $permission Shield");
            }
        }
    }

    public function testInvalidUsersAndPermissionsFailClosed(): void
    {
        $policy = new PrintingAccess();
        foreach ([null, $this->user([]), $this->user(['unknown']), $this->user(['cs', 'supervisor']), $this->user(['key' => 'cs']), $this->user([['cs']])] as $user) {
            $this->assertFalse($policy->allows('printing.h19', $user));
        }
        foreach (['printing.*', 'printing.h00', 'printing.h21', 'users.create', '', 'PRINTING.H19'] as $invalid) {
            $this->assertFalse($policy->allows($invalid, $this->user(['cs'])));
        }
        // Permission per-user tidak boleh melampaui group bisnis yang disetujui.
        $this->assertFalse($policy->allows('printing.h19', $this->user(['desainer'], ['printing.h19'])));
        $this->assertFalse($policy->allows('printing.h03', $this->user(['superadmin'], ['printing.h03'])));
    }

    public function testInvalidMatrixFailsClosed(): void
    {
        $config = config('AuthGroups');
        $original = $config->matrix;
        try {
            foreach (['invalid', ['printing.*'], [], ['printing.h03', null], ['printing.h03', 'printing.h21']] as $invalid) {
                $config->matrix['cs'] = $invalid;
                $this->assertFalse((new PrintingAccess())->allows('printing.h03', $this->user(['cs'])));
            }
        } finally {
            $config->matrix = $original;
        }
    }

    public function testTechnicalGroupsDoNotHaveBusinessPermissions(): void
    {
        foreach (['superadmin', 'admin', 'developer', 'user', 'beta'] as $group) {
            foreach (config('AuthGroups')->matrix[$group] as $permission) {
                $this->assertFalse(str_starts_with($permission, 'printing.'));
            }
        }
    }

    public function testUnavailableMenuIsNotExposedToCore(): void
    {
        $config = config('CrbMenu');
        $this->assertSame(['home.dashboard', 'profil'], array_column($config->menuApp, 'key'));
        $this->assertSame(['Umum', 'Digital Printing', 'Billboard', 'Advertising', 'Admin Keuangan'], array_keys($config->menuBelumAktif));
        foreach ($config->menuBelumAktif as $items) {
            foreach ($items as $item) {
                $this->assertNotContains($item['url'], array_column($config->menuApp, 'url'));
            }
        }
    }
}