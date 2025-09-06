<?php

namespace App\Http\Middleware;

use Closure;
use OpenTelemetry\Contrib\Otlp\SpanExporter as OtlpSpanExporter;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SemConv\ResourceAttributes;

class OpenTelemetryMiddleware
{
    public function handle($request, Closure $next)
    {
        // Transport OTLP via HTTP
        $transport = (new OtlpHttpTransportFactory())->create(
            'http://otel-collector:4318/v1/traces',
            'application/x-protobuf'
        );

        // Exporter OTLP
        $exporter = new OtlpSpanExporter($transport);

        // SpanProcessor (simples para testes, pode trocar por BatchSpanProcessor em prod)
        $spanProcessor = new SimpleSpanProcessor($exporter);

        // Resource com informações do serviço
        $resource = ResourceInfo::create(
            Attributes::create([
                ResourceAttributes::SERVICE_NAME => 'laravel-app',
                ResourceAttributes::SERVICE_VERSION => '1.0.0'
            ])
        );

        // TracerProvider recebe um ou mais spanProcessors
        $tracerProvider = new TracerProvider(
            $spanProcessor,
            null,
            $resource
        );
        $tracer = $tracerProvider->getTracer('laravel-app');

        // Cria span por request
        $span = $tracer->spanBuilder($request->path())->startSpan();
        $span->setAttribute('http.method', $request->getMethod());
        $span->setAttribute('http.url', $request->fullUrl());
        $span->setAttribute('http.route', optional($request->route())->getName() ?? 'Rota Sem Nome');
        $span->setAttribute('http.client_ip', $request->ip());
        $span->setAttribute('app.controller', class_basename(optional($request->route())->getController()));
        $span->setAttribute('app.action', optional($request->route())->getActionMethod());
        $span->setAttribute('app.file', __FILE__);

        $response = $next($request);

        $span->setAttribute('http.status_code', $response->getStatusCode());
        $span->end();

        $tracerProvider->shutdown();

        return $response;
    }
}
