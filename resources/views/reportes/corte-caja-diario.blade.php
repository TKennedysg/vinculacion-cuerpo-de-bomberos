{{-- RF-40 · Módulo 5 (Santiago). Se usa en la página y en el PDF; solo estilos en línea. --}}
@php
    $tabla = 'width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 16px;';
    $th = 'text-align: left; padding: 6px 8px; border-bottom: 2px solid rgba(128,128,128,.45); font-weight: 600;';
    $td = 'padding: 6px 8px; border-bottom: 1px solid rgba(128,128,128,.25);';
    $num = 'text-align: right; white-space: nowrap;';
    $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);
@endphp

<div>
    <p style="margin: 0 0 12px;">
        <strong>Recaudador:</strong> {{ $corte['recaudador'] }} &nbsp;·&nbsp;
        <strong>Fecha:</strong> {{ $corte['fecha'] }} &nbsp;·&nbsp;
        <strong>Comprobantes:</strong> {{ $corte['emitidos'] }} emitidos, {{ $corte['anulados'] }} anulados
    </p>

    @if (count($corte['rubros']) === 0)
        <p style="margin: 0 0 16px;">No hay cobros registrados para este recaudador en la fecha seleccionada.</p>
    @else
        <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 6px;">Cobros por rubro</h3>
        <table style="{{ $tabla }}">
            <thead>
                <tr>
                    <th style="{{ $th }}">Rubro</th>
                    <th style="{{ $th }}">Serie</th>
                    <th style="{{ $th }}">Desde</th>
                    <th style="{{ $th }}">Hasta</th>
                    <th style="{{ $th }} {{ $num }}">Emitidos</th>
                    <th style="{{ $th }} {{ $num }}">Anulados</th>
                    <th style="{{ $th }} {{ $num }}">Efectivo</th>
                    <th style="{{ $th }} {{ $num }}">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($corte['rubros'] as $rubro)
                    <tr>
                        <td style="{{ $td }}">{{ $rubro['rubro'] }}</td>
                        <td style="{{ $td }}">{{ $rubro['serie'] }}</td>
                        <td style="{{ $td }}">{{ $rubro['desde'] }}</td>
                        <td style="{{ $td }}">{{ $rubro['hasta'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $rubro['emitidos'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $rubro['anulados'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($rubro['efectivo']) }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($rubro['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 6px;">Totales por forma de pago</h3>
        <table style="{{ $tabla }}">
            <tbody>
                @foreach ($corte['formas_pago'] as $forma)
                    <tr>
                        <td style="{{ $td }}">{{ $forma['forma_pago'] }}</td>
                        <td style="{{ $td }} {{ $num }}">{{ $dinero($forma['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table style="{{ $tabla }}">
        <tbody>
            <tr>
                <td style="{{ $td }}"><strong>Total recaudado</strong></td>
                <td style="{{ $td }} {{ $num }}"><strong>{{ $dinero($corte['total']) }}</strong></td>
            </tr>
            <tr>
                <td style="{{ $td }}"><strong>Total en efectivo</strong></td>
                <td style="{{ $td }} {{ $num }}"><strong>{{ $dinero($corte['total_efectivo']) }}</strong></td>
            </tr>
            @if ($corte['arqueo'] !== null)
                <tr>
                    <td style="{{ $td }}">Arqueo: efectivo contado</td>
                    <td style="{{ $td }} {{ $num }}">{{ $dinero($corte['arqueo']['total_contado']) }}</td>
                </tr>
                <tr>
                    <td style="{{ $td }}">
                        Arqueo: diferencia
                        ({{ (float) $corte['arqueo']['diferencia'] > 0 ? 'sobrante' : ((float) $corte['arqueo']['diferencia'] < 0 ? 'faltante' : 'cuadra') }})
                    </td>
                    <td style="{{ $td }} {{ $num }}">{{ $dinero($corte['arqueo']['diferencia']) }}</td>
                </tr>
            @else
                <tr>
                    <td style="{{ $td }}" colspan="2">Sin arqueo registrado para esta fecha.</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
