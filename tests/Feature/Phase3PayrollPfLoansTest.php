<?php

namespace Tests\Feature;

use App\Models\AllowanceSetting;
use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\Loan;
use App\Models\Operation;
use App\Models\PfSetting;
use App\Models\ProductionLog;
use App\Models\SalarySheet;
use App\Services\Payroll\PayrollCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3PayrollPfLoansTest extends TestCase
{
    use RefreshDatabase;

    public function test_garments_gazette_breakup_ot_absent_piece_rate_and_dual_sheets(): void
    {
        $company = Company::create([
            'name' => 'Apex Garments',
            'code' => 'AG-01',
            'industry_type' => Company::INDUSTRY_GARMENTS,
        ]);

        $op = Operation::create(['company_id' => $company->id, 'name' => 'Collar Join', 'rate' => 5.00]);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'G-001',
            'first_name' => 'Rahima',
            'join_date' => '2025-01-01',
            'gross_salary' => 12500,
            'com_gross_salary' => 11000,
            'ot_eligible' => true,
            'com_ot_eligible' => true,
            'piece_rate_eligible' => true,
            'status' => 'active',
        ]);

        // 25 present days with 10h OT (600m) + 1 absent day
        for ($d = 1; $d <= 25; $d++) {
            DailyAttendance::create([
                'company_id' => $company->id,
                'employee_id' => $emp->id,
                'attendance_date' => sprintf('2026-11-%02d', $d),
                'status' => 'present',
                'ot_minutes' => $d <= 5 ? 120 : 0, // 5 * 120 = 600m = 10h
            ]);
        }
        DailyAttendance::create([
            'company_id' => $company->id,
            'employee_id' => $emp->id,
            'attendance_date' => '2026-11-26',
            'status' => 'absent',
        ]);

        ProductionLog::create([
            'company_id' => $company->id,
            'employee_id' => $emp->id,
            'operation_id' => $op->id,
            'production_date' => '2026-11-10',
            'quantity' => 100,
            'rate' => 5.00,
            'total_amount' => 500.00,
        ]);

        $service = app(PayrollCalculatorService::class);
        $service->processMonth($company, '2026-11');

        $actual = SalarySheet::where('employee_id', $emp->id)->where('salary_month', '2026-11')->where('sheet_type', 'actual')->firstOrFail();
        $compliance = SalarySheet::where('employee_id', $emp->id)->where('salary_month', '2026-11')->where('sheet_type', 'compliance')->firstOrFail();

        // Garments breakup: round((12500 - 2450) / 1.5) = 6700
        $this->assertEquals(6700.00, (float) $actual->basic_salary);
        $this->assertEquals(3350.00, (float) $actual->house_rent);
        $this->assertEquals(64.42, (float) $actual->ot_rate);
        $this->assertEquals(644.20, (float) $actual->ot_amount);
        $this->assertEquals(500.00, (float) $actual->piece_rate_amount);
        $this->assertEquals(round(6700 / 30, 2), (float) $actual->absent_deduction);
        $this->assertEquals(10.00, (float) $actual->stamp_deduction);

        // Compliance sheet uses com_gross_salary (11000) -> basic = round((11000 - 2450) / 1.5) = 5700
        $this->assertEquals(11000.00, (float) $compliance->gross_salary);
        $this->assertEquals(5700.00, (float) $compliance->basic_salary);
    }

    public function test_bank_corporate_allowances_pf_interest_gratuity_and_loan_deduction(): void
    {
        $company = Company::create([
            'name' => 'Metro Bank',
            'code' => 'MB-01',
            'industry_type' => Company::INDUSTRY_BANK,
        ]);

        // HRA 50% of basic + Medical 15% capped at 120000/12 = 10000/mo
        AllowanceSetting::create(['company_id' => $company->id, 'name' => 'HRA', 'type' => 'percentage', 'value' => 50]);
        AllowanceSetting::create(['company_id' => $company->id, 'name' => 'Medical Allowance', 'type' => 'percentage', 'value' => 25, 'tax_free_limit' => 120000]);

        PfSetting::create([
            'company_id' => $company->id,
            'employee_contribution' => 10,
            'employer_contribution' => 10,
            'bank_interest_rate' => 8,
            'salary_basis' => 'basic',
            'min_service_months' => 0,
        ]);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'B-001',
            'first_name' => 'Nadia',
            'join_date' => '2025-01-01',
            'basic_salary' => 50000,
            'is_pf_member' => true,
            'welfare_fund_deduction' => 200,
            'status' => 'active',
        ]);

        DailyAttendance::create([
            'company_id' => $company->id,
            'employee_id' => $emp->id,
            'attendance_date' => '2026-11-01',
            'status' => 'present',
        ]);

        $loan = Loan::create([
            'company_id' => $company->id,
            'employee_id' => $emp->id,
            'loan_type' => 'personal',
            'amount' => 10000,
            'monthly_installment' => 10000,
            'disbursement_date' => '2026-10-01',
        ]);

        app(PayrollCalculatorService::class)->processMonth($company, '2026-11');

        $sheet = SalarySheet::where('employee_id', $emp->id)->where('salary_month', '2026-11')->firstOrFail();

        // HRA = 25000 + Medical = 12500 (no per-allowance cap) -> Gross = 50000 + 37500 = 87500
        $this->assertEquals(87500.00, (float) $sheet->gross_salary);
        // PF = 10% of 50000 = 5000; Welfare = 200; Loan = 10000
        $this->assertEquals(5000.00, (float) $sheet->pf_deduction);
        $this->assertEquals(200.00, (float) $sheet->welfare_deduction);
        $this->assertEquals(10000.00, (float) $sheet->loan_deduction);
        $this->assertEquals('settled', $loan->fresh()->status);

        // PF contribution includes 8% interest on 5000 = 400 -> total 5000 + 5000 + 400 = 10400
        $this->assertDatabaseHas('pf_contributions', ['employee_id' => $emp->id, 'salary_month' => '2026-11', 'total_added' => 10400.00]);
        $this->assertDatabaseHas('gratuity_ledgers', ['employee_id' => $emp->id, 'salary_month' => '2026-11', 'accrued_amount' => round(50000 / 12, 2)]);
    }
}
