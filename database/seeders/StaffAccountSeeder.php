<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class StaffAccountSeeder extends Seeder
{
    /** Local/demo teacher account used by the seeders for attendance testing. */
    public const DEMO_TEACHER = [
        'name' => 'Demo Teacher',
        'email' => 'teacher@example.com',
        'password' => 'password',
        'phone' => '01700000000',
    ];

    public function run(): void
    {
        $config = self::DEMO_TEACHER;

        if (app()->isProduction() && $config['password'] === 'password') {
            throw new RuntimeException('The demo teacher account must not be seeded in production.');
        }

        $user = User::firstOrCreate(
            ['email' => $config['email']],
            [
                'name' => $config['name'],
                'password' => $config['password'],
                'phone' => $config['phone'],
                'is_active' => true,
                // The demo password is known, so it must be replaced on first login.
                'must_change_password' => true,
            ]
        );

        if (! $user->hasRole('teacher')) {
            $user->assignRole('teacher');
        }

        // Administrative accounts require verified contacts to pass the profile guard.
        if (
            $user->email_verified_at === null
            || $user->phone_verified_at === null
            || $user->verified_phone !== $user->phone
        ) {
            $user->forceFill([
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'verified_phone' => $user->phone,
            ])->save();
        }
    }
}
