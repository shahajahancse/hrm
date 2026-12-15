<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Line;
use App\Models\SalaryGrade;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoScaleSeeder extends Seeder
{
    private string $hashedPassword;

    public function run(): void
    {
        $this->hashedPassword = Hash::make('password');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $garments = Company::where('code', 'GAR-01')->firstOrFail();
        $bank = Company::where('code', 'BNK-01')->firstOrFail();
        $corporate = Company::where('code', 'CRP-01')->firstOrFail();

        $this->seedCompanyDataset($garments, 500, 'GAR', [
            ['email' => 'garments.admin@hrm.test', 'name' => 'Md. Shafiqul Islam', 'role' => 'Company Admin', 'gender' => 'male'],
            ['email' => 'garments.hr@hrm.test', 'name' => 'Farhana Yasmin', 'role' => 'HR Officer', 'gender' => 'female'],
            ['email' => 'garments.payroll@hrm.test', 'name' => 'Md. Tariqul Hasan', 'role' => 'Payroll Officer', 'gender' => 'male'],
            ['email' => 'garments.allmode@hrm.test', 'name' => 'Md. Kamrul Islam', 'role' => 'All Mode User', 'gender' => 'male'],
            ['email' => 'garments.actual@hrm.test', 'name' => 'Md. Ashraful Alam', 'role' => 'Actual Mode User', 'gender' => 'male'],
            ['email' => 'garments.7pm@hrm.test', 'name' => 'Nusrat Jahan', 'role' => '7PM Compliance User', 'gender' => 'female'],
            ['email' => 'garments.9pm@hrm.test', 'name' => 'Md. Mehedi Hasan', 'role' => '9PM Mode User', 'gender' => 'male'],
            ['email' => 'garments.10pm@hrm.test', 'name' => 'Sadia Afrin', 'role' => '10PM Mode User', 'gender' => 'female'],
            ['email' => 'garments.12am@hrm.test', 'name' => 'Md. Tanvir Ahmed', 'role' => '12AM Mode User', 'gender' => 'male'],
            ['email' => 'garments.store@hrm.test', 'name' => 'Md. Jahidul Islam', 'role' => 'Store Keeper', 'gender' => 'male'],
        ]);

        $this->seedCompanyDataset($bank, 400, 'BNK', [
            ['email' => 'bank.admin@hrm.test', 'name' => 'Md. Mahbubur Rahman', 'role' => 'Company Admin', 'gender' => 'male'],
            ['email' => 'bank.hr@hrm.test', 'name' => 'Taslima Akter', 'role' => 'HR', 'gender' => 'female'],
            ['email' => 'bank.accounts@hrm.test', 'name' => 'Md. Rezaul Karim', 'role' => 'Accounts', 'gender' => 'male'],
            ['email' => 'bank.finance@hrm.test', 'name' => 'Md. Anwar Hossain', 'role' => 'Finance', 'gender' => 'male'],
            ['email' => 'bank.dg@hrm.test', 'name' => 'AKM Fazlul Haque', 'role' => 'DG / Executive', 'gender' => 'male'],
            ['email' => 'bank.store@hrm.test', 'name' => 'Md. Habibur Rahman', 'role' => 'Store Keeper', 'gender' => 'male'],
        ]);

        $this->seedCompanyDataset($corporate, 150, 'CRP', [
            ['email' => 'corporate.admin@hrm.test', 'name' => 'Md. Nazmul Haque', 'role' => 'Company Admin', 'gender' => 'male'],
            ['email' => 'corp.admin@hrm.test', 'name' => 'Md. Rakibul Hasan', 'role' => 'Admin', 'gender' => 'male'],
            ['email' => 'corp.hr@hrm.test', 'name' => 'Sharmin Sultana', 'role' => 'HR', 'gender' => 'female'],
            ['email' => 'corp.accounts@hrm.test', 'name' => 'Md. Monirul Islam', 'role' => 'Accounts', 'gender' => 'male'],
            ['email' => 'corp.store@hrm.test', 'name' => 'Md. Solaiman Kabir', 'role' => 'Store Keeper', 'gender' => 'male'],
            ['email' => 'corp.docs@hrm.test', 'name' => 'Jannatul Ferdous', 'role' => 'Doc Submission', 'gender' => 'female'],
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  array<int, array{email: string, name: string, role: string, gender: string}>  $namedAccounts
     */
    private function seedCompanyDataset(Company $company, int $totalActive, string $prefix, array $namedAccounts): void
    {
        $org = $this->seedOrgStructure($company, $prefix);
        $roles = Role::where('company_id', $company->id)->pluck('id', 'name');
        $employeeRoleId = $roles['Employee'] ?? null;

        $firstNamesMale = [
            'Md. Rafiqul', 'Md. Kamrul', 'Md. Tariqul', 'Md. Mahmudul', 'Md. Saiful', 'Md. Naimur',
            'Md. Ashraful', 'Md. Mehedi', 'Md. Tanvir', 'Md. Shafiqul', 'Md. Jahidul', 'Md. Rashedul',
            'Md. Abdur', 'Md. Nazmul', 'Md. Rakibul', 'Md. Monirul', 'Md. Habibur', 'Md. Solaiman',
            'Md. Rezaul', 'Md. Anwar', 'Md. Delwar', 'Md. Zahangir', 'Md. Alamgir', 'Md. Mizanur',
        ];
        $firstNamesFemale = [
            'Farhana', 'Nusrat', 'Sadia', 'Taslima', 'Mousumi', 'Sharmin',
            'Roksana', 'Nasrin', 'Jannatul', 'Sumaiya', 'Sabina', 'Ayesha',
            'Mst. Salma', 'Mst. Halima', 'Mst. Kulsum', 'Mst. Amena', 'Mst. Rehena', 'Mst. Shirin',
            'Tania', 'Rubina', 'Shahnaz', 'Parvin', 'Morium', 'Khaleda',
        ];
        $lastNames = [
            'Islam', 'Rahman', 'Hossain', 'Ahmed', 'Karim', 'Chowdhury',
            'Sarkar', 'Uddin', 'Begum', 'Akter', 'Khatun', 'Mia',
            'Haque', 'Talukder', 'Bhuiyan', 'Mollah', 'Howlader', 'Biswas',
            'Sultana', 'Yasmin', 'Ferdous', 'Afrin', 'Kabir', 'Hasan',
        ];

        $now = now()->format('Y-m-d H:i:s');
        $today = now()->toDateString();

        // Build all $totalActive user rows and assign roles + employees cleanly in batches
        $userRows = [];
        $roleAssignments = []; // email => roleId

        for ($i = 1; $i <= $totalActive; $i++) {
            $code = sprintf('EMP-%s-%03d', $prefix, $i);
            if ($i <= count($namedAccounts)) {
                $acc = $namedAccounts[$i - 1];
                $email = $acc['email'];
                $fullName = $acc['name'];
                $roleId = $roles[$acc['role']] ?? $employeeRoleId;
                $gender = $acc['gender'];
            } else {
                $email = sprintf('%s.emp%03d@hrm.test', strtolower($prefix), $i);
                // Garments ~60% female, Bank/Corp ~35% female
                $isFemale = $company->industry_type === Company::INDUSTRY_GARMENTS ? ($i % 5 !== 0 && $i % 5 !== 2) : ($i % 3 === 0);
                $gender = $isFemale ? 'female' : 'male';
                $fn = $isFemale
                    ? $firstNamesFemale[$i % count($firstNamesFemale)]
                    : $firstNamesMale[$i % count($firstNamesMale)];
                $ln = $lastNames[$i % count($lastNames)];
                $fullName = "$fn $ln";
                $roleId = $employeeRoleId;
            }

            $userRows[] = [
                'company_id' => $company->id,
                'employee_code' => $code,
                'name' => $fullName,
                'email' => $email,
                'password' => $this->hashedPassword,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($roleId) {
                $roleAssignments[$email] = ['role_id' => $roleId, 'gender' => $gender, 'code' => $code, 'name' => $fullName];
            }
        }

        // Insert or update names cleanly (idempotent)
        foreach (array_chunk($userRows, 200) as $chunk) {
            DB::table('users')->upsert($chunk, ['email'], ['name', 'company_id', 'employee_code', 'is_active', 'updated_at']);
        }

        $usersMap = User::where('company_id', $company->id)
            ->whereIn('email', array_keys($roleAssignments))
            ->get(['id', 'email'])
            ->keyBy('email');

        $existingEmpCodes = Employee::where('company_id', $company->id)
            ->pluck('employee_code')
            ->flip();

        // Also sync names on existing employees if already seeded
        foreach ($roleAssignments as $email => $meta) {
            if ($existingEmpCodes->has($meta['code'])) {
                $parts = explode(' ', $meta['name'], 2);
                Employee::where('company_id', $company->id)
                    ->where('employee_code', $meta['code'])
                    ->update([
                        'first_name' => $parts[0],
                        'last_name' => $parts[1] ?? 'Mia',
                    ]);
            }
        }

        // Bulk insert model_has_roles
        $modelRoleRows = [];
        foreach ($roleAssignments as $email => $meta) {
            $user = $usersMap[$email] ?? null;
            if ($user) {
                $modelRoleRows[] = [
                    'role_id' => $meta['role_id'],
                    'model_type' => User::class,
                    'model_id' => $user->id,
                ];
            }
        }
        foreach (array_chunk($modelRoleRows, 250) as $chunk) {
            DB::table('model_has_roles')->insertOrIgnore($chunk);
        }

        // Bulk insert employees
        $empRows = [];
        $deptIds = $org['departments'];
        $secIds = $org['sections'];
        $lineIds = $org['lines'];
        $desigIds = $org['designations'];
        $gradeIds = $org['grades'];
        $unitIds = $org['units'];
        $branchIds = $org['branches'];
        $shiftIds = $org['shifts'];

        $idx = 0;
        foreach ($roleAssignments as $email => $meta) {
            $idx++;
            if ($existingEmpCodes->has($meta['code'])) {
                continue;
            }

            $user = $usersMap[$email] ?? null;
            $parts = explode(' ', $meta['name'], 2);
            $isGarments = $company->industry_type === Company::INDUSTRY_GARMENTS;
            $isBank = $company->industry_type === Company::INDUSTRY_BANK;
            $gross = $isGarments
                ? (12500 + (($idx % 12) * 1500))
                : ($isBank ? (35000 + (($idx % 15) * 4000)) : (25000 + (($idx % 12) * 3000)));
            $basic = $isGarments
                ? round(max(6500, ($gross - 2450) / 1.5), 2)
                : round($gross * 0.55, 2);

            $empRows[] = [
                'company_id' => $company->id,
                'user_id' => $user?->id,
                'employee_code' => $meta['code'],
                'first_name' => $parts[0],
                'last_name' => $parts[1] ?? 'Staff',
                'email' => $email,
                'phone' => '017' . sprintf('%08d', ($company->id * 100000) + $idx),
                'gender' => $meta['gender'],
                'religion' => 'Islam',
                'unit_id' => ! empty($unitIds) ? $unitIds[$idx % count($unitIds)] : null,
                'branch_id' => ! empty($branchIds) ? $branchIds[$idx % count($branchIds)] : null,
                'department_id' => $deptIds[$idx % count($deptIds)],
                'section_id' => ! empty($secIds) ? $secIds[$idx % count($secIds)] : null,
                'line_id' => ! empty($lineIds) ? $lineIds[$idx % count($lineIds)] : null,
                'designation_id' => $desigIds[$idx % count($desigIds)],
                'salary_grade_id' => $gradeIds[$idx % count($gradeIds)],
                'shift_id' => $shiftIds[$idx % count($shiftIds)],
                'proximity_card_no' => sprintf('%s%05d', $prefix, $idx),
                'biometric_id' => sprintf('%d%04d', $company->id, $idx),
                'join_date' => now()->subDays(($idx * 7) % 1000)->toDateString(),
                'employment_type' => 'permanent',
                'status' => 'active',
                'basic_salary' => $basic,
                'gross_salary' => $gross,
                'com_gross_salary' => $isGarments ? $gross : 0,
                'ot_eligible' => $isGarments ? 1 : 0,
                'com_ot_eligible' => $isGarments ? 1 : 0,
                'is_pf_member' => $isBank || ($idx % 2 === 0) ? 1 : 0,
                'welfare_fund_deduction' => $isBank ? 200 : 0,
                'active_lunch' => $isBank ? 0 : 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($empRows, 200) as $chunk) {
            DB::table('employees')->insert($chunk);
        }

        // Seed today's attendance if none exists for today
        $hasTodayAttendance = DailyAttendance::where('company_id', $company->id)
            ->whereDate('attendance_date', $today)
            ->exists();

        if (! $hasTodayAttendance) {
            $emps = Employee::where('company_id', $company->id)->where('status', 'active')->get(['id', 'shift_id']);
            $attRows = [];
            foreach ($emps as $k => $emp) {
                $mod = $k % 20;
                if ($mod === 0) {
                    $status = 'absent';
                    $in = null;
                    $out = null;
                    $lateMin = 0;
                } elseif ($mod === 1) {
                    $status = 'leave';
                    $in = null;
                    $out = null;
                    $lateMin = 0;
                } elseif ($mod === 2) {
                    $status = 'late';
                    $in = $today . ' 09:28:00';
                    $out = $today . ' 18:05:00';
                    $lateMin = 13;
                } else {
                    $status = 'present';
                    $in = $today . ' 08:52:00';
                    $out = $today . ' 18:10:00';
                    $lateMin = 0;
                }

                $attRows[] = [
                    'company_id' => $company->id,
                    'employee_id' => $emp->id,
                    'shift_id' => $emp->shift_id,
                    'attendance_date' => $today,
                    'in_time' => $in,
                    'out_time' => $out,
                    'status' => $status,
                    'late_minutes' => $lateMin,
                    'early_out_minutes' => 0,
                    'ot_minutes' => $company->industry_type === Company::INDUSTRY_GARMENTS && $status === 'present' ? 120 : 0,
                    'eot_minutes' => 0,
                    'is_manual' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($attRows, 250) as $chunk) {
                DB::table('daily_attendances')->insert($chunk);
            }
        }
    }

    /**
     * @return array<string, array<int, int>>
     */
    private function seedOrgStructure(Company $company, string $prefix): array
    {
        $unitIds = [];
        $branchIds = [];

        if ($company->industry_type === Company::INDUSTRY_BANK) {
            foreach (['Head Office Motijheel', 'Gulshan Corporate Branch', 'Dhanmondi Branch', 'Uttara Branch', 'Chattogram Agrabad Branch'] as $i => $name) {
                $b = Branch::firstOrCreate(
                    ['company_id' => $company->id, 'code' => $prefix . '-BR-' . ($i + 1)],
                    ['name' => $name, 'ta_rate_per_km' => 15.00, 'is_active' => true]
                );
                $branchIds[] = $b->id;
            }
        } else {
            foreach ([$company->name . ' — Unit 1', $company->name . ' — Unit 2'] as $i => $name) {
                $u = Unit::firstOrCreate(
                    ['company_id' => $company->id, 'code' => $prefix . '-U' . ($i + 1)],
                    ['name' => $name, 'is_active' => true]
                );
                $unitIds[] = $u->id;
            }
            if ($company->industry_type === Company::INDUSTRY_CORPORATE) {
                $b = Branch::firstOrCreate(
                    ['company_id' => $company->id, 'code' => $prefix . '-HQ'],
                    ['name' => 'Corporate HQ Dhaka', 'ta_rate_per_km' => 12.00, 'is_active' => true]
                );
                $branchIds[] = $b->id;
            }
        }

        $deptNames = match ($company->industry_type) {
            Company::INDUSTRY_GARMENTS => ['Sewing', 'Cutting', 'Finishing', 'Quality Assurance', 'IE & Planning', 'HR & Compliance'],
            Company::INDUSTRY_BANK => ['Retail Banking', 'Corporate Credit', 'Treasury & FX', 'IT & Digital Banking', 'Human Resources', 'Finance & Accounts'],
            default => ['Software & IT', 'Operations', 'Human Resources', 'Finance & Accounts', 'Supply Chain & Store'],
        };

        $deptIds = [];
        $secIds = [];
        $lineIds = [];

        foreach ($deptNames as $i => $dName) {
            $dept = Department::firstOrCreate(
                ['company_id' => $company->id, 'code' => $prefix . '-D' . ($i + 1)],
                ['name' => $dName, 'is_active' => true]
            );
            $deptIds[] = $dept->id;

            $sec = Section::firstOrCreate(
                ['company_id' => $company->id, 'department_id' => $dept->id, 'code' => $prefix . '-S' . ($i + 1)],
                ['name' => $dName . ' Section A', 'is_active' => true]
            );
            $secIds[] = $sec->id;

            if ($company->industry_type === Company::INDUSTRY_GARMENTS) {
                for ($l = 1; $l <= 2; $l++) {
                    $line = Line::firstOrCreate(
                        ['company_id' => $company->id, 'section_id' => $sec->id, 'code' => $prefix . '-L' . ($i * 2 + $l)],
                        ['name' => 'Line ' . ($i * 2 + $l), 'is_active' => true]
                    );
                    $lineIds[] = $line->id;
                }
            }
        }

        $gradeIds = [];
        for ($g = 1; $g <= 5; $g++) {
            $grade = SalaryGrade::firstOrCreate(
                ['company_id' => $company->id, 'name' => 'Grade ' . $g],
                ['min_salary' => 12500 * $g, 'max_salary' => 18000 * $g, 'is_active' => true]
            );
            $gradeIds[] = $grade->id;
        }

        $desigNames = match ($company->industry_type) {
            Company::INDUSTRY_GARMENTS => ['Senior Operator', 'Junior Operator', 'Quality Inspector', 'Line Supervisor', 'Cutting Master', 'HR Executive', 'Accounts Officer', 'Store Keeper'],
            Company::INDUSTRY_BANK => ['Senior Officer', 'Principal Officer', 'First Assistant VP', 'Junior Officer', 'Cash Officer', 'HR Officer', 'Accounts Executive', 'Store Keeper'],
            default => ['Software Engineer', 'Senior Executive', 'HR Executive', 'Accounts Officer', 'Operations Lead', 'Store Keeper', 'Office Assistant'],
        };

        $desigIds = [];
        foreach ($desigNames as $i => $desName) {
            $des = Designation::firstOrCreate(
                ['company_id' => $company->id, 'code' => $prefix . '-DS' . ($i + 1)],
                ['name' => $desName, 'salary_grade_id' => $gradeIds[$i % count($gradeIds)], 'is_active' => true]
            );
            $desigIds[] = $des->id;
        }

        $shiftIds = Shift::where('company_id', $company->id)->pluck('id')->all();

        return [
            'units' => $unitIds,
            'branches' => $branchIds,
            'departments' => $deptIds,
            'sections' => $secIds,
            'lines' => $lineIds,
            'designations' => $desigIds,
            'grades' => $gradeIds,
            'shifts' => $shiftIds,
        ];
    }
}
