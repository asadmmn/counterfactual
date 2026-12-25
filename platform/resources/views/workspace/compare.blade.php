<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Compare scenarios — {{ $project->name }} — Counterfactual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { color-scheme:dark; --cf-bg:#0b1020; --cf-panel:#121a2d; --cf-line:#26334d; --cf-muted:#9aa9c2; --cf-text:#edf2ff; }
        body { background:radial-gradient(ellipse at 15% 0%,#1a2b4c 0,transparent 42%),var(--cf-bg); color:var(--cf-text); min-height:100vh; }
        .navbar { border-bottom:1px solid var(--cf-line); background:#0b1020d9; }
        .panel { background:var(--cf-panel); border:1px solid var(--cf-line); border-radius:16px; }
        .muted { color:var(--cf-muted); }
        .eyebrow { letter-spacing:.12em;text-transform:uppercase;font-size:.68rem;color:#91a6ce;font-weight:700; }
        .table { --bs-table-bg:transparent; --bs-table-color:var(--cf-text); --bs-table-border-color:var(--cf-line); }
        .metric { font-variant-numeric:tabular-nums; }
        .btn-outline-light { border-color:#40516e;color:#dce6fa; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark"><div class="container py-2 d-flex align-items-center gap-2"><a href="{{ route('workspace') }}" class="text-decoration-none text-light fw-semibold">← counterfactual</a><span class="muted small">scenario comparison</span></div></nav>
<main class="container py-5">
    <div class="mb-4">
        <div class="eyebrow mb-2">Project #{{ $project->id }}</div>
        <h1 class="h2 mb-2">{{ $project->name }}</h1>
        <p class="muted mb-0">Compare the latest successful simulation for each scenario. Each result is conditional on its saved assumptions and model version.</p>
    </div>

    @if (!$hasBaselineResult)
        <div class="alert alert-warning bg-warning bg-opacity-10 border-warning text-light">The baseline has not been run successfully yet. Run the Baseline simulation first to calculate differences against it.</div>
    @endif

    <section class="panel p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3"><div><div class="eyebrow">Outcome comparison</div><h2 class="h5 mb-0 mt-1">Final population by scenario</h2></div><span class="muted small">Latest successful run</span></div>
        @if ($chartValues->isNotEmpty())
            <div style="height:320px"><canvas id="scenarioChart" aria-label="Final population comparison chart" role="img"></canvas></div>
        @else
            <div class="text-center py-5 muted">No successful simulation results yet. Return to the workspace and run at least one scenario.</div>
        @endif
    </section>

    <section class="panel p-4">
        <div class="eyebrow mb-2">Assumptions and differences</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Scenario</th><th class="text-end">Start</th><th class="text-end">Annual rate</th><th class="text-end">Final result</th><th class="text-end">Δ vs baseline</th></tr></thead>
                <tbody>
                @foreach ($comparisonRows as $row)
                    <tr>
                        <td><div class="fw-semibold">{{ $row['name'] }}</div><div class="muted small">{{ $row['is_baseline'] ? 'Baseline' : 'Alternative' }} · #{{ $row['id'] }}{{ $row['run_id'] ? ' · run #'.$row['run_id'] : ' · not run' }}</div></td>
                        <td class="text-end metric">{{ number_format((float) ($row['inputs']['initial_population'] ?? 0)) }}</td>
                        <td class="text-end metric">{{ number_format((float) ($row['inputs']['annual_growth_rate'] ?? 0) * 100, 2) }}%</td>
                        <td class="text-end metric">{{ $row['value'] !== null ? number_format($row['value'], 2) : '—' }}</td>
                        <td class="text-end metric">
                            @if ($row['delta'] !== null)
                                <span class="{{ $row['delta'] > 0 ? 'text-success' : ($row['delta'] < 0 ? 'text-danger' : 'muted') }}">{{ $row['delta'] > 0 ? '+' : '' }}{{ number_format($row['delta'], 2) }}</span>
                                <div class="muted small">{{ $row['percentage'] !== null ? (($row['percentage'] > 0 ? '+' : '').number_format($row['percentage'], 2).'%') : '—' }}</div>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <p class="muted small border-top border-secondary pt-3 mt-4">Model integrity: this chart compares outputs from the illustrative constant-growth demo only. It is not a demographic forecast or evidence that one scenario will occur.</p>
</main>
@if ($chartValues->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels = @json($chartLabels);
const values = @json($chartValues);
new Chart(document.getElementById('scenarioChart'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'Final population', data: values, borderWidth: 1, borderRadius: 6 }] },
    options: {
        indexAxis: 'y',
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, ticks: { color: '#9aa9c2' }, grid: { color: '#26334d' } },
            y: { ticks: { color: '#edf2ff' }, grid: { display: false } }
        }
    }
});
</script>
@endif
</body>
</html>
