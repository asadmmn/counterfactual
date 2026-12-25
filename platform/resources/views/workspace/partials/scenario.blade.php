<article class="scenario {{ $scenario->is_baseline ? 'baseline' : '' }}">
    <div class="d-flex align-items-center justify-content-between mb-2"><span class="eyebrow">{{ $scenario->is_baseline ? 'Baseline' : 'Alternative' }}</span><span class="muted small">#{{ $scenario->id }}</span></div>
    <h3 class="h5 mb-1">{{ $scenario->name }}</h3><p class="muted small mb-3">{{ $scenario->hypothesis ?: 'No hypothesis recorded.' }}</p>
    <div class="small d-grid gap-1 mb-3">
        <div class="d-flex justify-content-between"><span class="muted">Starting value</span><strong class="metric">{{ number_format($scenario->inputs['initial_population'] ?? 0) }}</strong></div>
        <div class="d-flex justify-content-between"><span class="muted">Annual rate</span><strong class="metric">{{ number_format(($scenario->inputs['annual_growth_rate'] ?? 0) * 100, 2) }}%</strong></div>
        <div class="d-flex justify-content-between"><span class="muted">Horizon</span><strong class="metric">{{ $scenario->inputs['years'] ?? '—' }} years</strong></div>
    </div>
    <form method="post" action="{{ route('scenarios.branch', $scenario) }}">@csrf<button class="btn btn-sm btn-outline-light w-100">Branch this scenario ↗</button></form>
    @php($children = $allScenarios->where('parent_id', $scenario->id))
    @if ($children->isNotEmpty())
        <div class="scenario-children">@foreach ($children as $child)@include('workspace.partials.scenario', ['scenario' => $child, 'allScenarios' => $allScenarios])@endforeach</div>
    @endif
</article>
