<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportLocationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username, string $barangay = 'Anilao'): User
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

    private function submit(User $resident, float $lat, float $lng)
    {
        return $this->withToken($resident->createToken('mobile-app')->plainTextToken)
            ->postJson('/api/incident-reports', [
                'description' => 'May sunog sa kanto',
                'category' => 'Fire',
                'location_mode' => 'GPS',
                'latitude' => $lat,
                'longitude' => $lng,
            ]);
    }

    public function test_pins_at_the_far_tips_of_the_city_are_accepted(): void
    {
        // Keep the model out of it; only the location check matters here.
        config(['services.nlp.python_path' => 'python-that-does-not-exist', 'services.gemini.enabled' => false]);
        $resident = $this->makeUser('resident', 'maria');

        // Outside the old rectangle, inside the real city limits.
        $this->submit($resident, 14.0240, 121.1858)->assertCreated()->assertJsonPath('data.barangay', 'San Lucas');
        $this->submit($resident, 13.9440, 121.0700)->assertCreated()->assertJsonPath('data.barangay', 'Halang');

        // Outside Lipa City (Tanauan).
        $this->submit($resident, 14.0850, 121.1500)->assertStatus(422);
    }

    public function test_the_portal_shows_the_barangay_the_report_is_in(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        IncidentReport::create([
            'category' => 'Fire',
            'description' => 'May sunog sa kanto',
            'location_mode' => 'GPS',
            'latitude' => 13.9434075,
            'longitude' => 121.2273434,
            'manual_location' => 'Lipa - Padre Garcia Bypass Road, Lipa City',
            'barangay' => 'Malitlit',
            'assigned_barangay' => 'Anilao',
            'status' => 'pending',
        ]);
        $session = ['user_id' => $admin->id, 'user_name' => $admin->full_name, 'user_role' => 'admin'];

        $this->withSession($session)->get('/incidents')
            ->assertOk()
            ->assertSee('Barangay Malitlit')
            ->assertSee('Sent to Barangay Anilao');

        $incident = $this->withSession($session)->getJson('/map/data')->assertOk()->json('incidents.0');
        $this->assertSame('Malitlit', $incident['barangay']);
        $this->assertSame('Anilao', $incident['handledBy']);
        $this->assertArrayNotHasKey('location', $incident);
    }
}
