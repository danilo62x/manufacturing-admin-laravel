<?php

namespace App\Filament\Resources\SupplierResource\Pages;

use App\Filament\Resources\SupplierResource;
use App\Models\Supplier;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSuppliers extends ListRecords
{
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'     => Tab::make('Todos')->badge(Supplier::count()),
            'ativo'   => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ativo'))
                ->badge(Supplier::where('status', 'ativo')->count())
                ->badgeColor('success'),
            'inativo' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inativo'))
                ->badge(Supplier::where('status', 'inativo')->count())
                ->badgeColor('danger'),
        ];
    }
}
