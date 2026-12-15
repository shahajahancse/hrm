<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThemeSetting extends Model
{
    protected $fillable = [
        'company_id',
        'app_title',
        'primary_color',
        'sidebar_bg',
        'sidebar_text',
        'topbar_bg',
        'layout_mode',
        'logo_path',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Resolve theme for a company, falling back to global default or Smart HRM defaults.
     */
    public static function resolveFor(?int $companyId): self
    {
        $theme = $companyId ? self::where('company_id', $companyId)->first() : null;

        return $theme
            ?? self::whereNull('company_id')->first()
            ?? new self([
                'app_title' => 'Unified HRM',
                'primary_color' => '#0177bc',
                'sidebar_bg' => '#ffffff',
                'sidebar_text' => '#334155',
                'topbar_bg' => '#0177bc',
                'layout_mode' => 'expanded',
            ]);
    }
}
