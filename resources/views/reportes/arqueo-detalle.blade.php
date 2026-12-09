{{-- RF-39 · Módulo 5 (Santiago). Detalle del conteo por denominación. --}}
@php
    $td = 'padding: 4px 8px; border-bottom: 1px solid rgba(128,128,128,.25);';
    $num = 'text-align: right; white-space: nowrap;';
@endphp

<div>
    <p style="margin: 0 0 10px;">
        {{ $arqueo->usuario?->nombres }} · {{ $arqueo->fecha?->format('d/m/Y') }}
    </p>

    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <tbody>
            @foreach ($arqueo->detalles->sortBy([['tipo', 'asc'], ['denominacion', 'desc']]) as $detalle)
                <tr>
                    <td style="{{ $td }}">{{ $detalle->tipo === 'BILLETE' ? 'Billete' : 'Moneda' }} de ${{ number_format((float) $detalle->denominacion, 2) }}</td>
                    <td style="{{ $td }} {{ $num }}">{{ $detalle->cantidad }} unid.</td>
                    <td style="{{ $td }} {{ $num }}">${{ number_format((float) $detalle->subtotal, 2) }}</td>
                </tr>
            @endforeach
            <tr>
                <td style="{{ $td }}" colspan="2"><strong>Total contado</strong></td>
                <td style="{{ $td }} {{ $num }}"><strong>${{ number_format((float) $arqueo->total_contado, 2) }}</strong></td>
            </tr>
            <tr>
                <td style="{{ $td }}" colspan="2">Efectivo según el sistema</td>
                <td style="{{ $td }} {{ $num }}">${{ number_format((float) $arqueo->total_sistema, 2) }}</td>
            </tr>
            <tr>
                <td style="{{ $td }}" colspan="2">Diferencia</td>
                <td style="{{ $td }} {{ $num }}">${{ number_format((float) $arqueo->diferencia, 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>
