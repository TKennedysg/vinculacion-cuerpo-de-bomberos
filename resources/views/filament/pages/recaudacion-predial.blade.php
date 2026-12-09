<x-filament-panels::page>
<div class="space-y-6">
    @if ($ultimoCobro)
        <x-filament::section>
            <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between;">
                <p>Último cobro registrado: <strong>{{ $ultimoCobro['numero'] }}</strong> por <strong>${{ $ultimoCobro['total'] }}</strong>.</p>
                <x-filament::button tag="a" :href="route('comprobantes.pdf', $ultimoCobro['id'])" target="_blank" icon="heroicon-o-arrow-down-tray" color="gray">
                    Descargar comprobante
                </x-filament::button>
            </div>
        </x-filament::section>
    @endif

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Contribución predial</p>
                <h2 class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">Buscar contribuyente</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Busque por número, identificación o nombre para iniciar la liquidación.</p>
            </div>
            <div class="w-full sm:max-w-md">
                <label for="busqueda-contribuyente" class="sr-only">Buscar contribuyente</label>
                <input
                    id="busqueda-contribuyente"
                    type="search"
                    wire:model.live.debounce.300ms="busqueda"
                    placeholder="ID, identificación o nombre"
                    class="w-full rounded-xl border-gray-300 bg-white text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-600 dark:bg-gray-950 dark:text-white"
                >
            </div>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th scope="col" class="px-4 py-3">ID</th>
                        <th scope="col" class="px-4 py-3">Identificación</th>
                        <th scope="col" class="px-4 py-3">Contribuyente</th>
                        <th scope="col" class="px-4 py-3">Teléfono</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acción</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($contribuyentes as $contribuyente)
                        <tr wire:key="contribuyente-{{ $contribuyente->id }}" class="text-gray-800 dark:text-gray-100">
                            <td class="whitespace-nowrap px-4 py-3">{{ $contribuyente->id }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $contribuyente->identificacion }}</td>
                            <td class="min-w-56 px-4 py-3 font-medium">{{ $contribuyente->razon_social }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $contribuyente->telefono ?? $contribuyente->celular ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button
                                    type="button"
                                    wire:click="seleccionarContribuyente({{ $contribuyente->id }})"
                                    class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                                >
                                    Seleccionar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No se encontraron contribuyentes activos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $contribuyentes->links() }}</div>
    </section>

    @if ($contribuyenteSeleccionado)
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Cabecera de la liquidación</p>
                    <h2 class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $contribuyenteSeleccionado->razon_social }}</h2>
                </div>
                <button
                    type="button"
                    wire:click="$set('mostrarModalPredios', true)"
                    class="rounded-xl border border-amber-600 px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:text-amber-400 dark:hover:bg-gray-800"
                >
                    {{ $predioSeleccionado ? 'Cambiar predio' : 'Seleccionar predio' }}
                </button>
            </div>

            <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Identificación</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $contribuyenteSeleccionado->identificacion }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de nacimiento</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $contribuyenteSeleccionado->fecha_nacimiento?->format('d/m/Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Edad</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $edadContribuyente === null ? '—' : $edadContribuyente.' años' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Correo electrónico</dt>
                    <dd class="mt-1 break-all text-sm font-medium text-gray-900 dark:text-white">{{ $contribuyenteSeleccionado->correo ?: '—' }}</dd>
                </div>
            </dl>

            <div class="mt-5 grid gap-4 rounded-xl bg-gray-50 p-4 dark:bg-gray-800 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">N.º comprobante</p>
                    <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $numeroSiguiente ?? 'Sin punto de emisión' }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Se confirma al registrar el cobro</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de emisión</p>
                    <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $fechaEmision->format('d/m/Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Punto de emisión</p>
                    <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">
                        {{ $puntoEmision ? $puntoEmision->establecimiento_codigo.'-'.$puntoEmision->punto_codigo : 'No asignado' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Predio seleccionado</p>
                    <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $predioSeleccionado?->codigo_catastral ?? 'Seleccione un predio' }}</p>
                </div>
            </div>

            @if ($predioSeleccionado)
                <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">ID predial</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $predioSeleccionado->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Clave catastral</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $predioSeleccionado->codigo_catastral }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Área total</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $predioSeleccionado->area_m2 ?? '—' }} m²</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Matrícula</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $predioSeleccionado->matricula ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Ubicación</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $predioSeleccionado->ubicacion }}</dd>
                    </div>
                </dl>

                <div class="mt-6">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">Periodos fiscales adeudados</h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Agregue solo años pendientes de este predio.</p>
                        </div>
                        @if ($aniosDisponibles !== [])
                            <p class="text-sm text-gray-600 dark:text-gray-300">{{ count($aniosDisponibles) }} {{ count($aniosDisponibles) === 1 ? 'periodo disponible' : 'periodos disponibles' }}</p>
                        @endif
                    </div>

                    @error('aniosSeleccionados')
                        <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">{{ $message }}</p>
                    @enderror

                    @if ($aniosDisponibles === [])
                        @if ($predioSeleccionado->fecha_inicio_contribucion === null)
                            <p class="mt-3 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">No se puede determinar la deuda porque falta la fecha inicial de contribución del predio.</p>
                        @else
                            <p class="mt-3 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Este predio no tiene periodos pendientes.</p>
                        @endif
                    @else
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($aniosDisponibles as $anio)
                                @if (! in_array($anio, $aniosSeleccionados, true))
                                    <button
                                        type="button"
                                        wire:click="agregarPeriodo({{ $anio }})"
                                        class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:border-amber-500 hover:text-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:border-gray-600 dark:text-gray-200 dark:hover:text-amber-400"
                                    >
                                        + {{ $anio }}
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($calculo)
                    <div class="mt-6 overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                        <table class="min-w-[1050px] divide-y divide-gray-200 text-right text-xs dark:divide-gray-700">
                            <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left">Periodo</th>
                                    <th scope="col" class="px-3 py-3">Avalúo actual</th>
                                    <th scope="col" class="px-3 py-3">Subtotal</th>
                                    <th scope="col" class="px-3 py-3">% descuento</th>
                                    <th scope="col" class="px-3 py-3">Descuento</th>
                                    <th scope="col" class="px-3 py-3">Total base</th>
                                    <th scope="col" class="px-3 py-3">Intereses</th>
                                    <th scope="col" class="px-3 py-3">Multa</th>
                                    <th scope="col" class="px-3 py-3">Gastos adm.</th>
                                    <th scope="col" class="px-3 py-3">Total final</th>
                                    <th scope="col" class="px-3 py-3"><span class="sr-only">Acción</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-800 dark:divide-gray-800 dark:text-gray-100">
                                @foreach ($calculo['filas'] as $fila)
                                    <tr wire:key="periodo-{{ $fila['anio_fiscal'] }}">
                                        <th scope="row" class="px-3 py-3 text-left font-semibold">{{ $fila['anio_fiscal'] }}</th>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['avaluo'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['subtotal'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $fila['porcentaje_descuento'] }}%</td>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['valor_descuento'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['total_base'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['intereses'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['multa'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">${{ $fila['gastos_administrativos'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 font-semibold">${{ $fila['total'] }}</td>
                                        <td class="px-3 py-3">
                                            <button type="button" wire:click="quitarPeriodo({{ $fila['anio_fiscal'] }})" class="font-medium text-red-700 hover:underline dark:text-red-300">Quitar</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-amber-50 font-semibold text-gray-950 dark:bg-amber-950 dark:text-white">
                                <tr>
                                    <th scope="row" class="px-3 py-3 text-left">SUMAS</th>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['avaluo'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['subtotal'] }}</td>
                                    <td class="px-3 py-3">—</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['valor_descuento'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['total_base'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['intereses'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['multa'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['gastos_administrativos'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">${{ $calculo['sumas']['total'] }}</td>
                                    <td class="px-3 py-3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                @else
                    <p class="mt-5 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">Agregue un periodo para ver el cálculo desglosado y las sumas.</p>
                @endif

                <div class="mt-5">
                    <label for="observacion-liquidacion" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Observación</label>
                    <textarea
                        id="observacion-liquidacion"
                        wire:model.live="observacion"
                        rows="2"
                        maxlength="1000"
                        class="mt-2 block w-full rounded-xl border-gray-300 bg-white text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-600 dark:bg-gray-950 dark:text-white"
                    ></textarea>
                </div>

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                    @if ($calculo)
                        <p class="text-sm text-gray-700 dark:text-gray-200">Valor a cancelar: <strong>${{ $calculo['sumas']['total'] }}</strong></p>
                    @endif
                    <x-filament::button wire:click="cobrar" icon="heroicon-o-banknotes" :disabled="! $calculo">
                        Cobrar
                    </x-filament::button>
                </div>
            @endif
        </section>
    @endif

    @if ($mostrarModalPredios && $contribuyenteSeleccionado)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="titulo-modal-predios" wire:keydown.escape="cerrarModalPredios">
            <div class="max-h-[85vh] w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 p-5 dark:border-gray-700">
                    <div>
                        <h2 id="titulo-modal-predios" class="text-lg font-semibold text-gray-950 dark:text-white">Predios de {{ $contribuyenteSeleccionado->razon_social }}</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Seleccione el inmueble que desea liquidar.</p>
                    </div>
                    <button type="button" wire:click="cerrarModalPredios" aria-label="Cerrar" class="rounded-lg px-3 py-1 text-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800">×</button>
                </div>
                <div class="max-h-[65vh] overflow-y-auto p-5">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th scope="col" class="px-3 py-3">ID predial</th>
                                    <th scope="col" class="px-3 py-3">Clave catastral</th>
                                    <th scope="col" class="px-3 py-3">Matrícula</th>
                                    <th scope="col" class="px-3 py-3"><span class="sr-only">Acción</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($predios as $predio)
                                    <tr wire:key="predio-modal-{{ $predio->id }}" class="text-gray-800 dark:text-gray-100">
                                        <td class="px-3 py-3">{{ $predio->id }}</td>
                                        <td class="px-3 py-3 font-medium">{{ $predio->codigo_catastral }}</td>
                                        <td class="px-3 py-3">{{ $predio->matricula ?: '—' }}</td>
                                        <td class="px-3 py-3 text-right">
                                            <button type="button" wire:click="seleccionarPredio({{ $predio->id }})" class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-700">Seleccionar</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">Este contribuyente no tiene predios activos.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

    <livewire:pagos.forma-pago />
</x-filament-panels::page>
