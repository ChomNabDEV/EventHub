<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('method', 32);
            $table->string('status', 20)->default('pending');
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gateway_transaction_id', 20)->nullable()->unique();
            $table->longText('gateway_qr_string')->nullable();
            $table->longText('gateway_qr_image')->nullable();
            $table->text('gateway_deeplink')->nullable();
            $table->text('gateway_checkout_url')->nullable();
            $table->string('gateway_apv', 20)->nullable();
            $table->string('gateway_payment_type', 40)->nullable();
            $table->string('gateway_bank_ref', 80)->nullable();
            $table->timestamp('gateway_expires_at')->nullable();
            $table->timestamp('gateway_verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status', 'paid_at'], 'event_payments_org_status_paid_idx');
            $table->index(['event_id', 'status', 'paid_at'], 'event_payments_event_status_paid_idx');
            $table->index(['registration_id', 'status'], 'event_payments_registration_status_idx');
        });

        Schema::create('event_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_payment_id')->constrained('event_payments')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->default('processed');
            $table->string('method', 32)->default('manual');
            $table->string('reference', 120)->nullable();
            $table->string('reason', 255);
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status', 'processed_at'], 'event_refunds_org_status_date_idx');
            $table->index(['event_payment_id', 'status'], 'event_refunds_payment_status_idx');
        });

        Schema::create('event_other_incomes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('description', 180);
            $table->string('category', 40)->default('sponsorship');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('reference', 120)->nullable();
            $table->timestamp('received_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'event_id', 'received_at'], 'event_other_income_org_event_date_idx');
        });

        Schema::create('event_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('description', 180);
            $table->string('category', 40)->default('other');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('reference', 120)->nullable();
            $table->timestamp('incurred_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'event_id', 'incurred_at'], 'event_expenses_org_event_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_expenses');
        Schema::dropIfExists('event_other_incomes');
        Schema::dropIfExists('event_refunds');
        Schema::dropIfExists('event_payments');
    }
};
