<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use App\Models\User;
use App\Services\NlpClassifierService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Tests\TestCase;

class ClassificationLockTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username): User
    {
        return User::create([
            'full_name' => ucfirst($username) . ' Tester',
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+6391712' . random_int(10000, 99999),
            'barangay' => 'Kayumanggi',
            'role' => $role,
            'account_status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
    }

    private function report(?string $geminiStatus): IncidentReport
    {
        return IncidentReport::create([
            'category' => 'Crime / Theft',
            'description' => 'May akyat bahay',
            'location_mode' => 'GPS',
            'latitude' => 13.94,
            'longitude' => 121.16,
            'barangay' => 'Kayumanggi',
            'assigned_barangay' => 'Kayumanggi',
            'status' => 'pending',
            'gemini_status' => $geminiStatus,
        ]);
    }

    private function keyword(string $text): ?string
    {
        $classifier = new NlpClassifierService();

        return (new ReflectionMethod($classifier, 'classifyWithKeywords'))->invoke($classifier, $text)['category'] ?? null;
    }

    public function test_keywords_match_whole_words_only(): void
    {
        $this->assertSame('Crime / Theft', $this->keyword('May akyat bahay'));
        $this->assertSame('Crime / Theft', $this->keyword('may akyat-bahay sa kanto'));
        $this->assertSame('Flood', $this->keyword('Binaha ang bahay namin'));
        $this->assertNull($this->keyword('walang problema sa bahay'));
    }

    public function test_status_cannot_change_while_the_ai_is_still_checking(): void
    {
        $official = $this->makeUser('official', 'kagawad');
        $waiting = $this->report('pending');
        $done = $this->report('done');
        $token = $official->createToken('mobile-app')->plainTextToken;

        $this->withToken($token)->patchJson("/api/incident-reports/{$waiting->id}/status", ['status' => 'reviewing'])
            ->assertStatus(409);
        $this->assertSame('pending', $waiting->fresh()->status);

        $this->withToken($token)->patchJson("/api/incident-reports/{$done->id}/status", ['status' => 'reviewing'])
            ->assertOk();
    }

    public function test_the_portal_shows_a_notice_instead_of_the_status_form_while_waiting(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $waiting = $this->report('pending');
        $session = ['user_id' => $admin->id, 'user_name' => $admin->full_name, 'user_role' => 'admin'];

        $this->withSession($session)->get("/incidents/{$waiting->id}")
            ->assertOk()
            ->assertSee('The AI is still checking the category of this report')
            ->assertDontSee('Update status');

        $this->withSession($session)->post("/incidents/{$waiting->id}/status", ['status' => 'resolved'])->assertRedirect();
        $this->assertSame('pending', $waiting->fresh()->status);
    }

    public function test_a_low_confidence_report_is_rechecked_right_after_it_is_saved(): void
    {
        // The local model can't run, so the report waits for the AI fallback.
        config([
            'services.nlp.python_path' => 'python-that-does-not-exist',
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'fake-key',
        ]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => '{"category":"Crime / Theft","confidence":0.97,"reason":"akyat bahay is burglary"}']]]]],
        ])]);

        $resident = $this->makeUser('resident', 'maria');

        $id = $this->withToken($resident->createToken('mobile-app')->plainTextToken)
            ->postJson('/api/incident-reports', [
                'description' => 'May akyat bahay',
                'category' => 'Flood',
                'location_mode' => 'GPS',
                'latitude' => 13.94,
                'longitude' => 121.16,
            ])
            ->assertCreated()
            ->json('data.id');

        $report = IncidentReport::find($id);
        $this->assertSame('done', $report->gemini_status);
        $this->assertSame('Crime / Theft', $report->category);
        $this->assertSame('gemini_fallback', $report->ai_source);
        $this->assertSame('failed', $report->ml_status);
        $this->assertNull($report->ml_category);
        $this->assertNull($report->ml_confidence);
        Http::assertSentCount(1);
    }
}
