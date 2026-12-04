<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Locale;

class RegionalSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = -6;

    public static function getNavigationLabel(): string
    {
        return __('Regional settings');
    }

    protected function fields(): array
    {
        return [
            Section::make()
                ->columns(2)
                ->schema([
                    Select::make('academico.locale')
                        ->label(__('Default language'))
                        ->helperText(__('Used for visitors and for emails. Each user can choose their own language.'))
                        ->options(collect(config('app.locales'))
                            ->mapWithKeys(fn (string $locale): array => [$locale => ucfirst(Locale::getDisplayLanguage($locale, $locale))])
                            ->all())
                        ->required(),
                    Select::make('settings.courses_timezone')
                        ->label(__('Timezone'))
                        ->options(array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))
                        ->searchable()
                        ->required(),
                    TextInput::make('academico.currency_code')
                        ->label(__('Currency code'))
                        ->placeholder('EUR')
                        ->required()
                        ->maxLength(3),
                    TextInput::make('academico.currency_symbol')
                        ->label(__('Currency symbol'))
                        ->required()
                        ->maxLength(5),
                    Select::make('academico.currency_position')
                        ->label(__('Currency symbol position'))
                        ->options([
                            'before' => __('Before the amount'),
                            'after' => __('After the amount'),
                        ])
                        ->required(),
                    TimePicker::make('academico.calendar_start')
                        ->label(__('Calendars start at'))
                        ->seconds(false)
                        ->required(),
                ]),
        ];
    }
}
