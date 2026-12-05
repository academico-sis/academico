<?php

namespace App\Filament\Actions;

use App\Models\EnrollmentStatusType;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/**
 * Cancels an invoice, which is kept with its number and payments. Canceling does not change the enrollments it
 * bills by itself: the user chooses whether they get a new status, such as Pending to check them out again.
 */
class CancelInvoiceAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'cancelInvoice';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Cancel the invoice'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('Cancel the invoice?'))
            ->modalDescription(__('A canceled invoice is kept, with its number and its payments, but nothing is owed on it any more. This cannot be undone. To correct an invoice, cancel it, then check out the enrollment again.'))
            ->visible(fn (Invoice $record): bool => ! $record->isCancelled() && (bool) auth()->user()?->can('invoices.edit'))
            ->schema(fn (Invoice $record): array => $record->enrollments()->exists() ? [
                Select::make('enrollment_status_id')
                    ->label(__('New status of the enrollment'))
                    ->helperText(__('Leave empty to keep the status of the enrollment. Choose Pending to check it out again.'))
                    ->options(fn (): array => EnrollmentStatusType::query()
                        ->whereKeyNot(2)
                        ->get()
                        ->mapWithKeys(fn (EnrollmentStatusType $status): array => [$status->id => $status->name])
                        ->all())
                    ->placeholder(__('Keep the current status')),
            ] : [])
            ->action(fn (Invoice $record, array $data) => $record->cancel(
                filled($data['enrollment_status_id'] ?? null) ? (int) $data['enrollment_status_id'] : null,
            ));
    }
}
