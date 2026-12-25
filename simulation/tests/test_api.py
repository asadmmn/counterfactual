from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)

BASE_INPUTS = {
    "initial_population": 100_000,
    "annual_growth_rate": 0.02,
    "years": 2,
}


def test_health_is_public():
    response = client.get("/internal/v1/health")

    assert response.status_code == 200
    assert response.json()["status"] == "ok"


def test_model_catalog_and_versioned_schema_are_available():
    catalog = client.get("/internal/v1/models")
    detail = client.get("/internal/v1/models/demo.population-growth/0.1.0")

    assert catalog.status_code == 200
    assert catalog.json()["models"][0]["key"] == "demo.population-growth"
    assert detail.status_code == 200
    assert detail.json()["input_schema"]["properties"]["years"]["maximum"] == 200


def test_simulation_returns_stable_input_fingerprint():
    payload = {
        "model_key": "demo.population-growth",
        "model_version": "0.1.0",
        "inputs": BASE_INPUTS,
        "seed": 17,
        "execution_config": {"mode": "deterministic"},
    }

    first = client.post("/internal/v1/simulate", json=payload)
    second = client.post("/internal/v1/simulate", json=payload)

    assert first.status_code == 200
    assert second.status_code == 200
    assert first.json()["reproducibility"]["input_sha256"] == (
        second.json()["reproducibility"]["input_sha256"]
    )
    assert len(first.json()["reproducibility"]["input_sha256"]) == 64
    assert first.json()["reproducibility"]["seed"] == 17


def test_fingerprint_changes_when_execution_configuration_changes():
    base = {
        "model_key": "demo.population-growth",
        "model_version": "0.1.0",
        "inputs": BASE_INPUTS,
    }
    deterministic = client.post(
        "/internal/v1/simulate",
        json={**base, "execution_config": {"mode": "deterministic"}},
    )
    alternate = client.post(
        "/internal/v1/simulate",
        json={**base, "execution_config": {"mode": "preview"}},
    )

    assert deterministic.status_code == 200
    assert alternate.status_code == 200
    assert (
        deterministic.json()["reproducibility"]["input_sha256"]
        != alternate.json()["reproducibility"]["input_sha256"]
    )


def test_invalid_inputs_return_field_level_errors():
    response = client.post(
        "/internal/v1/simulate",
        json={
            "model_key": "demo.population-growth",
            "model_version": "0.1.0",
            "inputs": {**BASE_INPUTS, "years": -1},
        },
    )

    assert response.status_code == 422
    detail = response.json()["detail"]
    assert detail["code"] == "INVALID_MODEL_INPUT"
    assert any(error["field"] == "years" for error in detail["errors"])


def test_unknown_model_version_returns_not_found():
    response = client.post(
        "/internal/v1/simulate",
        json={
            "model_key": "demo.population-growth",
            "model_version": "99.0.0",
            "inputs": BASE_INPUTS,
        },
    )

    assert response.status_code == 404


def test_internal_endpoints_require_token_when_configured(monkeypatch):
    monkeypatch.setenv("SIMULATION_SERVICE_TOKEN", "test-secret")

    denied = client.get("/internal/v1/models")
    allowed = client.get(
        "/internal/v1/models",
        headers={"Authorization": "Bearer test-secret"},
    )

    assert denied.status_code == 401
    assert allowed.status_code == 200
