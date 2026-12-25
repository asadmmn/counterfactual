import hashlib
import json
from typing import Any
from uuid import uuid4

from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from app.core.registry import registry

app = FastAPI(
    title="Counterfactual Simulation Service",
    version="0.1.0",
    description="Private execution API for versioned Counterfactual models.",
)


class SimulationRequest(BaseModel):
    run_id: str = Field(default_factory=lambda: str(uuid4()))
    model_key: str
    model_version: str
    inputs: dict[str, Any]
    seed: int | None = None
    execution_config: dict[str, Any] = Field(default_factory=dict)


class ValidationRequest(BaseModel):
    model_version: str
    inputs: dict[str, Any]


def require_service_token(authorization: str | None) -> None:
    # Local development may omit the token. Production must set this secret
    # and place the service behind private networking as well.
    import os

    expected = os.getenv("SIMULATION_SERVICE_TOKEN")
    if expected and authorization != f"Bearer {expected}":
        raise HTTPException(status_code=401, detail="Unauthorized service request.")


def fingerprint_request(request: SimulationRequest) -> str:
    """Return a stable SHA-256 fingerprint for the exact model execution inputs."""
    canonical = {
        "model_key": request.model_key,
        "model_version": request.model_version,
        "inputs": request.inputs,
        "seed": request.seed,
        "execution_config": request.execution_config,
    }
    try:
        encoded = json.dumps(
            canonical,
            sort_keys=True,
            separators=(",", ":"),
            ensure_ascii=False,
            allow_nan=False,
        ).encode("utf-8")
    except (TypeError, ValueError) as exc:
        raise HTTPException(
            status_code=422,
            detail={
                "code": "NON_CANONICAL_INPUT",
                "message": "Simulation inputs must contain finite JSON values.",
            },
        ) from exc
    return hashlib.sha256(encoded).hexdigest()


@app.get("/internal/v1/health")
def health() -> dict[str, str]:
    return {"status": "ok", "service": "counterfactual-simulation"}


@app.get("/internal/v1/models")
def list_models(authorization: str | None = Header(default=None)) -> dict:
    require_service_token(authorization)
    return {"models": registry.list_models()}


@app.get("/internal/v1/models/{model_key}/{model_version}")
def describe_model(
    model_key: str,
    model_version: str,
    authorization: str | None = Header(default=None),
) -> dict:
    require_service_token(authorization)
    try:
        model = registry.get(model_key, model_version)
    except KeyError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc
    return {**model.describe(), "input_schema": model.get_schema()}


@app.post("/internal/v1/models/{model_key}/validate")
def validate_model(
    model_key: str,
    request: ValidationRequest,
    authorization: str | None = Header(default=None),
) -> dict:
    require_service_token(authorization)
    try:
        model = registry.get(model_key, request.model_version)
    except KeyError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc

    errors = model.validate(request.inputs)
    return {"valid": not errors, "errors": errors}


@app.post("/internal/v1/simulate")
def simulate(
    request: SimulationRequest,
    authorization: str | None = Header(default=None),
) -> dict:
    require_service_token(authorization)
    try:
        model = registry.get(request.model_key, request.model_version)
    except KeyError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc

    errors = model.validate(request.inputs)
    if errors:
        raise HTTPException(
            status_code=422,
            detail={"code": "INVALID_MODEL_INPUT", "errors": errors},
        )

    input_fingerprint = fingerprint_request(request)
    try:
        result = model.simulate(request.inputs, seed=request.seed)
    except Exception as exc:
        # Keep implementation details and tracebacks out of the service response.
        raise HTTPException(
            status_code=500,
            detail={
                "code": "SIMULATION_FAILED",
                "message": "The model execution failed.",
            },
        ) from exc

    return {
        "run_id": request.run_id,
        "model_key": model.key,
        "model_version": model.version,
        "status": "succeeded",
        "reproducibility": {
            "input_sha256": input_fingerprint,
            "seed": request.seed,
            "execution_config": request.execution_config,
        },
        **result,
    }
