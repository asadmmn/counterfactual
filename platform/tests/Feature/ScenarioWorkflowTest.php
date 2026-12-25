<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Scenario;
use App\Models\SimulationRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScenarioWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_creation_creates_an_immutable_baseline_snapshot(): void
    {
        $this->post(route('projects.store'), [
            'name' => 'Population outlook',
            'description' => 'Test project',
        ])->assertRedirect(route('workspace'));

        $this->assertDatabaseHas('projects', ['name' => 'Population outlook']);
        $this->assertDatabaseHas('scenarios', [
            'name' => 'Baseline',
            'is_baseline' => true,
        ]);
    }

    public function test_branching_copies_inputs_and_keeps_the_parent_unchanged(): void
    {
        $project = Project::create(['name' => 'Branch test']);
        $parent = $project->scenarios()->create([
            'name' => 'Baseline',
            'inputs' => [
                'initial_population' => 100000,
                'annual_growth_rate' => 0.02,
                'years' => 10,
            ],
            'is_baseline' => true,
        ]);

        $this->post(route('scenarios.branch', $parent))
            ->assertRedirect(route('workspace'));

        $this->assertDatabaseCount('scenarios', 2);
        $child = Scenario::query()->where('parent_id', $parent->id)->firstOrFail();
        $this->assertSame($parent->inputs, $child->inputs);
        $this->assertNull($parent->fresh()->parent_id);
    }

    public function test_run_action_calls_the_simulation_service_and_persists_its_result(): void
    {
        $project = Project::create(['name' => 'Run test']);
        $scenario = $project->scenarios()->create([
            'name' => 'Baseline',
            'inputs' => [
                'initial_population' => 100000,
                'annual_growth_rate' => 0.02,
                'years' => 10,
            ],
            'is_baseline' => true,
        ]);

        Http::fake([
            '*' => Http::response([
                'run_id' => '1',
                'model_key' => 'demo.population-growth',
                'model_version' => '0.1.0',
                'status' => 'succeeded',
                'metrics' => ['final_population' => ['value' => 121899.44, 'unit' => 'people']],
                'time_series' => [['year' => 0, 'population' => 100000]],
                'diagnostics' => ['warnings' => [], 'assumptions' => [], 'limitations' => []],
                'reproducibility' => ['input_sha256' => str_repeat('a', 64)],
            ], 200),
        ]);

        $this->post(route('scenarios.run', $scenario))
            ->assertRedirect(route('workspace'));

        $this->assertDatabaseHas('simulation_runs', [
            'scenario_id' => $scenario->id,
            'model_key' => 'demo.population-growth',
            'model_version' => '0.1.0',
            'status' => 'succeeded',
        ]);

        $run = SimulationRun::query()->firstOrFail();
        $this->assertSame(121899.44, data_get($run->results, 'metrics.final_population.value'));
        $this->assertSame(str_repeat('a', 64), data_get($run->reproducibility, 'input_sha256'));
    }

    public function test_comparison_page_calculates_differences_from_the_baseline(): void
    {
        $project = Project::create(['name' => 'Comparison test']);
        $baseline = $project->scenarios()->create([
            'name' => 'Baseline',
            'inputs' => ['initial_population' => 100000, 'annual_growth_rate' => 0.02, 'years' => 10],
            'is_baseline' => true,
        ]);
        $alternative = $project->scenarios()->create([
            'parent_id' => $baseline->id,
            'name' => 'Higher growth',
            'inputs' => ['initial_population' => 100000, 'annual_growth_rate' => 0.03, 'years' => 10],
            'is_baseline' => false,
        ]);

        foreach ([[$baseline, 121899.44], [$alternative, 134391.64]] as [$scenario, $value]) {
            $scenario->simulationRuns()->create([
                'model_key' => 'demo.population-growth',
                'model_version' => '0.1.0',
                'status' => 'succeeded',
                'inputs' => $scenario->inputs,
                'results' => ['metrics' => ['final_population' => ['value' => $value, 'unit' => 'people']]],
                'reproducibility' => ['input_sha256' => str_repeat('b', 64)],
                'started_at' => now(),
                'completed_at' => now(),
            ]);
        }

        $this->get(route('projects.compare', $project))
            ->assertOk()
            ->assertSee('Higher growth')
            ->assertSee('134,391.64')
            ->assertSee('+12,492.20')
            ->assertSee('10.25%');
    }
}
