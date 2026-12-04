<?php

namespace App\Filament\Pages\Settings;

use App\Models\Period;
use App\Services\Settings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class FeatureSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = -4;

    /**
     * Settings that hold a period id instead of a config value.
     *
     * @var list<string>
     */
    private const PERIOD_KEYS = ['first_period', 'first_external_period'];

    public static function getNavigationLabel(): string
    {
        return __('Features');
    }

    protected function fields(): array
    {
        return [
            Section::make(__('Modules'))
                ->schema([
                    Toggle::make('settings.external_courses_enabled')
                        ->label(__('External courses and partners')),
                ]),
            Section::make(__('Teachers'))
                ->schema([
                    Toggle::make('settings.teachers_can_edit_result')
                        ->label(__('Teachers can edit the results of their students')),
                    Toggle::make('settings.teachers_can_view_calendars')
                        ->label(__('Teachers can view room calendars')),
                ]),
            Section::make(__('Reports'))
                ->columns(2)
                ->schema([
                    Toggle::make('settings.attendance_reports_enabled')
                        ->label(__('Attendance reports'))
                        ->columnSpanFull(),
                    Toggle::make('academico.include_takings_in_reports')
                        ->label(__('Include takings in reports'))
                        ->columnSpanFull(),
                    Select::make('first_period')
                        ->label(__('Reports start from period'))
                        ->options(fn (): array => $this->periodOptions()),
                    Select::make('first_external_period')
                        ->label(__('External reports start from period'))
                        ->options(fn (): array => $this->periodOptions()),
                ]),
        ];
    }

    protected function currentValue(string $key): mixed
    {
        if (! in_array($key, self::PERIOD_KEYS, true)) {
            return parent::currentValue($key);
        }

        $periodId = app(Settings::class)->get($key);

        return $periodId && Period::query()->whereKey($periodId)->exists() ? $periodId : null;
    }

    /**
     * @return array<int, string>
     */
    private function periodOptions(): array
    {
        return Period::query()->orderBy('order')->orderBy('id')->pluck('name', 'id')->all();
    }
}
