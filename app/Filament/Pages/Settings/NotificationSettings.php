<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class NotificationSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = -5;

    public static function getNavigationLabel(): string
    {
        return __('Notifications');
    }

    protected function fields(): array
    {
        return [
            Section::make(__('Students'))
                ->schema([
                    Toggle::make('academico.send_emails_for_absences')
                        ->label(__('Email students and their contacts when they are absent')),
                    TextInput::make('settings.manager_email')
                        ->label(__('Also send absence emails to'))
                        ->helperText(__('Separate several addresses with commas.'))
                        ->maxLength(255),
                    Toggle::make('academico.send_emails_for_results')
                        ->label(__('Email students when their result is published')),
                ]),
            Section::make(__('Staff'))
                ->schema([
                    Toggle::make('academico.send_attendance_reminders')
                        ->label(__('Remind teachers by email of their classes without attendance')),
                ]),
        ];
    }
}
