<?php

namespace App\Filament\Widgets;

use App\Models\Proyecto;
use Filament\Widgets\ChartWidget;

class CasasPorProyectoChart extends ChartWidget
{
    protected static ?string $heading = 'Avance de entregas por proyecto';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '320px';

    public static function canView(): bool
    {
        return ! auth()->user()?->esContratista();
    }

    protected function getData(): array
    {
        $user = auth()->user();

        $proyectos = Proyecto::query()
            ->withCount([
                'casas as total_casas',
                'casas as entregadas' => fn($q) => $q->whereIn('estado', ['entregado', 'entregado_con_reclamos']),
            ])
            ->when(
                $user && ! $user->esSuper() && ! $user->esMaster(),
                fn($q) => $q->whereIn('id', $user->proyectosAsignados()->pluck('proyectos.id')),
            )
            ->orderBy('nombre')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => '% entregado',
                    'data' => $proyectos
                        ->map(fn($p) => $p->total_casas > 0 ? round($p->entregadas / $p->total_casas * 100) : 0)
                        ->all(),
                    'backgroundColor' => '#0f766e',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $proyectos
                ->map(fn($p) => "{$p->nombre} ({$p->entregadas}/{$p->total_casas})")
                ->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => [
                    'min' => 0,
                    'max' => 100,
                    'title' => ['display' => true, 'text' => '% de casas entregadas'],
                ],
            ],
        ];
    }
}
