<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FakeNewsDetectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        config([
            'services.ml_api.url' => 'http://nlp.test',
            'services.ml_api.text_profile' => 'default',
            'services.ml_api.cache_ttl' => 60,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function nlpSuccessPayload(): array
    {
        return [
            'label' => 'fake',
            'confidence' => 0.87,
            'probabilities' => ['fake' => 0.87, 'real' => 0.13],
            'probability_margin' => 0.74,
            'reliability' => 'high',
            'inference_ms' => 12.5,
            'word_count' => 42,
            'char_count' => 250,
            'content_hash' => 'abc123deadbeef',
            'verdict_strength' => 'strong',
            'model_version' => 'test-model',
            'nlp_profile' => 'default',
        ];
    }

    private function longNewsBody(): string
    {
        return implode(' ', array_map(fn (int $i) => "word{$i}", range(1, 40)));
    }

    public function test_home_page_loads(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Fake News', false);
    }

    public function test_predict_rejects_insufficient_words(): void
    {
        $response = $this->from('/')->post('/predict', [
            'news_text' => 'only six words here for testing now',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
    }

    public function test_predict_persists_row_when_nlp_api_succeeds(): void
    {
        Http::fake([
            'nlp.test/predict' => Http::response($this->nlpSuccessPayload(), 200),
        ]);

        $response = $this->from('/')->post('/predict', [
            'news_text' => $this->longNewsBody(),
            'headline' => 'Karachi: metro bus schedule update',
            'subject' => 'city',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('result');
        $this->assertDatabaseHas('predictions', [
            'label' => 'fake',
            'headline' => 'Karachi: metro bus schedule update',
            'subject' => 'city',
        ]);
    }

    public function test_ml_status_proxies_health(): void
    {
        Http::fake([
            'nlp.test/health' => Http::response([
                'status' => 'ok',
                'model_ready' => true,
                'nlp_profile' => 'default',
                'model_version' => 'unit-test',
            ], 200),
        ]);

        $response = $this->getJson('/ml-status');

        $response->assertOk();
        $response->assertJsonPath('model_ready', true);
        $response->assertJsonPath('nlp_profile', 'default');
    }

    public function test_prediction_export_stream(): void
    {
        Http::fake([
            'nlp.test/predict' => Http::response($this->nlpSuccessPayload(), 200),
        ]);

        $this->from('/')->post('/predict', [
            'news_text' => $this->longNewsBody(),
        ]);

        $response = $this->get('/predictions/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('news_text', $response->streamedContent());
    }
}
