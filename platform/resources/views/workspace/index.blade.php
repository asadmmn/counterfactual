<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Counterfactual — Scenario Workspace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { color-scheme: dark; --cf-bg:#0b1020; --cf-panel:#121a2d; --cf-line:#26334d; --cf-muted:#9aa9c2; --cf-text:#edf2ff; --cf-accent:#9bb7ff; }
        body { background:radial-gradient(ellipse at 15% 0%,#1a2b4c 0,transparent 42%),var(--cf-bg); color:var(--cf-text); min-height:100vh; }
        .navbar { border-bottom:1px solid var(--cf-line); background:#0b1020d9; }
        .brand-mark { width:30px;height:30px;border:1px solid #829fdc;border-radius:9px;display:grid;place-items:center;color:var(--cf-accent);font-weight:800; }
        .muted { color:var(--cf-muted); }
        .panel,.scenario { background:var(--cf-panel); border:1px solid var(--cf-line); border-radius:16px; }
        .scenario { padding:1rem; min-width:240px; max-width:340px; }
        .scenario.baseline { border-color:#7898d9; }
        .scenario-children { display:flex; flex-wrap:wrap; gap:1rem; padding:1rem 0 0 1.5rem; margin-left:1rem; border-left:1px solid #435473; }
        .form-control { background:#0c1425;border-color:#34425d;color:var(--cf-text); }
        .form-control:focus { background:#0c1425;color:white;border-color:#8daaf0;box-shadow:0 0 0 .2rem #8daaf022; }
        .form-control::placeholder { color:#73829d; }
        .btn-primary { background:#7595df;border-color:#7595df;color:#081225;font-weight:650; }
        .btn-outline-light { border-color:#40516e;color:#dce6fa; }
        .eyebrow { letter-spacing:.12em;text-transform:uppercase;font-size:.68rem;color:#91a6ce;font-weight:700; }
        .metric { font-variant-numeric:tabular-nums; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark">
    <div class="container py-2 d-flex align-items-center gap-2">
        <div class="brand-mark">C</div><span class="fw-semibold">counterfactual</span>
        <span class="muted small ms-2">scenario workspace</span>
        <span class="ms-auto badge text-bg-dark border border-secondary">Prototype · v0.1</span>
    </div>
</nav>
<main class="container py-5">
    <div class="row align-items-end g-3 mb-4">
        <div class="col-lg-8">
            <div class="eyebrow mb-2">Explore alternative futures</div>
            <h1 class="display-5 fw-semibold mb-2">What if things went differently?</h1>
            <p class="muted mb-0">Start with a baseline. Branch assumptions without changing the original. Keep every alternative visible.</p>
        </div>
        <div class="col-lg-4 text-lg-end"><span class="muted small">{{ $projects->count() }} projects · {{ $projects->sum(fn ($p) => $p->scenarios->count()) }} scenarios</span></div>
    </div>
    @if (session('status'))<div class="alert alert-success bg-success bg-opacity-10 border-success text-light">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger bg-danger bg-opacity-10 border-danger text-light"><strong>Please check these fields:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <section class="panel p-4 mb-4">
        <div class="eyebrow">New experiment</div><h2 class="h4 mt-1">Create a project</h2><p class="muted small mb-0">A baseline snapshot will be created automatically.</p>
        <form method="post" action="{{ route('projects.store') }}" class="row g-2 mt-2">
            @csrf
            <div class="col-md-4"><label class="form-label small muted">Project name</label><input class="form-control" name="name" maxlength="120" placeholder="e.g. Population outlook" required></div>
            <div class="col-md-6"><label class="form-label small muted">Question you want to explore</label><input class="form-control" name="description" maxlength="1000" placeholder="What could change the outcome?"></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Create project</button></div>
        </form>
    </section>
    @forelse ($projects as $project)
        <section class="mb-5">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div><div class="eyebrow">Project #{{ $project->id }}</div><h2 class="h4 mb-0">{{ $project->name }}</h2><div class="muted small">{{ $project->description ?: 'No project description yet.' }}</div></div>
                <div class="ms-auto d-flex align-items-center gap-2"><span class="badge text-bg-dark border border-secondary">{{ $project->scenarios->count() }} snapshots</span><a class="btn btn-sm btn-outline-light" href="{{ route('projects.compare', $project) }}">Compare outcomes</a></div>
            </div>
            <div class="d-flex flex-wrap gap-3">
                @foreach ($project->scenarios->whereNull('parent_id') as $root)
                    @include('workspace.partials.scenario', ['scenario' => $root, 'allScenarios' => $project->scenarios])
                @endforeach
            </div>
            <details class="panel p-3 mt-3">
                <summary class="text-light">Create an alternative from an existing scenario</summary>
                <form method="post" action="{{ route('scenarios.store', $project) }}" class="row g-2 mt-2">
                    @csrf
                    <div class="col-md-3"><label class="form-label small muted">Branch from</label><select class="form-select form-control" name="parent_id" required>@foreach ($project->scenarios as $scenario)<option value="{{ $scenario->id }}">{{ $scenario->name }} (#{{ $scenario->id }})</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label small muted">Alternative name</label><input class="form-control" name="name" placeholder="Higher growth" required></div>
                    <div class="col-md-6"><label class="form-label small muted">Hypothesis</label><input class="form-control" name="hypothesis" placeholder="What assumption changes?"></div>
                    <div class="col-md-4"><label class="form-label small muted">Initial population</label><input class="form-control" type="number" min="1" name="initial_population" value="100000" required></div>
                    <div class="col-md-4"><label class="form-label small muted">Annual growth rate (decimal)</label><input class="form-control" type="number" min="-0.5" max="0.5" step="0.001" name="annual_growth_rate" value="0.02" required></div>
                    <div class="col-md-4"><label class="form-label small muted">Years</label><input class="form-control" type="number" min="1" max="200" name="years" value="10" required></div>
                    <div class="col-12"><button class="btn btn-primary">Save alternative snapshot</button></div>
                </form>
            </details>
        </section>
    @empty
        <div class="text-center py-5 panel"><div class="display-6 mb-2">∿</div><h2 class="h4">Your first future starts here</h2><p class="muted mb-0">Create a project above. Counterfactual will preserve its baseline so you can explore alternatives safely.</p></div>
    @endforelse
    <p class="muted small border-top border-secondary pt-3">Model note: the included population-growth equation is an illustrative demo, not a calibrated forecast. Run each scenario to compare its latest result. Outcome differences are model outputs, not predictions.</p>
</main>
</body>
</html>
