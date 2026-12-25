# Architecture

## 1. Architectural decision

Use a hybrid architecture:

- **Laravel** is the product/platform layer.
- **Python** is the simulation runtime.
- **MySQL** is the initial system of record.
- **Bootstrap 5 + JavaScript** provide the visual-first web client.

Keep the platform independent from domain models. The simulation service must not own users, billing, or browser sessions.

## 2. System context

```text
Browser
  |
  | HTTPS /api/v1
  v
Laravel platform
  |-- Authentication, authorization, projects, scenarios
  |-- MySQL persistence
  |-- Queue / job orchestration
  |
  | private authenticated service request
  v
Python simulation service (FastAPI)
  |-- Model registry
  |-- Input validation
  |-- Execution engine
  |-- Experiment runner
  v
Versioned model implementations
```

## 3. Responsibilities

### Laravel
- Authentication and authorization.
- Project and scenario lifecycle.
- Immutable branching and ownership rules.
- Public API and request validation.
- Queue dispatch, retries, status transitions.
- Persisting run metadata and results.
- Comparison endpoints and UI delivery.

### Python
- Model discovery and metadata.
- Domain input validation.
- Deterministic and stochastic execution.
- Experiment orchestration.
- Structured metrics, time series, diagnostics.
- Model-level tests and numerical constraints.

### Browser
- Scenario tree visualisation with Cytoscape.js.
- Input editing with explicit draft/save/branch actions.
- Charts with Plotly.js.
- No authoritative scientific calculations in browser code.

## 4. Execution lifecycle

1. Client asks Laravel to run a saved scenario.
2. Laravel verifies access and creates a queued run with pinned model version, seed, configuration, and input hash.
3. Laravel queue worker sends a private request to Python.
4. Python resolves the exact model version, validates inputs, executes, and returns a structured result.
5. Laravel validates the response shape and persists metrics, time series, diagnostics, and completion state.
6. Client polls or later receives an event for run status and renders the result.

The Python service must be private or protected by strong service authentication. Never expose internal execution endpoints publicly without authentication, rate limits, and resource limits.

## 5. Failure handling

- A run moves through queued, running, succeeded, or failed.
- A timeout or worker crash must not leave a run permanently marked running; use leases/heartbeat or stale-run recovery.
- Retry only where safe. Runs are identified idempotently so a duplicate queue delivery cannot create duplicate logical results.
- Preserve failure diagnostics without exposing secrets or stack traces to end users.
- A failed experiment sample must not invalidate unrelated successful samples.

## 6. Versioning and reproducibility

Every run records:
- model key and exact semantic version;
- canonical input snapshot and input hash;
- execution configuration;
- random seed (including explicit null for deterministic runs);
- engine/runtime version where relevant;
- creation and completion timestamps.

Never silently replace a model implementation under an existing version. A changed scientific method requires a new version and release notes. For stochastic work, random number generator and dependency changes may affect reproducibility; document the supported reproducibility boundary.

## 7. Data model

Initial relational entities:

- `users`
- `projects` — owner, name, description, domain.
- `models` — key, version, input/output schemas, status.
- `scenarios` — project, parent scenario, model version, name, immutable input JSON, canonical input hash.
- `scenario_edges` — parent, child, branch label (tree in v1; no merges).
- `simulation_runs` — scenario, status, seed, model version, config, timestamps, failure code.
- `simulation_results` — run, metrics JSON, time-series JSON or external reference, diagnostics JSON.
- `experiments` — project, method, configuration.
- `experiment_samples` — experiment, run, sampled input snapshot.
- `audit_events` — actor, event type, structured payload.

Use foreign keys and indexes for ownership, parent-child traversal, run status, and lookup by scenario. JSON is appropriate for model-specific input/output payloads; keep lifecycle and relational keys in typed columns.

## 8. Immutability rules

- A saved scenario's inputs and model version never change.
- A branch copies the parent's complete input snapshot, then applies validated changes.
- Parent and child are separate records.
- Renaming a scenario may be allowed as metadata, but must be audited.
- A new model version does not rewrite existing scenarios or results.
- A run always references one saved scenario snapshot.

## 9. API boundary

Public client requests go to Laravel under `/api/v1`. Python endpoints live under a private `/internal/v1` namespace and are called only by trusted platform services.

Public endpoint outline:
- `POST /projects`, `GET /projects/{id}`
- `GET /models`, `GET /models/{key}`
- `POST /projects/{id}/scenarios`, `GET /scenarios/{id}`
- `POST /scenarios/{id}/branches`
- `GET /projects/{id}/scenario-tree`
- `POST /scenarios/{id}/runs`, `GET /runs/{id}`
- `POST /scenarios/compare`
- `POST /experiments`, `GET /experiments/{id}`

Internal Python endpoints:
- `GET /internal/v1/models`
- `POST /internal/v1/models/{key}/validate`
- `POST /internal/v1/simulate`
- `POST /internal/v1/experiment`
- `GET /internal/v1/health`

## 10. Deployment

Do not assume shared PHP hosting can run a persistent Python service or queue worker reliably. Deploy Laravel and Python as independently managed services with private service-to-service connectivity. MySQL may initially remain managed separately. Use environment variables for URLs and credentials; provide health checks, request timeouts, and structured logs.

## 11. Repository structure

```text
counterfactual/
├── platform/                 # Laravel application
├── simulation/               # Python/FastAPI runtime
├── shared/schemas/           # Cross-service JSON schemas
├── shared/examples/          # Canonical example payloads
├── docs/
├── sample-data/
├── docker-compose.yml
└── README.md
```

## 12. Architecture evolution

Start with a modular monolith on the Laravel side and one Python service. Avoid premature microservices, distributed graph databases, or event streaming. Introduce object storage for large time series only when MySQL JSON becomes a measured constraint.