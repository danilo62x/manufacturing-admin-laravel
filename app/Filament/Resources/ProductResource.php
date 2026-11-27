<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Produção';
    protected static ?string $navigationLabel = 'Produtos Acabados';
    protected static ?string $modelLabel = 'Produto';
    protected static ?string $pluralModelLabel = 'Produtos';
    protected static ?int $navigationSort = 1;

    protected const STATUSES = [
        'ativo'   => 'Ativo',
        'inativo' => 'Inativo',
    ];

    protected const UNITS = [
        'un'  => 'Unidade',
        'kg'  => 'Quilograma',
        'par' => 'Par',
        'cx'  => 'Caixa',
        'm'   => 'Metro',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'SKU'    => $record->sku,
            'Preço'  => 'R$ ' . number_format((float) $record->price, 2, ',', '.'),
            'Estoque' => $record->stock . ' ' . $record->unit,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Identificação do produto')
                            ->description('Nome, código e descrição técnica do produto acabado.')
                            ->icon('heroicon-o-cube')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome do produto')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('sku')
                                        ->label('SKU / Código')
                                        ->required()
                                        ->unique(ignoreRecord: true)
                                        ->maxLength(50)
                                        ->prefixIcon('heroicon-o-hashtag'),
                                    Forms\Components\Select::make('unit')
                                        ->label('Unidade')
                                        ->options(self::UNITS)
                                        ->default('un')
                                        ->native(false)
                                        ->required(),
                                ]),
                                Forms\Components\RichEditor::make('description')
                                    ->label('Descrição técnica')
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'h2', 'h3'])
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Section::make('Imagem')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\FileUpload::make('image')
                                    ->label('Foto do produto')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('products')
                                    ->maxSize(2048)
                                    ->helperText('PNG ou JPG até 2 MB.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Preço & estoque')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Preço de venda')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('stock')
                                    ->label('Estoque atual')
                                    ->numeric()
                                    ->default(0)
                                    ->required()
                                    ->minValue(0)
                                    ->suffix('un.'),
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
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->square()
                    ->size(48)
                    ->defaultImageUrl(fn (Product $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Produto')
                    ->description(fn (Product $record): string => 'SKU: ' . $record->sku)
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('unit')
                    ->label('Unidade')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => self::UNITS[$state] ?? $state),
                Tables\Columns\TextColumn::make('price')
                    ->label('Preço')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Estoque')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state < 20  => 'warning',
                        default      => 'success',
                    })
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('unit')
                    ->label('Unidade')
                    ->options(self::UNITS),
                Tables\Filters\Filter::make('low_stock')
                    ->label('Estoque baixo (< 20)')
                    ->query(fn (Builder $query): Builder => $query->where('stock', '<', 20))
                    ->toggle(),
                Tables\Filters\Filter::make('price')
                    ->form([
                        Forms\Components\TextInput::make('price_from')->label('Preço de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('price_to')->label('Preço até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['price_from'], fn (Builder $q, $v): Builder => $q->where('price', '>=', $v))
                            ->when($data['price_to'], fn (Builder $q, $v): Builder => $q->where('price', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['price_from'] ?? null) {
                            $indicators[] = 'A partir de R$ ' . $data['price_from'];
                        }
                        if ($data['price_to'] ?? null) {
                            $indicators[] = 'Até R$ ' . $data['price_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->excludeAttributes(['sku'])
                        ->beforeReplicaSaved(function (Product $replica): void {
                            $replica->sku  = 'MFG-' . strtoupper(substr(md5(uniqid()), 0, 6));
                            $replica->name = $replica->name . ' (cópia)';
                        }),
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
                        ->after(fn () => Notification::make()->title('Produtos ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inativo']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Produto')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('description')->label('Descrição técnica')->html()->placeholder('—'),
                        ]),
                    Infolists\Components\ImageEntry::make('image')
                        ->label('')
                        ->height(180)
                        ->defaultImageUrl(fn (Product $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&size=200&name=' . urlencode($record->name))
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Detalhes')
                    ->schema([
                        Infolists\Components\TextEntry::make('sku')->label('SKU')->copyable(),
                        Infolists\Components\TextEntry::make('unit')
                            ->label('Unidade')
                            ->badge()
                            ->color('gray')
                            ->formatStateUsing(fn (string $state): string => self::UNITS[$state] ?? $state),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'gray')
                            ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        Infolists\Components\TextEntry::make('price')->label('Preço')->money('BRL')->weight('bold')->color('success'),
                        Infolists\Components\TextEntry::make('stock')->label('Estoque')->suffix(' un.'),
                        Infolists\Components\TextEntry::make('created_at')->label('Cadastrado em')->dateTime('d/m/Y'),
                    ])
                    ->columns(3),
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
            'index'  => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'view'   => Pages\ViewProduct::route('/{record}'),
            'edit'   => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
