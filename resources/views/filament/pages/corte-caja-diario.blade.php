<x-filament-panels::page>
    <x-filament::section>
        <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
            <div style="min-width: 12rem;">
                <label for="corte-fecha" style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.25rem;">Fecha</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="corte-fecha" type="date" wire:model.live="fecha" :max="now()->toDateString()" />
                </x-filament::input.wrapper>
            </div>

            @if ($esAdministrador)
                <div style="min-width: 16rem;">
                    <label for="corte-recaudador" style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.25rem;">Recaudador</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="corte-recaudador" wire:model.live="usuarioId">
                            @foreach ($recaudadores as $id => $nombre)
                                <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            @endif

            <x-filament::button wire:click="descargarPdf" icon="heroicon-o-arrow-down-tray" :disabled="$corte['error'] !== null">
                Descargar PDF
            </x-filament::button>
        </div>
    </x-filament::section>

    <x-filament::section>
        @if ($corte['error'] !== null)
            <p style="color: #dc2626;">{{ $corte['error'] }}</p>
        @else
            @include('reportes.corte-caja-diario', ['corte' => $corte])
        @endif
    </x-filament::section>
</x-filament-panels::page>
