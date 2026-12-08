<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the Super Admin account.
 * The initial password comes from ADMIN_PASSWORD (set by the installer for this run only).
 * Without it a random one-time password is generated, printed once, and must be changed at first login.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@campussetu.local');
        $password = env('ADMIN_PASSWORD') ?: \Illuminate\Support\Str::password(14, symbols: false);
        // Re-running seeders (e.g. adding demo data later) must reuse the existing Super Admin,
        // even when it was created with a custom e-mail during installation.
        $user = User::withTrashed()->where('email', $email)->orWhere('username', 'admin')->first()
            ?? new User(['email' => $email]);
        if (! $user->exists) {
            $user->fill([
                'name' => 'Super Administrator',
                'username' => 'admin',
                'password' => $password,
                'is_active' => true,
                // a password chosen during installation is kept; a generated one-time password must be changed at first login
                'must_change_password' => ! env('ADMIN_PASSWORD'),
            ])->save();
            if (! env('ADMIN_PASSWORD')) {
                $this->command?->warn("Super Admin created: {$email} / username admin / one-time password: {$password} (must be changed at first login)");
            }
        }
        $user->roles()->syncWithoutDetaching([Role::where('slug', 'super-admin')->value('id')]);
    }
}
