<?php

namespace App\Filament\Resources\MachineResource\Pages;

use App\Filament\Resources\MachineResource;
use App\Models\Machine;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListMachines extends ListRecords
{
    protected static string $resource = MachineResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'        => Tab::make('Todas')->badge(Machine::count()),
            'operando'   => Tab::make('Operando')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'operando'))
                ->badge(Machine::where('status', 'operando')->count())
                ->badgeColor('success'),
            'parada'     => Tab::make('Paradas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'parada'))
                ->badge(Machine::where('status', 'parada')->count())
                ->badgeColor('danger'),
            'manutencao' => Tab::make('Manutenção')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'manutencao'))
                ->badge(Machine::where('status', 'manutencao')->count())
                ->badgeColor('warning'),
        ];
    }
}
