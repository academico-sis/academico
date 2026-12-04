<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class RegistrationSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = -3;

    public static function getNavigationLabel(): string
    {
        return __('Registration');
    }

    protected function fields(): array
    {
        return [
            Section::make()
                ->schema([
                    Toggle::make('registration.picture.enabled')
                        ->label(__('Students can upload a picture')),
                    Toggle::make('registration.picture.mandatory')
                        ->label(__('The picture is mandatory')),
                    TextInput::make('registration.terms_url')
                        ->label(__('Terms and conditions URL'))
                        ->url()
                        ->maxLength(255),
                    TextInput::make('registration.rules_url')
                        ->label(__('Institution rules URL'))
                        ->url()
                        ->maxLength(255),
                ]),
        ];
    }
}
