<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class InstitutionSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = -7;

    public static function getNavigationLabel(): string
    {
        return __('Institution');
    }

    protected function fields(): array
    {
        return [
            Section::make()
                ->columns(2)
                ->schema([
                    TextInput::make('academico.company_name')
                        ->label(__('Name'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('academico.company_id')
                        ->label(__('Tax ID'))
                        ->maxLength(255),
                    TextInput::make('academico.company_address')
                        ->label(__('Address'))
                        ->maxLength(255),
                    TextInput::make('academico.company_phone')
                        ->label(__('Phone'))
                        ->tel()
                        ->maxLength(255),
                    TextInput::make('academico.company_email')
                        ->label(__('Email'))
                        ->email()
                        ->maxLength(255),
                    FileUpload::make('academico.logo')
                        ->label(__('Logo'))
                        ->image()
                        // Filament accepts any image/* type: Laravel's image rule refuses SVG, which can carry scripts
                        ->rule('image')
                        ->disk('public')
                        ->directory('settings')
                        ->visibility('public')
                        ->maxSize(2048),
                ]),
        ];
    }
}
