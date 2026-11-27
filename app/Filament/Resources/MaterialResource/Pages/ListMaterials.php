<?php

namespace App\Filament\Resources\MaterialResource\Pages;

use App\Filament\Resources\MaterialResource;
use App\Models\Material;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListMaterials extends ListRecords
{
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'       => Tab::make('Todos')->badge(Material::count()),
            'ativo'     => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ativo'))
                ->badge(Material::where('status', 'ativo')->count())
                ->badgeColor('success'),
            'low_stock' => Tab::make('Estoque baixo')
                ->icon('heroicon-m-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereColumn('stock', '<', 'min_stock'))
                ->badge(Material::whereColumn('stock', '<', 'min_stock')->count())
                ->badgeColor('warning'),
            'zero'      => Tab::make('Sem estoque')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stock', 0))
                ->badge(Material::where('stock', 0)->count())
                ->badgeColor('danger'),
            'inativo'   => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inativo'))
                ->badge(Material::where('status', 'inativo')->count())
                ->badgeColor('gray'),
        ];
    }
}
