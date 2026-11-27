<?php

namespace App\Filament\Resources\WorkOrderResource\RelationManagers;

use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';
    protected static ?string $title = 'Materiais';
    protected static ?string $recordTitleAttribute = 'description';
    protected static ?string $icon = 'heroicon-o-beaker';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('material_id')
                ->label('Material')
                ->relationship('material', 'name')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function ($state, Set $set): void {
                    $material = Material::find($state);
                    if ($material) {
                        $set('description', $material->name);
                        $set('unit', $material->unit);
                    }
                }),
            Forms\Components\TextInput::make('description')
                ->label('Descrição')
                ->required(),
            Forms\Components\TextInput::make('quantity')
                ->label('Quantidade')
                ->numeric()
                ->default(1)
                ->minValue(0)
                ->required(),
            Forms\Components\Select::make('unit')
                ->label('Unidade')
                ->options(['kg' => 'kg', 'l' => 'l', 'm' => 'm', 'un' => 'un', 'm²' => 'm²'])
                ->default('kg')
                ->native(false)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                Tables\Columns\TextColumn::make('description')->label('Material'),
                Tables\Columns\TextColumn::make('quantity')->label('Qtd'),
                Tables\Columns\TextColumn::make('unit')->label('Unidade')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('material.cost')
                    ->label('Custo/un.')
                    ->money('BRL'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
