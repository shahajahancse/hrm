<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\KpiAppraisal;
use App\Models\LeaveApplication;
use App\Models\Notice;
use App\Models\SupportTicket;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TalentCommsController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function talent(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('talent.index', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->get(),
            'departments' => Department::where('company_id', $company->id)->orderBy('name')->get(),
            'kpis' => KpiAppraisal::with('employee')->where('company_id', $company->id)->latest()->get(),
            'jobs' => JobPost::with(['department', 'applications'])->where('company_id', $company->id)->latest()->get(),
            'applications' => JobApplication::with('jobPost')->where('company_id', $company->id)->latest()->get(),
        ]);
    }

    public function storeKpi(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'review_period' => ['required', 'string', 'max:30'],
            'goal_type' => ['required', 'in:main,incidental,variable'],
            'kpi_title' => ['required', 'string', 'max:255'],
            'target_score' => ['required', 'numeric', 'min:1'],
            'achieved_score' => ['required', 'numeric', 'min:0'],
        ]);

        KpiAppraisal::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('talent.index')->with('success', 'KPI / Appraisal recorded.');
    }

    public function storeJob(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $company->id)],
            'vacancies' => ['required', 'integer', 'min:1'],
            'deadline' => ['nullable', 'date'],
        ]);

        JobPost::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('talent.index')->with('success', 'Job post published.');
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'job_post_id' => ['required', Rule::exists('job_posts', 'id')->where('company_id', $company->id)],
            'applicant_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'stage' => ['required', 'in:applied,shortlisted,interview,offered,hired,rejected'],
        ]);

        JobApplication::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('talent.index')->with('success', 'Candidate added to ATS.');
    }

    public function commsAndCalendar(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('comms.index', [
            'company' => $company,
            'notices' => Notice::where('company_id', $company->id)->latest('publish_date')->get(),
            'tickets' => SupportTicket::with('user')->where('company_id', $company->id)->latest()->get(),
            'holidays' => Holiday::where('company_id', $company->id)->orderBy('holiday_date')->get(),
            'leaves' => LeaveApplication::with('employee')->where('company_id', $company->id)->where('status', 'approved')->latest('from_date')->limit(30)->get(),
        ]);
    }

    public function storeNotice(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'notice_type' => ['required', 'in:notice,announcement,event,policy'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'publish_date' => ['required', 'date'],
        ]);

        Notice::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('comms.index')->with('success', 'Published successfully.');
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'in:low,medium,high'],
            'description' => ['required', 'string'],
        ]);

        SupportTicket::create(['company_id' => $company->id, 'user_id' => auth()->id(), ...$validated]);

        return redirect()->route('comms.index')->with('success', 'Support ticket opened.');
    }
}
