# Counterfactual platform

Laravel 12 workspace for creating projects, branching immutable scenario snapshots, executing versioned simulations, and persisting run results.

## Local setup in Codespaces

From the repository root:

```bash
cd platform
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --host 0.0.0.0 --port 8000
```

The Codespaces compose environment starts MySQL and the Python simulation API together. Laravel reaches the API at `http://simulation:8001` inside the compose network. Open the forwarded port 8000.

## Current slice

- Create a project and its baseline snapshot.
- Create alternative snapshots from any existing scenario.
- Branch a scenario without modifying its parent.
- Persist project and scenario data in MySQL.

This is a local prototype workspace, not yet multi-user: authentication, authorization, simulation execution, run history, and scientific model validation are not implemented here. The population-growth inputs are only a demonstration.
