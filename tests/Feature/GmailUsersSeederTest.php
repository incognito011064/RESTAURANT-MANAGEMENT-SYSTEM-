<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\GmailUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GmailUsersSeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_seeder_creates_working_accounts_and_preserves_existing_passwords(): void
    {
        $this->seed(GmailUsersSeeder::class);
        $admin = User::where('email', 'restfood.admin@gmail.com')->firstOrFail();
        $this->assertTrue(Hash::check('password1234567', $admin->password));
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password1234567'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
        $admin->update(['password' => 'ChangedPassword123!']);
        $count = User::count();
        $this->seed(GmailUsersSeeder::class);
        $this->assertSame($count, User::count());
        $this->assertTrue(Hash::check('ChangedPassword123!', $admin->fresh()->password));
        $customer = User::where('email', 'restfood.customer@gmail.com')->firstOrFail();
        $this->assertFalse($customer->hasPermission('dashboard.view'));
    }
}
