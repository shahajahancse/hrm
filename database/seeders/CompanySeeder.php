<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Shift;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Services\RoleTemplateService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $garments = Company::firstOrCreate(
            ['code' => 'GAR-01'],
            [
                'name' => 'Apex Knitwear & Garments Ltd.',
                'industry_type' => Company::INDUSTRY_GARMENTS,
                'email' => 'hr@apexgarments.test',
                'settings' => ['features' => Company::defaultFeaturesForIndustry(Company::INDUSTRY_GARMENTS)],
                'is_active' => true,
            ]
        );

        $bank = Company::firstOrCreate(
            ['code' => 'BNK-01'],
            [
                'name' => 'Standard Metro Bank PLC',
                'industry_type' => Company::INDUSTRY_BANK,
                'email' => 'hr@metrobank.test',
                'settings' => ['features' => Company::defaultFeaturesForIndustry(Company::INDUSTRY_BANK)],
                'is_active' => true,
            ]
        );

        $corporate = Company::firstOrCreate(
            ['code' => 'CRP-01'],
            [
                'name' => 'Unified Corporate Holdings',
                'industry_type' => Company::INDUSTRY_CORPORATE,
                'email' => 'hr@corporate.test',
                'settings' => ['features' => Company::defaultFeaturesForIndustry(Company::INDUSTRY_CORPORATE)],
                'is_active' => true,
            ]
        );

        // Global Smart HRM Default Theme
        ThemeSetting::firstOrCreate(
            ['company_id' => null],
            [
                'app_title' => 'Unified HRM',
                'primary_color' => '#0177bc',
                'sidebar_bg' => '#1a2226',
                'sidebar_text' => '#b8c7ce',
                'topbar_bg' => '#0177bc',
                'layout_mode' => 'expanded',
            ]
        );

        // Seed licensed permissions, industry role templates, and default multi-shifts per company
        $roleTemplateService = app(RoleTemplateService::class);
        foreach ([$garments, $bank, $corporate] as $company) {
            $roleTemplateService->seedForCompany($company);

            if ($company->shifts()->count() === 0) {
                $defaultShifts = [
                    ['name' => 'General Shift', 'code' => 'GEN', 'in_start' => '07:00', 'start_time' => '09:00', 'late_start' => '09:15', 'in_end' => '11:30', 'lunch_time' => '13:00', 'lunch_minute' => 60, 'out_start' => '17:00', 'end_time' => '18:00', 'out_end' => '23:59', 'is_night_shift' => false, 'is_default' => true],
                    ['name' => 'Morning Shift (A)', 'code' => 'MRN', 'in_start' => '05:00', 'start_time' => '06:00', 'late_start' => '06:15', 'in_end' => '08:30', 'lunch_time' => '10:00', 'lunch_minute' => 30, 'out_start' => '13:30', 'end_time' => '14:00', 'out_end' => '17:00', 'is_night_shift' => false, 'is_default' => false],
                    ['name' => 'Evening Shift (B)', 'code' => 'EVE', 'in_start' => '13:00', 'start_time' => '14:00', 'late_start' => '14:15', 'in_end' => '16:30', 'lunch_time' => '18:00', 'lunch_minute' => 30, 'out_start' => '21:30', 'end_time' => '22:00', 'out_end' => '23:59', 'is_night_shift' => false, 'is_default' => false],
                    ['name' => 'Night Shift (C)', 'code' => 'NGT', 'in_start' => '21:00', 'start_time' => '22:00', 'late_start' => '22:15', 'in_end' => '23:59', 'lunch_time' => '02:00', 'lunch_minute' => 30, 'out_start' => '05:30', 'end_time' => '06:00', 'out_end' => '09:00', 'is_night_shift' => true, 'is_default' => false],
                ];
                foreach ($defaultShifts as $s) {
                    Shift::create(['company_id' => $company->id, 'grace_minutes' => 15, ...$s]);
                }
            }
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@hrm.test'],
            [
                'company_id' => $garments->id,
                'employee_code' => 'EMP-0001',
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $admin->assignRole('Super Admin');
    }
}
