# Agriculture model v0.1

## 1. Purpose and scope

Agriculture is the first domain demonstration for Counterfactual, not the platform's permanent identity. Version 0.1 is a transparent exploratory crop-season model. It must not present uncalibrated outputs as reliable local yield predictions or agronomic recommendations.

The first implementation should favour a small, explainable daily soil-water model over a false-precision crop simulator.

## 2. Proposed inputs

### Crop and season
- crop identifier and crop parameter-set version;
- planting date and season length or maturity definition;
- area in hectares;
- crop coefficient curve or stage-based coefficients.

### Soil
- soil texture/class;
- root-zone depth in metres;
- field capacity and wilting point as volumetric fractions, or directly declared available water capacity;
- initial root-zone water storage;
- runoff/drainage assumptions.

### Weather
- daily rainfall (mm);
- daily reference evapotranspiration (mm/day);
- daily minimum/maximum temperature where required by the selected crop response.

### Management
- irrigation dates and applied depth (mm);
- irrigation efficiency;
- optional water restriction or allocation.

### Economics
- expected farm-gate price per kg or tonne;
- seed, fertiliser, land preparation, irrigation, labour, harvest, and transport costs;
- currency and price reference date.

Each value must be tagged as observed, externally sourced, estimated, or user-assumed.

## 3. Daily water balance

A simplified root-zone water balance:

`S_t = S_(t-1) + P_eff,t + I_eff,t - ET_a,t - D_t - R_t`

Where:
- `S` is root-zone water storage (mm);
- `P_eff` is effective rainfall (mm);
- `I_eff` is effective irrigation (mm);
- `ET_a` is actual crop evapotranspiration (mm);
- `D` is deep drainage (mm);
- `R` is runoff (mm).

Storage is bounded by the available root-zone capacity. The implementation must document how effective rainfall, runoff, drainage, and irrigation efficiency are calculated. A simple bucket model is an approximation and does not resolve all soil hydraulic processes.

## 4. Crop water demand and stress

Potential crop evapotranspiration may be estimated as:

`ET_c = K_c × ET_0`

where `K_c` is the crop coefficient and `ET_0` is reference evapotranspiration.

Actual evapotranspiration is reduced under water stress according to a documented depletion/stress function. The first version should expose the stress function and parameters rather than hiding them inside code.

## 5. Simplified yield response

A first-order seasonal relationship may be used for an explicitly labelled approximation:

`1 - Ya/Ym = Ky × (1 - ETa/ETm)`

Where:
- `Ya`: actual yield;
- `Ym`: potential/reference yield under stated conditions;
- `Ky`: crop-specific yield-response factor;
- `ETa`: actual seasonal crop evapotranspiration;
- `ETm`: potential seasonal crop evapotranspiration.

This is not a complete crop-growth model. A single seasonal coefficient can conceal critical growth-stage effects. Before using it for decision support, investigate stage-specific stress response, locally appropriate parameters, and calibration against observed yields.

## 6. Economic outputs

- estimated production (kg and tonnes);
- gross revenue = production × farm-gate price;
- itemised production cost;
- gross margin = gross revenue − listed production costs.

Gross margin is not net profit unless all relevant costs, losses, financing, land rent, and overheads are included. Label omitted cost categories.

## 7. Outputs and diagnostics

Required outputs:
- daily soil-water storage;
- daily crop water demand and actual evapotranspiration;
- stress indicator;
- seasonal water applied and consumed;
- estimated yield with model qualification;
- revenue, listed costs, and gross margin.

Diagnostics:
- missing or interpolated weather days;
- parameter source/version;
- out-of-range inputs;
- water balance residual;
- model assumptions and limitations;
- whether values are observed, sourced, estimated, or assumed.

## 8. Validation and calibration

Physical and software tests:
- storage never exceeds declared capacity;
- storage does not become negative;
- water balance residual remains within numerical tolerance;
- with all else equal, reduced available water must not reduce water stress;
- units and date alignment are correct;
- economics reconcile exactly from reported production, price, and costs.

Scientific validation:
- compare with trusted reference calculations;
- test representative soil and weather cases;
- seek local field observations before calibration claims;
- document calibration dataset, period, geography, and error metrics.

## 9. Data sources to investigate

Potential sources, subject to coverage, access terms, and suitability:
- NASA POWER: https://power.larc.nasa.gov/
- FAO CROPWAT: https://www.fao.org/land-water/databases-and-software/cropwat/en/
- APSIM: https://www.apsim.info/
- DSSAT: https://dssat.net/
- FAO AQUASTAT: https://www.fao.org/aquastat/

These are research leads, not an assertion that a specific dataset is automatically suitable for a given field.

## 10. Explicit exclusions from v0.1

- guaranteed yield predictions;
- pest and disease dynamics;
- nutrient dynamics and fertiliser response;
- detailed phenology/genetics;
- groundwater and salinity transport;
- machinery scheduling;
- automated crop recommendations.

These may be considered only after the core model is tested and the data requirements are understood.