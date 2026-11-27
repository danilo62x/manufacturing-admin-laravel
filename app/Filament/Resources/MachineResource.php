<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MachineResource\Pages;
use App\Models\Machine;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MachineResource extends Resource
{
    protected static ?string $model = Machine::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Máquinas';
    protected static ?string $modelLabel = 'Máquina';
    protected static ?string $pluralModelLabel = 'Máquinas';
    protected static ?int $navigationSort = 1;

    protected const STATUSES = [
        'operando'   => 'Operando',
        'parada'     => 'Parada',
        'manutencao' => 'Manutenção',
    ];

    protected const STATUS_COLORS = [
        'operando'   => 'success',
        'parada'     => 'danger',
        'manutencao' => 'warning',
    ];

    protected const SECTORS = [
        'Usinagem'           => 'Usinagem',
        'Solda'              => 'Solda',
        'Montagem'           => 'Montagem',
        'Injeção'            => 'Injeção',
        'Pintura'            => 'Pintura',
        'Corte'              => 'Corte',
        'Tratamento Térmico' => 'Tratamento Térmico',
        'Embalagem'          => 'Embalagem',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sector', 'serial_number'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Setor'  => $record->sector,
            'Status' => self::STATUSES[$record->status] ?? $record->status,
            'Série'  => $record->serial_number ?? '—',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'operando')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Identificação da máquina')
                            ->description('Nome, setor e número de série.')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome da máquina')
                                    ->required()
                                    ->maxLength(120)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Select::make('sector')
                                        ->label('Setor')
                                        ->options(self::SECTORS)
                                        ->searchable()
                                        ->native(false)
                                        ->required(),
                                    Forms\Components\TextInput::make('serial_number')
                                        ->label('Número de série')
                                        ->maxLength(60)
                                        ->prefixIcon('heroicon-o-hashtag'),
                                ]),
                            ]),
                        Forms\Components\Section::make('Manutenção')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->columns(2)
                            ->schema([
                                Forms\Components\DatePicker::make('last_maintenance_at')
                                    ->label('Última manutenção')
                                    ->displayFormat('d/m/Y'),
                                Forms\Components\DatePicker::make('next_maintenance_at')
                                    ->label('Próxima manutenção')
                                    ->displayFormat('d/m/Y'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Status')
                            ->icon('heroicon-o-signal')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status atual')
                                    ->options(self::STATUSES)
                                    ->default('operando')
                                    ->native(false)
                                    ->required(),
                            ]),
                        Forms\Components\Section::make('Observações')
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label('Notas')
                                    ->rows(4),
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
                    ->label('Máquina')
                    ->description(fn (Machine $record): string => 'S/N: ' . ($record->serial_number ?? '—'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('sector')
                    ->label('Setor')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('last_maintenance_at')
                    ->label('Última manutenção')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('next_maintenance_at')
                    ->label('Próx. manutenção')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (Machine $record): ?string => $record->next_maintenance_at && $record->next_maintenance_at->isPast() ? 'danger' : null)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('work_orders_count')
                    ->label('OPs')
                    ->counts('workOrders')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('sector')
                    ->label('Setor')
                    ->options(self::SECTORS),
                Tables\Filters\Filter::make('maintenance_due')
                    ->label('Manutenção vencida')
                    ->query(fn (Builder $query): Builder => $query->where('next_maintenance_at', '<', now()))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('parar')
                    ->label('Parar')
                    ->icon('heroicon-o-pause-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Machine $record): bool => $record->status === 'operando')
                    ->action(function (Machine $record): void {
                        $record->update(['status' => 'parada']);
                        Notification::make()->title('Máquina parada')->warning()->send();
                    }),
                Tables\Actions\Action::make('operar')
                    ->label('Colocar em operação')
                    ->icon('heroicon-o-play-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Machine $record): bool => in_array($record->status, ['parada', 'manutencao']))
                    ->action(function (Machine $record): void {
                        $record->update(['status' => 'operando']);
                        Notification::make()->title('Máquina em operação')->success()->send();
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
                    Tables\Actions\BulkAction::make('manutencao')
                        ->label('Enviar p/ manutenção')
                        ->icon('heroicon-o-wrench-screwdriver')
                        ->color('warning')
                        ->action(fn ($records) => $records->each->update(['status' => 'manutencao']))
                        ->deselectRecordsAfterCompletion(),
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
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Máquina')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('sector')->label('Setor')->badge()->color('gray'),
                                Infolists\Components\TextEntry::make('serial_number')->label('Série')->copyable()->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Manutenção')
                    ->schema([
                        Infolists\Components\TextEntry::make('last_maintenance_at')->label('Última manutenção')->date('d/m/Y')->placeholder('—'),
                        Infolists\Components\TextEntry::make('next_maintenance_at')->label('Próxima manutenção')->date('d/m/Y')->placeholder('—'),
                        Infolists\Components\TextEntry::make('work_orders_count')
                            ->label('Total de OPs')
                            ->state(fn (Machine $record): int => $record->workOrders()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('created_at')->label('Cadastrada em')->dateTime('d/m/Y'),
                    ])
                    ->columns(4),
                Infolists\Components\Section::make('Observações')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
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
            'index'  => Pages\ListMachines::route('/'),
            'create' => Pages\CreateMachine::route('/create'),
            'view'   => Pages\ViewMachine::route('/{record}'),
            'edit'   => Pages\EditMachine::route('/{record}/edit'),
        ];
    }
}
