<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Services\NewsTextNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FakeNewsController extends Controller
{
    private const LABELS = ['fake', 'real'];

    /** Minimum words (headline + subject + body) so TF–IDF has signal; below this, scores often sit near 50/50. */
    private const MIN_WORDS_FOR_RELIABLE_NLP = 35;

    /**
     * Backfill margin / reliability for responses cached before those fields existed.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function enrichNlpPayload(array $payload): array
    {
        if (empty($payload['probabilities']) || ! is_array($payload['probabilities'])) {
            return $payload;
        }

        $vals = array_values(array_map('floatval', $payload['probabilities']));
        rsort($vals);
        $margin = count($vals) >= 2 ? $vals[0] - $vals[1] : ($vals[0] ?? 0.0);
        $payload['probability_margin'] = isset($payload['probability_margin'])
            ? (float) $payload['probability_margin']
            : round($margin, 6);

        $conf = isset($payload['confidence']) ? (float) $payload['confidence'] : ($vals[0] ?? 0.0);
        if (empty($payload['reliability'])) {
            $m = $payload['probability_margin'];
            if ($conf >= 0.72 && $m >= 0.35) {
                $payload['reliability'] = 'high';
            } elseif ($conf >= 0.58 && $m >= 0.18) {
                $payload['reliability'] = 'medium';
            } else {
                $payload['reliability'] = 'low';
            }
        }

        return $payload;
    }

    public function index(Request $request): View
    {
        $query = Prediction::query();

        if ($request->filled('q')) {
            $q = $request->string('q')->trim()->toString();
            $safe = addcslashes($q, '%_\\');
            $query->where('news_text', 'like', '%'.$safe.'%');
        }

        if ($request->filled('label') && in_array($request->string('label')->toString(), self::LABELS, true)) {
            $l = $request->string('label')->toString();
            $query->whereRaw('LOWER(label) = ?', [$l]);
        }

        $predictions = $query->latest()->paginate(12)->withQueryString();

        $stats = [
            'total' => Prediction::count(),
            'fake' => Prediction::query()->whereRaw('LOWER(label) = ?', ['fake'])->count(),
            'real' => Prediction::query()->whereRaw('LOWER(label) = ?', ['real'])->count(),
            'cached' => Prediction::query()->where('cached', true)->count(),
            'avg_confidence' => round((float) (Prediction::query()->avg('confidence') ?? 0), 4),
        ];

        return view('fake-news.index', [
            'predictions' => $predictions,
            'stats' => $stats,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'label' => $request->string('label')->toString(),
            ],
            'result' => session('result'),
            'error' => session('error'),
            'notice' => session('notice'),
        ]);
    }

    public function predict(Request $request): Response
    {
        $data = $request->validate([
            'headline' => ['nullable', 'string', 'max:2000'],
            'subject' => ['nullable', 'string', 'max:500'],
            'news_text' => ['required', 'string', 'min:10', 'max:100000'],
        ]);

        $headline = isset($data['headline']) ? trim((string) $data['headline']) : '';
        $headline = $headline === '' ? null : $headline;
        $subject = isset($data['subject']) ? trim((string) $data['subject']) : '';
        $subject = $subject === '' ? null : $subject;

        $blob = trim(implode(' ', array_filter([$headline ?? '', $subject ?? '', $data['news_text']], fn ($p) => $p !== '')));
        $wordCountInput = preg_split('/\s+/u', $blob, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($wordCountInput) < self::MIN_WORDS_FOR_RELIABLE_NLP) {
            return back()
                ->withInput()
                ->with('error', 'Paste at least '.self::MIN_WORDS_FOR_RELIABLE_NLP.' words total (headline + topic + article body). Short snippets usually produce ~50/50 scores — that is NLP uncertainty on too little text, not a fake random result.');
        }

        $base = rtrim(config('services.ml_api.url'), '/');
        $fingerprint = NewsTextNormalizer::fingerprint($data['news_text'], $headline, $subject);
        $cacheKey = 'ml_predict:'.$fingerprint;
        $ttl = max(60, config('services.ml_api.cache_ttl'));

        $fromCache = false;
        $payload = Cache::get($cacheKey);

        if (is_array($payload) && isset($payload['label'], $payload['confidence'])) {
            $fromCache = true;
        } else {
            try {
                $body = ['text' => $data['news_text']];
                if ($headline !== null) {
                    $body['title'] = $headline;
                }
                if ($subject !== null) {
                    $body['subject'] = $subject;
                }
                $response = Http::timeout(120)->asJson()->acceptJson()->post("{$base}/predict", $body);
            } catch (\Throwable $e) {
                return back()
                    ->withInput()
                    ->with('error', 'Could not reach the NLP classification API. Start the FastAPI service (uvicorn) and check ML_API_URL in .env. '.$e->getMessage());
            }

            if (! $response->successful()) {
                return back()
                    ->withInput()
                    ->with('error', 'NLP API error (HTTP '.$response->status().'): '.$response->body());
            }

            $payload = $response->json();
            if (is_array($payload) && ($payload['label'] ?? null) && isset($payload['confidence'])) {
                Cache::put($cacheKey, $payload, $ttl);
            }
        }

        $label = $payload['label'] ?? null;
        $confidence = isset($payload['confidence']) ? (float) $payload['confidence'] : null;

        if ($label === null || $confidence === null || ! is_array($payload)) {
            return back()
                ->withInput()
                ->with('error', 'Unexpected response from the NLP classification API.');
        }

        $payload = $this->enrichNlpPayload($payload);

        Prediction::query()->create([
            'news_text' => $data['news_text'],
            'headline' => $headline,
            'subject' => $subject,
            'label' => $label,
            'confidence' => $confidence,
            'probabilities' => $payload['probabilities'] ?? null,
            'content_hash' => $payload['content_hash'] ?? $fingerprint,
            'word_count' => isset($payload['word_count']) ? (int) $payload['word_count'] : null,
            'inference_ms' => $fromCache ? 0.0 : (isset($payload['inference_ms']) ? (float) $payload['inference_ms'] : null),
            'cached' => $fromCache,
            'verdict_strength' => $payload['verdict_strength'] ?? null,
        ]);

        $notice = $fromCache ? 'Served from application cache (identical text seen recently).' : null;
        if (($payload['reliability'] ?? '') === 'low') {
            $notice = trim(($notice ? $notice.' ' : '').'Lower NLP signal: text may be out-of-domain vs. the 2017-style training news, or still shorter than ideal. The two percentages are fake+real (they always sum to 100%).');
        }

        return back()->with('result', [
            'label' => $label,
            'confidence' => $confidence,
            'probabilities' => $payload['probabilities'] ?? [],
            'probability_margin' => $payload['probability_margin'] ?? null,
            'reliability' => $payload['reliability'] ?? null,
            'inference_ms' => $fromCache ? null : ($payload['inference_ms'] ?? null),
            'from_cache' => $fromCache,
            'word_count' => $payload['word_count'] ?? null,
            'verdict_strength' => $payload['verdict_strength'] ?? null,
            'model_version' => $payload['model_version'] ?? null,
            'nlp_profile' => $payload['nlp_profile'] ?? config('services.ml_api.text_profile'),
        ])->with('notice', $notice);
    }

    public function mlStatus(): Response
    {
        $base = rtrim(config('services.ml_api.url'), '/');
        try {
            $response = Http::timeout(4)->acceptJson()->get("{$base}/health");
            $body = $response->json() ?? [];
            $body['ml_url_configured'] = $base;

            return response()->json($body, $response->status());
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'model_ready' => false,
                'message' => $e->getMessage(),
                'ml_url_configured' => $base,
            ], 503);
        }
    }

    public function export(): StreamedResponse
    {
        $name = 'fake-news-history-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'created_at', 'label', 'confidence', 'verdict_strength', 'word_count', 'inference_ms', 'cached', 'headline', 'subject', 'news_text']);

            Prediction::query()->orderByDesc('id')->chunk(200, function ($chunk) use ($handle) {
                foreach ($chunk as $row) {
                    fputcsv($handle, [
                        $row->id,
                        $row->created_at?->toIso8601String(),
                        $row->label,
                        $row->confidence,
                        $row->verdict_strength,
                        $row->word_count,
                        $row->inference_ms,
                        $row->cached ? '1' : '0',
                        $row->headline,
                        $row->subject,
                        $row->news_text,
                    ]);
                }
            });
            fclose($handle);
        }, $name, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, Prediction $prediction): Response
    {
        $prediction->delete();

        return back()->with('notice', 'Entry removed from history.');
    }
}
