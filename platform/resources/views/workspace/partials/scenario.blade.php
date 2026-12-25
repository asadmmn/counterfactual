<article class="scenario {{ $scenario->is_baseline ? 'baseline' : '' }}">
    <div class="d-flex align-items-center justify-content-between mb-2"><span class="eyebrow">{{ $scenario->is_baseline ? 'Baseline' : 'Alternative' }}</span><span class="muted small">#{{ $scenario->id }}</span></div>
    <h3 class="h5 mb-1">{{ $scenario->name }}</h3><p class="muted small mb-3">{{ $scenario->hypothesis ?: 'No hypothesis recorded.' }}</p>
    <div class="small d-grid gap-1 mb-3">
        <div class="d-flex justify-content-between"><span class="muted">Starting value</span><strong class="metric">{{ number_format($scenario->inputs['initial_population'] ?? 0) }}</strong></div>
        <div class="d-flex justify-content-between"><span class="muted">Annual rate</span><strong class="metric">{{ number_format(($scenario->inputs['annual_growth_rate'] ?? 0) * 100, 2) }}%</strong></div>
        <div class="d-flex justify-content-between"><span class="muted">Horizon</span><strong class="metric">{{ $scenario->inputs['years'] ?? '—' }} years</strong></div>
    </div>
    <form method="post" action="{{ route('scenarios.run', $scenario) }}" class="mb-2">@csrf<button class="btn btn-sm btn-primary w-100">▶ Run simulation</button></form>
    @php($latestRun = $scenario->simulationRuns->first())
    @if ($latestRun)
        <div class="rounded-3 p-3 mb-2" style="background:#0b1425;border:1px solid #34425d">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="eyebrow">Latest run</span>
                <span class="badge {{ $latestRun->status === 'succeeded' ? 'text-bg-success' : 'text-bg-danger' }}">{{ ucfirst($latestRun->status) }}</span>
            </div>
            @if ($latestRun->status === 'succeeded')
                @php($finalMetric = data_get($latestRun->results, 'metrics.final_population.value'))
                <div class="muted small">Final population after {{ $scenario->inputs['years'] ?? 0 }} years</div>
                <div class="h4 metric mb-2">{{ is_numeric($finalMetric) ? number_format((float) $finalMetric, 2) : '—' }}</div>
                <div class="muted small">Run #{{ $latestRun->id }} · {{ $latestRun->completed_at?->diffForHumans() }}</div>
                @if (!empty(data_get($latestRun->results, 'diagnostics.limitations')))
                    <p class="muted small mt-2 mb-0">{{ implode(' ', data_get($latestRun->results, 'diagnostics.limitations')) }}</p>
                @endif
                @if (!empty(data_get($latestRun->reproducibility, 'input_sha256')))
                    <details class="mt-2"><summary class="muted small">Reproducibility fingerprint</summary><code class="small text-break">{{ data_get($latestRun->reproducibility, 'input_sha256') }}</code></details>
                @endif
            @else
                <p class="small mb-1">{{ $latestRun->error_message ?: 'This run did not complete.' }}</p>
                <div class="muted small">Run #{{ $latestRun->id }}</div>
            @endif
        </div>
    @endif
    <form method="post" action="{{ route('scenarios.branch', $scenario) }}">@csrf<button class="btn btn-sm btn-outline-light w-100">Branch this scenario ↗</button></form>
    @php($children = $allScenarios->where('parent_id', $scenario->id))
    @if ($children->isNotEmpty())
        <div class="scenario-children">@foreach ($children as $child)@include('workspace.partials.scenario', ['scenario' => $child, 'allScenarios' => $allScenarios])@endforeach</div>
    @endif
</article>
