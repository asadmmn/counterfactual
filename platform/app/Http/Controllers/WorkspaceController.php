<?php

namespace App\\Http\\Controllers;

use App\\Models\\Project;
use App\\Models\\Scenario;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\View\\View;

class WorkspaceController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->with(['scenarios' => fn ($query) => $query->orderBy('created_at')])
            ->latest()
            ->get();

        return view('workspace.index', compact('projects'));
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
}
