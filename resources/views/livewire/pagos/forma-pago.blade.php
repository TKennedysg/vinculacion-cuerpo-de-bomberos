<div>
    @if ($abierto)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            role="presentation"
            wire:keydown.escape.window="cerrar"
        >
            <section
                aria-labelledby="forma-pago-titulo"
                aria-modal="true"
                class="w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10 dark:bg-slate-900 dark:ring-white/10"
                role="dialog"
            >
                <form wire:submit="continuar">
                    <header class="flex items-start justify-between gap-6 border-b border-slate-200 px-6 py-5 dark:border-slate-700 sm:px-8">
                        <div class="flex flex-col gap-1">
                            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-amber-700 dark:text-amber-400">
                                Recaudaciones
                            </p>
                            <h2 class="text-2xl font-semibold text-slate-950 dark:text-white" id="forma-pago-titulo">
                                Forma de pago
                            </h2>
                            <p class="text-sm text-slate-600 dark:text-slate-300">
                                Distribuye el valor entre una o más formas de pago.
                            </p>
                        </div>

                        <button
                            aria-label="Cerrar forma de pago"
                            class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:hover:bg-slate-800 dark:hover:text-white"
                            type="button"
                            wire:click="cerrar"
                        >
                            <span aria-hidden="true" class="text-2xl leading-none">&times;</span>
                        </button>
                    </header>

                    <div class="flex max-h-[70vh] flex-col gap-6 overflow-y-auto px-6 py-6 sm:px-8">
                        <div class="grid gap-4 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/70 sm:grid-cols-3">
                            <div class="flex flex-col gap-1">
                                <span class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Valor a cancelar
                                </span>
                                <strong class="text-xl font-semibold text-slate-950 dark:text-white">
                                    {{ $this->formatearCentavos($this->montoEnCentavos($valorACancelar)) }}
                                </strong>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Suma de pagos
                                </span>
                                <strong class="text-xl font-semibold text-slate-950 dark:text-white">
                                    {{ $this->formatearCentavos($this->sumaFormaPagoEnCentavos()) }}
                                </strong>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Diferencia
                                </span>
                                <strong class="text-xl font-semibold {{ $this->estaCuadrado() ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                    {{ $this->formatearCentavos($this->diferenciaEnCentavos()) }}
                                </strong>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                                    Desglose del pago
                                </h3>
                                <button
                                    class="inline-flex items-center justify-center rounded-lg border border-amber-600 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:border-amber-400 dark:text-amber-300 dark:hover:bg-amber-400/10"
                                    type="button"
                                    wire:click="agregarFormaPago"
                                >
                                    Agregar forma de pago
                                </button>
                            </div>

                            @forelse ($formasPago as $indice => $formaPago)
                                <fieldset class="flex flex-col gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700" wire:key="forma-pago-{{ $indice }}">
                                    <legend class="sr-only">Forma de pago {{ $indice + 1 }}</legend>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div class="flex flex-col gap-2">
                                            <label class="text-sm font-medium text-slate-700 dark:text-slate-200" for="forma-pago-tipo-{{ $indice }}">
                                                Tipo de pago
                                            </label>
                                            <select
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-slate-900 shadow-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                                                id="forma-pago-tipo-{{ $indice }}"
                                                wire:model.live="formasPago.{{ $indice }}.forma_pago"
                                            >
                                                <option value="">Selecciona una forma</option>
                                                @foreach ($this->opcionesFormaPago() as $codigo => $nombre)
                                                    <option value="{{ $codigo }}">{{ $nombre }}</option>
                                                @endforeach
                                            </select>
                                            @error("formasPago.$indice.forma_pago")
                                                <p class="text-sm text-rose-700 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="flex flex-col gap-2">
                                            <label class="text-sm font-medium text-slate-700 dark:text-slate-200" for="forma-pago-valor-{{ $indice }}">
                                                Valor
                                            </label>
                                            <div class="relative">
                                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500 dark:text-slate-400">$</span>
                                                <input
                                                    autocomplete="off"
                                                    class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-8 pr-3 text-slate-900 shadow-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                                                    id="forma-pago-valor-{{ $indice }}"
                                                    inputmode="decimal"
                                                    max="9999999999.99"
                                                    min="0.01"
                                                    placeholder="0.00"
                                                    step="0.01"
                                                    type="number"
                                                    wire:model.live="formasPago.{{ $indice }}.valor"
                                                >
                                            </div>
                                            @error("formasPago.$indice.valor")
                                                <p class="text-sm text-rose-700 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div class="flex flex-col gap-2">
                                            <label class="text-sm font-medium text-slate-700 dark:text-slate-200" for="forma-pago-documento-{{ $indice }}">
                                                Número de documento <span class="font-normal text-slate-500">(opcional)</span>
                                            </label>
                                            <input
                                                autocomplete="off"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                                                id="forma-pago-documento-{{ $indice }}"
                                                maxlength="255"
                                                placeholder="Número de referencia"
                                                type="text"
                                                wire:model.live="formasPago.{{ $indice }}.numero_documento"
                                            >
                                            @error("formasPago.$indice.numero_documento")
                                                <p class="text-sm text-rose-700 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="flex flex-col gap-2">
                                            <label class="text-sm font-medium text-slate-700 dark:text-slate-200" for="forma-pago-banco-{{ $indice }}">
                                                Banco <span class="font-normal text-slate-500">(opcional)</span>
                                            </label>
                                            <input
                                                autocomplete="off"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                                                id="forma-pago-banco-{{ $indice }}"
                                                maxlength="255"
                                                placeholder="Nombre del banco"
                                                type="text"
                                                wire:model.live="formasPago.{{ $indice }}.banco"
                                            >
                                            @error("formasPago.$indice.banco")
                                                <p class="text-sm text-rose-700 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="flex justify-end">
                                        <button
                                            class="rounded-lg px-3 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-500 dark:text-rose-400 dark:hover:bg-rose-400/10"
                                            type="button"
                                            wire:click="eliminarFormaPago({{ $indice }})"
                                        >
                                            Quitar forma
                                        </button>
                                    </div>
                                </fieldset>
                            @empty
                                <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                    Agrega una forma de pago para continuar.
                                </p>
                            @endforelse

                            @error('formasPago')
                                <p class="text-sm font-medium text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <footer class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 dark:border-slate-700 dark:bg-slate-800/50 sm:flex-row sm:justify-end sm:px-8">
                        <button
                            class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-400 dark:text-slate-200 dark:hover:bg-slate-700"
                            type="button"
                            wire:click="cerrar"
                        >
                            Cancelar
                        </button>
                        <button
                            class="rounded-lg bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-slate-900"
                            type="submit"
                            @disabled(! $this->estaCuadrado())
                            wire:loading.attr="disabled"
                            wire:target="continuar"
                        >
                            Continuar
                        </button>
                    </footer>
                </form>
            </section>
        </div>
    @endif
</div>
