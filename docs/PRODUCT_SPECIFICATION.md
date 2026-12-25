# Product specification

## 1. Product statement

Counterfactual is a universal environment for exploring alternative futures. A user creates a representation of a situation, changes one or more decisions or conditions, branches into alternative scenarios, runs a model, and inspects how outcomes differ.

The core question is not "What will happen?" but **"Given these assumptions, how might outcomes change if we choose differently?"**

## 2. Target experience

A visual-first workspace centred on a branching reality tree. Selecting a node reveals its inputs, model version, run history, and outcomes. Users can branch from any scenario and compare multiple futures without losing the original.

Initial users: curious builders, analysts, researchers, planners, and domain practitioners. Initial public demonstration: agriculture scenarios.

## 3. Product boundaries

Counterfactual is:
- A scenario graph and simulation orchestration platform.
- A home for transparent, versioned domain models.
- An environment for deterministic runs, repeated experiments, and comparisons.
- A way to expose assumptions, sensitivity, and uncertainty.

Counterfactual is not:
- A guaranteed future-prediction service.
- A generic chatbot or AI wrapper.
- A dashboard whose charts are disconnected from model inputs.
- A substitute for professional agronomic, financial, medical, or safety advice.

## 4. Core concepts

- **Project:** a workspace for one investigation.
- **Model:** a versioned executable description of a system.
- **Scenario:** immutable inputs for a model, optionally derived from a parent scenario.
- **Branch:** a child scenario created by changing selected inputs.
- **Run:** one execution of a specific model version against one scenario.
- **Experiment:** a configured collection of runs used to explore uncertainty or sensitivity.
- **Result:** metrics, time series, diagnostics, and provenance produced by a run.

## 5. Core user journeys

### Journey A — establish a baseline
1. Create a project.
2. Select an available model and version.
3. Enter inputs and their sources.
4. Validate and save a baseline scenario.
5. Run the model and inspect outputs and diagnostics.

### Journey B — explore alternatives
1. Select an existing scenario.
2. Choose "Create branch".
3. Change one or more inputs; unchanged inputs are inherited.
4. Name the branch and save it as a new immutable scenario.
5. Run it and compare it with its parent or siblings.

### Journey C — investigate uncertainty
1. Select a scenario.
2. Define distributions and bounds for uncertain inputs.
3. Select a run count and seed.
4. Execute an experiment.
5. Inspect distributions, quantiles, and sensitivity with assumptions visible.

## 6. Functional requirements

### V1 simulation kernel
- Create and list projects.
- Discover model metadata and schema.
- Create immutable scenarios.
- Create branches by applying validated changes to a parent snapshot.
- Execute a version-pinned model asynchronously through Laravel orchestration.
- Persist run state, inputs hash, seed, model version, metrics, and diagnostics.
- Compare results for two or more scenarios.
- Reproduce a run with the same model version, inputs, configuration, and seed.

### V1 visual explorer
- Show the scenario tree and branch labels.
- Distinguish scenarios with no run, queued/running runs, successful runs, and failed runs.
- Selecting a node reveals inputs and latest result.
- Editing a draft never mutates a saved scenario.
- Results link back to exact scenario and model version.

### V1 experiments
- Seeded Monte Carlo runs.
- Explicit distributions, bounds, and optional correlations.
- Quantiles and distributions, not just a single average.
- Basic sensitivity measures with caveats.
- Partial failures are visible and do not corrupt successful samples.

### Agriculture v0.1
- Daily soil-water accounting.
- Crop-season demand and water stress.
- Simplified yield response, explicitly labelled as a first-order approximation.
- Basic production cost, revenue, and gross margin.
- Clear units, data provenance, assumptions, warnings, and limitations.

## 7. Non-functional requirements

- Tenant/user data isolation and project ownership checks.
- Model and schema versioning.
- Reproducible execution where the model claims deterministic reproducibility.
- Explicit units and validation at API boundaries.
- Idempotent job handling and safe retries.
- Timeouts and resource limits for model execution.
- Structured logs and correlation/request IDs.
- Accessible keyboard-operable interface.
- No secrets committed to source control.

## 8. Success criteria for the first milestone

A user can create one project, save a baseline, create two branches, execute all three using a Python demo model, persist all outputs, compare them, and reproduce a prior run with the same seed. The baseline remains unchanged throughout.

## 9. Product language

Use "scenario", "simulation", "assumption", "range", "sensitivity", and "conditional outcome". Avoid unqualified claims such as "the AI predicts the future" or "guaranteed result".