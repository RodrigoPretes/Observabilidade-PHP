
# 📊 Observability com Laravel + OpenTelemetry + Grafana Tempo

Este projeto demonstra uma arquitetura de **observabilidade distribuída** para uma aplicação Laravel, instrumentada com **OpenTelemetry**, enviando traces para o **OpenTelemetry Collector**, que os exporta para o **Grafana Tempo** e os exibe no **Grafana**.
Além disso, **Prometheus** é utilizado para métricas do Collector.

---

## 🏗️ Arquitetura

```mermaid
flowchart LR
    subgraph App
        L[Laravel App] -->|HTTP OTLP Export| C[OpenTelemetry Collector]
    end

    subgraph Observability Stack
        C -->|gRPC/HTTP OTLP| T[Grafana Tempo]
        C -->|Prometheus metrics| P[Prometheus]
        P --> G[Grafana]
        T --> G
    end
```

* **Laravel App** → gera spans a cada request, via Middleware OpenTelemetry.
* **Collector** → recebe os spans no endpoint OTLP (`4317/4318`), exporta para o Tempo.
* **Tempo** → armazena traces distribuídos.
* **Prometheus** → coleta métricas do Collector.
* **Grafana** → visualiza traces, métricas e dashboards.

---

## 📂 Estrutura do Projeto

```
.
├── docker-compose.yml
├── otel-collector-config.yaml
├── tempo.yaml
├── prometheus.yml
├── src/ (código Laravel, com Middleware OpenTelemetry)
└── README.md
```

---

## ⚙️ Pré-requisitos

* Docker e Docker Compose instalados
* PHP 8.3+ com extensões necessárias (caso queira rodar o Laravel fora do container)
* Composer

---

## ▶️ Como subir o ambiente

```bash
docker compose up -d
```

Isso irá subir os serviços:

* **Laravel App** → [http://localhost:8000](http://localhost:8000)
* **MySQL** → localhost:3306 (user: `admin`, pass: `admin`)
* **Grafana** → [http://localhost:3000](http://localhost:3000) (user: `admin`, pass: `admin`)
* **Prometheus** → [http://localhost:9090](http://localhost:9090)
* **Tempo** → [http://localhost:3200](http://localhost:3200)
* **Collector** → portas `4317 (gRPC)` e `4318 (HTTP)` expostas

---

## ⚙️ Configuração do Laravel

No container Laravel, configuramos o `.env` para usar o MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=admin
DB_PASSWORD=admin
```

E criamos um **Middleware OpenTelemetry** (`app/Http/Middleware/OpenTelemetryMiddleware.php`) que:

* Cria spans para cada request
* Atribui metadados (rota, controller, método, IP, status code)
* Exporta para o Collector no endpoint `http://otel-collector:4318/v1/traces`

Exemplo de atributos capturados:

```php
$span->setAttribute('http.method', $request->getMethod());
$span->setAttribute('http.url', $request->fullUrl());
$span->setAttribute('http.route', $route->getName() ?: $route->uri());
$span->setAttribute('http.client_ip', $request->ip());
$span->setAttribute('app.controller', class_basename($route->getController()));
$span->setAttribute('app.action', $route->getActionMethod());
$span->setAttribute('http.status_code', $response->getStatusCode());
```

---

## 📡 OpenTelemetry Collector

Arquivo `otel-collector-config.yaml`:

```yaml
receivers:
  otlp:
    protocols:
      grpc:
        endpoint: 0.0.0.0:4317
      http:
        endpoint: 0.0.0.0:4318

exporters:
  debug: {}
  otlp:
    endpoint: tempo:4317
    tls:
      insecure: true

service:
  pipelines:
    traces:
      receivers: [otlp]
      exporters: [debug, otlp]
```

---

## 📦 Tempo

Arquivo `tempo.yaml` define o backend local para armazenar traces:

```yaml
server:
  http_listen_port: 3200
  grpc_listen_port: 4317

distributor:
  receivers:
    otlp:
      protocols:
        grpc:
        http:
...
```

---

## 📈 Prometheus

Arquivo `prometheus.yml` coleta métricas do Collector:

```yaml
global:
  scrape_interval: 5s

scrape_configs:
  - job_name: "otel-collector"
    static_configs:
      - targets: ["otel-collector:8888"]
```

---

## 📊 Visualizando no Grafana

1. Acesse [http://localhost:3000](http://localhost:3000)
   Login: `admin` / `admin`

2. Adicione **Tempo como Data Source**:

   * Type: Tempo
   * URL: `http://tempo:3200`

3. Adicione **Prometheus como Data Source**:

   * Type: Prometheus
   * URL: `http://prometheus:9090`

4. Crie um dashboard → escolha **Tempo** → visualize traces enviados pelo Laravel.

---

## 📸 Exemplo de Trace no Grafana

Aqui está um exemplo de como os traces do Laravel aparecem no Grafana após a integração:

![Exemplo de Trace no Grafana](docs/grafana-trace.png)



