<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Paymentmethod;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The payments of an invoice. Users who can edit invoices record, correct or remove them, from the invoice page,
 * as long as the invoice is not canceled; payments can never exceed what the invoice bills.
 */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(mixed $ownerRecord, string $pageClass): string
    {
        return __('Payments');
    }

    public function isReadOnly(): bool
    {
        /** @var Invoice $invoice */
        $invoice = $this->getOwnerRecord();

        return $invoice->isCancelled() || ! auth()->user()?->can('invoices.edit');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Payment'))
            ->pluralModelLabel(__('Payments'))
            ->columns([
                TextColumn::make('date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('paymentmethod.name')
                    ->label(__('Payment Method')),
                TextColumn::make('value')
                    ->label(__('Amount'))
                    ->money(config('academico.currency_code', 'USD')),
                TextColumn::make('comment')
                    ->label(__('Comment'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->fillForm(fn (): array => [
                        'value' => max(0, $this->getOwnerRecord()->remainingInCents()) / 100,
                        'date' => now()->toDateString(),
                    ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var Invoice $invoice */
        $invoice = $this->getOwnerRecord();

        return $schema->components(self::paymentFields($invoice));
    }

    /**
     * The fields of a payment of the invoice. The amount cannot exceed what remains to be paid: Academico does not
     * keep credit for a client, so an overpayment could not be accounted for.
     *
     * @return list<Component>
     */
    public static function paymentFields(Invoice $invoice): array
    {
        return [
            Select::make('payment_method')
                ->label(__('Payment Method'))
                ->options(Paymentmethod::pluck('name', 'code'))
                ->required(fn (): bool => ! config('invoicing.allow_empty_payment_methods'))
                ->searchable()
                ->preload(),
            TextInput::make('value')
                ->label(__('Amount'))
                ->numeric()
                ->required()
                ->minValue(0.01)
                ->step(0.01)
                ->rule(fn (mixed $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($invoice, $record): void {
                    $ignoredPayment = $record instanceof Payment ? $record : null;

                    if ((int) round((float) $value * 100) > $invoice->remainingInCents($ignoredPayment)) {
                        $fail(__('The payments cannot exceed the total of the invoice.'));
                    }
                })
                ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null),
            DatePicker::make('date')
                ->label(__('Date'))
                ->default(now())
                ->required(),
            TextInput::make('comment')
                ->label(__('Comment'))
                ->maxLength(255),
        ];
    }
}
