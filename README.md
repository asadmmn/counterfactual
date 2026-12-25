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

See [Architecture](docs/ARCHITECTURE.md), [Product specification](docs/PRODUCT_SPECIFICATION.md), [Simulation contract](docs/SIMULATION_CONTRACT.md), and [Agriculture model](docs/AGRICULTURE_MODEL.md).

## Roadmap

1. **Simulation kernel:** create projects/scenarios, branch immutable snapshots, run a tiny demo model, persist and compare results.
2. **Visual scenario explorer:** interactive tree, scenario studio, run explorer, comparison.
3. **Experiment engine:** seeded Monte Carlo and sensitivity analysis.
4. **Agriculture v0.1:** transparent daily water-balance and simplified yield/economics model.
5. **Data integration:** weather and soil sources, with provenance and quality indicators.
6. **Optional natural-language interface:** translate user intent into validated structured inputs.
7. **Portfolio release:** reproducible demo, documentation, tests, and deployment.

## Status

Early foundation. The first implementation milestone is the smallest end-to-end proof: baseline + two branches + reproducible Python runs + stored and compared results.

## Scientific integrity

Agricultural outputs are exploratory until calibrated against suitable local observations. Never interpret illustrative coefficients or example data as agronomic recommendations. Model limitations and data provenance must accompany results.

## License

To be selected before public release.