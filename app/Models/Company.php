<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Models\Permission;

class Company extends Model
{
    use HasFactory;

    public const INDUSTRY_BANK = 'bank';

    public const INDUSTRY_GARMENTS = 'garments';

    public const INDUSTRY_CORPORATE = 'corporate';

    public const INDUSTRY_HYBRID = 'hybrid';

    protected $fillable = [
        'name',
        'code',
        'industry_type',
        'email',
        'phone',
        'address',
        'logo',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'company_permissions')->withTimestamps();
    }

    public function themeSetting(): HasOne
    {
        return $this->hasOne(ThemeSetting::class);
    }

    /**
     * Check if a permission is licensed to this company by Super Admin.
     */
    public function hasLicensedPermission(string $permissionName): bool
    {
        return $this->permissions()->where('name', $permissionName)->exists();
    }

    /**
     * Check if a domain feature flag is enabled for this company.
     */
    public function hasFeature(string $feature): bool
    {
        $defaults = self::defaultFeaturesForIndustry($this->industry_type ?? self::INDUSTRY_CORPORATE);
        $settings = $this->settings ?? [];

        return (bool) ($settings['features'][$feature] ?? $defaults[$feature] ?? false);
    }

    /**
     * Default feature flags per industry profile.
     *
     * @return array<string, bool>
     */
    public static function defaultFeaturesForIndustry(string $industryType): array
    {
        return match ($industryType) {
            self::INDUSTRY_GARMENTS => [
                'floor_line_hierarchy' => true,
                'compliance_dual_payroll' => true,
                'piece_rate_production' => true,
                'eot_tracking' => true,
                'maternity_installments' => true,
                'earn_leave_encashment' => true,
                'provident_fund' => true,
                'gratuity' => false,
                'welfare_support' => false,
                'kpi_appraisal' => false,
                'recruitment_ats' => false,
            ],
            self::INDUSTRY_BANK => [
                'floor_line_hierarchy' => false,
                'compliance_dual_payroll' => false,
                'piece_rate_production' => false,
                'eot_tracking' => false,
                'maternity_installments' => false,
                'earn_leave_encashment' => true,
                'provident_fund' => true,
                'gratuity' => true,
                'welfare_support' => true,
                'kpi_appraisal' => true,
                'recruitment_ats' => true,
            ],
            self::INDUSTRY_HYBRID => [
                'floor_line_hierarchy' => true,
                'compliance_dual_payroll' => true,
                'piece_rate_production' => true,
                'eot_tracking' => true,
                'maternity_installments' => true,
                'earn_leave_encashment' => true,
                'provident_fund' => true,
                'gratuity' => true,
                'welfare_support' => true,
                'kpi_appraisal' => true,
                'recruitment_ats' => true,
            ],
            default => [
                'floor_line_hierarchy' => false,
                'compliance_dual_payroll' => false,
                'piece_rate_production' => false,
                'eot_tracking' => false,
                'maternity_installments' => false,
                'earn_leave_encashment' => true,
                'provident_fund' => true,
                'gratuity' => true,
                'welfare_support' => false,
                'kpi_appraisal' => true,
                'recruitment_ats' => true,
            ],
        };
    }
}
