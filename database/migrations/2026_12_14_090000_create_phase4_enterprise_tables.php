<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bank Welfare & Discipline (hrm-laravel + smart_hrm)
        Schema::create('welfare_supports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('support_type', 40); // children_education, funeral, medical
            $table->decimal('amount', 12, 2);
            $table->date('request_date');
            $table->text('details')->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('discipline_recognitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('record_type', 40); // rewarding, innovation, penalty, departmental_case, warning, complaint
            $table->string('title');
            $table->date('incident_date');
            $table->text('description')->nullable();
            $table->string('action_taken')->nullable();
            $table->string('status', 20)->default('open'); // open, closed
            $table->timestamps();
        });

        // 2. Lunch, Snacks/Curd & Meeting Rooms (smart_hrm)
        Schema::create('lunch_snack_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('meal_date');
            $table->string('meal_type', 30)->default('lunch'); // lunch, snack_curd, iftar
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_cost', 8, 2)->default(0);
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('meeting_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('capacity')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('meeting_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('meeting_room_id')->constrained('meeting_rooms')->cascadeOnDelete();
            $table->foreignId('booked_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        // 3. Store / Inventory, Assets, Requisitions & Expenses (smart_hrm)
        Schema::create('store_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('sku', 50)->nullable();
            $table->string('unit', 30)->default('pcs');
            $table->integer('stock_qty')->default(0);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('store_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('store_item_id')->constrained('store_items')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('txn_type', 20); // in, out, return
            $table->integer('quantity');
            $table->date('txn_date');
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('asset_code', 60);
            $table->string('category', 60)->default('IT'); // IT, Furniture, Accessory, Machinery
            $table->foreignId('assigned_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('assigned_date')->nullable();
            $table->string('status', 20)->default('available'); // available, assigned, maintenance, retired
            $table->timestamps();
        });

        Schema::create('requisitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('req_type', 30); // bill, mobile_bill, travel, store_purchase
            $table->string('title');
            $table->decimal('amount', 12, 2)->default(0);
            $table->date('req_date');
            $table->text('details')->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. KPI/Appraisal, Training & Recruitment (smart_hrm)
        Schema::create('kpi_appraisals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('review_period', 30); // e.g., 2026-Q4
            $table->string('goal_type', 30)->default('main'); // main, incidental, variable
            $table->string('kpi_title');
            $table->decimal('target_score', 5, 2)->default(100);
            $table->decimal('achieved_score', 5, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('job_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->unsignedInteger('vacancies')->default(1);
            $table->date('deadline')->nullable();
            $table->string('status', 20)->default('open'); // open, closed
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_post_id')->constrained('job_posts')->cascadeOnDelete();
            $table->string('applicant_name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('stage', 30)->default('applied'); // applied, shortlisted, interview, offered, hired, rejected
            $table->dateTime('interview_at')->nullable();
            $table->timestamps();
        });

        // 5. Notices, Policies, Events & Support Tickets
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('notice_type', 30)->default('notice'); // notice, announcement, event, policy
            $table->string('title');
            $table->text('body');
            $table->date('publish_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject');
            $table->string('priority', 20)->default('medium'); // low, medium, high
            $table->text('description');
            $table->string('status', 20)->default('open'); // open, in_progress, resolved
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_posts');
        Schema::dropIfExists('kpi_appraisals');
        Schema::dropIfExists('requisitions');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('store_transactions');
        Schema::dropIfExists('store_items');
        Schema::dropIfExists('meeting_bookings');
        Schema::dropIfExists('meeting_rooms');
        Schema::dropIfExists('lunch_snack_logs');
        Schema::dropIfExists('discipline_recognitions');
        Schema::dropIfExists('welfare_supports');
    }
};
