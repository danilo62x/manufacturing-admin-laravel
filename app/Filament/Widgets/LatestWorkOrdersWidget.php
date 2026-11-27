<?php

namespace App\Filament\Widgets;

use App\Models\WorkOrder;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestWorkOrdersWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Ordens de Produção recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WorkOrder::query()->with(['product', 'machine'])->latest()->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Nº OP')->weight('medium'),
                Tables\Columns\TextColumn::make('product.name')->label('Produto')->default('—'),
                Tables\Columns\TextColumn::make('machine.name')->label('Máquina')->default('—'),
                Tables\Columns\TextColumn::make('quantity')->label('Qtd')->suffix(' un.'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'planejada'  => 'info',
                        'produzindo' => 'warning',
                        'concluida'  => 'success',
                        'cancelada'  => 'danger',
                        default      => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planejada'  => 'Planejada',
                        'produzindo' => 'Em Produção',
                        'concluida'  => 'Concluída',
                        'cancelada'  => 'Cancelada',
                        default      => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Criada em')->dateTime('d/m/Y H:i'),
            ])
            ->paginated(false);
    }
}
