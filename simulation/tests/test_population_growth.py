from app.models.demo.population_growth import PopulationGrowthModel


def test_population_growth_returns_expected_series():
    model = PopulationGrowthModel()
    result = model.simulate(
        {
            "initial_population": 100_000,
            "annual_growth_rate": 0.02,
            "years": 2,
        }
    )

    assert result["time_series"][0]["population"] == 100_000
    assert result["time_series"][1]["population"] == 102_000
    assert result["time_series"][2]["population"] == 104_040
    assert result["metrics"]["final_population"]["value"] == 104_040


def test_zero_years_returns_initial_population():
    model = PopulationGrowthModel()
    result = model.simulate(
        {
            "initial_population": 25,
            "annual_growth_rate": 0.1,
            "years": 0,
        }
    )
    assert result["metrics"]["final_population"]["value"] == 25
    assert len(result["time_series"]) == 1


def test_invalid_inputs_are_reported():
    model = PopulationGrowthModel()
    errors = model.validate(
        {
            "initial_population": -10,
            "annual_growth_rate": 0.02,
            "years": 5,
        }
    )
    assert any(error["field"] == "initial_population" for error in errors)
