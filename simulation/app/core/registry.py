from app.core.contracts import SimulationModel
from app.models.demo.population_growth import PopulationGrowthModel


class ModelRegistry:
    def __init__(self) -> None:
        self._models: dict[tuple[str, str], SimulationModel] = {}

    def register(self, model: SimulationModel) -> None:
        identity = (model.key, model.version)
        if identity in self._models:
            raise ValueError(f"Model already registered: {model.key}@{model.version}")
        self._models[identity] = model

    def get(self, key: str, version: str) -> SimulationModel:
        try:
            return self._models[(key, version)]
        except KeyError as exc:
            raise KeyError(f"Unknown model version: {key}@{version}") from exc

    def list_models(self) -> list[dict]:
        return [
            model.describe()
            for _, model in sorted(self._models.items())
        ]


def build_registry() -> ModelRegistry:
    registry = ModelRegistry()
    registry.register(PopulationGrowthModel())
    return registry


registry = build_registry()
