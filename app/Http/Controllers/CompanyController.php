<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(): View
    {
        $companies = Company::orderBy('name')->get();

        return view('companies.index', compact('companies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:companies,code'],
            'industry_type' => ['required', 'in:bank,garments,corporate,hybrid'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        $validated['settings'] = [
            'features' => Company::defaultFeaturesForIndustry($validated['industry_type']),
        ];

        Company::create($validated);

        return redirect()->route('companies.index')->with('success', 'Company created successfully.');
    }
}
