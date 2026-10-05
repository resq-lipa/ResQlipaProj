<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\IncidentReport;
use App\Models\IncidentStatusLog;
use App\Models\Notification;
use App\Models\User;
use App\Services\DataQualityService;
use App\Services\ForecastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebStatusAndAnalyticsTest extends TestCase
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

    private function makeReport(array $overrides = []): IncidentReport
    {
        return IncidentReport::create($overrides + [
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

    public function test_admin_can_update_a_status_from_the_web_and_the_resident_is_notified(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $resident = $this->makeUser('resident', 'juan');
        $report = $this->makeReport(['user_id' => $resident->id]);

        $this->asPortalUser($admin)
            ->post("/incidents/{$report->id}/status", ['status' => 'resolved', 'remarks' => 'Naapula na'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame('resolved', $report->status);
        $this->assertSame('Naapula na', $report->resolution_note);
        $this->assertSame($admin->id, $report->status_updated_by);

        $log = IncidentStatusLog::where('incident_report_id', $report->id)->sole();
        $this->assertSame(['pending', 'resolved', $admin->id], [$log->old_status, $log->new_status, $log->updated_by]);

        $this->assertTrue(Notification::where('user_id', $resident->id)->where('report_id', $report->id)->exists());

        $entry = ActivityLog::where('action', 'report.status_changed')->sole();
        $this->assertSame([$admin->id, 'web'], [$entry->user_id, $entry->source]);
    }

    public function test_the_report_page_shows_the_status_form_and_history(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $report = $this->makeReport();

        $this->asPortalUser($admin)->get("/incidents/{$report->id}")
            ->assertOk()
            ->assertSee('Update status')
            ->assertSee('Reviewing')
            ->assertSee('Submitted');
    }

    public function test_officials_can_update_only_their_own_barangay_from_the_web(): void
    {
        $official = $this->makeUser('official', 'kagawad', 'Tambo');
        $theirs = $this->makeReport(['barangay' => 'Tambo', 'assigned_barangay' => 'Tambo']);
        $other = $this->makeReport();

        $this->asPortalUser($official)
            ->post("/incidents/{$theirs->id}/status", ['status' => 'reviewing'])
            ->assertSessionHas('success');
        $this->assertSame('reviewing', $theirs->refresh()->status);

        $this->asPortalUser($official)
            ->post("/incidents/{$other->id}/status", ['status' => 'reviewing'])
            ->assertSessionHas('error');
        $this->assertSame('pending', $other->refresh()->status);
    }

    public function test_final_statuses_cannot_be_changed_and_residents_cannot_use_the_portal(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $report = $this->makeReport(['status' => 'dismissed']);

        $this->asPortalUser($admin)
            ->post("/incidents/{$report->id}/status", ['status' => 'reviewing'])
            ->assertSessionHas('error');
        $this->assertSame('dismissed', $report->refresh()->status);

        $this->flushSession()
            ->post("/incidents/{$report->id}/status", ['status' => 'resolved'])
            ->assertRedirect('/login');
    }

    public function test_data_quality_counts_complete_and_incomplete_reports(): void
    {
        $this->makeReport(['ai_source' => 'ml', 'ml_confidence' => 0.95, 'photos' => ['incident_photos/a.jpg']]);
        $this->makeReport(['latitude' => null, 'longitude' => null, 'barangay' => null, 'assigned_barangay' => null,
            'description' => 'sunog', 'ai_source' => 'keyword_low_confidence_fallback', 'ml_status' => 'failed']);

        $summary = app(DataQualityService::class)->summary();
        $completeness = collect($summary['completeness'])->keyBy('label');
        $classification = collect($summary['classification'])->keyBy('label');

        $this->assertSame(2, $summary['total']);
        $this->assertSame(1, $completeness['Pinned location']['count']);
        $this->assertSame(1, $completeness['Has a photo']['count']);
        $this->assertSame(1, $completeness['Detailed description']['count']);
        $this->assertSame(1, $classification['Classified confidently by the model']['count']);
        $this->assertSame('poor', $classification['Model could not run']['level']);
    }

    public function test_forecast_weights_recent_weeks_and_flags_rising_areas(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        session(['user_id' => $admin->id]);

        // Tambo: 6 reports last week, 1 in each of the three weeks before -> rising.
        foreach ([1, 2, 3, 4, 5, 6, 9, 16, 23] as $daysAgo) {
            // created_at isn't fillable, so set it after creating.
            $this->makeReport(['barangay' => 'Tambo', 'assigned_barangay' => 'Tambo'])
                ->forceFill(['created_at' => now()->subDays($daysAgo)->subHour()])
                ->saveQuietly();
        }

        $outlook = app(ForecastService::class)->outlook();
        $tambo = collect($outlook['barangays'])->firstWhere('name', 'Tambo');

        $this->assertSame([6, 1, 1, 1], $tambo['weeks']);
        $this->assertSame(3.0, $tambo['expected']); // (6*4 + 1*3 + 1*2 + 1*1) / 10
        $this->assertSame('rising', $tambo['trend']);
        $this->assertTrue($outlook['rising']->contains('Tambo'));
    }
}
