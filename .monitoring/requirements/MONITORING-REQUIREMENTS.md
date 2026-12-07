# Monitoring requirements: 05-quick-poll

- Language(s): php, python  (primary: Python)
- Framework(s): unknown
- Database(s): mariadb, mysql
- Listen port hints: 80, 8000, 8080
- Scrape path: `/metrics`  ·  expected metric contract: `umb`

## 1. Platform (once per machine)

- [ ] **Docker Engine + Compose v2**: runs Prometheus, Grafana and database exporters (`docker compose version`)
- [ ] **Python 3.9+**: runs monitoring_cli.py (`python --version`)
- [ ] **PyYAML**: reads/writes compose + Prometheus YAML (`pip install -r requirements.txt`)
- [ ] **Free host ports 9090 (Prometheus) and 3000 (Grafana)**: the stack binds both to 127.0.0.1 (`docker compose ps`)
- [ ] **GRAFANA_ADMIN_PASSWORD in .env**: otherwise the default placeholder password is used (`copy .env.example to .env`)

## 2. Application instrumentation

Automatic injection: **MANUAL**: no automatic injector for this stack: copy the generated template from .monitoring/instrumentation/templates/ and expose /metrics.

> Several languages were detected. One project registers ONE scrape target: run `monitoring_cli.py project apply <subfolder> --auto --inject` for every service folder.

| Ecosystem | Package | Required | Install | Why |
|---|---|---|---|---|
| pip | `prometheus-client` | optional | `pip install prometheus-client` | official client; generated monitoring.py works without it (built-in fallback) |

After injection, **rebuild/restart the application** (`docker compose up -d --build` for containers).

## 3. Databases

| Engine | Exporter image | Target | Up metric |
|---|---|---|---|
| MySQL | `prom/mysqld-exporter:v0.15.1` | `umb-05-quick-poll-mysqld-exporter:9104` | `mysql_up` |

Fill in connection details: copy `prometheus/exporters/05-quick-poll.env.example` to `prometheus/exporters/05-quick-poll.env`, then run the `docker compose ... up -d` command printed at the top of the generated exporter compose file.

## 4. Prometheus and Grafana (generated automatically by `project apply`)

- File-SD target: `prometheus/targets/05-quick-poll.json` (job `file-sd-native`)
- Alert rules: `prometheus/projects/rules/05-quick-poll.yml`
- Grafana datasource: uid `prometheus` -> `http://prometheus:9090` (provisioned by `grafana/provisioning/datasources/datasource.yml`)
- Dashboard: uid `umb-05-quick-poll` (grafana/provisioning/dashboards/05-quick-poll-umb.dashboard.json)

## 5. Verify

`python monitoring_cli.py project check "<project path>" --traffic 20`
