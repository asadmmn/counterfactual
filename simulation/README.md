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

## Service authentication

For local development, the service token is optional. To require it:

```bash
export SIMULATION_SERVICE_TOKEN="replace-with-a-long-random-secret"
```

Send `Authorization: Bearer <token>` for all `/internal/v1` endpoints except health. In production, also restrict network access to the Laravel platform.