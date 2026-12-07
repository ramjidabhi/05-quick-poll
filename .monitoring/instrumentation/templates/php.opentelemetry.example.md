# PHP instrumentation

For PHP, use OpenTelemetry PHP auto-instrumentation (zero-code) or PromPHP:
1. Recommended: OpenTelemetry PHP auto-instrumentation exporting OTLP/HTTP to Prometheus `http://host.docker.internal:9090/api/v1/otlp`.
2. Or PromPHP (`composer require promphp/prometheus_client_php`) exposing `/metrics`.
3. Map route templates, HTTP method and status code to bounded dimensions.
