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

    public function kpi(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('talent.kpi', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'kpis' => KpiAppraisal::with('employee')->where('company_id', $company->id)->latest()->get(),
        ]);
    }

    public function recruitment(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('talent.recruitment', [
            'company' => $company,
            'departments' => Department::where('company_id', $company->id)->orderBy('name')->get(),
            'jobs' => JobPost::with(['department', 'applications'])->where('company_id', $company->id)->latest()->get(),
            'applications' => JobApplication::with('jobPost')->where('company_id', $company->id)->latest()->get(),
        ]);
    }

    public function talent(): View
    {
        return $this->kpi();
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

        return back()->with('success', 'KPI / Appraisal recorded.');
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

        return back()->with('success', 'Job post published.');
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

        return back()->with('success', 'Candidate added to ATS.');
    }

    public function updateApplicationStage(Request $request, JobApplication $application): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $application->company_id !== $company->id, 403);

        $validated = $request->validate([
            'stage' => ['required', 'in:applied,shortlisted,interview,offered,hired,rejected'],
        ]);

        $application->update(['stage' => $validated['stage']]);

        return back()->with('success', 'Candidate stage updated.');
    }

    public function notices(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('comms.notices', [
            'company' => $company,
            'notices' => Notice::where('company_id', $company->id)->latest('publish_date')->get(),
        ]);
    }

    public function calendar(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('comms.calendar', [
            'company' => $company,
            'holidays' => Holiday::where('company_id', $company->id)->orderBy('holiday_date')->get(),
            'leaves' => LeaveApplication::with('employee')->where('company_id', $company->id)->where('status', 'approved')->latest('from_date')->limit(50)->get(),
            'notices' => Notice::where('company_id', $company->id)->where('notice_type', 'event')->latest('publish_date')->get(),
        ]);
    }

    public function tickets(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('comms.tickets', [
            'company' => $company,
            'tickets' => SupportTicket::with('user')->where('company_id', $company->id)->latest()->get(),
        ]);
    }

    public function commsAndCalendar(): View
    {
        return $this->notices();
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

        return back()->with('success', 'Published successfully.');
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

        return back()->with('success', 'Support ticket opened.');
    }

    public function updateTicketStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $ticket->company_id !== $company->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
        ]);

        $ticket->update(['status' => $validated['status']]);

        return back()->with('success', 'Ticket status updated.');
    }
}
