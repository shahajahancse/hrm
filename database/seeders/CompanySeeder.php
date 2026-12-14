<?php

namespace Database\Seeders;

use App\Models\Company;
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
                'topbar_bg' => '#ffffff',
                'layout_mode' => 'expanded',
            ]
        );

        // Seed licensed permissions and industry-specific role templates per company
        $roleTemplateService = app(RoleTemplateService::class);
        foreach ([$garments, $bank, $corporate] as $company) {
            $roleTemplateService->seedForCompany($company);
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
