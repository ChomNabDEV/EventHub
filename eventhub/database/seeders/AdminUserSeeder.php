<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('eventhub.admin.name');
        $email = (string) config('eventhub.admin.email');
        $password = (string) config('eventhub.admin.password');

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'Set EVENTHUB_ADMIN_EMAIL and EVENTHUB_ADMIN_PASSWORD in your .env before running AdminUserSeeder.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException('EVENTHUB_ADMIN_PASSWORD must contain at least 12 characters.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name !== '' ? $name : 'EventHub Administrator',
                'password' => $password,
                'is_admin' => true,
                'is_super_admin' => true,
            ],
        );

        $this->command?->info("EventHub administrator ready: {$email}");
    }
}
