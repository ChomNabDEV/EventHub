<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_payments', function (Blueprint $table): void {
            $table->string('gateway_transaction_id', 20)->nullable()->unique()->after('reference');
            $table->longText('gateway_qr_string')->nullable();
            $table->longText('gateway_qr_image')->nullable();
            $table->text('gateway_deeplink')->nullable();
            $table->text('gateway_checkout_url')->nullable();
            $table->string('gateway_apv', 20)->nullable();
            $table->string('gateway_payment_type', 40)->nullable();
            $table->string('gateway_bank_ref', 80)->nullable();
            $table->timestamp('gateway_expires_at')->nullable();
            $table->timestamp('gateway_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('billing_payments', function (Blueprint $table): void {
            $table->dropUnique(['gateway_transaction_id']);
            $table->dropColumn([
                'gateway_transaction_id',
                'gateway_qr_string',
                'gateway_qr_image',
                'gateway_deeplink',
                'gateway_checkout_url',
                'gateway_apv',
                'gateway_payment_type',
                'gateway_bank_ref',
                'gateway_expires_at',
                'gateway_verified_at',
            ]);
        });
    }
};
