# Counterfactual

**Explore alternative futures. Understand what changes them.**

Counterfactual is an experimental, domain-independent simulation platform. It lets people define a starting situation, branch into alternative decisions, run transparent models, and compare possible outcomes under explicit assumptions and uncertainty.

It is not a prediction oracle. Results are conditional on the model, inputs, data quality, and assumptions recorded with each run.

## Product principles

- **Branch, don't overwrite.** A changed decision creates a new scenario linked to its parent.
- **Reproducibility by design.** Every run records its model version, exact inputs, configuration, and random seed.
- **Transparent uncertainty.** Simulations distinguish observed data, estimates, and user assumptions.
- **Models before AI.** Domain calculations are deterministic, testable code. AI may assist with input authoring and explanation later, but never substitutes for the simulation engine.
- **Domain-independent core.** Agriculture is the first model family, not the product's identity.

## Architecture

- Laravel: users, projects, scenarios, permissions, persistence, queues, and public API.
- Python + FastAPI: model registry, validation, simulation execution, experiments.
- MySQL: initial persistence.
- Bootstrap 5 + JavaScript: visual-first interface.
- Cytoscape.js: scenario tree.
- Plotly.js: results and distributions.

See [Architecture](docs/ARCHITECTURE.md), [Product specification](docs/PRODUCT_SPECIFICATION.md), [Simulation contract](docs/SIMULATION_CONTRACT.md), [Agriculture model](docs/AGRICULTURE_MODEL.md), and the [Cloud environment guide](docs/CLOUD_ENVIRONMENT.md).

## Development environment

- GitHub Codespaces configuration: `.devcontainer/` (PHP 8.3, Python 3.12, Node.js 22, MySQL 8.4).
- Laravel workspace: `platform/` (project creation, baseline snapshots, branching, Python simulation execution, and persisted run results). See [platform setup](platform/README.md).
- Automated simulation tests: `.github/workflows/ci.yml`.
- Optional free Render preview for the Python API: `render.yaml`.

The cloud setup is optional and must stay within free quotas. See [Cloud environment guide](docs/CLOUD_ENVIRONMENT.md) for setup steps and limitations. No hosting provider has been connected or deployed yet.

## Roadmap

1. **Simulation kernel:** create projects/scenarios, branch immutable snapshots, run a tiny demo model, persist and compare results.
2. **Visual scenario explorer:** interactive tree, scenario studio, run explorer, comparison.
3. **Experiment engine:** seeded Monte Carlo and sensitivity analysis.
4. **Agriculture v0.1:** transparent daily water-balance and simplified yield/economics model.
5. **Data integration:** weather and soil sources, with provenance and quality indicators.
6. **Optional natural-language interface:** translate user intent into validated structured inputs.
7. **Portfolio release:** reproducible demo, documentation, tests, and deployment.

## Status

Early prototype. The Python simulation API supports versioned model discovery, validation, execution, and request fingerprints. The Laravel workspace now creates and branches scenarios, calls the Python simulation API, persists each run's inputs, outputs, diagnostics, and reproducibility fingerprint, and compares the latest successful result from each scenario against the baseline. Authentication, multi-user permissions, and calibrated scientific models remain pending.

## Scientific integrity

Agricultural outputs are exploratory until calibrated against suitable local observations. Never interpret illustrative coefficients or example data as agronomic recommendations. Model limitations and data provenance must accompany results.

## License

To be selected before public release.