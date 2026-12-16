<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('user_id')->constrained('categories')->nullOnDelete();
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->foreignId('participant_id')->nullable()->after('event_id')->constrained('participants')->nullOnDelete();
            $table->string('locale', 2)->default('en')->after('status');
            $table->timestamp('reminder_sent_at')->nullable()->after('locale');
        });

        // Convert the existing flat registration records into reusable participant profiles.
        DB::table('registrations')
            ->orderBy('id')
            ->chunkById(300, function ($registrations): void {
                foreach ($registrations as $registration) {
                    $email = mb_strtolower(trim((string) $registration->email));
                    if ($email === '') {
                        continue;
                    }

                    DB::table('participants')->insertOrIgnore([
                        'full_name' => $registration->full_name,
                        'email' => $email,
                        'phone' => $registration->phone,
                        'last_registered_at' => $registration->created_at,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $participantId = DB::table('participants')->where('email', $email)->value('id');
                    if ($participantId) {
                        DB::table('registrations')
                            ->where('id', $registration->id)
                            ->update(['participant_id' => $participantId]);

                        DB::table('participants')
                            ->where('id', $participantId)
                            ->where(function ($query) use ($registration): void {
                                $query->whereNull('last_registered_at')
                                    ->orWhere('last_registered_at', '<', $registration->created_at);
                            })
                            ->update([
                                'full_name' => $registration->full_name,
                                'phone' => $registration->phone,
                                'last_registered_at' => $registration->created_at,
                                'updated_at' => now(),
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('participant_id');
            $table->dropColumn(['locale', 'reminder_sent_at']);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
