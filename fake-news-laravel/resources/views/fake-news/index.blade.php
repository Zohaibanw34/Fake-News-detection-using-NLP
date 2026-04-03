<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Fake News Detection using NLP — text preprocessing, TF-IDF vectorization, and machine learning classification of news as real or fake.">
    <title>Fake News Detection using NLP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root[data-theme="dark"] {
            --bg0: #070a0f;
            --bg1: #0d1219;
            --surface: rgba(18, 26, 38, 0.72);
            --surface-solid: #121a26;
            --border: rgba(120, 160, 220, 0.14);
            --border-strong: rgba(120, 160, 220, 0.28);
            --text: #f0f4fa;
            --muted: #8a9bb5;
            --accent: #5b8cff;
            --accent-dim: rgba(91, 140, 255, 0.18);
            --glow: rgba(91, 140, 255, 0.35);
            --real: #3ee8a4;
            --real-dim: rgba(62, 232, 164, 0.15);
            --fake: #ff6b6b;
            --fake-dim: rgba(255, 107, 107, 0.15);
            --warn: #ffc857;
            --mesh-1: rgba(91, 140, 255, 0.12);
            --mesh-2: rgba(62, 232, 164, 0.08);
            --mesh-3: rgba(255, 107, 107, 0.06);
        }
        :root[data-theme="light"] {
            --bg0: #f4f6fb;
            --bg1: #e8ecf4;
            --surface: rgba(255, 255, 255, 0.78);
            --surface-solid: #ffffff;
            --border: rgba(15, 35, 75, 0.09);
            --border-strong: rgba(15, 35, 75, 0.16);
            --text: #0f172a;
            --muted: #5c6b84;
            --accent: #3457d5;
            --accent-dim: rgba(52, 87, 213, 0.12);
            --glow: rgba(52, 87, 213, 0.2);
            --real: #059669;
            --real-dim: rgba(5, 150, 105, 0.12);
            --fake: #dc2626;
            --fake-dim: rgba(220, 38, 38, 0.12);
            --warn: #d97706;
            --mesh-1: rgba(52, 87, 213, 0.08);
            --mesh-2: rgba(5, 150, 105, 0.06);
            --mesh-3: rgba(220, 38, 38, 0.04);
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "DM Sans", system-ui, sans-serif;
            color: var(--text);
            background: var(--bg0);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        .ambient {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: -1;
            background:
                radial-gradient(900px 500px at 12% -10%, var(--mesh-1), transparent 55%),
                radial-gradient(700px 420px at 88% 10%, var(--mesh-2), transparent 50%),
                radial-gradient(600px 400px at 50% 100%, var(--mesh-3), transparent 45%),
                linear-gradient(175deg, var(--bg0), var(--bg1));
        }

        .shell { max-width: 1120px; margin: 0 auto; padding: 0 1.25rem 4rem; }

        .nav {
            position: sticky;
            top: 0;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 0;
            margin-bottom: 0.5rem;
            backdrop-filter: blur(14px);
            background: linear-gradient(to bottom, var(--bg0) 40%, transparent);
            border-bottom: 1px solid transparent;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: -0.03em;
        }
        .brand-mark {
            width: 32px; height: 32px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--real));
            box-shadow: 0 0 24px var(--glow);
        }
        .nav-actions { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }

        .pill {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.35rem 0.65rem;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--muted);
            font-family: "JetBrains Mono", monospace;
        }
        .pill.ok { border-color: rgba(62, 232, 164, 0.45); color: var(--real); background: var(--real-dim); }
        .pill.bad { border-color: rgba(255, 107, 107, 0.45); color: var(--fake); background: var(--fake-dim); }
        .pill.load { animation: pulse 1.2s ease-in-out infinite; }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.45; }
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.5rem 0.9rem;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.15s ease, border-color 0.15s, box-shadow 0.15s;
        }
        .btn:hover { transform: translateY(-1px); border-color: var(--accent); box-shadow: 0 8px 28px rgba(0,0,0,0.12); }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), #7a5cff);
            border: none;
            color: #fff;
            box-shadow: 0 8px 32px var(--glow);
        }
        .btn-primary:hover { filter: brightness(1.06); }
        .btn-ghost { background: transparent; }

        .hero {
            padding: 1.25rem 0 2rem;
        }
        .hero h1 {
            margin: 0 0 0.5rem;
            font-size: clamp(1.75rem, 4vw, 2.35rem);
            font-weight: 700;
            letter-spacing: -0.04em;
            line-height: 1.15;
        }
        .hero p {
            margin: 0;
            max-width: 52ch;
            color: var(--muted);
            font-size: 1.05rem;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1.75rem;
        }
        .stat {
            padding: 1rem 1.1rem;
            border-radius: 14px;
            border: 1px solid var(--border);
            background: var(--surface);
            backdrop-filter: blur(12px);
        }
        .stat b {
            display: block;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }
        .stat span { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.25rem;
        }
        @media (min-width: 920px) {
            .grid-2 { grid-template-columns: 1.05fr 0.95fr; align-items: start; }
        }

        .card {
            border-radius: 18px;
            border: 1px solid var(--border);
            background: var(--surface);
            backdrop-filter: blur(16px);
            padding: 1.35rem 1.5rem;
        }
        .card h2 {
            margin: 0 0 1rem;
            font-size: 1rem;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.07em;
        }

        .field-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .field-head label { font-size: 0.8rem; color: var(--muted); font-weight: 500; }
        .meta { font-family: "JetBrains Mono", monospace; font-size: 0.72rem; color: var(--muted); }

        textarea {
            width: 100%;
            min-height: 200px;
            padding: 1rem 1.1rem;
            border-radius: 14px;
            border: 1px solid var(--border-strong);
            background: var(--surface-solid);
            color: var(--text);
            font-family: inherit;
            font-size: 0.98rem;
            resize: vertical;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.85rem;
            align-items: center;
        }

        .disclaimer {
            margin-top: 1rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.82rem;
            color: var(--muted);
            background: var(--accent-dim);
            border: 1px dashed var(--border-strong);
        }

        .loading-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 100;
            background: rgba(7, 10, 15, 0.55);
            backdrop-filter: blur(6px);
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 1rem;
        }
        .loading-overlay.show { display: flex; }
        .spinner {
            width: 48px; height: 48px;
            border-radius: 50%;
            border: 3px solid var(--border);
            border-top-color: var(--accent);
            animation: spin 0.75s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .alert {
            margin-top: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 12px;
            font-size: 0.92rem;
        }
        .alert-error { background: var(--fake-dim); border: 1px solid rgba(255,107,107,0.35); color: var(--fake); }
        .alert-ok { background: var(--real-dim); border: 1px solid rgba(62,232,164,0.35); color: var(--real); }
        .alert-info { background: var(--accent-dim); border: 1px solid var(--border-strong); color: var(--muted); }

        .result-panel {
            margin-top: 1.25rem;
            padding: 1.25rem;
            border-radius: 16px;
            border: 1px solid var(--border-strong);
        }
        .result-panel.real { background: var(--real-dim); border-color: rgba(62,232,164,0.35); }
        .result-panel.fake { background: var(--fake-dim); border-color: rgba(255,107,107,0.35); }

        .verdict-row {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 1rem;
        }
        .gauge-wrap {
            position: relative;
            width: 108px; height: 108px;
            flex-shrink: 0;
        }
        .gauge {
            width: 100%; height: 100%;
            border-radius: 50%;
            background: conic-gradient(var(--accent) calc(var(--p) * 1turn), var(--border) 0);
            display: grid;
            place-items: center;
            padding: 6px;
        }
        .gauge-inner {
            width: 100%; height: 100%;
            border-radius: 50%;
            background: var(--surface-solid);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.15rem;
        }
        .gauge-inner small { font-size: 0.65rem; font-weight: 600; color: var(--muted); text-transform: uppercase; }

        .verdict-text h3 { margin: 0 0 0.35rem; font-size: 1.2rem; text-transform: capitalize; }
        .verdict-text .sub { margin: 0; color: var(--muted); font-size: 0.9rem; }

        .chips { display: flex; flex-wrap: wrap; gap: 0.4rem; margin-top: 0.75rem; }
        .chip {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.3rem 0.55rem;
            border-radius: 8px;
            background: var(--surface-solid);
            border: 1px solid var(--border);
            color: var(--muted);
        }
        .chip-strong { border-color: var(--real); color: var(--real); }
        .chip-mid { border-color: var(--warn); color: var(--warn); }
        .chip-weak { border-color: var(--muted); }

        .prob-bars { margin-top: 1rem; }
        .prob-row { margin-bottom: 0.65rem; }
        .prob-row label {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            margin-bottom: 0.25rem;
            color: var(--muted);
        }
        .bar {
            height: 8px;
            border-radius: 99px;
            background: var(--border);
            overflow: hidden;
        }
        .bar > i {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--accent), #9b7dff);
            transition: width 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .bar.real > i { background: linear-gradient(90deg, var(--real), #7af0c5); }
        .bar.fake > i { background: linear-gradient(90deg, var(--fake), #ffa0a0); }

        .side-card h2 { margin-bottom: 0.75rem; }
        .filters { display: flex; flex-direction: column; gap: 0.65rem; }
        .filters input, .filters select {
            width: 100%;
            padding: 0.6rem 0.75rem;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--surface-solid);
            color: var(--text);
            font-family: inherit;
        }
        .filter-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }

        .table-wrap { overflow-x: auto; margin-top: 1rem; border-radius: 14px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { text-align: left; padding: 0.75rem 0.85rem; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); background: var(--surface-solid); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: var(--accent-dim); }

        .badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            text-transform: uppercase;
        }
        .badge-real { background: var(--real-dim); color: var(--real); }
        .badge-fake { background: var(--fake-dim); color: var(--fake); }

        .snippet { max-width: 260px; color: var(--muted); }
        .mono { font-family: "JetBrains Mono", monospace; font-size: 0.78rem; }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-top: 1rem;
            align-items: center;
        }
        .pagination a, .pagination span {
            padding: 0.4rem 0.65rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            color: var(--text);
            text-decoration: none;
            font-size: 0.85rem;
        }
        .pagination .active { background: var(--accent-dim); border-color: var(--accent); }
        .pagination .disabled { opacity: 0.45; pointer-events: none; }

        footer {
            margin-top: 3rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
            font-size: 0.82rem;
            color: var(--muted);
        }

        details.raw { margin-top: 0.5rem; }
        details.raw summary { cursor: pointer; color: var(--accent); font-size: 0.82rem; }
        details.raw pre {
            margin: 0.5rem 0 0;
            padding: 0.75rem;
            border-radius: 10px;
            background: var(--surface-solid);
            border: 1px solid var(--border);
            font-size: 0.75rem;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .icon-btn {
            padding: 0.35rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }
        .icon-btn:hover { color: var(--fake); border-color: var(--fake); }
    </style>
</head>
<body>
<div class="ambient"></div>
<div id="loading" class="loading-overlay" aria-live="polite">
    <div class="spinner"></div>
    <div style="color:var(--text);font-weight:600">Running NLP pipeline (vectorizing &amp; classifying)…</div>
</div>

<div class="shell">
    <nav class="nav">
        <div class="brand">
            <div class="brand-mark" aria-hidden="true"></div>
            <span>Fake News · NLP</span>
        </div>
        <div class="nav-actions">
            <span id="api-pill" class="pill load">NLP service …</span>
            <button type="button" class="btn btn-ghost" id="theme-btn" title="Toggle theme">Theme</button>
            <a href="{{ route('fake-news.export') }}" class="btn">Export classification log (CSV)</a>
            <a href="{{ route('test-evidence') }}" class="btn btn-ghost">Test evidence &amp; sample data</a>
        </div>
    </nav>

    <header class="hero">
        <h1>Fake News Detection using NLP</h1>
        <p>This system implements an <strong>NLP pipeline</strong> for binary text classification: preprocessing, <strong>TF–IDF</strong>, and <strong>logistic regression</strong>. Training <strong>profile</strong> is set when you run <code>train_model.py</code> (<code>default</code> = ISOT-style CSVs, <code>pakistan</code> = Pakistan / Urdu–English news-style). Match Laravel <code>NLP_TEXT_PROFILE</code> in <code>.env</code> to the same profile recorded in <code>model_meta.json</code>.</p>
    </header>

    <div class="stat-grid">
        <div class="stat"><b>{{ $stats['total'] }}</b><span>Texts classified (NLP)</span></div>
        <div class="stat"><b style="color:var(--fake)">{{ $stats['fake'] }}</b><span>Predicted fake</span></div>
        <div class="stat"><b style="color:var(--real)">{{ $stats['real'] }}</b><span>Predicted real</span></div>
        <div class="stat"><b>{{ $stats['cached'] }}</b><span>Repeat-input cache hits</span></div>
        <div class="stat"><b>{{ number_format($stats['avg_confidence'] * 100, 1) }}%</b><span>Mean classifier confidence</span></div>
    </div>

    <div class="grid-2">
        <div>
            <div class="card">
                <h2>NLP classification input</h2>
                <form method="post" action="{{ route('fake-news.predict') }}" id="analyze-form"
                      onsubmit="document.getElementById('loading').classList.add('show')">
                    @csrf
                    <label for="headline" style="display:block;font-size:0.8rem;color:var(--muted);margin-bottom:0.35rem">Headline (optional — matches <code>title</code> in your CSV)</label>
                    <input type="text" id="headline" name="headline" maxlength="2000" placeholder="e.g. Reuters headline…"
                           value="{{ old('headline') }}"
                           style="width:100%;padding:0.65rem 0.85rem;border-radius:10px;border:1px solid var(--border-strong);background:var(--surface-solid);color:var(--text);font:inherit;margin-bottom:0.75rem">
                    <label for="subject" style="display:block;font-size:0.8rem;color:var(--muted);margin-bottom:0.35rem">Topic / section (optional — matches <code>subject</code>)</label>
                    <input type="text" id="subject" name="subject" maxlength="500" placeholder="e.g. politicsNews, News…"
                           value="{{ old('subject') }}"
                           style="width:100%;padding:0.65rem 0.85rem;border-radius:10px;border:1px solid var(--border-strong);background:var(--surface-solid);color:var(--text);font:inherit;margin-bottom:0.75rem">
                    <div class="field-head">
                        <label for="news_text">Article body (required)</label>
                        <span class="meta"><span id="wc">0</span> words · <span id="cc">0</span> chars · est. <span id="rt">0</span> min read</span>
                    </div>
                    <textarea id="news_text" name="news_text" required minlength="10" maxlength="100000"
                              placeholder="Paste the full article body — with headline/topic you need ~35+ words total or the app will ask for more text (short inputs → near 50/50)."
                    >{{ old('news_text') }}</textarea>
                    <div class="toolbar">
                        <button type="submit" class="btn btn-primary">Classify with NLP model</button>
                        <button type="button" class="btn" id="btn-paste">Paste from clipboard</button>
                        <button type="button" class="btn btn-ghost" id="btn-clear">Clear</button>
                    </div>
                    <div class="disclaimer">
                        <strong>Reading the scores:</strong> You always see <strong>two</strong> bars (fake % and real %) — they are complements and <strong>sum to 100%</strong>. ~52% vs ~48% means the model is <strong>unsure</strong>, not that the system is “fake” or cheating.
                        <strong>Real-time use:</strong> paste enough text (we require ~35+ words); TF–IDF needs vocabulary from a full article. Trained on ~2017 English news; other styles/years can look more uncertain.
                    </div>
                </form>

                @if ($errors->any())
                    <div class="alert alert-error">{{ $errors->first() }}</div>
                @endif
                @if (!empty($error))
                    <div class="alert alert-error">{{ $error }}</div>
                @endif
                @if (!empty($notice))
                    <div class="alert alert-info">{{ $notice }}</div>
                @endif

                @if (!empty($result))
                    @php
                        $isReal = strtolower($result['label']) === 'real';
                        $p = (float) $result['confidence'];
                        $strength = $result['verdict_strength'] ?? 'moderate';
                        $rel = $result['reliability'] ?? null;
                        $margin = isset($result['probability_margin']) ? (float) $result['probability_margin'] : null;
                    @endphp
                    @if (($rel ?? '') === 'low')
                        <div class="alert alert-info" style="margin-top:1rem">
                            <strong>Low NLP signal.</strong> The model is only slightly more confident in {{ ucfirst($result['label']) }} than the other class.
                            Add more article text, match English news style, or expect borderline scores in real time — this is normal for bag-of-words NLP outside the training domain.
                        </div>
                    @endif
                    <div class="result-panel {{ $isReal ? 'real' : 'fake' }}">
                        <div class="verdict-row">
                            <div class="gauge-wrap">
                                <div class="gauge" style="--p: {{ $p }}">
                                    <div class="gauge-inner">
                                        {{ number_format($p * 100, 0) }}%
                                        <small>classifier confidence</small>
                                    </div>
                                </div>
                            </div>
                            <div class="verdict-text">
                                <h3>{{ $isReal ? 'NLP prediction: likely real news' : 'NLP prediction: likely fake news' }}</h3>
                                <p class="sub">Class label: <strong style="text-transform:capitalize">{{ $result['label'] }}</strong>
                                    @if (!empty($result['model_version']))
                                        · Model <span class="mono">{{ $result['model_version'] }}</span>
                                    @endif
                                    @if ($margin !== null)
                                        · Margin <span class="mono">{{ number_format($margin * 100, 1) }}%</span>
                                    @endif
                                    @if ($rel)
                                        · Reliability: <strong>{{ $rel }}</strong>
                                    @endif
                                    @if (!empty($result['nlp_profile']))
                                        · NLP profile: <span class="mono">{{ $result['nlp_profile'] }}</span>
                                    @endif
                                </p>
                                @if (isset($result['inference_ms']))
                                    <p class="sub mono">Inference: {{ number_format((float) $result['inference_ms'], 2) }} ms</p>
                                @elseif (!empty($result['from_cache']))
                                    <p class="sub mono">Inference: instant (application cache)</p>
                                @endif
                                <div class="chips">
                                    @if ($strength === 'strong')
                                        <span class="chip chip-strong">Strong NLP signal</span>
                                    @elseif ($strength === 'moderate')
                                        <span class="chip chip-mid">Moderate NLP signal</span>
                                    @else
                                        <span class="chip chip-weak">Weak signal — manual fact-check</span>
                                    @endif
                                    @if (!empty($result['word_count']))
                                        <span class="chip">{{ $result['word_count'] }} tokens (words) in input</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if (!empty($result['probabilities']))
                            <p class="sub" style="margin:0 0 0.5rem;font-size:0.8rem">Posterior over classes (multinomial from logistic regression — not independent “scores”):</p>
                            <div class="prob-bars">
                                @foreach ($result['probabilities'] as $k => $v)
                                    @php $vv = (float) $v; $lk = strtolower((string) $k); @endphp
                                    <div class="prob-row">
                                        <label><span>{{ ucfirst($k) }}</span><span>{{ number_format($vv * 100, 1) }}%</span></label>
                                        <div class="bar {{ $lk === 'real' ? 'real' : ($lk === 'fake' ? 'fake' : '') }}"><i style="width:{{ number_format($vv * 100, 2) }}%"></i></div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <aside class="side-card">
            <div class="card">
                <h2>Filter classification history</h2>
                <form method="get" action="{{ route('fake-news.index') }}" class="filters">
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search in stored text…">
                    <select name="label">
                        <option value="">All labels</option>
                        <option value="real" @selected($filters['label']==='real')>Real</option>
                        <option value="fake" @selected($filters['label']==='fake')>Fake</option>
                    </select>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary" style="flex:1">Apply</button>
                        <a href="{{ route('fake-news.index') }}" class="btn">Reset</a>
                    </div>
                </form>
            </div>
        </aside>
    </div>

    <section style="margin-top:1.5rem">
        <div class="card">
            <h2>NLP prediction history</h2>
            @if ($predictions->isEmpty())
                <p style="color:var(--muted);margin:0">No classifications yet. Paste news text above and run the NLP classifier.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Time</th>
                            <th>NLP label</th>
                            <th>Confidence</th>
                            <th>Signal strength</th>
                            <th>Latency</th>
                            <th>Text preview</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($predictions as $row)
                            @php $hr = strtolower($row->label) === 'real'; @endphp
                            <tr>
                                <td class="mono">{{ $row->created_at->format('M j H:i') }}</td>
                                <td><span class="badge {{ $hr ? 'badge-real' : 'badge-fake' }}">{{ $row->label }}</span></td>
                                <td class="mono">{{ number_format($row->confidence * 100, 1) }}%</td>
                                <td class="mono">{{ $row->verdict_strength ?? '—' }}</td>
                                <td class="mono">
                                    @if ($row->cached)
                                        cache
                                    @elseif ($row->inference_ms)
                                        {{ number_format((float) $row->inference_ms, 1) }}ms
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if($row->headline)
                                        <div class="snippet" style="font-weight:600;margin-bottom:0.25rem">{{ \Illuminate\Support\Str::limit($row->headline, 72) }}</div>
                                    @endif
                                    @if($row->subject)
                                        <div class="mono" style="font-size:0.72rem;margin-bottom:0.25rem;opacity:0.85">{{ $row->subject }}</div>
                                    @endif
                                    <div class="snippet">{{ \Illuminate\Support\Str::limit($row->news_text, 96) }}</div>
                                    <details class="raw">
                                        <summary>Full text · reuse</summary>
                                        <pre>{{ $row->news_text }}</pre>
                                        <button type="button" class="btn load-analyzer" style="margin-top:0.5rem"
                                            data-b64="{{ base64_encode($row->news_text) }}"
                                            @if($row->headline) data-b64-headline="{{ base64_encode($row->headline) }}" @endif
                                            @if($row->subject) data-b64-subject="{{ base64_encode($row->subject) }}" @endif
                                        >Load into analyzer</button>
                                    </details>
                                </td>
                                <td>
                                    <form method="post" action="{{ route('fake-news.predictions.destroy', $row) }}" onsubmit="return confirm('Remove this history row?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn" title="Delete">✕</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($predictions->hasPages())
                <div class="pagination" style="justify-content:space-between;width:100%">
                    <div style="display:flex;gap:0.5rem;align-items:center">
                        @if ($predictions->onFirstPage())
                            <span class="disabled">Previous</span>
                        @else
                            <a href="{{ $predictions->appends(request()->query())->previousPageUrl() }}">Previous</a>
                        @endif
                        @if ($predictions->hasMorePages())
                            <a href="{{ $predictions->appends(request()->query())->nextPageUrl() }}">Next</a>
                        @else
                            <span class="disabled">Next</span>
                        @endif
                    </div>
                    <span class="mono">Page {{ $predictions->currentPage() }} / {{ $predictions->lastPage() }}</span>
                </div>
                @endif
            @endif
        </div>
    </section>

    <footer>
        <strong>Fake News Detection using NLP</strong> — Laravel web app, FastAPI NLP microservice, scikit-learn (TF–IDF + logistic regression). Export CSV for reports or coursework evidence.
        <p style="margin:0.75rem 0 0;line-height:1.5"><strong>Automated testing (kept in repo):</strong> Laravel — <code>cd fake-news-laravel</code> then <code>composer test</code> (default pretty output) or <code>composer run test:verbose</code> (PHPUnit <code>--testdox</code>, one line per test). Python API &amp; NLP — from the parent folder, <code>python -m unittest discover -s tests -v</code>. Or run everything: <code>.\run_all_tests.ps1</code> from the project root. <a href="{{ route('test-evidence') }}">Open the test evidence page</a> for captured runs, file paths, and paste-ready sample articles. Suites live under <code>fake-news-laravel/tests/</code> and <code>tests/</code>; they stay with the project.</p>
    </footer>
</div>

<script>
(function () {
    const root = document.documentElement;
    const themeKey = 'fnlp-theme';
    const saved = localStorage.getItem(themeKey) || localStorage.getItem('truthlens-theme');
    if (saved === 'light' || saved === 'dark') root.dataset.theme = saved;
    else if (window.matchMedia('(prefers-color-scheme: light)').matches) root.dataset.theme = 'light';

    document.getElementById('theme-btn').addEventListener('click', function () {
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;
        localStorage.setItem(themeKey, next);
    });

    const ta = document.getElementById('news_text');
    const hl = document.getElementById('headline');
    const subj = document.getElementById('subject');
    const wc = document.getElementById('wc');
    const cc = document.getElementById('cc');
    const rt = document.getElementById('rt');

    function b64ToUtf8(b64) {
        if (!b64) return '';
        var bin = atob(b64);
        var bytes = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
        return new TextDecoder('utf-8').decode(bytes);
    }

    function refreshCounts() {
        var combined = [hl.value, subj.value, ta.value].filter(function (x) { return x && x.trim(); }).join(' ').trim();
        var words = combined ? combined.split(/\s+/).filter(Boolean).length : 0;
        wc.textContent = words;
        cc.textContent = hl.value.length + subj.value.length + ta.value.length;
        rt.textContent = words ? Math.max(1, Math.round(words / 200)) : 0;
    }
    ta.addEventListener('input', refreshCounts);
    hl.addEventListener('input', refreshCounts);
    subj.addEventListener('input', refreshCounts);
    refreshCounts();

    document.getElementById('btn-clear').addEventListener('click', function () {
        hl.value = '';
        subj.value = '';
        ta.value = '';
        refreshCounts();
        ta.focus();
    });
    document.getElementById('btn-paste').addEventListener('click', async function () {
        try {
            const t = await navigator.clipboard.readText();
            ta.value = (ta.value + ' ' + t).trim();
            refreshCounts();
        } catch (e) { alert('Clipboard permission denied or unavailable.'); }
    });

    document.querySelectorAll('.load-analyzer').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                hl.value = b64ToUtf8(btn.getAttribute('data-b64-headline') || '');
                subj.value = b64ToUtf8(btn.getAttribute('data-b64-subject') || '');
                ta.value = b64ToUtf8(btn.getAttribute('data-b64') || '');
            } catch (e) {
                hl.value = '';
                subj.value = '';
                ta.value = '';
            }
            refreshCounts();
            ta.focus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    const pill = document.getElementById('api-pill');
    fetch('{{ url('/ml-status') }}', { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
        .then(function (x) {
            pill.classList.remove('load');
            var b = x.b || {};
            var cfg = b.ml_url_configured ? ' Configured: ' + b.ml_url_configured + '.' : '';
            if (x.ok && b.status === 'ok' && b.model_ready === true) {
                pill.textContent = 'NLP API online';
                pill.classList.add('ok');
                pill.removeAttribute('title');
                return;
            }
            if (x.ok && b.model_ready === false) {
                pill.textContent = 'NLP model not loaded';
                pill.classList.add('bad');
                pill.title = 'FastAPI is reachable but model.pkl / vectorizer.pkl are missing or failed to load. From the project root run: python train_model.py then uvicorn api.main:app --host 127.0.0.1 --port 8000' + cfg;
                return;
            }
            if (x.ok && b.status === 'ok' && b.model_ready !== true && b.model_ready !== false) {
                pill.textContent = 'Wrong service on ML_API_URL?';
                pill.classList.add('bad');
                pill.title = '/health from ML_API_URL must be this app\'s FastAPI (JSON includes model_ready). Another program may be using port 8000, or ML_API_URL points to the wrong host.' + cfg;
                return;
            }
            pill.textContent = 'NLP API unreachable';
            pill.classList.add('bad');
            pill.title = (b.message || 'Laravel could not GET ' + (b.ml_url_configured || 'ML_API_URL') + '/health.') + cfg;
        })
        .catch(function () {
            pill.classList.remove('load');
            pill.textContent = 'NLP API unreachable';
            pill.classList.add('bad');
            pill.title = 'Browser could not load /ml-status from this Laravel app.';
        });

    window.addEventListener('pageshow', function () {
        document.getElementById('loading').classList.remove('show');
    });
})();
</script>
</body>
</html>
