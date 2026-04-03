<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class TestEvidenceController extends Controller
{
    public function __invoke(): View
    {
        $monoRoot = dirname(base_path());
        $summaryPath = $monoRoot.DIRECTORY_SEPARATOR.'test_evidence'.DIRECTORY_SEPARATOR.'summary.json';
        $samplesPath = $monoRoot.DIRECTORY_SEPARATOR.'data'.DIRECTORY_SEPARATOR.'testing'.DIRECTORY_SEPARATOR.'verified_sample_articles.json';
        $pythonLog = $monoRoot.DIRECTORY_SEPARATOR.'test_evidence'.DIRECTORY_SEPARATOR.'python_last_run.txt';
        $laravelLog = $monoRoot.DIRECTORY_SEPARATOR.'test_evidence'.DIRECTORY_SEPARATOR.'laravel_last_run.txt';

        $summary = $this->readJson($summaryPath);
        $samples = $this->readJson($samplesPath);

        return view('test-evidence', [
            'monoRoot' => $monoRoot,
            'summary' => $summary,
            'samples' => $samples,
            'pythonLogExists' => is_file($pythonLog),
            'laravelLogExists' => is_file($laravelLog),
            'pythonLogRelative' => 'test_evidence/python_last_run.txt',
            'laravelLogRelative' => 'test_evidence/laravel_last_run.txt',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJson(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }
}
