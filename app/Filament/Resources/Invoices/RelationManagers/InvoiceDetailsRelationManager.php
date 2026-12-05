<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\InvoiceDetail;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The lines of an invoice. They are kept as issued: to correct an invoice, cancel it and check out the enrollment
 * again.
 */
class InvoiceDetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'invoiceDetails';

    public static function getTitle(mixed $ownerRecord, string $pageClass): string
    {
        return __('Products');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Product'))
            ->pluralModelLabel(__('Products'))
            ->columns([
                TextColumn::make('product_name')
                    ->label(__('Product')),
                TextColumn::make('product_code')
                    ->label(__('Code'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quantity')
                    ->label(__('Qty')),
                TextColumn::make('price')
                    ->label(__('Unit Price'))
                    ->money(config('academico.currency_code', 'USD')),
                TextColumn::make('tax_rate')
                    ->label(__('Tax'))
                    ->state(fn (InvoiceDetail $record): string => $record->hasTax() ? $record->tax_name.' '.(float) $record->tax_rate.' %' : '-'),
                TextColumn::make('comment')
                    ->label(__('Comment'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
