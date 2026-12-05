<?php

namespace App\Filament\Resources\Enrollments\Pages;

use App\Filament\Actions\DownloadCertificateAction;
use App\Filament\Actions\DownloadResultAction;
use App\Filament\Pages\CheckoutPage;
use App\Filament\Pages\GradeEdit;
use App\Filament\Pages\SkillEvaluationPage;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Enrollments\RelationManagers\EnrollmentCommentsRelationManager;
use App\Filament\Resources\Enrollments\RelationManagers\ScholarshipsRelationManager;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class ViewEnrollment extends ViewRecord
{
    protected static string $resource = EnrollmentResource::class;

    /**
     * Canceled and refunded enrollments no longer owe anything: changing the status to one of them offers to cancel
     * their invoices. Transferred enrollments keep them, since the payment usually follows the student.
     *
     * @var list<int>
     */
    private const STATUSES_THAT_CANCEL_INVOICES = [3, 5];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkout')
                ->label(__('Checkout enrollment'))
                ->icon('heroicon-o-shopping-cart')
                ->color('success')
                ->url(CheckoutPage::getUrl(['enrollment_id' => $this->record->id]))
                ->visible(fn (): bool => $this->record->canBeCheckedOut() && (bool) auth()->user()?->can('invoices.edit')),

            Action::make('add_payment')
                ->label(__('Add a payment'))
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn (): bool => $this->record->openInvoice() !== null && (bool) auth()->user()?->can('invoices.edit'))
                ->modalDescription(fn (): string => __('The payment is recorded on the invoice :reference.', ['reference' => (string) $this->record->openInvoice()?->invoice_reference]))
                ->fillForm(fn (): array => [
                    'value' => max(0, (int) $this->record->openInvoice()?->remainingInCents()) / 100,
                    'date' => now()->toDateString(),
                ])
                ->schema(fn (): array => ($openInvoice = $this->record->openInvoice()) ? PaymentsRelationManager::paymentFields($openInvoice) : [])
                ->action(function (array $data): void {
                    $this->record->openInvoice()?->payments()->create([
                        ...$data,
                        'responsable_id' => auth()->id(),
                    ]);
                    $this->record->refresh();
                    $this->refreshFormData(['status_id']);
                }),

            Action::make('edit_price')
                ->label(__('Price'))
                ->icon('heroicon-o-currency-dollar')
                ->visible(fn (): bool => EnrollmentResource::canEdit($this->record))
                ->fillForm(fn () => ['total_price' => $this->record->total_price])
                ->form([
                    TextInput::make('total_price')
                        ->label(__('Price'))
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->step(0.01)
                        ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                        ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null),
                ])
                ->action(function (array $data) {
                    $this->record->update(['total_price' => $data['total_price']]);
                    $this->refreshFormData(['total_price']);
                }),

            Action::make('edit_status')
                ->label(__('Status'))
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (): bool => EnrollmentResource::canEdit($this->record))
                ->fillForm(fn () => ['status_id' => $this->record->status_id, 'cancel_invoices' => true])
                ->form([
                    Select::make('status_id')
                        ->label(__('Status'))
                        ->relationship('enrollmentStatus', 'name', modifyQueryUsing: fn (Builder $query): Builder => $this->canBeMarkedAsPaidByHand()
                            ? $query
                            : $query->whereKeyNot(2))
                        ->required()
                        ->preload()
                        ->live(),
                    Toggle::make('cancel_invoices')
                        ->label(__('Also cancel the invoices of the enrollment'))
                        ->helperText(__('Their payments are kept. Turn this off to keep the invoices, for example when the school keeps what was paid.'))
                        ->visible(fn (Get $get): bool => in_array((int) $get('status_id'), self::STATUSES_THAT_CANCEL_INVOICES, true)
                            && (bool) auth()->user()?->can('invoices.edit')
                            && $this->record->activeInvoices()->isNotEmpty()),
                ])
                ->action(function (array $data) {
                    if ((int) $data['status_id'] === 2 && ! $this->canBeMarkedAsPaidByHand()) {
                        throw ValidationException::withMessages(['mountedActions.0.data.status_id' => __('Enrollments are marked as paid by their payments.')]);
                    }

                    DB::transaction(function () use ($data): void {
                        $this->record->update(['status_id' => $data['status_id']]);

                        if (in_array((int) $data['status_id'], self::STATUSES_THAT_CANCEL_INVOICES, true)
                            && ($data['cancel_invoices'] ?? false)
                            && auth()->user()?->can('invoices.edit')) {
                            $this->record->cancelInvoices();
                        }
                    });
                    $this->refreshFormData(['status_id']);
                }),

            Action::make('change_course')
                ->label(__('Change course'))
                ->icon('heroicon-o-academic-cap')
                ->visible(fn (): bool => EnrollmentResource::canEdit($this->record))
                ->url(EnrollmentResource::getUrl('change-course', ['record' => $this->record])),

            DeleteAction::make()
                ->modalHeading(__('Delete the enrollment for good?'))
                ->modalDescription(__('The enrollment is deleted for good, with its attendance and its module enrollments. This cannot be undone. To keep a record of a student who stopped coming or was refunded, change the status of the enrollment to Canceled, Transferred or Refund instead.'))
                ->successRedirectUrl(EnrollmentResource::getUrl('index')),
        ];
    }

    /**
     * Unless the settings allow it, an enrollment only becomes paid through the payments of its invoices. An
     * enrollment that is already paid keeps the choice, so that its status can be shown in the form.
     */
    private function canBeMarkedAsPaidByHand(): bool
    {
        return config('invoicing.enrollments_can_be_marked_as_paid_by_hand') || (int) $this->record->status_id === 2;
    }

    protected function getInvoicesHtml(): string
    {
        $enrollment = $this->getRecord();
        $invoices = $enrollment->invoices()->unique('id');

        if ($invoices->isEmpty()) {
            return '<p class="text-sm text-gray-500">'.__('No invoices').'</p>';
        }

        $currencySymbol = config('academico.currency_symbol', '€');
        $currencyBefore = config('academico.currency_position') === 'before';
        $formatCurrency = fn ($value) => $currencyBefore
            ? $currencySymbol.' '.number_format((float) $value, 2)
            : number_format((float) $value, 2).' '.$currencySymbol;

        $rows = '';
        foreach ($invoices as $invoice) {
            $invoice->load(['invoiceDetails', 'payments', 'invoiceType']);
            $ref = e($invoice->invoice_reference);
            $date = $invoice->date?->format('d/m/Y') ?? '-';
            $status = '<span class="text-xs font-medium">'.e($invoice->status_label).'</span>';
            $total = $formatCurrency($invoice->totalPrice());
            $paid = $formatCurrency($invoice->paidTotal());
            $balance = $invoice->balance;
            $balanceFormatted = $formatCurrency($balance);
            $balanceColor = match (true) {
                $invoice->isCancelled() => 'text-gray-500 line-through',
                $balance > 0 => 'text-danger-600 dark:text-danger-400',
                default => 'text-success-600 dark:text-success-400',
            };

            $refCell = '<a href="'.e(InvoiceResource::getUrl('view', ['record' => $invoice])).'" class="text-primary-600 hover:underline dark:text-primary-400">'.$ref.'</a>';

            $rows .= '<tr class="border-b border-gray-200 dark:border-gray-700">'
                .'<td class="px-3 py-2">'.$refCell.'</td>'
                .'<td class="px-3 py-2">'.$date.'</td>'
                .'<td class="px-3 py-2">'.$status.'</td>'
                .'<td class="px-3 py-2 text-right">'.$total.'</td>'
                .'<td class="px-3 py-2 text-right">'.$paid.'</td>'
                .'<td class="px-3 py-2 text-right '.$balanceColor.'">'.$balanceFormatted.'</td>'
                .'</tr>';
        }

        return '<table class="w-full text-sm">'
            .'<thead><tr class="border-b border-gray-300 dark:border-gray-600">'
            .'<th class="px-3 py-2 text-left font-medium">'.__('Invoice #').'</th>'
            .'<th class="px-3 py-2 text-left font-medium">'.__('Date').'</th>'
            .'<th class="px-3 py-2 text-left font-medium">'.__('Status').'</th>'
            .'<th class="px-3 py-2 text-right font-medium">'.__('Total').'</th>'
            .'<th class="px-3 py-2 text-right font-medium">'.__('Paid').'</th>'
            .'<th class="px-3 py-2 text-right font-medium">'.__('Balance').'</th>'
            .'</tr></thead>'
            .'<tbody>'.$rows.'</tbody>'
            .'</table>';
    }

    public function content(Schema $schema): Schema
    {
        $ownerRecord = $this->getRecord();
        $livewireData = ['ownerRecord' => $ownerRecord, 'pageClass' => static::class];

        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        $this->getInfolistContentComponent()
                            ->columnSpan(1),
                        Grid::make(1)
                            ->schema([
                                Tabs::make()
                                    ->tabs([
                                        Tab::make(__('Result & Evaluation'))
                                            ->icon('heroicon-o-trophy')
                                            ->schema([
                                                Actions::make([
                                                    Action::make('edit_grades')
                                                        ->label(__('Manage Grades'))
                                                        ->icon('heroicon-o-pencil-square')
                                                        ->size('sm')
                                                        ->url(GradeEdit::getUrl(['courseId' => $ownerRecord->course_id]))
                                                        ->visible($ownerRecord->course?->evaluationType?->gradeTypes()?->count() > 0 && Gate::allows('edit-course-grades', $ownerRecord->course)),
                                                    Action::make('edit_skills')
                                                        ->label(__('Evaluate Skills'))
                                                        ->icon('heroicon-o-star')
                                                        ->size('sm')
                                                        ->url(SkillEvaluationPage::getUrl(['courseId' => $ownerRecord->course_id]))
                                                        ->visible($ownerRecord->course?->evaluationType?->skills()?->count() > 0 && Gate::allows('edit-course-grades', $ownerRecord->course)),
                                                    DownloadResultAction::make()
                                                        ->record($ownerRecord)
                                                        ->size('sm'),
                                                    DownloadCertificateAction::make()
                                                        ->record($ownerRecord)
                                                        ->size('sm'),
                                                ])->key('evaluationActions'),
                                                TextEntry::make('result.result_name.name')
                                                    ->label(__('Result'))
                                                    ->badge()
                                                    ->color($ownerRecord->result?->result_name?->color ? Color::hex($ownerRecord->result->result_name->color) : null)
                                                    ->state($ownerRecord->result?->result_name?->name)
                                                    ->placeholder('-'),
                                                TextEntry::make('total_grade')
                                                    ->label(__('Total'))
                                                    ->state($ownerRecord->grades->isEmpty() ? null : (string) $ownerRecord->grades->sum('grade'))
                                                    ->placeholder('-')
                                                    ->visible($ownerRecord->course?->evaluationType?->gradeTypes()?->count() > 0),
                                                TextEntry::make('result_comments')
                                                    ->label(__('Comments'))
                                                    ->state($ownerRecord->result?->comments?->pluck('body')->implode("\n"))
                                                    ->placeholder('-'),
                                            ]),
                                        Tab::make(__('Comments'))
                                            ->icon('heroicon-o-chat-bubble-left-right')
                                            ->schema([
                                                Livewire::make(EnrollmentCommentsRelationManager::class, [
                                                    ...$livewireData,
                                                    ...EnrollmentCommentsRelationManager::getDefaultProperties(),
                                                ])->key('comments'),
                                            ]),
                                    ]),
                                Tabs::make()
                                    ->tabs([
                                        Tab::make(__('Invoices'))
                                            ->icon('heroicon-o-document-text')
                                            ->visible(fn (): bool => (bool) auth()->user()?->can('invoices.view'))
                                            ->schema([
                                                Placeholder::make('invoices_list')
                                                    ->label(__('Invoices'))
                                                    ->hiddenLabel()
                                                    ->content(fn () => new HtmlString($this->getInvoicesHtml())),
                                            ]),
                                        Tab::make(__('Books'))
                                            ->icon('heroicon-o-book-open')
                                            ->schema([
                                                TextEntry::make('books')
                                                    ->label(__('Books'))
                                                    ->badge()
                                                    ->state($ownerRecord->course?->books?->pluck('name')->toArray() ?? [])
                                                    ->placeholder(__('No books assigned')),
                                            ]),
                                        Tab::make(__('Scholarships'))
                                            ->icon('heroicon-o-academic-cap')
                                            ->schema([
                                                Livewire::make(ScholarshipsRelationManager::class, [
                                                    ...$livewireData,
                                                    ...ScholarshipsRelationManager::getDefaultProperties(),
                                                ])->key('scholarships'),
                                            ]),
                                    ]),
                            ])
                            ->columnSpan(1),
                    ]),
            ]);
    }
}
