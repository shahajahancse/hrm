<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Plug-and-Play HRM Modules Registry
    |--------------------------------------------------------------------------
    | Toggle 'enabled' => false to disable a module globally without touching
    | other modules, or gate per-company via Double RBAC permissions.
    */
    'modules' => [
        'organization' => [
            'name' => 'Organization & Chart',
            'enabled' => true,
            'permission' => 'org.view',
        ],
        'employees' => [
            'name' => 'Employees 360',
            'enabled' => true,
            'permission' => 'employees.view',
        ],
        'attendance' => [
            'name' => 'Attendance & Shifts',
            'enabled' => true,
            'permission' => 'attendance.view',
        ],
        'leave_maternity' => [
            'name' => 'Leave, Earn Leave & Maternity',
            'enabled' => true,
            'permission' => 'leave.view',
        ],
        'movement_gatepass' => [
            'name' => 'Movement & Gate Pass',
            'enabled' => true,
            'permission' => 'movement.manage',
        ],
        'payroll' => [
            'name' => 'Payroll, PF & Loans',
            'enabled' => true,
            'permission' => 'payroll.view',
        ],
        'welfare_discipline' => [
            'name' => 'Welfare & Discipline',
            'enabled' => true,
            'permission' => 'welfare.view',
        ],
        'lunch_meeting' => [
            'name' => 'Lunch, Snacks & Meeting Rooms',
            'enabled' => true,
            'permission' => 'lunch.manage',
        ],
        'store_assets' => [
            'name' => 'Store, Assets & Requisitions',
            'enabled' => true,
            'permission' => 'store.view',
        ],
        'talent_kpi_ats' => [
            'name' => 'KPI, Appraisal & Recruitment',
            'enabled' => true,
            'permission' => 'kpi.manage',
        ],
        'comms_calendar' => [
            'name' => 'Notices, Calendar & Tickets',
            'enabled' => true,
            'permission' => 'reports.view',
        ],
    ],
];
