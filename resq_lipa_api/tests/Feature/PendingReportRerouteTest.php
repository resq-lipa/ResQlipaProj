<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PendingReportRerouteTest extends TestCase
{
    use RefreshDatabase;

    // Pins from RQL-2026-0018 (inside Malitlit) and RQL-2026-0019 (inside Pinagtongulan).
    private const MALITLIT = [13.9434075, 121.2273434];
    private const PINAGTONGULAN = [13.9295789, 121.102618];

    private function official(string $barangay, string $username): User
    {
        return User::create([
            'full_name' => ucfirst($username) . ' Tester',
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+6391712' . random_int(10000, 99999),
            'barangay' => $barangay,
            'role' => 'official',
            'account_status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
    }

    private function report(array $pin, string $barangay, string $assigned, string $status = 'pending'): IncidentReport
    {
        return IncidentReport::create([
            'category' => 'Fire',
            'description' => 'May sunog sa kanto',
            'location_mode' => 'GPS',
            'latitude' => $pin[0],
            'longitude' => $pin[1],
            'barangay' => $barangay,
            'assigned_barangay' => $assigned,
            'status' => $status,
        ]);
    }

    public function test_a_new_official_takes_over_the_pending_reports_of_their_barangay(): void
    {
        $this->official('Anilao', 'anilao');
        $pending = $this->report(self::MALITLIT, 'Malitlit', 'Anilao');
        $reviewing = $this->report(self::MALITLIT, 'Malitlit', 'Anilao', 'reviewing');
        $resolved = $this->report(self::MALITLIT, 'Malitlit', 'Anilao', 'resolved');
        $elsewhere = $this->report(self::PINAGTONGULAN, 'Pinagtongulan', 'Anilao');

        $malitlit = $this->official('Malitlit', 'malitlit');

        $this->assertSame('Malitlit', $pending->fresh()->assigned_barangay);
        $this->assertSame('Anilao', $reviewing->fresh()->assigned_barangay);
        $this->assertSame('Anilao', $resolved->fresh()->assigned_barangay);

        // Pinagtongulan still has no official, so it goes to whichever is nearest.
        $this->assertNotSame('Pinagtongulan', $elsewhere->fresh()->assigned_barangay);

        $this->assertTrue(Notification::where('user_id', $malitlit->id)->where('report_id', $pending->id)->exists());
        $this->assertTrue(ActivityLog::where('action', 'report.rerouted')->where('subject_id', $pending->id)->exists());

        // It shows up in the new official's list in the app.
        $ids = $this->withToken($malitlit->createToken('mobile-app')->plainTextToken)
            ->getJson('/api/incident-reports')
            ->assertOk()
            ->json('data.*.id');
        $this->assertContains($pending->id, $ids);
        $this->assertNotContains($reviewing->id, $ids);
    }

    public function test_pending_reports_move_to_the_nearest_official_when_the_last_one_is_deactivated(): void
    {
        $this->official('Anilao', 'anilao');
        $malitlit = $this->official('Malitlit', 'malitlit');
        $pending = $this->report(self::MALITLIT, 'Malitlit', 'Malitlit');
        $reviewing = $this->report(self::MALITLIT, 'Malitlit', 'Malitlit', 'reviewing');

        $malitlit->update(['account_status' => 'inactive']);

        $this->assertSame('Anilao', $pending->fresh()->assigned_barangay);
        $this->assertSame('Malitlit', $reviewing->fresh()->assigned_barangay);

        // And back once the account is active again.
        $malitlit->update(['account_status' => 'active']);
        $this->assertSame('Malitlit', $pending->fresh()->assigned_barangay);
    }

    public function test_reports_stay_while_the_barangay_still_has_another_official(): void
    {
        $this->official('Anilao', 'anilao');
        $first = $this->official('Malitlit', 'malitlit');
        $this->official('Malitlit', 'malitlit2');
        $pending = $this->report(self::MALITLIT, 'Malitlit', 'Malitlit');

        $first->delete();

        $this->assertSame('Malitlit', $pending->fresh()->assigned_barangay);
        $this->assertFalse(ActivityLog::where('action', 'report.rerouted')->exists());
    }
}
