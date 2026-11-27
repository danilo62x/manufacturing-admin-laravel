<?php

namespace App\Filament\Resources\SupplierResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';
    protected static ?string $title = 'Matérias-primas';
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $icon = 'heroicon-o-beaker';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nome')
                ->required()
                ->maxLength(150),
            Forms\Components\Select::make('unit')
                ->label('Unidade')
                ->options(['kg' => 'kg', 'l' => 'l', 'm' => 'm', 'un' => 'un', 'm²' => 'm²', 'm³' => 'm³'])
                ->default('kg')
                ->native(false)
                ->required(),
            Forms\Components\TextInput::make('stock')
                ->label('Estoque atual')
                ->numeric()
                ->default(0)
                ->minValue(0),
            Forms\Components\TextInput::make('min_stock')
                ->label('Estoque mínimo')
                ->numeric()
                ->default(0)
                ->minValue(0),
            Forms\Components\TextInput::make('cost')
                ->label('Custo/unidade')
                ->numeric()
                ->prefix('R$')
                ->default(0),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(['ativo' => 'Ativo', 'inativo' => 'Inativo'])
                ->default('ativo')
                ->native(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Material')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('unit')->label('Unidade')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('stock')->label('Estoque')->sortable(),
                Tables\Columns\TextColumn::make('cost')->label('Custo/un.')->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => $state === 'ativo' ? 'Ativo' : 'Inativo'),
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
