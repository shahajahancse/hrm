<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\CompanySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTablesAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_side_datatables_and_employee_search_endpoints_work(): void
    {
        $this->seed([RolePermissionSeeder::class, CompanySeeder::class]);

        $admin = User::where('email', 'admin@hrm.test')->firstOrFail();
        $company = Company::where('code', 'GAR-01')->firstOrFail();

        $this->actingAs($admin)->withSession(['active_company_id' => $company->id]);

        $headers = ['X-Requested-With' => 'XMLHttpRequest'];

        $this->getJson(route('employees.index'), $headers)
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->getJson(route('users.index'), $headers)
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->getJson(route('attendance.index'), $headers)
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->getJson(route('payroll.index'), $headers)
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->getJson(route('employees.search', ['q' => 'EMP']))
            ->assertOk()
            ->assertJsonStructure(['results', 'pagination' => ['more']]);

        // Verify all 26 unified reports render in HTML Print/PDF view and Excel export
        $this->get(route('reports.index'))->assertOk();
        foreach (\App\Services\ReportBuilderService::catalog() as $items) {
            foreach ($items as $rpt) {
                $this->get(route('reports.view', ['report' => $rpt['key']]))->assertOk();
                $this->get(route('reports.export', ['report' => $rpt['key']]))->assertOk();
            }
        }
    }
}
