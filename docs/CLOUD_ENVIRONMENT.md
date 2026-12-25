# Cloud development and deployment

This repository is configured to support a zero-purchase development workflow.

## 1. Cloud development with GitHub Codespaces

The `.devcontainer/` directory defines a PHP 8.3 workspace, Python 3.12, Node.js 22, and a MySQL 8.4 service.

1. Open the repository on GitHub.
2. Select **Code → Codespaces → Create codespace on main**.
3. Wait for the development container to build.
4. The workspace includes the Python simulation dependencies and MySQL connection settings.
5. Run the simulation API:

   ```bash
   cd simulation
   uvicorn app.main:app --host 0.0.0.0 --port 8001 --reload
   ```

6. Run its tests:

   ```bash
   cd simulation
   python -m pytest -q
   ```

MySQL is available inside the Codespaces network at `mysql:3306`. The local development database credentials in Compose are disposable development credentials only. Never reuse them in production.

Codespaces is metered. GitHub Free personal accounts currently include 120 core-hours and 15 GB-month of storage. A 2-core machine uses two core-hours for each active hour. If a payment method is attached, check the Codespaces spending limit and keep it at $0; otherwise, leave billing details unset. GitHub blocks further usage after the free quota when no valid payment method is available. Stop the codespace when finished and delete unused codespaces. Do not upgrade or add paid spending.

## 2. Automated tests with GitHub Actions

The workflow at `.github/workflows/ci.yml` runs the Python simulation tests and validates the shared JSON files on pushes to `main`, pull requests, and manual dispatch.

Because this repository is public, standard GitHub-hosted Actions runners are free. GitHub Actions is not a persistent application server; it starts temporary runners to execute the workflow.

## 3. Optional public simulation preview on Render

The root `render.yaml` is a Blueprint for a single free Docker web service running the Python simulation API.

To deploy:
1. Create a Render account and connect GitHub.
2. Choose **New → Blueprint** and select this repository.
3. Review the Blueprint and confirm that the service plan is **Free** before applying it.
4. The Blueprint generates a random `SIMULATION_SERVICE_TOKEN` for the service. Keep it private; do not put it in source control or share it publicly.
5. Deploy and wait for the health check at `/internal/v1/health`.

The health endpoint is intentionally unauthenticated. Other simulation endpoints require the bearer token once the environment variable is configured.

Important free-tier limitations:
- A free web service may spin down after inactivity and take time to wake.
- Free services are not suitable for guaranteed uptime, sensitive workloads, or production data.
- Do not attach paid resources, enable paid instances, or enter payment details to proceed.
- The public preview is only the Python simulation service. The Laravel application, durable database, queue worker, and user-facing product have not yet been implemented.
- The service token must be kept private. Never commit it to this repository.

## 4. No-charge policy

- Do not create paid resources.
- Select only explicitly free plans.
- Do not add a payment method merely to complete setup.
- Review estimated cost before confirming any cloud resource.
- If a provider requires billing details or a paid upgrade, stop and use local/Codespaces development instead.

## 5. Current deployment scope

The first deployable component is the stateless Python simulation API. A complete Counterfactual deployment will require the Laravel platform, persistent database, background execution, and frontend. Those components will be added only after they exist and can be tested.
