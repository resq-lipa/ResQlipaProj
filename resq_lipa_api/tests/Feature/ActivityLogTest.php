<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username, string $barangay = 'Kayumanggi'): User
    {
        return User::create([
            'full_name' => ucfirst($username) . ' Tester',
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+6391712345' . random_int(10, 99),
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

    public function test_web_sign_in_and_failed_attempt_are_logged(): void
    {
        $admin = $this->makeUser('admin', 'boss');

        $this->post('/login', ['username' => 'boss', 'password' => 'wrong-one'])->assertRedirect();
        $this->post('/login', ['username' => 'nobody', 'password' => 'whatever'])->assertRedirect();
        $this->post('/login', ['username' => 'boss', 'password' => 'Password123'])->assertRedirect('/dashboard');

        $failed = ActivityLog::where('action', 'auth.login_failed')->orderBy('id')->get();
        $this->assertCount(2, $failed);
        $this->assertSame($admin->id, $failed[0]->user_id);
        $this->assertSame('boss', $failed[0]->properties['login']);
        $this->assertNull($failed[1]->user_id);
        $this->assertArrayNotHasKey('password', $failed[1]->properties);

        $login = ActivityLog::where('action', 'auth.login')->sole();
        $this->assertSame($admin->id, $login->user_id);
        $this->assertSame('web', $login->source);
        $this->assertNotNull($login->ip_address);
    }

    public function test_admin_edit_of_an_account_records_what_changed(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $official = $this->makeUser('official', 'kagawad');

        $this->asPortalUser($admin)->put("/users/{$official->id}", [
            'full_name' => 'Kagawad Renamed',
            'username' => 'kagawad',
            'email' => 'kagawad@example.com',
            'phone_number' => $official->phone_number,
            'barangay' => $official->barangay,
            'role' => 'official',
            'password' => 'NewPass123',
            'confirm_password' => 'NewPass123',
        ])->assertRedirect('/users');

        $entry = ActivityLog::where('action', 'account.updated')->sole();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame($official->id, $entry->subject_id);
        $this->assertSame(['from' => 'Kagawad Tester', 'to' => 'Kagawad Renamed'], $entry->properties['changes']['full_name']);
        $this->assertTrue($entry->properties['password_changed']);
        $this->assertStringNotContainsString('NewPass123', json_encode($entry->properties));
    }

    public function test_status_change_from_the_app_is_logged_against_the_official(): void
    {
        $official = $this->makeUser('official', 'kagawad');
        $report = IncidentReport::create([
            'category' => 'Fire',
            'description' => 'May sunog sa kanto',
            'location_mode' => 'GPS',
            'latitude' => 13.94,
            'longitude' => 121.16,
            'barangay' => 'Kayumanggi',
            'assigned_barangay' => 'Kayumanggi',
            'status' => 'pending',
        ]);

        $token = $official->createToken('mobile-app')->plainTextToken;

        $this->withToken($token)->patchJson("/api/incident-reports/{$report->id}/status", [
            'status' => 'reviewing',
            'remarks' => 'Papunta na',
        ])->assertOk();

        $entry = ActivityLog::where('action', 'report.status_changed')->sole();
        $this->assertSame($official->id, $entry->user_id);
        $this->assertSame('app', $entry->source);
        $this->assertSame('IncidentReport', $entry->subject_type);
        $this->assertSame(['from' => 'pending', 'to' => 'reviewing', 'remarks' => 'Papunta na'], $entry->properties);
    }

    public function test_activity_logs_page_is_for_admins_only(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $official = $this->makeUser('official', 'kagawad');
        ActivityLog::record('settings.updated', 'Turned automatic ID verification on.', $admin);

        $this->asPortalUser($official)->get('/activity-logs')->assertRedirect('/dashboard');

        $this->asPortalUser($admin)->get('/activity-logs')
            ->assertOk()
            ->assertSee('Turned automatic ID verification on.');
    }

    public function test_entries_cannot_be_edited_or_deleted_through_the_model(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        ActivityLog::record('settings.updated', 'Original text.', $admin);
        $entry = ActivityLog::sole();

        $entry->update(['description' => 'Tampered']);
        $entry->delete();

        $this->assertSame('Original text.', ActivityLog::sole()->description);
    }
}
