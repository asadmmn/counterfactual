from abc import ABC, abstractmethod
from typing import Any


class SimulationModel(ABC):
    """Base contract implemented by every versioned simulation model."""

    key: str
    version: str

    @abstractmethod
    def describe(self) -> dict[str, Any]:
        raise NotImplementedError

    @abstractmethod
    def get_schema(self) -> dict[str, Any]:
        raise NotImplementedError

    @abstractmethod
    def validate(self, inputs: dict[str, Any]) -> list[dict[str, str]]:
        raise NotImplementedError

    @abstractmethod
    def simulate(
        self, inputs: dict[str, Any], seed: int | None = None
    ) -> dict[str, Any]:
        raise NotImplementedError
