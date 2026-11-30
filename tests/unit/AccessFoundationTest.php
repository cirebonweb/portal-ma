<?php

use App\Filters\PrintingAction;
use App\Filters\SingleGroup;
use CodeIgniter\Shield\Auth;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class AccessFoundationTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $settings = new \CodeIgniter\Settings\Config\Settings();
        $settings->handlers = [];
        \Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
        helper(['auth', 'setting', 'Cirebonweb\crb_akses', 'Cirebonweb\crb_menu']);
    }

    private function actor(?array $groups): ?User
    {
        $user = $groups === null ? null : new User();
        if ($user !== null) {
            $user->setGroupsCache($groups);
            $user->setPermissionsCache([]);
        }
        $auth = $this->getMockBuilder(Auth::class)->setConstructorArgs([config('Auth')])
            ->onlyMethods(['user'])->addMethods(['loggedIn'])->getMock();
        $auth->method('user')->willReturn($user);
        $auth->method('loggedIn')->willReturn($user !== null);
        \Config\Services::injectMock('auth', $auth);

        return $user;
    }

    public function testModuleAndMenuUseSameCorePolicy(): void
    {
        foreach (array_keys(config('AuthGroups')->groups) as $group) {
            $this->actor([$group]);
            $this->assertTrue(aksesMenu('home.dashboard'));
            $this->assertTrue(aksesMenu('profil'));
            foreach (config('CrbAkses')->modules as $module => $groups) {
                $expected = $groups === 'session' || in_array($group, $groups, true);
                $this->assertSame($expected, aksesModul($module), "$group $module");
                if (str_starts_with($module, 'vendor.') && $module !== 'vendor.statistik') {
                    $this->assertSame($expected, aksesMenu($module, 'core'), "$group menu $module");
                }
            }
            $this->assertFalse(aksesMenu('printing.nota'), 'Belum aktif walaupun policy modul disiapkan');
        }
        $this->actor(null);
        $this->assertFalse(aksesMenu('home.dashboard'));
        $this->assertFalse(aksesMenu('vendor.user-list', 'core'));
    }

    public function testCoreFilterDeniesDirectUrl(): void
    {
        $filter = new \Cirebonweb\Filters\CrbAkses();
        $request = service('request');
        $this->actor(['cs']);
        $this->assertSame(403, $filter->before($request, ['vendor.user-list'])->getStatusCode());
        $this->actor(['superadmin']);
        $this->assertNull($filter->before($request, ['vendor.user-list']));
    }

    public function testActionFilterDoesNotGiveTechnicalBypass(): void
    {
        $filter = new PrintingAction();
        foreach ([null, ['superadmin'], ['operator'], ['unknown'], ['cs', 'supervisor']] as $groups) {
            $this->actor($groups);
            $this->assertSame(403, $filter->before(service('request'), ['printing.h19'])->getStatusCode());
        }
        $this->actor(['cs']);
        $this->assertNull($filter->before(service('request'), ['printing.h19']));
        foreach ([null, [], ['printing.h19', 'printing.h03'], ['printing.h21']] as $arguments) {
            $this->assertSame(403, $filter->before(service('request'), $arguments)->getStatusCode());
        }
    }

    public function testSingleGroupRejectsUnknownOrMultipleGroups(): void
    {
        $filter = new SingleGroup();
        foreach ([[], ['unknown'], ['cs', 'supervisor']] as $groups) {
            $this->actor($groups);
            $this->assertSame(403, $filter->before(service('request'))->getStatusCode());
        }
        foreach (array_keys(config('AuthGroups')->groups) as $group) {
            $this->actor([$group]);
            $this->assertNull($filter->before(service('request')));
        }
    }

    public function testCoreInvalidModuleConfigurationNeverGrantsAccess(): void
    {
        $this->actor(['superadmin']);
        $config = config('CrbAkses');
        $original = $config->modules;
        try {
            foreach (['invalid', ['cs' => 'cs'], [null]] as $invalid) {
                $config->modules['invalid.fixture'] = $invalid;
                try {
                    aksesModul('invalid.fixture');
                    $this->fail('Invalid config granted access');
                } catch (\UnexpectedValueException $e) {
                    $this->assertNotEmpty($e->getMessage());
                }
            }
        } finally { $config->modules = $original; }
    }

    public function testUserManagementGroupValidationRegression(): void
    {
        $controller = new class extends \App\Controllers\User\UserList {
            public function normalize($input): array { return $this->normalisasiGrupDiminta($input); }
            public function allowed(): array { return $this->grupYangBolehDitetapkan(); }
            public function validateGroups($target, array $groups): ?string { return $this->validasiPerubahanGrup($target, $groups); }
            public function apply($target, array $groups): void { $this->terapkanGrup($target, $groups); }
        };
        $target = new User();
        $target->setGroupsCache(['user']);
        $this->actor(['superadmin']);
        $this->assertSame(array_values(array_intersect(array_keys(config('AuthGroups')->groups), config('AuthGroups')->assignableGroups)), $controller->allowed());
        foreach (['cs', ['cs']] as $input) {
            $this->assertSame(['cs'], $controller->normalize($input));
            $this->assertNull($controller->validateGroups($target, $controller->normalize($input)));
        }
        foreach ([['cs', 'supervisor'], ['cs', 'cs'], ['unknown'], [['cs']], ['unexpected' => 'cs'], 42] as $invalid) {
            $this->assertNotNull($controller->validateGroups($target, $controller->normalize($invalid)));
        }
        foreach (['developer', 'admin'] as $technical) {
            $this->actor([$technical]);
            $this->assertSame(['user'], $controller->allowed());
            $this->assertNotNull($controller->validateGroups($target, ['cs']));
            $this->assertNull($controller->validateGroups($target, ['user']));
            $privileged = new User();
            $privileged->setGroupsCache(['cs']);
            $this->assertNotNull($controller->validateGroups($privileged, ['user']));
        }
        $this->actor(['cs']);
        $this->assertSame([], $controller->allowed());
        $this->assertNotNull($controller->validateGroups($target, ['user']));
        $this->expectException(\InvalidArgumentException::class);
        $controller->apply($target, ['cs', 'supervisor']);
    }
}