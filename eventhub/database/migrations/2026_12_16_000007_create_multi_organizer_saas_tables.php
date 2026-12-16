<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 140);
            $table->string('slug', 160)->unique();
            $table->string('contact_email', 190)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['status', 'name']);
        });

        Schema::create('organization_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('staff');
            $table->string('status', 20)->default('active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('billing_interval', 20)->default('monthly');
            $table->unsignedInteger('max_events')->nullable();
            $table->unsignedInteger('max_members')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('organization_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status']);
        });

        Schema::create('billing_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('organization_subscriptions')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('method', 40)->default('manual_bank_transfer');
            $table->string('reference', 120)->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_super_admin')->default(false)->after('is_admin');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable()->after('user_id')->constrained()->restrictOnDelete();
        });

        // Existing administrators retain platform access. Existing event owners
        // receive an organization so their current events are not orphaned.
        DB::table('users')->where('is_admin', true)->update(['is_super_admin' => true]);

        $ownerIds = DB::table('events')->select('user_id')->distinct()->pluck('user_id')
            ->merge(DB::table('users')->where('is_admin', true)->pluck('id'))
            ->unique()->values();

        foreach ($ownerIds as $ownerId) {
            $user = DB::table('users')->where('id', $ownerId)->first();
            if (! $user) {
                continue;
            }

            $baseSlug = Str::slug((string) $user->name) ?: 'organizer';
            $slug = $baseSlug.'-'.$ownerId;
            $organizationId = DB::table('organizations')->insertGetId([
                'owner_id' => $ownerId,
                'name' => trim((string) $user->name).' Organization',
                'slug' => $slug,
                'contact_email' => $user->email,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('organization_user')->insert([
                'organization_id' => $organizationId,
                'user_id' => $ownerId,
                'role' => 'owner',
                'status' => 'active',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('events')->where('user_id', $ownerId)->whereNull('organization_id')
                ->update(['organization_id' => $organizationId]);
        }
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_super_admin');
        });
        Schema::dropIfExists('billing_payments');
        Schema::dropIfExists('organization_subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('organization_user');
        Schema::dropIfExists('organizations');
    }
};
