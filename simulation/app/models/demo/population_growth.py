from typing import Any

from app.core.contracts import SimulationModel


class PopulationGrowthModel(SimulationModel):
    """A deliberately simple model used to prove the execution pipeline."""

    key = "demo.population-growth"
    version = "0.1.0"

    def describe(self) -> dict[str, Any]:
        return {
            "key": self.key,
            "version": self.version,
            "name": "Population growth (demo)",
            "description": (
                "Illustrative constant-rate growth model for testing the "
                "simulation pipeline. It is not a demographic forecast."
            ),
            "capabilities": ["deterministic"],
        }

    def get_schema(self) -> dict[str, Any]:
        return {
            "type": "object",
            "required": [
                "initial_population",
                "annual_growth_rate",
                "years",
            ],
            "properties": {
                "initial_population": {
                    "type": "number",
                    "minimum": 0,
                    "description": "Starting population, in people.",
                },
                "annual_growth_rate": {
                    "type": "number",
                    "minimum": -1,
                    "description": "Annual decimal rate; 0.02 means 2%.",
                },
                "years": {
                    "type": "integer",
                    "minimum": 0,
                    "maximum": 200,
                },
            },
            "additionalProperties": False,
        }

    def validate(self, inputs: dict[str, Any]) -> list[dict[str, str]]:
        errors: list[dict[str, str]] = []
        required = ("initial_population", "annual_growth_rate", "years")

        for field in required:
            if field not in inputs:
                errors.append({"field": field, "message": "This field is required."})

        if errors:
            return errors

        population = inputs["initial_population"]
        rate = inputs["annual_growth_rate"]
        years = inputs["years"]

        if isinstance(population, bool) or not isinstance(population, (int, float)):
            errors.append({
                "field": "initial_population",
                "message": "Must be a number.",
            })
        elif population < 0:
            errors.append({
                "field": "initial_population",
                "message": "Must be zero or greater.",
            })

        if isinstance(rate, bool) or not isinstance(rate, (int, float)):
            errors.append({
                "field": "annual_growth_rate",
                "message": "Must be a number.",
            })
        elif rate < -1:
            errors.append({
                "field": "annual_growth_rate",
                "message": "Must be greater than or equal to -1.",
            })

        if isinstance(years, bool) or not isinstance(years, int):
            errors.append({"field": "years", "message": "Must be an integer."})
        elif years < 0 or years > 200:
            errors.append({
                "field": "years",
                "message": "Must be between 0 and 200.",
            })

        unknown = set(inputs) - set(required)
        for field in sorted(unknown):
            errors.append({"field": field, "message": "Unknown input field."})

        return errors

    def simulate(
        self, inputs: dict[str, Any], seed: int | None = None
    ) -> dict[str, Any]:
        errors = self.validate(inputs)
        if errors:
            raise ValueError(errors)

        population = float(inputs["initial_population"])
        rate = float(inputs["annual_growth_rate"])
        years = inputs["years"]

        series = [{"year": 0, "population": population}]
        for year in range(1, years + 1):
            population *= 1 + rate
            series.append({"year": year, "population": population})

        return {
            "metrics": {
                "final_population": {
                    "value": population,
                    "unit": "people",
                }
            },
            "time_series": series,
            "diagnostics": {
                "warnings": [],
                "assumptions": ["Annual growth rate remains constant."],
                "limitations": [
                    "Illustrative mathematical model; not a demographic forecast."
                ],
            },
        }
