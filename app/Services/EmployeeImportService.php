<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Line;
use App\Models\SalaryGrade;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Unit;
use App\Services\Payroll\PayrollCalculatorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeImportService
{
    public function __construct(private readonly PayrollCalculatorService $payrollCalculator) {}

    /**
     * Import employees from CSV content, resolving/creating Unit/Branch, Dept, Section, Line, Designation, Grade & Shift by name.
     *
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importCsv(Company $company, string $content, string $defaultEmploymentType = 'permanent'): array
    {
        // Strip UTF-8 BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];

        if (count($lines) < 2) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['File must contain a header row and at least one data row.']];
        }

        $delimiter = $this->detectDelimiter($lines[0]);
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($lines[0], $delimiter));

        $cid = $company->id;
        $isBank = $company->industry_type === Company::INDUSTRY_BANK;
        $isGarments = $company->industry_type === Company::INDUSTRY_GARMENTS;

        // Preload lookup maps keyed by lowercase name for O(1) resolution across 5k+ rows
        $units = Unit::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $branches = Branch::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $departments = Department::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $sections = Section::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $empLines = Line::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $designations = Designation::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $grades = SalaryGrade::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));
        $shifts = Shift::where('company_id', $cid)->get()->keyBy(fn ($m) => strtolower($m->name));

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use (
            $lines, $delimiter, $headers, $company, $cid, $isBank, $isGarments, $defaultEmploymentType,
            &$units, &$branches, &$departments, &$sections, &$empLines, &$designations, &$grades, &$shifts,
            &$created, &$updated, &$skipped, &$errors
        ) {
            for ($i = 1, $total = count($lines); $i < $total; $i++) {
                $rawLine = trim($lines[$i]);
                if ($rawLine === '') {
                    continue;
                }

                $cells = str_getcsv($rawLine, $delimiter);
                $row = [];
                foreach ($headers as $idx => $key) {
                    $row[$key] = isset($cells[$idx]) ? trim((string) $cells[$idx]) : '';
                }

                $code = $row['employee_code'] ?? '';
                $firstName = $row['first_name'] ?? '';
                if ($code === '' || $firstName === '') {
                    $skipped++;
                    $errors[] = 'Row '.($i + 1).': Missing employee_code or first_name.';
                    continue;
                }

                // Resolve / auto-create Unit or Branch
                $unitId = null;
                $branchId = null;
                $locName = $row['unit_or_branch'] ?? ($row['unit_name'] ?? ($row['branch_name'] ?? ''));
                if ($locName !== '') {
                    $locKey = strtolower($locName);
                    if ($isBank) {
                        if (! $branches->has($locKey)) {
                            $branches[$locKey] = Branch::create(['company_id' => $cid, 'name' => $locName, 'is_active' => true]);
                        }
                        $branchId = $branches[$locKey]->id;
                    } else {
                        if (! $units->has($locKey)) {
                            $units[$locKey] = Unit::create(['company_id' => $cid, 'name' => $locName, 'is_active' => true]);
                        }
                        $unitId = $units[$locKey]->id;
                    }
                }

                // Resolve / auto-create Department -> Section -> Line
                $deptId = null;
                $deptName = $row['department_name'] ?? '';
                if ($deptName !== '') {
                    $k = strtolower($deptName);
                    if (! $departments->has($k)) {
                        $departments[$k] = Department::create(['company_id' => $cid, 'name' => $deptName, 'is_active' => true]);
                    }
                    $deptId = $departments[$k]->id;
                }

                $sectionId = null;
                $secName = $row['section_name'] ?? '';
                if ($secName !== '') {
                    $k = strtolower($secName);
                    if (! $sections->has($k)) {
                        $sections[$k] = Section::create(['company_id' => $cid, 'department_id' => $deptId, 'name' => $secName, 'is_active' => true]);
                    }
                    $sectionId = $sections[$k]->id;
                }

                $lineId = null;
                $lineName = $row['line_name'] ?? '';
                if ($lineName !== '') {
                    $k = strtolower($lineName);
                    if (! $empLines->has($k)) {
                        $empLines[$k] = Line::create(['company_id' => $cid, 'section_id' => $sectionId, 'name' => $lineName, 'is_active' => true]);
                    }
                    $lineId = $empLines[$k]->id;
                }

                // Resolve / auto-create Salary Grade, Designation, Shift
                $grade = null;
                $gradeName = $row['salary_grade_name'] ?? '';
                if ($gradeName !== '') {
                    $k = strtolower($gradeName);
                    if (! $grades->has($k)) {
                        $grades[$k] = SalaryGrade::create(['company_id' => $cid, 'name' => $gradeName, 'min_salary' => 0, 'max_salary' => 0, 'is_active' => true]);
                    }
                    $grade = $grades[$k];
                }

                $desigId = null;
                $desigName = $row['designation_name'] ?? '';
                if ($desigName !== '') {
                    $k = strtolower($desigName);
                    if (! $designations->has($k)) {
                        $designations[$k] = Designation::create([
                            'company_id' => $cid,
                            'department_id' => $deptId,
                            'section_id' => $sectionId,
                            'salary_grade_id' => $grade?->id,
                            'name' => $desigName,
                            'is_active' => true,
                        ]);
                    }
                    $desigId = $designations[$k]->id;
                }

                $shiftId = null;
                $shiftName = $row['shift_name'] ?? '';
                if ($shiftName !== '') {
                    $k = strtolower($shiftName);
                    $shiftId = $shifts[$k]?->id ?? null;
                }

                // Salary & OT Rate precomputation
                $gross = (float) ($row['gross_salary'] ?? 0);
                $comGross = (float) ($row['com_gross_salary'] ?? 0);
                if ($isGarments && $gross > 0) {
                    $b = $this->payrollCalculator->garmentsBreakup($gross, $grade);
                    $basic = $b['basic'];
                    $otRate = $b['ot_rate'];
                } else {
                    $basic = round($gross * 0.55, 2);
                    $otRate = $basic > 0 ? round(($basic * (float) ($grade?->ot_multiplier ?? 2.0)) / max(1.0, (float) ($grade?->ot_divisor ?? 208.0)), 2) : 0.0;
                }

                $joinDate = now()->toDateString();
                if (! empty($row['join_date'])) {
                    try {
                        $joinDate = Carbon::parse($row['join_date'])->toDateString();
                    } catch (\Throwable) {
                        $joinDate = now()->toDateString();
                    }
                }

                $empType = strtolower($row['employment_type'] ?? '') ?: $defaultEmploymentType;
                $gender = in_array(strtolower($row['gender'] ?? ''), ['male', 'female', 'other'], true) ? strtolower($row['gender']) : null;
                $payType = in_array(strtolower($row['payment_type'] ?? ''), ['cash', 'bank', 'bkash', 'nagad', 'rocket'], true) ? strtolower($row['payment_type']) : 'cash';

                $presAddr = $this->composeAddress($row, 'present');
                $permAddr = $this->composeAddress($row, 'permanent');

                $val = fn (string $k): ?string => (isset($row[$k]) && $row[$k] !== '') ? $row[$k] : null;

                $payload = [
                    'first_name' => $firstName,
                    'last_name' => $val('last_name'),
                    'phone' => $val('phone'),
                    'email' => $val('email'),
                    'gender' => $gender,
                    'nid_no' => $val('nid_no'),
                    'join_date' => $joinDate,
                    'employment_type' => $empType,
                    'status' => 'active',
                    'unit_id' => $unitId,
                    'branch_id' => $branchId,
                    'department_id' => $deptId,
                    'section_id' => $sectionId,
                    'line_id' => $lineId,
                    'designation_id' => $desigId,
                    'salary_grade_id' => $grade?->id,
                    'shift_id' => $shiftId,
                    'biometric_id' => $val('biometric_id'),
                    'gross_salary' => $gross,
                    'basic_salary' => $basic,
                    'com_gross_salary' => $comGross,
                    'ot_rate' => $otRate,
                    'ot_eligible' => $this->toBool($row['ot_eligible'] ?? '0'),
                    'com_ot_eligible' => $this->toBool($row['com_ot_eligible'] ?? '0'),
                    'is_pf_member' => $this->toBool($row['is_pf_member'] ?? '0'),
                    'payment_type' => $payType,
                    'bank_name' => $val('bank_name'),
                    'bank_account_no' => $val('bank_account_no'),
                    'present_division' => $val('present_division'),
                    'present_district' => $val('present_district'),
                    'present_thana' => $val('present_thana'),
                    'present_post_office' => $val('present_post_office'),
                    'present_village' => $val('present_village'),
                    'present_address' => $presAddr,
                    'permanent_division' => $val('permanent_division'),
                    'permanent_district' => $val('permanent_district'),
                    'permanent_thana' => $val('permanent_thana'),
                    'permanent_post_office' => $val('permanent_post_office'),
                    'permanent_village' => $val('permanent_village'),
                    'permanent_address' => $permAddr,
                ];

                $existing = Employee::where('company_id', $cid)->where('employee_code', $code)->first();
                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    Employee::create(['company_id' => $cid, 'employee_code' => $code, ...$payload]);
                    $created++;
                }
            }
        });

        return compact('created', 'updated', 'skipped', 'errors');
    }

    private function detectDelimiter(string $headerLine): string
    {
        foreach ([',', ';', "\t"] as $d) {
            if (substr_count($headerLine, $d) >= 2) {
                return $d;
            }
        }

        return ',';
    }

    private function toBool(string $val): bool
    {
        return in_array(strtolower(trim($val)), ['1', 'yes', 'true', 'y'], true);
    }

    /**
     * @param  array<string, string>  $row
     */
    private function composeAddress(array $row, string $prefix): ?string
    {
        $parts = array_filter([
            $row["{$prefix}_village"] ?? '',
            ! empty($row["{$prefix}_post_office"]) ? 'PO: '.$row["{$prefix}_post_office"] : '',
            ! empty($row["{$prefix}_thana"]) ? 'PS: '.$row["{$prefix}_thana"] : '',
            $row["{$prefix}_district"] ?? '',
            $row["{$prefix}_division"] ?? '',
        ]);

        return ! empty($parts) ? implode(', ', $parts) : null;
    }
}
