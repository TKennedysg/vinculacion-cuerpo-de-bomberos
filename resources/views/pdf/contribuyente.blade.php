<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha del contribuyente</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { color: #1f2937; font-size: 18px; margin-bottom: 4px; }
        h2 { background: #e5e7eb; font-size: 12px; padding: 6px; margin: 14px 0 6px; }
        .subtitulo { color: #6b7280; margin-bottom: 14px; }
        .datos { width: 100%; border-collapse: collapse; }
        .datos td { border: 1px solid #d1d5db; padding: 5px; }
        .datos td:nth-child(odd) { font-weight: bold; background: #f9fafb; width: 18%; }
        table.lista { width: 100%; border-collapse: collapse; }
        .lista th, .lista td { border: 1px solid #d1d5db; padding: 5px; text-align: left; }
        .lista th { background: #dbeafe; }
    </style>
</head>
<body>
    <h1>Ficha del contribuyente</h1>
    <div class="subtitulo">GESADMEN — Cuerpo de Bomberos de Montecristi</div>

    <table class="datos">
        <tr>
            <td>ID</td><td>{{ $contribuyente->id }}</td>
            <td>Estado</td><td>{{ $contribuyente->estado }}</td>
        </tr>
        <tr>
            <td>Identificación</td><td>{{ $contribuyente->tipo_identificacion }}: {{ $contribuyente->identificacion }}</td>
            <td>Tipo</td><td>{{ $contribuyente->tipo_contribuyente }}</td>
        </tr>
        <tr>
            <td>Razón social</td><td colspan="3">{{ $contribuyente->razon_social }}</td>
        </tr>
        <tr>
            <td>Representante legal</td><td colspan="3">{{ $contribuyente->representante_legal ?: '—' }}</td>
        </tr>
        <tr>
            <td>País de origen</td><td>{{ $contribuyente->pais_origen }}</td>
            <td>Zona</td><td>{{ $contribuyente->zona ?: '—' }}</td>
        </tr>
        <tr>
            <td>Dirección</td><td colspan="3">{{ $contribuyente->direccion ?: '—' }}</td>
        </tr>
        <tr>
            <td>Correo</td><td>{{ $contribuyente->correo ?: '—' }}</td>
            <td>Teléfono</td><td>{{ $contribuyente->telefono }}</td>
        </tr>
    </table>

    <h2>Resumen de predios</h2>
    <table class="datos">
        <tr>
            <td>Activos</td><td>{{ $contribuyente->predios->where('estado', 'ACTIVO')->count() }}</td>
            <td>Inactivos</td><td>{{ $contribuyente->predios->where('estado', 'INACTIVO')->count() }}</td>
        </tr>
        <tr>
            <td>Anulados</td><td>{{ $contribuyente->predios->where('estado', 'ANULADO')->count() }}</td>
            <td>Transferidos</td><td>{{ $contribuyente->predios->where('estado', 'TRANSFERIDO')->count() }}</td>
        </tr>
        <tr>
            <td>Total</td><td colspan="3">{{ $contribuyente->predios->count() }}</td>
        </tr>
    </table>

    <h2>Establecimientos</h2>
    <table class="lista">
        <thead>
            <tr><th>ID</th><th>Nombre</th><th>Tipo</th><th>Estado</th></tr>
        </thead>
        <tbody>
            @forelse ($contribuyente->establecimientos as $establecimiento)
                <tr>
                    <td>{{ $establecimiento->id }}</td>
                    <td>{{ $establecimiento->nombre }}</td>
                    <td>{{ $establecimiento->tipo }}</td>
                    <td>{{ $establecimiento->estado }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No existen establecimientos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Predios</h2>
    <table class="lista">
        <thead>
            <tr><th>ID</th><th>Código catastral</th><th>Matrícula</th><th>Zona</th><th>Estado</th></tr>
        </thead>
        <tbody>
            @forelse ($contribuyente->predios as $predio)
                <tr>
                    <td>{{ $predio->id }}</td>
                    <td>{{ $predio->codigo_catastral }}</td>
                    <td>{{ $predio->matricula ?: '—' }}</td>
                    <td>{{ $predio->zona }}</td>
                    <td>{{ $predio->estado }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No existen predios registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
