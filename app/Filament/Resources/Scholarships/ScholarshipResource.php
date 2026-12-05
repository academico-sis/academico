<?php

namespace App\Filament\Resources\Scholarships;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Filament\Resources\Scholarships\Pages\ManageScholarships;
use App\Models\Period;
use App\Models\Scholarship;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ScholarshipResource extends Resource
{
    protected static ?string $model = Scholarship::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $cluster = SettingsCluster::class;

    public static function getNavigationGroup(): ?string
    {
        return __('Finance');
    }

    public static function getModelLabel(): string
    {
        return __('Scholarship');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Scholarships');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'secretary']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->minLength(1)
                    ->maxLength(40)
                    ->unique(ignoreRecord: true),
                TextInput::make('places')
                    ->label(__('Places per period'))
                    ->helperText(__('Leave empty for no limit. Staff are warned when they give the scholarship beyond its places.'))
                    ->integer()
                    ->minValue(1),
                Select::make('discount_id')
                    ->label(__('Discount'))
                    ->relationship('discount', 'name')
                    ->helperText(__('Added to the cart when an enrollment with this scholarship is checked out.'))
                    ->preload(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('enrollments_in_current_period')
                    ->label(__('Enrollments in the current period'))
                    ->state(fn (Scholarship $record): string => self::currentPeriodId() === null ? '-' : $record->enrollmentsInPeriod(self::currentPeriodId())
                        .($record->places !== null ? ' / '.$record->places : ''))
                    ->color(fn (Scholarship $record): ?string => self::currentPeriodId() !== null && $record->isOverbookedInPeriod(self::currentPeriodId()) ? 'danger' : null),
                TextColumn::make('discount.name')
                    ->label(__('Discount'))
                    ->placeholder('-'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    DeleteAction::make(),
                    ForceDeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    private static function currentPeriodId(): ?int
    {
        return once(fn (): ?int => Period::query()->exists() ? Period::get_default_period()->id : null);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageScholarships::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
