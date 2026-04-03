<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Automated test evidence — Fake News NLP</title>
    <style>
        :root { --bg:#070a0f; --text:#f0f4fa; --muted:#8a9bb5; --accent:#5b8cff; --border:rgba(120,160,220,.18); --card:#121a26; }
        body { font-family: system-ui, sans-serif; background: var(--bg); color: var(--text); line-height: 1.55; margin: 0; padding: 1.25rem 1.5rem 3rem; max-width: 960px; margin-inline: auto; }
        a { color: var(--accent); }
        h1 { font-size: 1.5rem; margin: 0 0 .5rem; }
        .sub { color: var(--muted); margin: 0 0 1.5rem; font-size: .95rem; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.25rem; }
        .card h2 { margin: 0 0 .75rem; font-size: .85rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        th, td { text-align: left; padding: .45rem .5rem; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: var(--muted); font-weight: 600; font-size: .72rem; text-transform: uppercase; }
        code, pre { font-family: ui-monospace, monospace; font-size: .82rem; }
        pre { background: #0d1219; padding: .75rem; border-radius: 8px; overflow-x: auto; border: 1px solid var(--border); white-space: pre-wrap; word-break: break-word; }
        .pill { display: inline-block; padding: .2rem .5rem; border-radius: 6px; background: rgba(91,140,255,.15); font-size: .78rem; margin-right: .35rem; }
        .samples-item { margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px dashed var(--border); }
        .samples-item:last-child { border-bottom: none; margin-bottom: 0; }
    </style>
</head>
<body>
    <p><a href="{{ route('fake-news.index') }}">← Back to classifier</a></p>
    <h1>Automated test evidence</h1>
    <p class="sub">Committed files under the monorepo root document which tests were run and provide sample inputs you can paste into the UI. Repository path: <code>{{ $monoRoot }}</code></p>

    @if ($summary === null)
        <div class="card">
            <h2>Summary missing</h2>
            <p>Expected <code>test_evidence/summary.json</code> next to the Laravel app folder. Restore it from version control or re-run the test suite and update artifacts.</p>
        </div>
    @else
        <div class="card">
            <h2>Summary</h2>
            <p>
                <span class="pill">Python: {{ number_format($summary['python']['tests_total'] ?? 0, 0) }} tests</span>
                <span class="pill">{{ $summary['python']['last_run_outcome'] ?? '—' }}</span>
                <span class="pill">Laravel: {{ number_format($summary['laravel']['tests_total'] ?? 0, 0) }} tests</span>
                <span class="pill">{{ $summary['laravel']['last_run_outcome'] ?? '—' }}</span>
            </p>
            <p class="sub" style="margin:.5rem 0 0">Evidence timestamp (JSON): <strong>{{ $summary['evidence_generated_at'] ?? '—' }}</strong></p>
            @if (!empty($summary['commands_to_reproduce']))
                <h2 style="margin-top:1rem">Reproduce</h2>
                <pre>@foreach ($summary['commands_to_reproduce'] as $k => $cmd){{ $k }}: {{ $cmd }}

@endforeach</pre>
            @endif
        </div>

        <div class="card">
            <h2>Python tests (unittest)</h2>
            <p class="sub" style="margin-top:0">Source: <code>{{ $summary['python']['source_file'] ?? 'tests/test_system.py' }}</code></p>
            <table>
                <thead><tr><th>Class</th><th>Method</th></tr></thead>
                <tbody>
                @foreach ($summary['python']['tests'] ?? [] as $row)
                    <tr>
                        <td><code>{{ $row['class'] ?? '—' }}</code></td>
                        <td><code>{{ $row['method'] ?? '—' }}</code></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Laravel tests (PHPUnit)</h2>
            <p class="sub" style="margin-top:0">Assertions (last recorded): <strong>{{ number_format($summary['laravel']['assertions_total'] ?? 0, 0) }}</strong></p>
            <table>
                <thead><tr><th>Class</th><th>Method</th></tr></thead>
                <tbody>
                @foreach ($summary['laravel']['tests'] ?? [] as $row)
                    <tr>
                        <td><code>{{ $row['class'] ?? '—' }}</code></td>
                        <td><code>{{ $row['method'] ?? '—' }}</code></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="card">
        <h2>Raw console captures</h2>
        <p>Open in your editor (same paths relative to monorepo root):</p>
        <ul>
            <li><code>{{ $pythonLogRelative }}</code> @if($pythonLogExists) (present) @else <strong>missing on disk</strong> @endif</li>
            <li><code>{{ $laravelLogRelative }}</code> @if($laravelLogExists) (present) @else <strong>missing on disk</strong> @endif</li>
        </ul>
    </div>

    @if ($samples !== null && !empty($samples['items']))
        <div class="card">
            <h2>Verified sample inputs</h2>
            <p class="sub" style="margin-top:0">{{ $samples['description'] ?? '' }}</p>
            @foreach ($samples['items'] as $item)
                <div class="samples-item">
                    <p><strong>{{ $item['id'] ?? '—' }}</strong>
                        @if (!empty($item['used_in']))<br><span class="sub">{{ $item['used_in'] }}</span>@endif
                    </p>
                    @if (!empty($item['purpose']))<p class="sub">{{ $item['purpose'] }}</p>@endif
                    @if (array_key_exists('headline', $item) && $item['headline'] !== '')
                        <p><em>Headline</em><br><pre>{{ $item['headline'] }}</pre></p>
                    @endif
                    @if (!empty($item['subject']))
                        <p><em>Subject</em><br><pre>{{ $item['subject'] }}</pre></p>
                    @endif
                    @if (!empty($item['news_text']))
                        <p><em>Body</em><br><pre>{{ $item['news_text'] }}</pre></p>
                    @endif
                </div>
            @endforeach
        </div>
    @elseif ($samples === null)
        <div class="card">
            <h2>Sample inputs</h2>
            <p>Expected <code>data/testing/verified_sample_articles.json</code> at monorepo root.</p>
        </div>
    @endif
</body>
</html>
