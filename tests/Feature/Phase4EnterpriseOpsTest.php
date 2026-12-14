<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\StoreItem;
use App\Models\User;
use App\Services\CompanyPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase4EnterpriseOpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_welfare_lunch_store_assets_kpi_ats_and_comms_workflows(): void
    {
        $company = Company::create(['name' => 'All-In-One Corp', 'code' => 'AIO-1', 'industry_type' => Company::INDUSTRY_HYBRID]);

        $permNames = [
            'welfare.view', 'welfare.manage', 'discipline.manage',
            'lunch.manage', 'store.view', 'store.manage', 'requisition.approve', 'kpi.manage',
        ];
        $perms = collect($permNames)->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));

        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'Ops Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'E-01',
            'first_name' => 'Zahir',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // Welfare & Departmental Case
        $this->actingAs($user)->post(route('welfare.store'), [
            'employee_id' => $emp->id,
            'support_type' => 'medical',
            'amount' => 5000,
            'request_date' => '2026-12-14',
        ])->assertRedirect(route('welfare.index'));
        $this->assertDatabaseHas('welfare_supports', ['employee_id' => $emp->id, 'amount' => 5000]);

        // Lunch / Snack
        $this->actingAs($user)->post(route('ops.lunch.store'), [
            'employee_id' => $emp->id,
            'meal_date' => '2026-12-14',
            'meal_type' => 'snack_curd',
            'quantity' => 2,
            'unit_cost' => 50,
        ])->assertRedirect(route('ops.lunch'));
        $this->assertDatabaseHas('lunch_snack_logs', ['employee_id' => $emp->id, 'total_cost' => 100]);

        // Store Item + Out Transaction
        $this->actingAs($user)->post(route('ops.store.item'), [
            'name' => 'Safety Helmet',
            'unit' => 'pcs',
            'stock_qty' => 20,
            'unit_price' => 300,
        ])->assertRedirect(route('ops.store'));
        $item = StoreItem::where('name', 'Safety Helmet')->firstOrFail();

        $this->actingAs($user)->post(route('ops.store.txn'), [
            'store_item_id' => $item->id,
            'employee_id' => $emp->id,
            'txn_type' => 'out',
            'quantity' => 3,
            'txn_date' => '2026-12-14',
        ])->assertRedirect(route('ops.store'));
        $this->assertEquals(17, $item->fresh()->stock_qty);

        // KPI & Notice
        $this->actingAs($user)->post(route('talent.kpi.store'), [
            'employee_id' => $emp->id,
            'review_period' => '2026-Q4',
            'goal_type' => 'main',
            'kpi_title' => 'Zero Defect Rate',
            'target_score' => 100,
            'achieved_score' => 95,
        ])->assertRedirect(route('talent.index'));

        $this->actingAs($user)->post(route('comms.notices.store'), [
            'notice_type' => 'policy',
            'title' => 'Safety Policy 2026',
            'body' => 'Mandatory helmet on floor.',
            'publish_date' => '2026-12-14',
        ])->assertRedirect(route('comms.index'));

        $this->assertDatabaseHas('kpi_appraisals', ['employee_id' => $emp->id, 'achieved_score' => 95]);
        $this->assertDatabaseHas('notices', ['title' => 'Safety Policy 2026']);
    }
}
