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
            Section::make(__('Deleting records'))
                ->schema([
                    Toggle::make('settings.enrollments_can_be_deleted')
                        ->label(__('Enrollments can be deleted'))
                        ->helperText(__('When this is off, enrollments are kept for the record: change their status to Canceled, Transferred or Refund instead.')),
                    Toggle::make('settings.invoices_can_be_deleted')
                        ->label(__('Invoices can be deleted'))
                        ->helperText(__('When this is off, invoices are kept once they are issued, and so are the enrollments they bill.')),
                ]),
            Section::make(__('Reports'))
                ->columns(2)
                ->schema([
                    Toggle::make('settings.attendance_reports_enabled')
                        ->label(__('Attendance reports'))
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
