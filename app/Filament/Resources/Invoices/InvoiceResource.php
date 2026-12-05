<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Actions\CancelInvoiceAction;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\InvoiceDetailsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Models\Invoice;
use App\Services\InvoiceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 380;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('invoices.view') ?? false;
    }

    /** Invoices are kept as issued: they are canceled rather than changed or deleted */
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $action = $action instanceof UnitEnum ? ($action instanceof BackedEnum ? $action->value : $action->name) : $action;

        if (in_array($action, ['create', 'update', 'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny', 'replicate'], true)) {
            return Response::deny();
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('invoicing.accounting_enabled');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Accounting');
    }

    public static function getModelLabel(): string
    {
        return __('Invoice');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Invoices');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['invoiceType', 'payments', 'invoiceDetails']);
    }

    public static function infolist(Schema $schema): Schema
    {
        $currencySymbol = config('academico.currency_symbol');
        $currencyPosition = config('academico.currency_position');
        $formatCurrency = fn ($value) => $currencyPosition === 'before'
            ? $currencySymbol.' '.number_format((float) $value, 2)
            : number_format((float) $value, 2).' '.$currencySymbol;

        return $schema
            ->components([
                Section::make(__('Invoice Summary'))
                    ->columns(3)
                    ->schema([
                        TextEntry::make('invoice_reference')
                            ->label(__('Invoice #')),
                        TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (Invoice $record): string => $record->status_label)
                            ->color(fn (Invoice $record): string => Invoice::statusColor($record->status)),
                        TextEntry::make('date')
                            ->label(__('Date'))
                            ->date(),
                        TextEntry::make('client_name')
                            ->label(__('Client')),
                        TextEntry::make('subtotal')
                            ->label(__('Total excl. tax'))
                            ->state(fn (Invoice $record) => $formatCurrency($record->subtotalInCents() / 100))
                            ->visible(fn (Invoice $record): bool => $record->hasTaxes()),
                        TextEntry::make('taxes')
                            ->label(__('Tax'))
                            ->state(fn (Invoice $record): array => array_map(
                                fn (array $tax): string => $tax['name'].' '.(float) $tax['rate'].' % : '.$formatCurrency($tax['amount'] / 100),
                                $record->taxBreakdown(),
                            ))
                            ->listWithLineBreaks()
                            ->visible(fn (Invoice $record): bool => $record->hasTaxes()),
                        TextEntry::make('total_price_computed')
                            ->label(fn (Invoice $record): string => $record->hasTaxes() ? __('Total incl. tax') : __('Total'))
                            ->state(fn (Invoice $record) => $formatCurrency($record->totalPrice())),
                        TextEntry::make('paid_total')
                            ->label(__('Total Received'))
                            ->state(fn (Invoice $record) => $formatCurrency($record->paidTotal())),
                        TextEntry::make('balance')
                            ->label(__('Balance'))
                            ->state(fn (Invoice $record) => $formatCurrency($record->balance))
                            ->color(fn (Invoice $record) => $record->balance > 0 ? 'danger' : 'success'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Mobile: stacked invoice info
                TextColumn::make('mobile_invoice')
                    ->label(__('Invoice'))
                    ->state(fn ($record) => $record->invoice_reference.' · '.$record->invoiceType?->name)
                    ->description(fn ($record) => $record->client_name.' · '.$record->date?->isoFormat('ll'))
                    ->searchable(query: fn ($query, $search) => $query->where('client_name', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%"))
                    ->wrap()
                    ->hiddenFrom('md'),
                // Desktop columns
                TextColumn::make('invoice_reference')
                    ->label(__('Invoice #'))
                    ->searchable(['reference'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('id', $direction))
                    ->visibleFrom('md'),
                TextColumn::make('invoiceType.name')
                    ->label(__('Type'))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('client_name')
                    ->label(__('Client'))
                    ->wrap()
                    ->width('160px')
                    ->searchable()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('client_idnumber')
                    ->label(__('ID Number'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('lg'),
                TextColumn::make('client_email')
                    ->label(__('Email'))
                    ->wrap()
                    ->width('180px')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('lg'),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (Invoice $record): string => $record->status_label)
                    ->color(fn (Invoice $record): string => Invoice::statusColor($record->status)),
                TextColumn::make('total')
                    ->label(__('Total'))
                    ->state(fn (Invoice $record): float => $record->totalPrice())
                    ->formatStateUsing(function ($state) {
                        $symbol = config('academico.currency_symbol');
                        $position = config('academico.currency_position');

                        return $position === 'before'
                            ? $symbol.' '.number_format($state, 2)
                            : number_format($state, 2).' '.$symbol;
                    }),
                TextColumn::make('balance')
                    ->label(__('Balance'))
                    ->sortable(false)
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->formatStateUsing(function ($state) {
                        $symbol = config('academico.currency_symbol');
                        $position = config('academico.currency_position');

                        return $position === 'before'
                            ? $symbol.' '.number_format($state, 2)
                            : number_format($state, 2).' '.$symbol;
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filter::make('date')
                    ->form([
                        DatePicker::make('from')->label(__('From')),
                        DatePicker::make('until')->label(__('Until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('date', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('date', '<=', $date));
                    }),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(Invoice::statusLabels()),
                SelectFilter::make('invoice_type_id')
                    ->relationship('invoiceType', 'name')
                    ->label(__('Invoice Type'))
                    ->preload(),
            ])
            ->recordActions([
                Action::make('download_pdf')
                    ->label(__('PDF'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (Invoice $record): StreamedResponse => app(InvoiceService::class)->download($record)),
                ActionGroup::make([
                    CancelInvoiceAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            InvoiceDetailsRelationManager::class,
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }
}
