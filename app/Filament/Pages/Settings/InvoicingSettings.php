<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class InvoicingSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = -2;

    public static function getNavigationLabel(): string
    {
        return __('Invoicing');
    }

    protected function fields(): array
    {
        return [
            Section::make()
                ->schema([
                    Toggle::make('invoicing.accounting_enabled')
                        ->label(__('Show invoices and payments')),
                    Select::make('invoicing.invoice_numbering')
                        ->label(__('Invoice numbering'))
                        ->options([
                            'auto' => __('Automatic, per invoice type and year'),
                            'manual' => __('Manual, with the receipt number entered at checkout'),
                        ])
                        ->required(),
                    Toggle::make('invoicing.allow_scheduled_payments')
                        ->label(__('Scheduled payments')),
                    Toggle::make('invoicing.price_categories_enabled')
                        ->label(__('Price categories')),
                    Toggle::make('invoicing.add_books_to_invoices')
                        ->label(__('Add the course books to the cart at checkout')),
                    Toggle::make('invoicing.invoices_contain_enrollments_only')
                        ->label(__('Invoices only contain enrollments')),
                    Toggle::make('invoicing.allow_empty_payment_methods')
                        ->label(__('Allow payments without a payment method')),
                    Toggle::make('invoicing.adding_scholarship_marks_as_paid')
                        ->label(__('Adding a scholarship marks the enrollment as paid')),
                    Toggle::make('invoicing.skip_invoice_data_step')
                        ->label(__('Collapse the invoice data at checkout')),
                    Textarea::make('invoicing.invoice_footer')
                        ->label(__('Invoice footer'))
                        ->rows(3),
                ]),
        ];
    }
}
