<?php

namespace App\Filament\Widgets;

use App\Models\Machine;
use App\Models\Material;
use App\Models\Product;
use App\Models\WorkOrder;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $openOps     = WorkOrder::whereIn('status', ['planejada', 'produzindo'])->count();
        $inProduction = WorkOrder::where('status', 'produzindo')->count();
        $machinesOn  = Machine::where('status', 'operando')->count();
        $lowStock    = Material::whereColumn('stock', '<', 'min_stock')->count();

        return [
            Stat::make('OPs em aberto', (string) $openOps)
                ->description($inProduction . ' em produção agora')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color($openOps > 0 ? 'warning' : 'gray'),
            Stat::make('Máquinas operando', (string) $machinesOn)
                ->description('De ' . Machine::count() . ' cadastradas')
                ->descriptionIcon('heroicon-m-cog-6-tooth')
                ->color('success'),
            Stat::make('Materiais em falta', (string) $lowStock)
                ->description('Abaixo do estoque mínimo')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStock > 0 ? 'danger' : 'success'),
            Stat::make('Produtos acabados', (string) Product::count())
                ->description('Total no catálogo')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary'),
        ];
    }
}
