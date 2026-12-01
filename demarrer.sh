#!/usr/bin/env bash
cd ~/patrimoine
sudo docker compose -f compose.yaml -f compose.override.yaml -f compose.frontend.yaml -f compose.performance.yaml -f compose.workers.yaml up -d
sudo docker compose -f compose.yaml -f compose.override.yaml -f compose.frontend.yaml -f compose.performance.yaml -f compose.workers.yaml ps
