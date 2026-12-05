<?php

namespace App\Filament\Pages\Settings;

use App\Services\CertificateService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class CertificateSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = -1;

    public static function getNavigationLabel(): string
    {
        return __('Certificates');
    }

    protected function fields(): array
    {
        return [
            Section::make()
                ->columns(2)
                ->schema([
                    Toggle::make('certificates.enabled')
                        ->label(__('Certificates'))
                        ->helperText(__('Staff can download a certificate for enrollments that have a result.'))
                        ->columnSpanFull(),
                    TextInput::make('certificates.title')
                        ->label(__('Title'))
                        ->placeholder(__('Certificate of completion'))
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('certificates.body')
                        ->label(__('Text'))
                        ->placeholder(__('This certifies that {student} has completed the course {course}, a total of {hours} hours.'))
                        ->helperText(__('Available placeholders: :placeholders', ['placeholders' => implode(' ', CertificateService::PLACEHOLDERS)]))
                        ->rows(4)
                        ->columnSpanFull(),
                    TextInput::make('certificates.city')
                        ->label(__('Place of issue'))
                        ->helperText(__('Printed before the date.'))
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('certificates.signer_name')
                        ->label(__('Signer name'))
                        ->maxLength(255),
                    TextInput::make('certificates.signer_function')
                        ->label(__('Signer position'))
                        ->maxLength(255),
                    FileUpload::make('certificates.signature')
                        ->label(__('Signature'))
                        ->image()
                        // Filament accepts any image/* type: Laravel's image rule refuses SVG, which can carry scripts
                        ->rule('image')
                        ->disk('local')
                        ->directory('settings')
                        ->visibility('private')
                        ->maxSize(2048),
                    FileUpload::make('certificates.background')
                        ->label(__('Background image'))
                        ->helperText(__('Covers the whole page, in landscape A4 format.'))
                        ->image()
                        // Filament accepts any image/* type: Laravel's image rule refuses SVG, which can carry scripts
                        ->rule('image')
                        ->disk('local')
                        ->directory('settings')
                        ->visibility('private')
                        ->maxSize(5120),
                ]),
        ];
    }
}
