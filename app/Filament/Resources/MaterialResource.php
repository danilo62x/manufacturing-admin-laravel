<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialResource\Pages;
use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Matérias-primas';
    protected static ?string $modelLabel = 'Matéria-prima';
    protected static ?string $pluralModelLabel = 'Matérias-primas';
    protected static ?int $navigationSort = 3;

    protected const STATUSES = [
        'ativo'   => 'Ativo',
        'inativo' => 'Inativo',
    ];

    protected const UNITS = [
        'kg'  => 'kg',
        'l'   => 'litro',
        'm'   => 'metro',
        'un'  => 'unidade',
        'm²'  => 'm²',
        'm³'  => 'm³',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'supplier.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Fornecedor' => $record->supplier?->name ?? '—',
            'Estoque'    => $record->stock . ' ' . $record->unit,
            'Custo'      => 'R$ ' . number_format((float) $record->cost, 2, ',', '.'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::whereColumn('stock', '<', 'min_stock')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Identificação')
                            ->description('Nome, unidade e fornecedor da matéria-prima.')
                            ->icon('heroicon-o-beaker')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Select::make('unit')
                                        ->label('Unidade de medida')
                                        ->options(self::UNITS)
                                        ->default('kg')
                                        ->native(false)
                                        ->required(),
                                    Forms\Components\Select::make('supplier_id')
                                        ->label('Fornecedor')
                                        ->relationship('supplier', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),
                                ]),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Estoque & custo')
                            ->icon('heroicon-o-archive-box')
                            ->schema([
                                Forms\Components\TextInput::make('stock')
                                    ->label('Estoque atual')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0),
                                Forms\Components\TextInput::make('min_stock')
                                    ->label('Estoque mínimo')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->helperText('Alerta quando abaixo deste valor.'),
                                Forms\Components\TextInput::make('cost')
                                    ->label('Custo por unidade')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(0),
                            ]),
                        Forms\Components\Section::make('Status')
                            ->icon('heroicon-o-check-circle')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('ativo')
                                    ->native(false)
                                    ->required(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Matéria-prima')
                    ->description(fn (Material $record): string => $record->supplier?->name ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('unit')
                    ->label('Unidade')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Estoque')
                    ->badge()
                    ->color(fn (Material $record): string => match (true) {
                        (float) $record->stock === 0.0          => 'danger',
                        $record->stock < $record->min_stock     => 'warning',
                        default                                 => 'success',
                    })
                    ->suffix(fn (Material $record): string => ' ' . $record->unit)
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')),
                Tables\Columns\TextColumn::make('min_stock')
                    ->label('Mín.')
                    ->suffix(fn (Material $record): string => ' ' . $record->unit)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cost')
                    ->label('Custo/un.')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Fornecedor')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('unit')
                    ->label('Unidade')
                    ->options(self::UNITS),
                Tables\Filters\SelectFilter::make('supplier')
                    ->label('Fornecedor')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('low_stock')
                    ->label('Abaixo do mínimo')
                    ->query(fn (Builder $query): Builder => $query->whereColumn('stock', '<', 'min_stock'))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'ativo']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Materiais ativados')->success()->send()),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Matéria-prima')
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('supplier.name')->label('Fornecedor')->placeholder('—'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('unit')
                                ->label('Unidade')
                                ->badge()
                                ->color('gray')
                                ->formatStateUsing(fn (string $state): string => self::UNITS[$state] ?? $state),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Estoque')
                        ->schema([
                            Infolists\Components\TextEntry::make('stock')->label('Estoque atual')->suffix(fn (Material $record): string => ' ' . $record->unit),
                            Infolists\Components\TextEntry::make('min_stock')->label('Mínimo')->suffix(fn (Material $record): string => ' ' . $record->unit),
                            Infolists\Components\TextEntry::make('cost')->label('Custo/unidade')->money('BRL')->weight('bold')->color('success'),
                        ])
                        ->grow(false),
                ])->from('md'),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'view'   => Pages\ViewMaterial::route('/{record}'),
            'edit'   => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}
