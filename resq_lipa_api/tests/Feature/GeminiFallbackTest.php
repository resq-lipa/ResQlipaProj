<?php

namespace Tests\Feature;

use App\Services\GeminiIncidentClassifierService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GeminiFallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.gemini.enabled' => true,
            'services.gemini.api_key' => 'fake-key',
            'services.gemini.model' => 'main-model',
            'services.gemini.backup_models' => ['backup-one', 'backup-two'],
            'services.gemini.retry_delay_ms' => 0,
        ]);
    }

    private function answer(string $category): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode(['category' => $category, 'confidence' => 0.93, 'reason' => 'test'])]]]]]];
    }

    private function busy()
    {
        return Http::response(['error' => ['message' => 'This model is currently experiencing high demand.']], 503);
    }

    public function test_a_busy_main_model_falls_back_to_the_next_one(): void
    {
        Http::fake([
            '*main-model:generateContent' => $this->busy(),
            '*backup-one:generateContent' => Http::response($this->answer('Medical Emergency')),
            '*backup-two:generateContent' => Http::response($this->answer('Fire')),
        ]);

        $result = app(GeminiIncidentClassifierService::class)->classify('may nakuryente sa poste');

        $this->assertSame('Medical Emergency', $result['category']);
        $this->assertSame('backup-one', $result['model']);
        // The busy model gets one quick retry before moving on.
        Http::assertSentCount(3);
    }

    public function test_a_busy_model_that_recovers_on_the_quick_retry_is_used(): void
    {
        Http::fake([
            '*main-model:generateContent' => Http::sequence()->pushResponse($this->busy())->push($this->answer('Fire')),
            '*' => Http::response($this->answer('Flood')),
        ]);

        $result = app(GeminiIncidentClassifierService::class)->classify('may sunog');

        $this->assertSame('Fire', $result['category']);
        $this->assertSame('main-model', $result['model']);
    }

    public function test_when_every_model_fails_it_returns_null_and_logs_an_error(): void
    {
        Http::fake(['*' => $this->busy()]);
        Log::spy();

        $gemini = app(GeminiIncidentClassifierService::class);
        $this->assertNull($gemini->classify('may sunog'));
        $this->assertStringContainsString('backup-two: HTTP 503', $gemini->lastError);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_a_missing_model_is_skipped_without_a_retry(): void
    {
        Http::fake([
            '*main-model:generateContent' => Http::response(['error' => ['message' => 'models/main-model is not found']], 404),
            '*backup-one:generateContent' => Http::response($this->answer('Flood')),
        ]);

        $result = app(GeminiIncidentClassifierService::class)->classify('baha na');

        $this->assertSame('Flood', $result['category']);
        Http::assertSentCount(2);
    }
}
