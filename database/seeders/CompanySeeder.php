<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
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

        Company::firstOrCreate(
            ['code' => 'BNK-01'],
            [
                'name' => 'Standard Metro Bank PLC',
                'industry_type' => Company::INDUSTRY_BANK,
                'email' => 'hr@metrobank.test',
                'settings' => ['features' => Company::defaultFeaturesForIndustry(Company::INDUSTRY_BANK)],
                'is_active' => true,
            ]
        );

        Company::firstOrCreate(
            ['code' => 'CRP-01'],
            [
                'name' => 'Unified Corporate Holdings',
                'industry_type' => Company::INDUSTRY_CORPORATE,
                'email' => 'hr@corporate.test',
                'settings' => ['features' => Company::defaultFeaturesForIndustry(Company::INDUSTRY_CORPORATE)],
                'is_active' => true,
            ]
        );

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
