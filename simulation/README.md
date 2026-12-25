# Simulation service

## Local setup

```bash
cd simulation
python -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
uvicorn app.main:app --reload --port 8001
```

Health: `GET http://127.0.0.1:8001/internal/v1/health`

Interactive API docs: `http://127.0.0.1:8001/docs`

Run tests:

```bash
pytest
```

## API flow

1. Call `GET /internal/v1/models` to discover registered models.
2. Call `GET /internal/v1/models/{model_key}/{model_version}` to retrieve a model description and its input schema.
3. Call `POST /internal/v1/models/{model_key}/validate` to validate a proposed input snapshot.
4. Call `POST /internal/v1/simulate` to execute a version-pinned run.

Every successful run includes a `reproducibility.input_sha256` fingerprint. It is computed from canonical JSON containing the model key, exact model version, inputs, seed, and execution configuration. Object key ordering does not affect the fingerprint; changing any execution-defining value does. Persist the complete request alongside the response—this service does not provide durable run storage yet.

The current population-growth demo is deterministic and illustrative. A fingerprint proves which request was supplied; it does not prove that a model is scientifically valid or that two different model implementations are equivalent.

## Service authentication

For local development, the service token is optional. To require it:

```bash
export SIMULATION_SERVICE_TOKEN="replace-with-a-long-random-secret"
```

Send `Authorization: Bearer <token>` for all `/internal/v1` endpoints except health. In production, also restrict network access to the Laravel platform.
