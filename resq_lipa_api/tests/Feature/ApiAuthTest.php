<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username, string $barangay = 'Kayumanggi'): User
    {
        return User::create([
            'full_name' => ucfirst($username) . ' Tester',
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+639171234' . random_int(100, 999),
            'barangay' => $barangay,
            'role' => $role,
            'account_status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
    }

    private function makeReport(?User $reporter, string $barangay): IncidentReport
    {
        return IncidentReport::create([
            'user_id' => $reporter?->id,
            'category' => 'Fire',
            'description' => 'May sunog',
            'location_mode' => 'GPS',
            'latitude' => 13.94,
            'longitude' => 121.16,
            'barangay' => $barangay,
            'assigned_barangay' => $barangay,
            'reporter_name' => $reporter?->full_name,
            'reporter_contact' => '09171234567',
            'status' => 'pending',
        ]);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('mobile-app')->plainTextToken;
    }

    private function withoutLegacy(): void
    {
        config(['services.api.allow_legacy_user_id' => false]);
    }

    public function test_login_returns_a_token_that_signs_later_requests(): void
    {
        $this->makeUser('resident', 'maria');

        $token = $this->postJson('/api/login', ['login' => 'maria', 'password' => 'Password123'])
            ->assertOk()
            ->json('token');

        $this->assertNotEmpty($token);
        $this->withToken($token)->getJson('/api/notifications/unread-count')->assertOk()->assertJson(['count' => 0]);
    }

    public function test_protected_routes_reject_requests_without_a_token_once_legacy_is_off(): void
    {
        $this->withoutLegacy();
        $resident = $this->makeUser('resident', 'maria');

        $this->getJson('/api/incident-reports')->assertUnauthorized();
        $this->getJson("/api/notifications?user_id={$resident->id}")->assertUnauthorized();
        $this->postJson('/api/device-tokens', ['user_id' => $resident->id, 'token' => 'fcm'])->assertUnauthorized();
        $this->withToken('1|not-a-real-token')->getJson('/api/sync')->assertUnauthorized();

        // Public endpoints stay open.
        $this->getJson('/api/app-config')->assertOk();
        $this->getJson('/api/app-version')->assertOk();
    }

    public function test_the_token_owner_is_used_even_if_another_user_id_is_sent(): void
    {
        $resident = $this->makeUser('resident', 'maria');
        $other = $this->makeUser('resident', 'pedro');

        $this->withToken($this->tokenFor($resident))
            ->postJson('/api/device-tokens', ['user_id' => $other->id, 'token' => 'fcm-abc'])
            ->assertOk();

        $this->assertDatabaseHas('device_tokens', ['token' => 'fcm-abc', 'user_id' => $resident->id]);
    }

    public function test_residents_only_see_their_own_reports(): void
    {
        $maria = $this->makeUser('resident', 'maria');
        $pedro = $this->makeUser('resident', 'pedro');
        $mine = $this->makeReport($maria, 'Kayumanggi');
        $theirs = $this->makeReport($pedro, 'Kayumanggi');
        $token = $this->tokenFor($maria);

        $ids = collect($this->withToken($token)->getJson("/api/incident-reports?user_id={$pedro->id}")->assertOk()->json('data'))->pluck('id');
        $this->assertEquals([$mine->id], $ids->all());

        $this->withToken($token)->getJson("/api/incident-reports/{$mine->id}")->assertOk();
        $this->withToken($token)->getJson("/api/incident-reports/{$theirs->id}")->assertForbidden();
    }

    public function test_officials_only_see_reports_routed_to_their_barangay(): void
    {
        $official = $this->makeUser('official', 'kagawad', 'Kayumanggi');
        $resident = $this->makeUser('resident', 'maria', 'Kayumanggi');
        $here = $this->makeReport($resident, 'Kayumanggi');
        $elsewhere = $this->makeReport($resident, 'Tambo');
        $token = $this->tokenFor($official);

        $ids = collect($this->withToken($token)->getJson('/api/incident-reports?official_barangay=Tambo')->assertOk()->json('data'))->pluck('id');
        $this->assertEquals([$here->id], $ids->all());

        $this->withToken($token)->getJson("/api/incident-reports/{$elsewhere->id}")->assertForbidden();
        $this->withToken($token)->patchJson("/api/incident-reports/{$elsewhere->id}/status", ['status' => 'reviewing'])->assertForbidden();
        $this->withToken($token)->patchJson("/api/incident-reports/{$here->id}/status", ['status' => 'reviewing'])->assertOk();
    }

    public function test_notifications_belong_to_the_token_owner(): void
    {
        $maria = $this->makeUser('resident', 'maria');
        $pedro = $this->makeUser('resident', 'pedro');
        $report = $this->makeReport($pedro, 'Kayumanggi');
        Notification::create(['user_id' => $pedro->id, 'report_id' => $report->id, 'barangay' => 'Kayumanggi', 'title' => 'Update', 'message' => 'Hi', 'is_read' => false]);

        $this->withToken($this->tokenFor($maria))
            ->getJson("/api/notifications?user_id={$pedro->id}")
            ->assertOk()
            ->assertJson(['unread_count' => 0, 'notifications' => []]);
    }

    public function test_logout_revokes_the_token_and_is_logged(): void
    {
        $this->withoutLegacy();
        $resident = $this->makeUser('resident', 'maria');
        $token = $this->tokenFor($resident);

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $resident->tokens()->count());
        $this->assertSame($resident->id, ActivityLog::where('action', 'auth.logout')->sole()->user_id);
    }

    public function test_deactivated_accounts_are_cut_off(): void
    {
        $resident = $this->makeUser('resident', 'maria');
        $token = $this->tokenFor($resident);
        $resident->update(['account_status' => 'suspended']);

        $this->withToken($token)->getJson('/api/sync')->assertUnauthorized();
    }

    public function test_forgot_password_reset_signs_out_every_phone(): void
    {
        $resident = $this->makeUser('resident', 'maria');
        $this->tokenFor($resident);
        $this->tokenFor($resident);
        cache()->put("mobile_password_reset:{$resident->id}", ['otp' => '123456', 'otp_expires_at' => now()->addMinutes(5)->toDateTimeString()]);

        $this->postJson('/api/forgot-password/reset', [
            'user_id' => $resident->id,
            'otp' => '123456',
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ])->assertOk();

        $this->assertSame(0, $resident->tokens()->count());
    }

    public function test_old_app_builds_keep_working_while_legacy_is_on(): void
    {
        $official = $this->makeUser('official', 'kagawad', 'Kayumanggi');
        $resident = $this->makeUser('resident', 'maria', 'Kayumanggi');
        $report = $this->makeReport($resident, 'Kayumanggi');

        $this->getJson("/api/incident-reports?user_id={$resident->id}")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/incident-reports?official_barangay=Kayumanggi')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/incident-reports/{$report->id}")->assertOk();
        $this->patchJson("/api/incident-reports/{$report->id}/status", ['user_id' => $official->id, 'status' => 'reviewing'])->assertOk();

        // Listing every report without saying whose is refused even for old builds.
        $this->getJson('/api/incident-reports')->assertUnauthorized();

        $entry = ActivityLog::where('action', 'report.status_changed')->sole();
        $this->assertSame($official->id, $entry->user_id);
        $this->assertTrue($entry->properties['legacy_client']);
    }
}
