<?php

namespace App\Filament\Resources\ArqueosCaja\Schemas;

use App\Models\User;
use App\Services\ArqueoCajaService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * RF-39: ventana "Denominación Moneda" del corte de caja.
 */
class ArqueoCajaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Caja')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('usuario_id')
                            ->label('Recaudador')
                            ->options(fn (): array => self::opcionesRecaudadores())
                            ->default(fn (): ?int => auth()->id())
                            ->visible(fn (): bool => self::esAdministrador())
                            ->required(fn (): bool => self::esAdministrador())
                            ->live(),
                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->default(now()->toDateString())
                            ->maxDate(now())
                            ->visible(fn (): bool => self::esAdministrador())
                            ->required(fn (): bool => self::esAdministrador())
                            ->live(),
                        TextEntry::make('caja_actual')
                            ->label('Caja')
                            ->state(fn (): string => (auth()->user()?->nombres ?? '').' · '.now()->format('d/m/Y'))
                            ->visible(fn (): bool => ! self::esAdministrador()),
                    ]),
                Section::make('Billetes')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema(self::campos('BILLETE')),
                Section::make('Monedas')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema(self::campos('MONEDA')),
                Section::make('Resultado')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('resumen')
                            ->label('')
                            ->state(fn (Get $get): string => self::resumen($get('usuario_id'), $get('fecha'), $get('cantidades'))),
                    ]),
            ]);
    }

    /**
     * @return list<TextInput>
     */
    private static function campos(string $tipo): array
    {
        $campos = [];

        foreach (ArqueoCajaService::DENOMINACIONES as $clave => $denominacion) {
            if ($denominacion['tipo'] !== $tipo) {
                continue;
            }

            $campos[] = TextInput::make("cantidades.{$clave}")
                ->label($denominacion['etiqueta'])
                ->integer()
                ->minValue(0)
                ->maxValue(1_000_000)
                ->default(0)
                ->suffix('unid.')
                ->live(onBlur: true);
        }

        return $campos;
    }

    /**
     * @param  array<string, mixed>|null  $cantidades
     */
    public static function resumen(mixed $usuarioId, mixed $fecha, ?array $cantidades): string
    {
        $usuarioId = self::esAdministrador() && filled($usuarioId) ? (int) $usuarioId : (int) auth()->id();
        $dia = self::esAdministrador() && is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)
            ? $fecha
            : now()->toDateString();

        $contado = ArqueoCajaService::totalContadoCentavos($cantidades);
        $sistema = app(ArqueoCajaService::class)->efectivoCobradoCentavos($usuarioId, $dia);
        $diferencia = $contado - $sistema;

        $estado = match (true) {
            $diferencia > 0 => 'SOBRANTE',
            $diferencia < 0 => 'FALTANTE',
            default => 'CUADRA',
        };

        return sprintf(
            'Total contado: $%s · Efectivo según el sistema: $%s · Diferencia: $%s (%s)',
            number_format($contado / 100, 2),
            number_format($sistema / 100, 2),
            number_format($diferencia / 100, 2),
            $estado,
        );
    }

    /**
     * @return array<int, string>
     */
    private static function opcionesRecaudadores(): array
    {
        return User::query()
            ->where('estado', 'ACTIVO')
            ->whereHas('perfil', fn ($query) => $query->whereIn('nombre', ['RECAUDADOR', 'ADMINISTRADOR']))
            ->orderBy('nombres')
            ->pluck('nombres', 'id')
            ->all();
    }

    private static function esAdministrador(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User && $usuario->esAdministrador();
    }
}
