<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebNotificationTest extends TestCase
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

    private function makeReport(): IncidentReport
    {
        return IncidentReport::create([
            'category' => 'Fire',
            'description' => 'May sunog sa kanto malapit sa palengke',
            'location_mode' => 'GPS',
            'latitude' => 13.94,
            'longitude' => 121.16,
            'barangay' => 'Kayumanggi',
            'assigned_barangay' => 'Kayumanggi',
            'status' => 'pending',
        ]);
    }

    public function test_a_new_report_reaches_the_admins_and_the_barangay_officials(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $official = $this->makeUser('official', 'kagawad');
        $elsewhere = $this->makeUser('official', 'faraway', 'Tambo');

        $report = $this->makeReport();

        foreach ([$admin, $official] as $user) {
            $this->assertTrue(Notification::where('user_id', $user->id)->where('report_id', $report->id)->where('title', 'New Fire')->exists());
        }
        $this->assertFalse(Notification::where('user_id', $elsewhere->id)->exists());

        $feed = $this->asPortalUser($admin)->getJson('/notifications/feed')->assertOk();
        $feed->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.title', 'New Fire')
            ->assertJsonPath('items.0.message', 'A new Fire has been reported in Barangay Kayumanggi.');
    }

    public function test_status_changes_notify_the_other_staff_but_not_the_one_who_made_it(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $official = $this->makeUser('official', 'kagawad');
        $report = $this->makeReport();
        Notification::query()->delete();

        $this->asPortalUser($official)->post("/incidents/{$report->id}/status", ['status' => 'reviewing']);

        $this->assertTrue(Notification::where('user_id', $admin->id)->where('title', 'Report Reviewing')->exists());
        $this->assertFalse(Notification::where('user_id', $official->id)->exists());
    }

    public function test_opening_a_notification_marks_it_read_and_goes_to_the_report(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $other = $this->makeUser('admin', 'other');
        $report = $this->makeReport();
        $mine = Notification::where('user_id', $admin->id)->sole();
        $theirs = Notification::where('user_id', $other->id)->sole();

        $this->asPortalUser($admin)->get("/notifications/{$mine->id}/open")
            ->assertRedirect(route('incidents.show', $report->id));
        $this->assertTrue($mine->fresh()->is_read);

        // Someone else's notification can't be opened.
        $this->asPortalUser($admin)->get("/notifications/{$theirs->id}/open")->assertNotFound();

        $this->asPortalUser($other)->postJson('/notifications/read-all')->assertOk();
        $this->assertTrue($theirs->fresh()->is_read);
    }

    public function test_the_bell_shows_on_portal_pages(): void
    {
        $this->asPortalUser($this->makeUser('admin', 'boss'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="notif-button"', false);
    }
}
