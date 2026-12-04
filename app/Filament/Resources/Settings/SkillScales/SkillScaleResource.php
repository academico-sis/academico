<?php

namespace App\Filament\Resources\Settings\SkillScales;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Filament\Concerns\RequiresClusterAccess;
use App\Filament\Resources\Settings\SkillScales\Pages\ManageSkillScales;
use App\Models\Skills\SkillScale;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SkillScaleResource extends Resource
{
    use RequiresClusterAccess;

    protected static ?string $model = SkillScale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = SettingsCluster::class;

    public static function getNavigationGroup(): ?string
    {
        return __('Evaluation');
    }

    public static function getModelLabel(): string
    {
        return __('Skill Scale');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Skill Scales');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('shortname')
                    ->label(__('Abbreviation'))
                    ->required()
                    ->maxLength(8)
                    ->unique(table: 'skill_scales', ignoreRecord: true),
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->minLength(1)
                    ->maxLength(40)
                    ->unique(ignoreRecord: true),
                TextInput::make('value')
                    ->label(__('Value'))
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(1)
                    ->step(0.01),
                ColorPicker::make('color')
                    ->label(__('Color'))
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('shortname')
                    ->label(__('Abbreviation'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('value')
                    ->label(__('Value'))
                    ->sortable(),
                ColorColumn::make('color')
                    ->label(__('Color')),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSkillScales::route('/'),
        ];
    }
}
