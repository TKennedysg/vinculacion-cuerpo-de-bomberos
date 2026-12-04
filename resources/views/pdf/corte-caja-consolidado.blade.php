<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Corte consolidado de tesorería</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111; }
        .encabezado { text-align: center; margin-bottom: 14px; }
        .encabezado h1 { font-size: 16px; margin: 0; }
        .encabezado h2 { font-size: 13px; margin: 4px 0 0; font-weight: normal; }
        .firmas { width: 100%; margin-top: 50px; }
        .firmas td { width: 50%; text-align: center; padding-top: 6px; }
        .linea { border-top: 1px solid #111; margin: 0 30px; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="encabezado">
        <h1>BENEMÉRITO CUERPO DE BOMBEROS DE MONTECRISTI</h1>
        <h2>GESADMEN · Corte de caja consolidado de tesorería</h2>
    </div>

    @include('reportes.corte-caja-consolidado', ['consolidado' => $consolidado])

    <table class="firmas">
        <tr>
            <td><div class="linea">Tesorero(a)</div></td>
            <td><div class="linea">Jefe(a) financiero(a)</div></td>
        </tr>
    </table>

    <p style="font-size: 10px; color: #555; margin-top: 20px;">Generado el {{ now()->format('d/m/Y H:i') }}</p>
</body>
</html>
