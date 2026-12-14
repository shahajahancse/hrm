<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_login_when_guest(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
    }

    public function test_authenticated_user_can_view_dashboard_and_switch_company(): void
    {
        $garments = Company::create([
            'name' => 'Test Garments',
            'code' => 'TG-01',
            'industry_type' => Company::INDUSTRY_GARMENTS,
        ]);

        $bank = Company::create([
            'name' => 'Test Bank',
            'code' => 'TB-01',
            'industry_type' => Company::INDUSTRY_BANK,
        ]);

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web', 'company_id' => null]);

        $user = User::factory()->create([
            'company_id' => $garments->id,
            'is_active' => true,
        ]);
        $user->assignRole($superAdmin);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Test Garments');

        $this->actingAs($user)
            ->post(route('company.switch'), ['company_id' => $bank->id])
            ->assertRedirect();

        $this->assertEquals($bank->id, session('active_company_id'));
    }
}
