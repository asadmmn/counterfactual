<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Scenario;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->with([
                'scenarios' => fn ($query) => $query->with(['simulationRuns' => fn ($runs) => $runs->latest()->limit(1)])->orderBy('created_at'),
            ])
            ->latest()
            ->get();

        return view('workspace.index', compact('projects'));
    }

    public function compare(Project $project): View
    {
        $scenarios = $project->scenarios()
            ->with(['simulationRuns' => fn ($runs) => $runs->where('status', 'succeeded')->latest()->limit(1)])
            ->orderBy('created_at')
            ->get();

        $baselineRun = $scenarios
            ->firstWhere('is_baseline', true)
            ?->simulationRuns
            ?->first();

        $baselineValue = data_get($baselineRun?->results, 'metrics.final_population.value');

        $comparisonRows = $scenarios->map(function (Scenario $scenario) use ($baselineValue): array {
            $run = $scenario->simulationRuns->first();
            $value = data_get($run?->results, 'metrics.final_population.value');
            $delta = is_numeric($value) && is_numeric($baselineValue)
                ? (float) $value - (float) $baselineValue
                : null;
            $percentage = is_numeric($delta) && (float) $baselineValue != 0.0
                ? ($delta / (float) $baselineValue) * 100
                : null;

            return [
                'id' => $scenario->id,
                'name' => $scenario->name,
                'is_baseline' => $scenario->is_baseline,
                'run_id' => $run?->id,
                'value' => is_numeric($value) ? (float) $value : null,
                'delta' => $delta,
                'percentage' => $percentage,
                'inputs' => $scenario->inputs,
            ];
        });

        $chartRows = $comparisonRows->filter(fn ($row) => $row['value'] !== null);

        return view('workspace.compare', [
            'project' => $project,
            'comparisonRows' => $comparisonRows,
            'chartLabels' => $chartRows->pluck('name')->values(),
            'chartValues' => $chartRows->pluck('value')->values(),
            'hasBaselineResult' => is_numeric($baselineValue),
        ]);
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $project = Project::create($validated);
            $project->scenarios()->create([
                'name' => 'Baseline',
                'hypothesis' => 'Reference scenario. Keep this snapshot unchanged when exploring alternatives.',
                'inputs' => [
                    'initial_population' => 100000,
                    'annual_growth_rate' => 0.02,
                    'years' => 10,
                ],
                'is_baseline' => true,
            ]);
        });

        return redirect()->route('workspace')->with('status', 'Project and baseline created.');
    }

    public function storeScenario(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['required', 'integer', 'exists:scenarios,id'],
            'name' => ['required', 'string', 'max:120'],
            'hypothesis' => ['nullable', 'string', 'max:1000'],
            'initial_population' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'annual_growth_rate' => ['required', 'numeric', 'between:-0.5,0.5'],
            'years' => ['required', 'integer', 'between:1,200'],
        ]);

        $parent = $project->scenarios()->findOrFail($validated['parent_id']);

        $project->scenarios()->create([
            'parent_id' => $parent->id,
            'name' => $validated['name'],
            'hypothesis' => $validated['hypothesis'] ?? null,
            'inputs' => [
                'initial_population' => (int) $validated['initial_population'],
                'annual_growth_rate' => (float) $validated['annual_growth_rate'],
                'years' => (int) $validated['years'],
            ],
            'is_baseline' => false,
        ]);

        return redirect()->route('workspace')->with('status', 'Alternative scenario created from '.$parent->name.'.');
    }

    public function branch(Scenario $scenario): RedirectResponse
    {
        $branch = $scenario->project->scenarios()->create([
            'parent_id' => $scenario->id,
            'name' => 'Branch of '.$scenario->name,
            'hypothesis' => 'A new branch copied from the selected scenario. Change its assumptions when defining the experiment.',
            'inputs' => $scenario->inputs,
            'is_baseline' => false,
        ]);

        return redirect()->route('workspace')->with('status', 'Created branch #'.$branch->id.'.');
    }

    public function run(Scenario $scenario): RedirectResponse
    {
        $inputs = $scenario->inputs ?? [];
        $run = $scenario->simulationRuns()->create([
            'model_key' => 'demo.population-growth',
            'model_version' => '0.1.0',
            'status' => 'running',
            'inputs' => $inputs,
            'started_at' => now(),
        ]);

        try {
            $client = Http::acceptJson()
                ->timeout((int) config('services.simulation.timeout', 20));

            $token = config('services.simulation.token');
            if (is_string($token) && $token !== '') {
                $client = $client->withToken($token);
            }

            $response = $client->post(
                rtrim((string) config('services.simulation.url'), '/').'/internal/v1/simulate',
                [
                    'run_id' => (string) $run->id,
                    'model_key' => $run->model_key,
                    'model_version' => $run->model_version,
                    'inputs' => $inputs,
                ],
            );

            if (!$response->successful()) {
                $detail = $response->json('detail');
                $message = is_array($detail)
                    ? (string) ($detail['message'] ?? $detail['code'] ?? 'The simulation service rejected this run.')
                    : 'The simulation service returned HTTP '.$response->status().'.';

                $run->update([
                    'status' => 'failed',
                    'error_message' => $message,
                    'completed_at' => now(),
                ]);

                return redirect()->route('workspace')->with('error', 'Simulation failed: '.$message);
            }

            $payload = $response->json();
            $run->update([
                'status' => 'succeeded',
                'results' => [
                    'metrics' => $payload['metrics'] ?? [],
                    'time_series' => $payload['time_series'] ?? [],
                    'diagnostics' => $payload['diagnostics'] ?? [],
                ],
                'reproducibility' => $payload['reproducibility'] ?? [],
                'completed_at' => now(),
            ]);

            return redirect()->route('workspace')->with('status', 'Simulation completed for '.$scenario->name.'.');
        } catch (ConnectionException $exception) {
            $run->update([
                'status' => 'failed',
                'error_message' => 'Simulation service is unreachable. Start the simulation service and try again.',
                'completed_at' => now(),
            ]);

            return redirect()->route('workspace')->with('error', 'Simulation service is unavailable. The failed attempt has been saved.');
        }
    }
}
