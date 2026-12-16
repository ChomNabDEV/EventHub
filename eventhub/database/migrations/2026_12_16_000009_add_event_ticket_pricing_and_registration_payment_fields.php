<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->decimal('ticket_price', 12, 2)->default(0)->after('capacity');
            $table->char('ticket_currency', 3)->default('USD')->after('ticket_price');
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->decimal('ticket_amount', 12, 2)->default(0)->after('ticket_code');
            $table->char('ticket_currency', 3)->default('USD')->after('ticket_amount');
            $table->string('payment_status', 24)->default('not_required')->after('ticket_currency');
            $table->timestamp('payment_due_at')->nullable()->after('payment_status');
            $table->timestamp('payment_confirmed_at')->nullable()->after('payment_due_at');
            $table->string('cancel_reason', 40)->nullable()->after('payment_confirmed_at');

            // A cancelled/expired guest may register again; active duplicate protection
            // is enforced transactionally in the registration service/controller.
            $table->dropUnique('registrations_event_id_email_unique');
            $table->index(['event_id', 'email'], 'registrations_event_email_index');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropIndex('registrations_event_email_index');
            $table->dropColumn(['ticket_amount', 'ticket_currency', 'payment_status', 'payment_due_at', 'payment_confirmed_at', 'cancel_reason']);
            $table->unique(['event_id', 'email'], 'registrations_event_id_email_unique');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['ticket_price', 'ticket_currency']);
        });
    }
};
