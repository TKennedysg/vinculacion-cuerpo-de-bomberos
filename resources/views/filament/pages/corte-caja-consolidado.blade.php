<x-filament-panels::page>
    <x-filament::section>
        <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
            <div style="min-width: 12rem;">
                <label for="consolidado-desde" style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.25rem;">Desde</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="consolidado-desde" type="date" wire:model.live="desde" :max="now()->toDateString()" />
                </x-filament::input.wrapper>
            </div>

            <div style="min-width: 12rem;">
                <label for="consolidado-hasta" style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.25rem;">Hasta</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="consolidado-hasta" type="date" wire:model.live="hasta" :max="now()->toDateString()" />
                </x-filament::input.wrapper>
            </div>

            <x-filament::button wire:click="descargarPdf" icon="heroicon-o-arrow-down-tray" :disabled="$consolidado['error'] !== null">
                Descargar PDF
            </x-filament::button>
        </div>
    </x-filament::section>

    <x-filament::section>
        @if ($consolidado['error'] !== null)
            <p style="color: #dc2626;">{{ $consolidado['error'] }}</p>
        @else
            @include('reportes.corte-caja-consolidado', ['consolidado' => $consolidado])
        @endif
    </x-filament::section>
</x-filament-panels::page>
