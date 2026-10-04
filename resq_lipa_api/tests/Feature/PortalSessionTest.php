<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalSessionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username, string $barangay = 'Kayumanggi'): User
    {
        return User::create([
            'full_name' => ucfirst($username) . ' Tester',
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+6391712' . random_int(10000, 99999),
            'barangay' => $barangay,
            'role' => $role,
            'account_status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
    }

    private function asPortalUser(User $user): static
    {
        return $this->withSession(['user_id' => $user->id, 'user_name' => $user->full_name, 'user_role' => $user->role]);
    }

    public function test_a_deactivated_official_is_signed_out_of_the_portal(): void
    {
        $official = $this->makeUser('official', 'kagawad');
        $this->asPortalUser($official)->get('/dashboard')->assertOk();

        $official->update(['account_status' => 'inactive']);

        $this->asPortalUser($official)->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');
    }

    public function test_a_deleted_official_does_not_fall_back_to_seeing_every_barangay(): void
    {
        $official = $this->makeUser('official', 'kagawad', 'Kayumanggi');
        $resident = $this->makeUser('resident', 'maria', 'Tambo');
        $elsewhere = IncidentReport::create([
            'user_id' => $resident->id,
            'category' => 'Fire',
            'description' => 'May sunog',
            'location_mode' => 'GPS',
            'latitude' => 13.94,
            'longitude' => 121.16,
            'barangay' => 'Tambo',
            'assigned_barangay' => 'Tambo',
            'status' => 'pending',
        ]);
        $session = ['user_id' => $official->id, 'user_name' => $official->full_name, 'user_role' => 'official'];

        $official->deleteAccount();

        $this->withSession($session)->get("/incidents/{$elsewhere->id}")->assertRedirect('/login');
        $this->withSession($session)->get('/incidents')->assertRedirect('/login');
    }

    public function test_a_role_change_takes_effect_on_the_next_page(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $admin->update(['role' => 'official']);

        $this->withSession(['user_id' => $admin->id, 'user_name' => $admin->full_name, 'user_role' => 'admin'])
            ->get('/users')
            ->assertRedirect('/dashboard');
    }
}
