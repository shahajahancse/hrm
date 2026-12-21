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

        // Verify all 27 unified reports render in HTML Print/PDF view and Excel export
        $this->get(route('reports.index'))->assertOk();
        foreach (\App\Services\ReportBuilderService::catalog() as $items) {
            foreach ($items as $rpt) {
                $this->get(route('reports.view', ['report' => $rpt['key']]))->assertOk();
                $this->get(route('reports.export', ['report' => $rpt['key']]))->assertOk();
            }
        }

        // Verify Actual vs Compliance dual salary sheet reports return distinct calculations
        $emp = \App\Models\Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'EMP-DUAL-01',
            'first_name' => 'Test',
            'last_name' => 'Worker',
            'join_date' => now()->subMonths(2)->toDateString(),
            'employment_type' => 'permanent',
            'status' => 'active',
            'basic_salary' => 8367,
            'gross_salary' => 15000,
            'com_gross_salary' => 12500,
            'ot_eligible' => true,
            'com_ot_eligible' => true,
        ]);

        $month = now()->format('Y-m');
        app(\App\Services\Payroll\PayrollCalculatorService::class)->processMonth($company, $month, $admin->id);

        $this->get(route('reports.view', ['report' => 'salary_sheet', 'month' => $month, 'sheet_type' => 'actual']))
            ->assertOk()
            ->assertSee('15,000.00')
            ->assertSee('8,367.00');

        $this->get(route('reports.view', ['report' => 'salary_sheet', 'month' => $month, 'sheet_type' => 'compliance']))
            ->assertOk()
            ->assertSee('12,500.00')
            ->assertSee('6,700.00');

        // Verify Bulk Employee Import format & auto-creation of org hierarchy by string names
        $this->get(route('employees.import.template'))
            ->assertOk();

        $csv = "employee_code,first_name,last_name,unit_or_branch,department_name,section_name,line_name,designation_name,salary_grade_name,gross_salary\n"
            . "EMP-IMP-901,Md. Karim,Uddin,Unit Alpha,New Sewing,Sec X,Line Z,Master Operator,Grade A,15000\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('employees.csv', $csv);

        $this->post(route('employees.import'), [
            'file' => $file,
            'default_employment_type' => 'probation',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', [
            'company_id' => $company->id,
            'employee_code' => 'EMP-IMP-901',
            'status' => 'active',
            'employment_type' => 'probation',
            'basic_salary' => 8367.00,
        ]);
        $this->assertDatabaseHas('departments', ['company_id' => $company->id, 'name' => 'New Sewing']);
        $this->assertDatabaseHas('lines', ['company_id' => $company->id, 'name' => 'Line Z']);
    }
}
