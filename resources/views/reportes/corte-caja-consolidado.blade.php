{{-- RF-41 · Módulo 5 (Santiago). Se usa en la página y en el PDF; solo estilos en línea. --}}
@php
    $tabla = 'width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 16px;';
    $th = 'text-align: left; padding: 6px 8px; border-bottom: 2px solid rgba(128,128,128,.45); font-weight: 600;';
    $td = 'padding: 6px 8px; border-bottom: 1px solid rgba(128,128,128,.25);';
    $num = 'text-align: right; white-space: nowrap;';
    $h3 = 'font-size: 15px; font-weight: 600; margin: 0 0 6px;';
    $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);
@endphp

<div>
    <p style="margin: 0 0 12px;">
        <strong>Periodo:</strong> {{ $consolidado['desde'] }} al {{ $consolidado['hasta'] }} &nbsp;·&nbsp;
        <strong>Comprobantes:</strong> {{ $consolidado['emitidos'] }} emitidos, {{ $consolidado['anulados'] }} anulados
    </p>

    <table style="{{ $tabla }}">
        <tbody>
            <tr>
                <td style="{{ $td }}">Total de ingresos (todos los recaudadores)</td>
                <td style="{{ $td }} {{ $num }}">{{ $dinero($consolidado['total_bruto']) }}</td>
            </tr>
            <tr>
                <td style="{{ $td }}">(−) Ventas a crédito</td>
                <td style="{{ $td }} {{ $num }}">{{ $dinero($consolidado['ventas_credito']) }}</td>
            </tr>
            <tr>
                <td style="{{ $td }}"><strong>Total neto recaudado</strong></td>
                <td style="{{ $td }} {{ $num }}"><strong>{{ $dinero($consolidado['total_neto']) }}</strong></td>
            </tr>
            <tr>
                <td style="{{ $td }}">De ello, en efectivo</td>
                <td style="{{ $td }} {{ $num }}">{{ $dinero($consolidado['total_efectivo']) }}</td>
            </tr>
        </tbody>
    </table>

    @if (count($consolidado['recaudadores']) === 0)
        <p style="margin: 0 0 16px;">No hay cobros registrados en el periodo seleccionado.</p>
    @else
        <h3 style="{{ $h3 }}">Por recaudador</h3>
        <table style="{{ $tabla }}">
            <thead>
                <tr>
                    <th style="{{ $th }}">Recaudador</th>
                    <th style="{{ $th }} {{ $num }}">Comprobantes</th>
                    <th style="{{ $th }} {{ $num }}">Efectivo</th>
                    <th style="{{ $th }} {{ $num }}">Crédito</th>
                    <th style="{{ $th }} {{ $num }}">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($consolidado['recaudadores'] as $fila)
                    <tr>
                        <td style="{{ $td }}">{{ $fila['recaudador'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $fila['comprobantes'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($fila['efectivo']) }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($fila['credito']) }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($fila['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 style="{{ $h3 }}">Por rubro</h3>
        <table style="{{ $tabla }}">
            <tbody>
                @foreach ($consolidado['rubros'] as $fila)
                    <tr>
                        <td style="{{ $td }}">{{ $fila['rubro'] }} ({{ $fila['comprobantes'] }})</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($fila['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 style="{{ $h3 }}">Por forma de pago</h3>
        <table style="{{ $tabla }}">
            <tbody>
                @foreach ($consolidado['formas_pago'] as $fila)
                    <tr>
                        <td style="{{ $td }}">{{ $fila['forma_pago'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($fila['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 style="{{ $h3 }}">Depósitos, transferencias, cheques certificados y notas de crédito</h3>
        @if (count($consolidado['documentos']) === 0)
            <p style="margin: 0 0 16px;">No hay pagos con documento bancario en el periodo.</p>
        @else
            <table style="{{ $tabla }}">
                <thead>
                    <tr>
                        <th style="{{ $th }}">Forma</th>
                        <th style="{{ $th }}">N.º documento</th>
                        <th style="{{ $th }}">Entidad bancaria</th>
                        <th style="{{ $th }}">Comprobante</th>
                        <th style="{{ $th }}">Fecha</th>
                        <th style="{{ $th }}">Contribuyente</th>
                        <th style="{{ $th }} {{ $num }}">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($consolidado['documentos'] as $fila)
                        <tr>
                            <td style="{{ $td }}">{{ $fila['forma_pago'] }}</td>
                            <td style="{{ $td }}">{{ $fila['numero_documento'] }}</td>
                            <td style="{{ $td }}">{{ $fila['banco'] }}</td>
                            <td style="{{ $td }}">{{ $fila['comprobante'] }}</td>
                            <td style="{{ $td }}">{{ $fila['fecha'] }}</td>
                            <td style="{{ $td }}">{{ $fila['contribuyente'] }}</td>
                            <td style="{{ $td }} {{ $num }}">{{ $dinero($fila['valor']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</div>
