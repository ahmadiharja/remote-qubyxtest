<?php

namespace Tests\Feature;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\WorkgroupController;
use App\Models\Workgroup;
use App\Support\ReportScore;
use App\Support\ShellNavigation;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\TestCase;

class OperatorInterfaceTest extends TestCase
{
    public function test_confirmation_keeps_session_until_post_and_never_claims_signed_out(): void
    {
        $session = new Store('test', new ArraySessionHandler(120));
        $session->start();
        $session->put('id', 42);
        $request = Request::create('/logout');
        $request->setLaravelSession($session);
        $controller = app(AccountController::class);
        $response = $controller->logout($request);
        $this->assertStringContainsString('You are still signed in', $response->getContent());
        $this->assertStringContainsString('<title>Confirm sign out', $response->getContent());
        $this->assertSame(42, $session->get('id'));
        $request = Request::create('/logout', 'POST');
        $request->setLaravelSession($session);
        $this->assertTrue($controller->logout($request)->isRedirect());
        $this->assertFalse($session->has('id'));
    }

    public function test_units_are_only_supplied_for_bare_gsdf_deviation_values(): void
    {
        $name = 'Deviation from DICOM GSDF';
        $this->assertSame('≤15%', ReportScore::withUnit($name, '≤15'));
        $this->assertSame('5.58121%', ReportScore::withUnit($name, '5.58121'));
        $this->assertSame('≤ 15%', ReportScore::withUnit('GSDF Deviation', '≤ 15%'));
        $this->assertSame('15', ReportScore::withUnit('JND Average', '15'));
        $this->assertSame('-', ReportScore::withUnit($name, '-'));
        $this->assertSame('2 cd/m2', ReportScore::withUnit($name, '2 cd/m2'));
    }

    public function test_country_code_alone_is_not_a_workgroup_phone_number(): void
    {
        $this->assertSame('-', Workgroup::displayPhone(' +1 '));
        $this->assertSame('+15550101', Workgroup::displayPhone('+15550101'));
        foreach ([WorkgroupController::class, FacilityController::class] as $class) {
            $method = new \ReflectionMethod($class, 'normalizeWorkgroupPhone');
            $request = Request::create('/', 'POST', ['phone_country_code' => '+1', 'phone_local' => '']);
            $this->assertSame('', $method->invoke(app($class), $request));
            $request->merge(['phone_local' => '5550101']);
            $this->assertSame('+15550101', $method->invoke(app($class), $request));
        }
    }

    public function test_profile_and_primary_navigation_retain_accessible_names(): void
    {
        $groups = ShellNavigation::groups('admin');
        $this->assertSame('Settings', ShellNavigation::activeParent('Profile Settings', $groups));
        $html = view('admin.partials.primary-nav', ['role'=>'admin','title'=>'Profile Settings'])->render();
        foreach ($groups as $group) {
            $this->assertStringContainsString('aria-label="'.e(__($group['name'])).'"', $html);
        }
    }
}
