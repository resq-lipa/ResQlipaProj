<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportListFiltersTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        $admin = User::create([
            'full_name' => 'Boss Tester', 'username' => 'boss', 'email' => 'boss@example.com', 'original_email' => 'boss@example.com',
            'phone_number' => '+639171234500', 'barangay' => 'Lipa City', 'role' => 'admin', 'account_status' => 'active',
            'password' => Hash::make('Password123'),
        ]);

        return ['user_id' => $admin->id, 'user_name' => $admin->full_name, 'user_role' => 'admin'];
    }

    private function report(string $ref, string $category, string $barangay, string $status = 'pending', bool $flagged = false): void
    {
        IncidentReport::create([
            'reference_number' => $ref, 'category' => $category, 'description' => 'Sample description text',
            'location_mode' => 'GPS', 'latitude' => 13.94, 'longitude' => 121.16,
            'barangay' => $barangay, 'assigned_barangay' => $barangay, 'status' => $status, 'is_flagged_false' => $flagged,
        ]);
    }

    public function test_incident_reports_filter_by_type_barangay_and_status_and_show_the_status(): void
    {
        $session = $this->admin();
        $this->report('RQL-2026-0101', 'Fire', 'Malitlit');
        $this->report('RQL-2026-0102', 'Flood', 'Malitlit', 'resolved');
        $this->report('RQL-2026-0103', 'Fire', 'Anilao', 'reviewing');

        $this->withSession($session)->get('/incidents?category=Fire')
            ->assertOk()->assertSee('RQL-2026-0101')->assertSee('RQL-2026-0103')->assertDontSee('RQL-2026-0102');
        $this->withSession($session)->get('/incidents?category=Fire&barangay=Anilao')
            ->assertSee('RQL-2026-0103')->assertDontSee('RQL-2026-0101');
        $this->withSession($session)->get('/incidents?status=resolved')
            ->assertSee('RQL-2026-0102')->assertDontSee('RQL-2026-0101')
            ->assertSee('Resolved');
        // Unknown values are ignored instead of emptying the list.
        $this->withSession($session)->get('/incidents?category=Nonsense')->assertSee('RQL-2026-0101');
    }

    public function test_dismissed_reports_filter_by_type_and_barangay(): void
    {
        $session = $this->admin();
        $this->report('RQL-2026-0201', 'Fire', 'Malitlit', 'dismissed');
        $this->report('RQL-2026-0202', 'False Report', 'Anilao', 'dismissed', true);

        $this->withSession($session)->get('/dismissed-reports?barangay=Anilao')
            ->assertOk()->assertSee('RQL-2026-0202')->assertDontSee('RQL-2026-0201');
        $this->withSession($session)->get('/dismissed-reports?category=Fire')
            ->assertSee('RQL-2026-0201')->assertDontSee('RQL-2026-0202');
    }

    public function test_the_ai_fallback_threshold_is_75_percent(): void
    {
        $this->assertSame(0.75, (float) config('services.nlp.gemini_fallback_threshold'));
    }
}
