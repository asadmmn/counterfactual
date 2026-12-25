FROM mcr.microsoft.com/devcontainers/php:1-8.3-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends default-mysql-client git unzip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /workspaces/counterfactual
