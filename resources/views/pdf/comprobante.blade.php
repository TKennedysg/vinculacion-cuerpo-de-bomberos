<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante {{ $numeroCompleto }}</title>
    <style>
        @page { margin: 26px 34px; }
        * { box-sizing: border-box; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.45; }
        .masthead { border-bottom: 3px solid #b7791f; padding-bottom: 13px; width: 100%; }
        .brand { display: inline-block; vertical-align: middle; width: 64px; }
        .brand img { height: 54px; max-width: 54px; }
        .brand-mark { background: #7c2d12; border: 2px solid #d6a84f; border-radius: 50%; color: #fff; font-size: 13px; font-weight: bold; height: 52px; line-height: 48px; text-align: center; width: 52px; }
        .institution { display: inline-block; vertical-align: middle; width: 70%; }
        .institution h1 { color: #7c2d12; font-size: 15px; margin: 0 0 3px; text-transform: uppercase; }
        .institution p { color: #526071; font-size: 9px; margin: 0; }
        .title { margin: 19px 0 12px; text-align: center; }
        .title h2 { font-size: 15px; letter-spacing: 1px; margin: 0 0 4px; text-transform: uppercase; }
        .receipt-number { color: #7c2d12; font-size: 13px; font-weight: bold; }
        .metadata { border-collapse: collapse; margin-bottom: 16px; width: 100%; }
        .metadata td { border: 1px solid #d8dee8; padding: 7px 8px; width: 50%; }
        .label { color: #64748b; display: block; font-size: 8px; font-weight: bold; margin-bottom: 2px; text-transform: uppercase; }
        .section-title { border-bottom: 1px solid #d8dee8; color: #7c2d12; font-size: 10px; margin: 14px 0 6px; padding-bottom: 4px; text-transform: uppercase; }
        table.items { border-collapse: collapse; width: 100%; }
        table.items th { background: #f1f5f9; color: #334155; font-size: 8px; padding: 7px 8px; text-align: left; text-transform: uppercase; }
        table.items td { border-bottom: 1px solid #e2e8f0; padding: 7px 8px; vertical-align: top; }
        .amount { text-align: right !important; white-space: nowrap; }
        .total { background: #fff7ed; border-top: 2px solid #d6a84f; font-size: 13px; font-weight: bold; margin-top: 10px; padding: 10px; text-align: right; }
        .observation { color: #475569; margin-top: 12px; }
        .footer { border-top: 1px solid #d8dee8; color: #64748b; font-size: 8px; margin-top: 24px; padding-top: 9px; text-align: center; }
    </style>
</head>
<body>
    <table class="masthead">
        <tr>
            <td class="brand">
                @if ($logoDataUri)
                    <img alt="Logotipo institucional" src="{{ $logoDataUri }}">
                @else
                    <div class="brand-mark">BCBM</div>
                @endif
            </td>
            <td class="institution">
                <h1>Benemérito Cuerpo de Bomberos de Montecristi</h1>
                <p>Sistema de recaudación y tesorería · Comprobante de pago</p>
                <p>Establecimiento {{ $comprobante->puntoEmision->establecimiento_codigo }} · Punto de emisión {{ $comprobante->puntoEmision->punto_codigo }}</p>
            </td>
        </tr>
    </table>

    <div class="title">
        <h2>Comprobante de pago</h2>
        <div class="receipt-number">{{ $numeroCompleto }}</div>
    </div>

    <table class="metadata">
        <tr>
            <td><span class="label">Fecha de emisión</span>{{ $comprobante->fecha_emision->format('d/m/Y') }}</td>
            <td><span class="label">Tipo de recaudación</span>{{ ucfirst(strtolower($comprobante->tipo)) }}</td>
        </tr>
        <tr>
            <td><span class="label">Contribuyente</span>{{ $comprobante->contribuyente?->razon_social ?? 'Consumidor final' }}</td>
            <td><span class="label">Identificación</span>{{ $comprobante->contribuyente?->identificacion ?? '—' }}</td>
        </tr>
        <tr>
            <td><span class="label">Usuario recaudador</span>{{ $comprobante->usuario->nombres }}</td>
            <td><span class="label">Estado</span>{{ $comprobante->estado === 'A' ? 'Activo' : 'Anulado' }}</td>
        </tr>
    </table>

    <h3 class="section-title">Detalle del cobro</h3>
    <table class="items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="amount">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($detalle as $linea)
                <tr>
                    <td>{{ $linea['descripcion'] }}</td>
                    <td class="amount">$ {{ number_format((float) $linea['valor'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3 class="section-title">Formas de pago</h3>
    <table class="items">
        <thead>
            <tr>
                <th>Forma</th>
                <th>Documento</th>
                <th>Banco</th>
                <th class="amount">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($comprobante->formasPago as $formaPago)
                <tr>
                    <td>{{ \App\Services\RegistroCobroService::etiquetaFormaPago($formaPago->forma_pago) }}</td>
                    <td>{{ $formaPago->numero_documento ?: '—' }}</td>
                    <td>{{ $formaPago->banco ?: '—' }}</td>
                    <td class="amount">$ {{ number_format((float) $formaPago->valor, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total">TOTAL PAGADO: $ {{ number_format((float) $comprobante->valor_total, 2, ',', '.') }}</div>

    @if (filled($comprobante->observacion))
        <p class="observation"><strong>Observación:</strong> {{ $comprobante->observacion }}</p>
    @endif

    <div class="footer">
        Documento generado por GESADMEN · Conserve este comprobante para sus registros.
    </div>
</body>
</html>
