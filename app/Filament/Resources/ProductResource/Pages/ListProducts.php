<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos')
                ->badge(Product::count()),
            'ativo' => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ativo'))
                ->badge(Product::where('status', 'ativo')->count())
                ->badgeColor('success'),
            'inativo' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inativo'))
                ->badge(Product::where('status', 'inativo')->count())
                ->badgeColor('gray'),
            'low_stock' => Tab::make('Estoque baixo')
                ->icon('heroicon-m-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stock', '<', 20))
                ->badge(Product::where('stock', '<', 20)->count())
                ->badgeColor('warning'),
            'out_of_stock' => Tab::make('Sem estoque')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stock', 0))
                ->badge(Product::where('stock', 0)->count())
                ->badgeColor('danger'),
        ];
    }
}
