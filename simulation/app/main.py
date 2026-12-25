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


@app.get("/internal/v1/health")
def health() -> dict[str, str]:
    return {"status": "ok", "service": "counterfactual-simulation"}


@app.get("/internal/v1/models")
def list_models(authorization: str | None = Header(default=None)) -> dict:
    require_service_token(authorization)
    return {"models": registry.list_models()}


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

    return {"valid": not model.validate(request.inputs), "errors": model.validate(request.inputs)}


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

    try:
        result = model.simulate(request.inputs, seed=request.seed)
    except Exception as exc:
        raise HTTPException(
            status_code=500,
            detail={"code": "SIMULATION_FAILED", "message": str(exc)},
        ) from exc

    return {
        "run_id": request.run_id,
        "model_key": model.key,
        "model_version": model.version,
        "status": "succeeded",
        **result,
    }
