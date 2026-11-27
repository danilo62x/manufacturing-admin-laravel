<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkOrderResource\Pages;
use App\Filament\Resources\WorkOrderResource\RelationManagers;
use App\Models\Material;
use App\Models\WorkOrder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class WorkOrderResource extends Resource
{
    protected static ?string $model = WorkOrder::class;
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Produção';
    protected static ?string $navigationLabel = 'Ordens de Produção';
    protected static ?string $modelLabel = 'Ordem de Produção';
    protected static ?string $pluralModelLabel = 'Ordens de Produção';
    protected static ?int $navigationSort = 2;

    protected const STATUSES = [
        'planejada'  => 'Planejada',
        'produzindo' => 'Em Produção',
        'concluida'  => 'Concluída',
        'cancelada'  => 'Cancelada',
    ];

    protected const STATUS_COLORS = [
        'planejada'  => 'info',
        'produzindo' => 'warning',
        'concluida'  => 'success',
        'cancelada'  => 'danger',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'product.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Produto' => $record->product?->name ?? '—',
            'Qtd'     => $record->quantity . ' un.',
            'Status'  => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::whereIn('status', ['planejada', 'produzindo'])->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da Ordem de Produção')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label('Número da OP')
                            ->required()
                            ->default(fn (): string => 'OP-' . strtoupper(Str::random(6)))
                            ->unique(ignoreRecord: true)
                            ->maxLength(30),
                        Forms\Components\Select::make('product_id')
                            ->label('Produto a fabricar')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('machine_id')
                            ->label('Máquina')
                            ->relationship('machine', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantidade')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required()
                            ->suffix('un.'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('planejada')
                            ->native(false)
                            ->required(),
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\DateTimePicker::make('started_at')
                                ->label('Início')
                                ->displayFormat('d/m/Y H:i'),
                            Forms\Components\DateTimePicker::make('finished_at')
                                ->label('Conclusão')
                                ->displayFormat('d/m/Y H:i'),
                        ])->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Materiais utilizados')
                    ->icon('heroicon-o-beaker')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->label('')
                            ->schema([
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
                                    })
                                    ->columnSpan(4),
                                Forms\Components\TextInput::make('description')
                                    ->label('Descrição')
                                    ->required()
                                    ->columnSpan(3),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Qtd')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(0)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->columnSpan(3),
                                Forms\Components\Select::make('unit')
                                    ->label('Unidade')
                                    ->options(['kg' => 'kg', 'l' => 'l', 'm' => 'm', 'un' => 'un', 'm²' => 'm²'])
                                    ->default('kg')
                                    ->native(false)
                                    ->columnSpan(2),
                            ])
                            ->columns(12)
                            ->live()
                            ->defaultItems(1)
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => $state['description'] ?? 'Novo material')
                            ->addActionLabel('Adicionar material'),

                        Forms\Components\Placeholder::make('total_materials')
                            ->label('Resumo')
                            ->content(function (Get $get): string {
                                $items = collect($get('items') ?? []);
                                $count = $items->count();
                                return "{$count} tipo(s) de material cadastrado(s)";
                            }),
                    ]),

                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')->label('Notas')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nº OP')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produto')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('machine.name')
                    ->label('Máquina')
                    ->default('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Qtd')
                    ->badge()
                    ->color('info')
                    ->suffix(' un.')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')),
                Tables\Columns\TextColumn::make('items_count')
                    ->label('Materiais')
                    ->counts('items')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Início')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('finished_at')
                    ->label('Conclusão')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('product')
                    ->label('Produto')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('machine')
                    ->label('Máquina')
                    ->relationship('machine', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('started_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Início de'),
                        Forms\Components\DatePicker::make('until')->label('Início até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('started_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('started_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('iniciar')
                    ->label('Iniciar produção')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (WorkOrder $record): bool => $record->status === 'planejada')
                    ->action(function (WorkOrder $record): void {
                        $record->update(['status' => 'produzindo', 'started_at' => now()]);
                        Notification::make()->title('Produção iniciada')->success()->send();
                    }),
                Tables\Actions\Action::make('concluir')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (WorkOrder $record): bool => $record->status === 'produzindo')
                    ->action(function (WorkOrder $record): void {
                        $record->update(['status' => 'concluida', 'finished_at' => now()]);
                        Notification::make()->title('Ordem concluída')->success()->send();
                    }),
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
                    Tables\Actions\BulkAction::make('iniciar')
                        ->label('Iniciar produção')
                        ->icon('heroicon-o-play')
                        ->color('warning')
                        ->action(fn ($records) => $records->each->update(['status' => 'produzindo', 'started_at' => now()]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('cancelar')
                        ->label('Cancelar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'cancelada']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Ordem de Produção')
                        ->schema([
                            Infolists\Components\TextEntry::make('number')->label('Número')->weight('bold')->copyable(),
                            Infolists\Components\TextEntry::make('product.name')->label('Produto')->placeholder('—'),
                            Infolists\Components\TextEntry::make('machine.name')->label('Máquina')->placeholder('—'),
                            Infolists\Components\TextEntry::make('quantity')->label('Quantidade')->suffix(' un.'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Datas')
                        ->schema([
                            Infolists\Components\TextEntry::make('started_at')->label('Início')->dateTime('d/m/Y H:i')->placeholder('—'),
                            Infolists\Components\TextEntry::make('finished_at')->label('Conclusão')->dateTime('d/m/Y H:i')->placeholder('—'),
                            Infolists\Components\TextEntry::make('created_at')->label('Criado em')->dateTime('d/m/Y'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Materiais')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('description')->label('Material')->columnSpan(3),
                                Infolists\Components\TextEntry::make('quantity')->label('Qtd')->columnSpan(1),
                                Infolists\Components\TextEntry::make('unit')->label('Unidade')->badge()->color('gray')->columnSpan(1),
                            ])
                            ->columns(5),
                    ]),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListWorkOrders::route('/'),
            'create' => Pages\CreateWorkOrder::route('/create'),
            'view'   => Pages\ViewWorkOrder::route('/{record}'),
            'edit'   => Pages\EditWorkOrder::route('/{record}/edit'),
        ];
    }
}
