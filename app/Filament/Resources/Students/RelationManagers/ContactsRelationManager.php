<?php

namespace App\Filament\Resources\Students\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContactsRelationManager extends RelationManager
{
    protected static string $relationship = 'contacts';

    public static function getTitle(mixed $ownerRecord, string $pageClass): string
    {
        return __('Contacts');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('firstname')
                    ->label(__('First name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('lastname')
                    ->label(__('Last name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('idnumber')
                    ->label(__('ID Number'))
                    ->nullable(),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->email()
                    ->nullable(),
                TextInput::make('address')
                    ->label(__('Address'))
                    ->nullable(),
                Select::make('relationship_id')
                    ->label(__('Relationship'))
                    ->relationship('relationship', 'name')
                    ->preload()
                    ->nullable(),
                Select::make('profession_id')
                    ->label(__('Profession'))
                    ->relationship('profession', 'name')
                    ->preload()
                    ->searchable()
                    ->nullable(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Contact'))
            ->pluralModelLabel(__('Contacts'))
            ->columns([
                TextColumn::make('firstname')
                    ->label(__('First name'))
                    ->searchable(),
                TextColumn::make('lastname')
                    ->label(__('Last name'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('Email')),
                TextColumn::make('relationship.name')
                    ->label(__('Relationship')),
                TextColumn::make('phone.phone_number')
                    ->label(__('Phone'))
                    ->badge(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
