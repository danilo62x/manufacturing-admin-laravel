<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LatestWorkOrdersWidget;
use App\Filament\Widgets\ProductionChartWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Enums\MaxWidth;
use Filament\Widgets\AccountWidget;

/**
 * Dashboard com largura própria. O painel usa maxContentWidth(Full) para as
 * páginas de conteúdo (tabelas/gráficos ocuparem a largura), mas o grid de
 * widgets do dashboard fica com colunas quebradas em telas largas no modo Full.
 * Aqui mantemos o dashboard num container centralizado.
 */
class Dashboard extends BaseDashboard
{
    public function getMaxContentWidth(): MaxWidth | string | null
    {
        return MaxWidth::SevenExtraLarge;
    }

    /**
     * Lista explícita de widgets do dashboard. Evita que widgets de uso específico
     * (ex.: cabeçalhos de listas) apareçam aqui duplicando métricas.
     */
    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            StatsOverviewWidget::class,
            ProductionChartWidget::class,
            LatestWorkOrdersWidget::class,
        ];
    }
}
