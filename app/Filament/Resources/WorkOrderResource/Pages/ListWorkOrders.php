<?php

namespace App\Filament\Resources\WorkOrderResource\Pages;

use App\Filament\Resources\WorkOrderResource;
use App\Models\WorkOrder;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListWorkOrders extends ListRecords
{
    protected static string $resource = WorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? WorkOrder::where('status', $status)->count()
            : WorkOrder::count();

        return [
            'all'        => Tab::make('Todas')->badge($countFor(null)),
            'planejada'  => Tab::make('Planejadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'planejada'))
                ->badge($countFor('planejada'))->badgeColor('info'),
            'produzindo' => Tab::make('Em Produção')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'produzindo'))
                ->badge($countFor('produzindo'))->badgeColor('warning'),
            'concluida'  => Tab::make('Concluídas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'concluida'))
                ->badge($countFor('concluida'))->badgeColor('success'),
            'cancelada'  => Tab::make('Canceladas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelada'))
                ->badge($countFor('cancelada'))->badgeColor('danger'),
        ];
    }
}
