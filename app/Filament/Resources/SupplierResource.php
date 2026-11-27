<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Filament\Resources\SupplierResource\RelationManagers;
use App\Models\Supplier;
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

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Fornecedores';
    protected static ?string $modelLabel = 'Fornecedor';
    protected static ?string $pluralModelLabel = 'Fornecedores';
    protected static ?int $navigationSort = 2;

    protected const STATUSES = [
        'ativo'   => 'Ativo',
        'inativo' => 'Inativo',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'cnpj', 'city'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cidade' => $record->city ?: '—',
            'CNPJ'   => $record->cnpj ?: '—',
            'Email'  => $record->email ?: '—',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'ativo')->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados do fornecedor')
                    ->description('Informações de contato e identificação.')
                    ->icon('heroicon-o-building-office-2')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Razão Social / Nome')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('email')
                                ->label('E-mail')
                                ->email()
                                ->unique(ignoreRecord: true)
                                ->prefixIcon('heroicon-o-envelope'),
                            Forms\Components\TextInput::make('phone')
                                ->label('Telefone')
                                ->tel()
                                ->maxLength(30)
                                ->prefixIcon('heroicon-o-phone'),
                            Forms\Components\TextInput::make('cnpj')
                                ->label('CNPJ')
                                ->maxLength(20)
                                ->prefixIcon('heroicon-o-identification'),
                            Forms\Components\Select::make('status')
                                ->label('Status')
                                ->options(self::STATUSES)
                                ->default('ativo')
                                ->native(false)
                                ->required(),
                            Forms\Components\TextInput::make('city')
                                ->label('Cidade')
                                ->maxLength(120),
                            Forms\Components\TextInput::make('country')
                                ->label('País')
                                ->default('Brasil')
                                ->maxLength(60),
                        ]),
                    ]),
                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas internas')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Supplier $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->name))
                    ->state(fn (): ?string => null),
                Tables\Columns\TextColumn::make('name')
                    ->label('Fornecedor')
                    ->description(fn (Supplier $record): string => $record->email ?? '—')
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('city')
                    ->label('Cidade')
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('cnpj')
                    ->label('CNPJ')
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('materials_count')
                    ->label('Materiais')
                    ->counts('materials')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'danger')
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
                Tables\Filters\SelectFilter::make('country')
                    ->label('País')
                    ->options(fn (): array => Supplier::query()->whereNotNull('country')->distinct()->pluck('country', 'country')->all()),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Cadastrado de'),
                        Forms\Components\DatePicker::make('until')->label('Cadastrado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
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
                        ->after(fn () => Notification::make()->title('Fornecedores ativados')->success()->send()),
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
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\ImageEntry::make('avatar')
                                ->label('')
                                ->circular()
                                ->defaultImageUrl(fn (Supplier $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&size=128&name=' . urlencode($record->name))
                                ->state(fn (): ?string => null)
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'ativo' ? 'success' : 'danger')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('email')->label('E-mail')->icon('heroicon-o-envelope')->copyable()->placeholder('—'),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('cnpj')->label('CNPJ')->placeholder('—'),
                                Infolists\Components\TextEntry::make('city')->label('Cidade')->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('materials_count')
                            ->label('Materiais fornecidos')
                            ->state(fn (Supplier $record): int => $record->materials()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('country')->label('País')->placeholder('—'),
                        Infolists\Components\TextEntry::make('created_at')->label('Fornecedor desde')->date('d/m/Y'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Observações')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\MaterialsRelationManager::class,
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
            'index'  => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'view'   => Pages\ViewSupplier::route('/{record}'),
            'edit'   => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }
}
