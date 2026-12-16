<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('description', 500)->nullable();
            $table->string('color', 7)->default('#19b99b');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name', 150);
            $table->string('email', 190)->unique();
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_registered_at')->nullable();
            $table->timestamps();

            $table->index('full_name');
            $table->index('last_registered_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
        Schema::dropIfExists('categories');
    }
};
