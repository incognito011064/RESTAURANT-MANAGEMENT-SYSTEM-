<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GmailUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo accounts may only be seeded locally or in tests.');
        }

        DB::transaction(function (): void {
            foreach ([
                ['restfood.admin@gmail.com', 'Restfood Admin', 'admin'],
                ['restfood.manager@gmail.com', 'Restfood Manager', 'manager'],
                ['restfood.hr@gmail.com', 'Restfood HR', 'hr-payroll'],
                ['restfood.employee@gmail.com', 'Restfood Employee', 'employee'],
                ['restfood.customer@gmail.com', 'Restfood Customer', 'customer'],
            ] as [$email, $name, $roleSlug]) {
                $role = Role::where('slug', $roleSlug)->firstOrFail();
                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'password' => 'password1234567',
                    'role_id' => $role->id,
                    'status' => 'active',
                    'must_change_password' => false,
                ]);
                $this->command?->info(($user->wasRecentlyCreated ? 'Created: ' : 'Preserved: ').$email);
            }
        });
    }
}
