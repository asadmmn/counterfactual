# Simulation contract

## 1. Purpose

Define a stable boundary between the platform and executable models. Models are plugins to the simulation engine, not Laravel controllers or UI-specific code.

## 2. Model identity

Each model publishes:
- `key`: stable identifier, e.g. `demo.population-growth`.
- `version`: semantic version, e.g. `0.1.0`.
- `name` and `description`.
- `input_schema` and `output_schema`.
- supported capabilities and time resolution.
- known assumptions and limitations.

A breaking input/output or scientific-method change requires a new major version. Compatible optional additions may use a minor version. Bug fixes that do not change intended semantics may use a patch version; scientific behaviour changes must be clearly disclosed.

## 3. Required model operations

Conceptual Python interface:

```python
class SimulationModel:
    def describe(self) -> dict: ...
    def get_schema(self) -> dict: ...
    def validate(self, inputs: dict) -> list[str]: ...
    def simulate(self, inputs: dict, seed: int | None = None) -> dict: ...
    def experiment(self, inputs: dict, config: dict) -> dict: ...
    def get_metrics(self) -> list[dict]: ...
```

The first milestone may implement only metadata, validation, and `simulate`; experiment support is introduced in roadmap step 3.

## 4. Input and output rules

- Inputs are JSON-compatible values.
- Every numeric field declares units, bounds, and meaning.
- Dates use ISO 8601 date strings unless timestamps are explicitly required.
- Missing, null, and default values have distinct documented semantics.
- Validation returns actionable field-level errors.
- Outputs include named metrics with units and definitions.
- Diagnostics include warnings, assumptions, limitations, and data provenance.
- Never silently clamp invalid values unless the schema explicitly defines that behaviour.

## 5. Simulation request

```json
{
  "run_id": "run_123",
  "model_key": "demo.population-growth",
  "model_version": "0.1.0",
  "inputs": {
    "initial_population": 100000,
    "annual_growth_rate": 0.02,
    "years": 10
  },
  "seed": 42,
  "execution_config": {
    "mode": "deterministic"
  }
}
```

## 6. Result envelope

```json
{
  "run_id": "run_123",
  "model_key": "demo.population-growth",
  "model_version": "0.1.0",
  "status": "succeeded",
  "reproducibility": {
    "input_sha256": "<64-character SHA-256 fingerprint>",
    "seed": 42,
    "execution_config": {
      "mode": "deterministic"
    }
  },
  "metrics": {
    "final_population": {
      "value": 121899.44,
      "unit": "people"
    }
  },
  "time_series": [],
  "diagnostics": {
    "warnings": [],
    "assumptions": ["Constant annual growth rate."],
    "limitations": ["Illustrative mathematical model; not a demographic forecast."]
  }
}
```

This numerical example is illustrative; exact rounding depends on the implementation.

## 7. Reproducibility

The platform stores the canonical input snapshot, input hash, model version, seed, and execution configuration. The simulation service returns a SHA-256 fingerprint over canonical JSON containing the model key, model version, inputs, seed, and execution configuration. Object key ordering does not affect the fingerprint. Persist the original request as well as the fingerprint; a hash alone cannot reconstruct the inputs. Identical inputs and configuration with the same model version and seed should produce identical output for models that declare deterministic reproducibility.

A stochastic model must use an explicit seeded random generator. Do not rely on global random state. Record relevant runtime/dependency versions when exact cross-environment reproducibility matters.

## 8. Error contract

Use structured errors with:
- stable machine-readable `code`;
- human-readable `message`;
- optional field-level `details`;
- request/correlation ID.

Do not return stack traces, secrets, or environment details to the platform client.

## 9. Resource safety

Models must have execution timeouts, input-size limits, bounded sample counts, and memory limits. User-supplied code is out of scope; users provide data and parameters, never arbitrary executable code.

## 10. First reference model

`demo.population-growth@0.1.0` uses:

`P(t+1) = P(t) × (1 + r)`

Inputs:
- `initial_population`: non-negative number of people.
- `annual_growth_rate`: decimal rate, e.g. 0.02 means 2% per year.
- `years`: non-negative integer within a configured upper bound.

Outputs:
- annual population time series;
- final population.

This model exists to test branching, version pinning, persistence, and reproducibility. It is not intended as a real population forecast.