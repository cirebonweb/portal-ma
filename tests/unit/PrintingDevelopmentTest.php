<?php

use App\Libraries\PrintingDevelopmentAccess;
use App\Libraries\PrintingAccess;
use App\Filters\PrivateResponse;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class PrintingDevelopmentTest extends CIUnitTestCase
{
    public function testGateRequiresEnvironmentActiveAccountAndSingleRegisteredGroup(): void
    {
        $user = new User(['id' => 42, 'active' => 1]);
        $user->setGroupsCache(['developer']);
        $user->setPermissionsCache([]);
        $gate = new PrintingDevelopmentAccess();
        foreach (['development', 'testing'] as $environment) {
            $this->assertTrue($gate->allowsInEnvironment($environment, '12, 42', $user));
        }
        foreach (['production', 'staging', 'Development', ''] as $environment) {
            $this->assertFalse($gate->allowsInEnvironment($environment, '42', $user));
        }
        foreach (['', '*', '0', '42,', '42,invalid', '042', '43', '42.0'] as $ids) {
            $this->assertFalse($gate->allowsInEnvironment('testing', $ids, $user));
        }
        $this->assertFalse($gate->allowsInEnvironment('testing', '42', null));
        foreach ([[], ['unknown'], ['cs', 'supervisor'], ['unexpected' => 'developer']] as $groups) {
            $user->setGroupsCache($groups);
            $this->assertFalse($gate->allowsInEnvironment('testing', '42', $user));
        }
        $user->setGroupsCache(['developer']);
        $user->active = 0;
        $this->assertFalse($gate->allowsInEnvironment('testing', '42', $user));
    }

    public function testGateNeverGrantsHppOrHistoricalBusinessPolicy(): void
    {
        $user = new User(['id' => 42, 'active' => 1]);
        $user->setGroupsCache(['developer']);
        $user->setPermissionsCache([]);
        $settings = new \CodeIgniter\Settings\Config\Settings();
        $settings->handlers = [];
        \Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
        $this->assertTrue((new PrintingDevelopmentAccess())->allowsInEnvironment('testing', '42', $user));
        foreach (range(1, 20) as $number) {
            $this->assertFalse((new PrintingAccess())->allows(sprintf('printing.h%02d', $number), $user));
        }
    }

    public function testHttpFilterRequiresAuthenticatedAllowlistedAccount(): void
    {
        $user = new User(['id' => 42, 'active' => 1]);
        $user->setGroupsCache(['developer']);
        $auth = $this->getMockBuilder(\CodeIgniter\Shield\Auth::class)
            ->setConstructorArgs([config('Auth')])->onlyMethods(['user'])->addMethods(['loggedIn'])->getMock();
        $auth->method('user')->willReturn($user);
        $auth->method('loggedIn')->willReturn(true);
        \Config\Services::injectMock('auth', $auth);
        $config = config('PrintingDevelopment');
        $original = $config->accountIds;
        try {
            $filter = new \App\Filters\PrintingDevelopment();
            $config->accountIds = '';
            $this->assertSame(403, $filter->before(service('request'))->getStatusCode());
            $config->accountIds = '42';
            $this->assertNull($filter->before(service('request')));
            $user->setGroupsCache(['developer', 'cs']);
            $this->assertSame(403, $filter->before(service('request'))->getStatusCode());
        } finally {
            $config->accountIds = $original;
        }
    }

    public function testApplicationSecurityConfigurationAndPrivateHeaders(): void
    {
        $filters = config('Filters');
        $this->assertContains('csrf', $filters->globals['before']);
        $this->assertNotContains('pagecache', $filters->required['before']);
        $this->assertNotContains('pagecache', $filters->required['after']);
        $this->assertContains('privateResponse', $filters->globals['after']);
        $this->assertSame('session', config('Security')->csrfProtection);
        $this->assertFalse(config('Security')->regenerate);
        $this->assertFalse(config('Auth')->allowRegistration);
        $response = (new PrivateResponse())->after(service('request'), service('response'));
        $this->assertSame('private, no-store, max-age=0', $response->getHeaderLine('Cache-Control'));
        $this->assertSame('no-cache', $response->getHeaderLine('Pragma'));
    }

    public function testRetiredGroupsCannotBeNewlyAssignedButRemainRegistered(): void
    {
        $controller = new class extends \App\Controllers\User\UserList {
            public function allowed(): array { return $this->grupYangBolehDitetapkan(); }
        };
        $actor = new User();
        $actor->setGroupsCache(['superadmin']);
        $auth = $this->getMockBuilder(\CodeIgniter\Shield\Auth::class)
            ->setConstructorArgs([config('Auth')])->onlyMethods(['user'])->getMock();
        $auth->method('user')->willReturn($actor);
        \Config\Services::injectMock('auth', $auth);
        foreach (['beta', 'desainer', 'operator', 'kepala_produksi', 'admin_keuangan'] as $group) {
            $this->assertArrayHasKey($group, config('AuthGroups')->groups);
            $this->assertNotContains($group, $controller->allowed());
        }
        foreach (['supervisor_advertising', 'admin_printing', 'admin_advertising'] as $group) {
            $this->assertSame([], config('AuthGroups')->matrix[$group]);
        }
    }
}