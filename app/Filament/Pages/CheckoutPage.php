<?php

namespace App\Filament\Pages;

use App\Models\Book;
use App\Models\Comment;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceType;
use App\Models\Payment;
use App\Models\Paymentmethod;
use App\Models\Tax;
use App\Traits\ReportsErrors;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action as PageAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class CheckoutPage extends Page
{
    use ReportsErrors;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.checkout';

    public ?array $data = [];

    public ?Enrollment $enrollment = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('invoices.edit') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('Checkout');
    }

    public function getTitle(): string
    {
        return __('Checkout');
    }

    public function mount(): void
    {
        $products = [];
        $clientData = [];

        // Pre-populate from enrollment
        if ($enrollmentId = request('enrollment_id')) {
            $this->enrollment = Enrollment::with(['student.user', 'student.contacts', 'course.books'])->find($enrollmentId);

            abort_if($this->enrollment && ! $this->enrollment->canBeCheckedOut(), 403);

            if ($this->enrollment) {
                // Add default fees
                foreach (Fee::where('default', 1)->get() as $fee) {
                    $products[] = $this->productLine($fee->name, $fee->product_code, Fee::class, $fee->id, $fee->price);
                }

                // Add the enrollment itself
                $products[] = $this->productLine(
                    $this->enrollment->course->name,
                    $this->enrollment->course->product_code,
                    Enrollment::class,
                    $this->enrollment->id,
                    $this->enrollment->total_price ?? $this->enrollment->course->price ?? 0,
                );

                // Add the discounts of the scholarships of the enrollment, on the enrollment line
                $enrollmentLine = end($products);
                foreach ($this->enrollment->scholarships()->with('discount')->get() as $scholarship) {
                    if ($scholarship->discount) {
                        $products[] = $this->discountLine($scholarship->discount, $enrollmentLine);
                    }
                }

                // Add books if configured
                if (config('invoicing.add_books_to_invoices')) {
                    foreach ($this->enrollment->course->books as $book) {
                        $products[] = $this->productLine($book->name, $book->product_code, Book::class, $book->id, $book->price);
                    }
                }

                // Pre-fill client data
                $student = $this->enrollment->student;
                $user = $student?->user;
                if ($user) {
                    $clientData = [
                        'client_name' => $user->firstname.' '.$user->lastname,
                        'client_email' => $user->email,
                        'client_phone' => $student->phone->first()?->phone_number ?? '',
                        'client_idnumber' => $student->idnumber ?? '',
                        'client_address' => $student->address ?? '',
                    ];
                }
            }
        }

        if (! $this->enrollment) {
            abort(404);
        }

        $this->data = [
            'products' => $products,
            'client_name' => $clientData['client_name'] ?? '',
            'client_email' => $clientData['client_email'] ?? '',
            'client_phone' => $clientData['client_phone'] ?? '',
            'client_idnumber' => $clientData['client_idnumber'] ?? '',
            'client_address' => $clientData['client_address'] ?? '',
            'invoice_type_id' => InvoiceType::first()?->id,
            'date' => now()->format('Y-m-d'),
            'payments' => [['payment_method' => null, 'value' => $this->cartTotalInCents($products) / 100, 'date' => now()->format('Y-m-d')]],
            'add_book' => null,
            'add_fee' => null,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Wizard::make([
                    Wizard\Step::make(__('Cart'))
                        ->icon(Heroicon::OutlinedShoppingCart)
                        ->columns(12)
                        ->afterValidation(function () {
                            $firstPayment = array_key_first($this->data['payments'] ?? []);

                            if ($firstPayment !== null) {
                                $this->data['payments'][$firstPayment]['value'] = $this->cartTotalInCents($this->data['products'] ?? []) / 100;
                            }
                        })
                        ->schema([
                            // Main content — products
                            Section::make(__('Products'))
                                ->columnSpan(8)
                                ->schema([
                                    Repeater::make('products')
                                        ->label(__('Products'))
                                        ->hiddenLabel()
                                        ->schema([
                                            TextInput::make('product_name')
                                                ->label(__('Product'))
                                                ->required()
                                                ->maxLength(255)
                                                ->columnSpan(3),
                                            TextInput::make('quantity')
                                                ->label(__('Qty'))
                                                ->numeric()
                                                ->default(1)
                                                ->minValue(0.01)
                                                ->step(0.01)
                                                ->required()
                                                ->live(onBlur: true)
                                                ->columnSpan(1),
                                            TextInput::make('price')
                                                ->label(__('Unit Price'))
                                                ->numeric()
                                                ->required()
                                                ->step(0.01)
                                                ->live(onBlur: true)
                                                ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                                                ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null)
                                                ->columnSpan(2),
                                            Select::make('tax_id')
                                                ->label(__('Tax'))
                                                ->options(fn (): array => $this->taxes()->mapWithKeys(fn (Tax $tax): array => [$tax->id => $tax->name.' ('.(float) $tax->value.' %)'])->all())
                                                ->placeholder(__('No tax'))
                                                ->exists(Tax::class, 'id')
                                                ->live()
                                                ->columnSpan(2),
                                            TextInput::make('comment')
                                                ->label(__('Comment'))
                                                ->maxLength(255)
                                                ->columnSpan(2),
                                            Hidden::make('product_type'),
                                            Hidden::make('product_id'),
                                            Hidden::make('product_code'),
                                        ])
                                        ->columns(10)
                                        ->defaultItems(1)
                                        ->minItems(1)
                                        ->addActionLabel(__('Add Product'))
                                        ->reorderable(false)
                                        ->extraItemActions([
                                            PageAction::make('addDiscount')
                                                ->label(__('Add discount'))
                                                ->icon(Heroicon::OutlinedReceiptPercent)
                                                ->form([
                                                    Select::make('discount_id')
                                                        ->label(__('Discount'))
                                                        ->options(Discount::pluck('name', 'id'))
                                                        ->required(),
                                                ])
                                                ->action(function (array $data, array $arguments, Repeater $component): void {
                                                    $discount = Discount::find($data['discount_id']);
                                                    if (! $discount) {
                                                        return;
                                                    }

                                                    $items = $component->getRawState();
                                                    $items[] = $this->discountLine($discount, $items[$arguments['item']] ?? []);

                                                    $component->rawState($items);
                                                }),
                                        ]),
                                    Placeholder::make('total')
                                        ->label(__('Total'))
                                        ->content(fn ($get) => $this->getFormattedTotal($get('products') ?? [])),
                                ]),

                            // Sidebar
                            Section::make(__('Add products'))
                                ->columnSpan(4)
                                ->schema([
                                    Select::make('add_book')
                                        ->label(__('Book'))
                                        ->options(fn () => $this->enrollment?->course?->books?->pluck('name', 'id') ?? [])
                                        ->placeholder(__('Select a book'))
                                        ->live()
                                        ->afterStateUpdated(fn ($state, $set, $get) => $this->addBook($state, $set, $get))
                                        ->visible(fn () => $this->enrollment?->course?->books?->isNotEmpty()),
                                    Select::make('add_fee')
                                        ->label(__('Fee'))
                                        ->options(Fee::pluck('name', 'id'))
                                        ->placeholder(__('Select a fee'))
                                        ->live()
                                        ->afterStateUpdated(fn ($state, $set, $get) => $this->addFee($state, $set, $get))
                                        ->visible(fn () => ! config('invoicing.invoices_contain_enrollments_only')),
                                ]),
                        ]),

                    Wizard\Step::make(__('Payment'))
                        ->icon(Heroicon::OutlinedCreditCard)
                        ->columns(12)
                        ->schema([
                            // Main content
                            Section::make(__('Products Summary'))
                                ->columnSpan(8)
                                ->schema([
                                    Placeholder::make('products_summary')
                                        ->label(__('Products Summary'))
                                        ->hiddenLabel()
                                        ->content(fn ($get) => new HtmlString($this->getProductsSummaryHtml($get('products')))),
                                    Repeater::make('payments')
                                        ->label(__('Payments'))
                                        ->schema([
                                            Select::make('payment_method')
                                                ->label(__('Payment Method'))
                                                ->options(Paymentmethod::pluck('name', 'code'))
                                                ->searchable()
                                                ->preload()
                                                ->required(fn (Get $get): bool => ! config('invoicing.allow_empty_payment_methods') && (float) $get('value') > 0),
                                            TextInput::make('value')
                                                ->label(__('Amount'))
                                                ->numeric()
                                                ->required()
                                                ->minValue(0)
                                                ->step(0.01)
                                                ->live(onBlur: true)
                                                ->prefix(config('academico.currency_position') === 'before' ? config('academico.currency_symbol') : null)
                                                ->suffix(config('academico.currency_position') === 'after' ? config('academico.currency_symbol') : null),
                                            DatePicker::make('date')
                                                ->label(__('Date'))
                                                ->default(now()),
                                        ])
                                        ->columns(3)
                                        ->defaultItems(1)
                                        ->addActionLabel(__('Add Payment'))
                                        ->reorderable(false),
                                    Placeholder::make('total_received')
                                        ->label(__('Total received'))
                                        ->content(fn ($get) => $this->getFormattedPaymentTotal($get('payments'))),
                                ]),

                            // Sidebar — Invoice Data
                            Section::make(__('Invoice Data'))
                                ->columnSpan(4)
                                ->collapsed(fn () => config('invoicing.skip_invoice_data_step'))
                                ->schema([
                                    TextInput::make('client_name')
                                        ->label(__('Name'))
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('client_idnumber')
                                        ->label(__('ID Number'))
                                        ->maxLength(255),
                                    TextInput::make('client_address')
                                        ->label(__('Address'))
                                        ->maxLength(255),
                                    TextInput::make('client_email')
                                        ->label(__('Email'))
                                        ->email()
                                        ->maxLength(255),
                                    TextInput::make('client_phone')
                                        ->label(__('Phone'))
                                        ->maxLength(255),
                                    Select::make('invoice_type_id')
                                        ->label(__('Invoice Type'))
                                        ->options(InvoiceType::pluck('name', 'id'))
                                        ->required()
                                        ->exists(InvoiceType::class, 'id')
                                        ->preload(),
                                    DatePicker::make('date')
                                        ->label(__('Date'))
                                        ->default(now())
                                        ->required(),
                                    TextInput::make('receipt_number')
                                        ->label(__('Receipt Number'))
                                        ->maxLength(255)
                                        ->required()
                                        ->unique(Invoice::class, 'receipt_number')
                                        ->visible(fn () => config('invoicing.invoice_numbering') === 'manual'),
                                    TextInput::make('invoice_comment')
                                        ->label(__('Comment'))
                                        ->maxLength(500),
                                ]),
                        ]),
                ])
                    ->submitAction(view('filament.pages.checkout-submit-button')),
            ])
            ->statePath('data');
    }

    public function addBook(?string $bookId, $set, $get): void
    {
        $book = $bookId ? Book::find($bookId) : null;

        if ($book) {
            $set('products', [...($get('products') ?? []), $this->productLine($book->name, $book->product_code, Book::class, $book->id, $book->price)]);
        }

        $set('add_book', null);
    }

    public function addFee(?string $feeId, $set, $get): void
    {
        $fee = $feeId ? Fee::find($feeId) : null;

        if ($fee) {
            $set('products', [...($get('products') ?? []), $this->productLine($fee->name, $fee->product_code, Fee::class, $fee->id, $fee->price)]);
        }

        $set('add_fee', null);
    }

    /**
     * A line of the cart, with the default tax. Prices are given before tax.
     *
     * @return array<string, mixed>
     */
    protected function productLine(string $name, ?string $code, ?string $type, ?int $id, int|float|null $price): array
    {
        return [
            'product_name' => $name,
            'product_code' => $code ?? '',
            'product_type' => $type,
            'product_id' => $id,
            'price' => $price ?? 0,
            'quantity' => 1,
            'tax_id' => $this->taxes()->firstWhere('default', true)?->id,
            'comment' => '',
        ];
    }

    /**
     * A discount on a line of the cart: it applies to the whole line (price times quantity), and is taxed like it.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function discountLine(Discount $discount, array $item): array
    {
        $lineTotal = (float) ($item['price'] ?? 0) * (float) ($item['quantity'] ?? 1);

        return [
            ...$this->productLine($discount->name, null, Discount::class, $discount->id, -round($lineTotal * $discount->value / 100, 2)),
            'tax_id' => $item['tax_id'] ?? null,
        ];
    }

    /**
     * @return Collection<int, Tax>
     */
    protected function taxes(): Collection
    {
        return once(fn (): Collection => Tax::query()->orderBy('name')->get());
    }

    /**
     * The lines of the cart as invoice lines, not saved, so that the cart is computed exactly as the invoice will be.
     *
     * @param  array<array-key, array<string, mixed>>  $products
     * @return Collection<int, InvoiceDetail>
     */
    protected function cartLines(array $products): Collection
    {
        return collect($products)->map(function (array $product): InvoiceDetail {
            $tax = filled($product['tax_id'] ?? null) ? $this->taxes()->firstWhere('id', (int) $product['tax_id']) : null;

            return new InvoiceDetail([
                'product_name' => $product['product_name'] ?? '',
                'product_code' => $product['product_code'] ?? null,
                'product_type' => $product['product_type'] ?? null,
                'product_id' => $product['product_id'] ?? null,
                'price' => (float) ($product['price'] ?? 0),
                'quantity' => (float) ($product['quantity'] ?? 1),
                'tax_rate' => (float) ($tax?->value ?? 0),
                'tax_name' => $tax?->name,
                'comment' => $product['comment'] ?? null,
            ]);
        })->values();
    }

    /**
     * What the client pays for the cart, tax included, in cents.
     *
     * @param  array<array-key, array<string, mixed>>  $products
     */
    protected function cartTotalInCents(array $products): int
    {
        return (int) $this->cartLines($products)->sum(fn (InvoiceDetail $line): int => $line->totalInCents());
    }

    protected function formatAmount(int $cents): string
    {
        $formatted = number_format($cents / 100, 2);

        return config('academico.currency_position') === 'before'
            ? config('academico.currency_symbol').' '.$formatted
            : $formatted.' '.config('academico.currency_symbol');
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $products
     */
    protected function getFormattedTotal(array $products): string
    {
        $lines = $this->cartLines($products);
        $total = $this->formatAmount((int) $lines->sum(fn (InvoiceDetail $line): int => $line->totalInCents()));
        $tax = (int) $lines->sum(fn (InvoiceDetail $line): int => $line->taxInCents());

        if ($tax === 0) {
            return $total;
        }

        return $total.' ('.__('including :amount of tax', ['amount' => $this->formatAmount($tax)]).')';
    }

    protected function getFormattedPaymentTotal(?array $payments = null): string
    {
        $payments = $payments ?? $this->data['payments'] ?? [];

        return $this->formatAmount((int) collect($payments)->sum(fn ($payment): int => (int) round((float) ($payment['value'] ?? 0) * 100)));
    }

    protected function getProductsSummaryHtml(?array $products = null): string
    {
        $lines = $this->cartLines($products ?? $this->data['products'] ?? []);
        $hasTaxes = $lines->contains(fn (InvoiceDetail $line): bool => $line->hasTax());

        $rows = '';
        foreach ($lines as $line) {
            $rows .= "<tr><td class='px-3 py-2'>".e($line->product_name).'</td>'
                ."<td class='px-3 py-2 text-right'>".e((float) $line->quantity).'</td>'
                ."<td class='px-3 py-2 text-right'>".$this->formatAmount((int) round($line->price * 100)).'</td>'
                .($hasTaxes ? "<td class='px-3 py-2 text-right'>".($line->hasTax() ? e((float) $line->tax_rate.' %') : '').'</td>' : '')
                ."<td class='px-3 py-2 text-right'>".$this->formatAmount($line->subtotalInCents()).'</td></tr>';

            if (filled($line->comment)) {
                $rows .= "<tr><td colspan='".($hasTaxes ? 5 : 4)."' class='px-3 pb-2 text-sm text-gray-500'>".e($line->comment).'</td></tr>';
            }
        }

        $columns = $hasTaxes ? 4 : 3;
        $totals = '';

        if ($hasTaxes) {
            $totals .= '<tr><td colspan="'.$columns.'" class="px-3 py-2 text-right">'.__('Total excl. tax').'</td>'
                .'<td class="px-3 py-2 text-right">'.$this->formatAmount((int) $lines->sum(fn (InvoiceDetail $line): int => $line->subtotalInCents())).'</td></tr>'
                .'<tr><td colspan="'.$columns.'" class="px-3 py-2 text-right">'.__('Tax').'</td>'
                .'<td class="px-3 py-2 text-right">'.$this->formatAmount((int) $lines->sum(fn (InvoiceDetail $line): int => $line->taxInCents())).'</td></tr>';
        }

        $totals .= '<tr class="border-t font-bold"><td colspan="'.$columns.'" class="px-3 py-2 text-right">'.($hasTaxes ? __('Total incl. tax') : __('Total')).'</td>'
            .'<td class="px-3 py-2 text-right">'.$this->formatAmount((int) $lines->sum(fn (InvoiceDetail $line): int => $line->totalInCents())).'</td></tr>';

        return '<table class="w-full text-sm">'
            .'<thead><tr class="border-b">'
            .'<th class="px-3 py-2 text-left">'.__('Product').'</th>'
            .'<th class="px-3 py-2 text-right">'.__('Qty').'</th>'
            .'<th class="px-3 py-2 text-right">'.($hasTaxes ? __('Price excl. tax') : __('Unit Price')).'</th>'
            .($hasTaxes ? '<th class="px-3 py-2 text-right">'.__('Tax').'</th>' : '')
            .'<th class="px-3 py-2 text-right">'.($hasTaxes ? __('Total excl. tax') : __('Total')).'</th>'
            .'</tr></thead>'
            .'<tbody>'.$rows.'</tbody>'
            .'<tfoot>'.$totals.'</tfoot>'
            .'</table>';
    }

    /**
     * Checks that the form cannot express: the cart bills this enrollment, once, and the payments do not exceed
     * the total, since Academico does not keep credit for a client.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    protected function validateCart(array $data): void
    {
        $enrollmentLines = collect($data['products'] ?? [])
            ->filter(fn (array $product): bool => ($product['product_type'] ?? null) === Enrollment::class);

        if ($enrollmentLines->count() !== 1 || (int) $enrollmentLines->first()['product_id'] !== $this->enrollment->id) {
            throw ValidationException::withMessages([
                'data.products' => __('The cart must contain the enrollment, once.'),
            ]);
        }

        $paidInCents = (int) collect($data['payments'] ?? [])->sum(fn (array $payment): int => (int) round((float) ($payment['value'] ?? 0) * 100));

        if ($paidInCents > $this->cartTotalInCents($data['products'])) {
            throw ValidationException::withMessages([
                'data.payments' => __('The payments cannot exceed the total of the invoice.'),
            ]);
        }
    }

    public function submit(): void
    {
        $data = $this->form->getState();

        $this->validateCart($data);

        try {
            $invoice = DB::transaction(function () use ($data) {
                // the enrollment is locked, so that two checkouts at the same time cannot both invoice it
                $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($this->enrollment->id);

                if (! $enrollment->canBeCheckedOut()) {
                    throw new \DomainException('The enrollment #'.$enrollment->id.' cannot be checked out.');
                }

                // 1. Create the Invoice
                $invoice = Invoice::create([
                    'client_name' => $data['client_name'],
                    'client_idnumber' => $data['client_idnumber'] ?? null,
                    'client_address' => $data['client_address'] ?? null,
                    'client_email' => $data['client_email'] ?? null,
                    'client_phone' => $data['client_phone'] ?? null,
                    'invoice_type_id' => $data['invoice_type_id'],
                    'receipt_number' => $data['receipt_number'] ?? null,
                    'date' => Carbon::parse($data['date']),
                ]);

                $invoice->setNumber();

                // 2. Create the lines, with the name and rate of their tax
                foreach ($this->cartLines($data['products']) as $line) {
                    $line->invoice_id = $invoice->id;
                    $line->save();
                }

                // 3. Create Payment records
                foreach ($data['payments'] ?? [] as $payment) {
                    if (empty($payment['value']) || $payment['value'] <= 0) {
                        continue;
                    }

                    Payment::create([
                        'responsable_id' => Auth::id(),
                        'invoice_id' => $invoice->id,
                        'payment_method' => $payment['payment_method'] ?? null,
                        'value' => $payment['value'],
                        'date' => $payment['date'] ? Carbon::parse($payment['date']) : now(),
                    ]);
                }

                // 4. Optional comment
                if (! empty($data['invoice_comment'])) {
                    Comment::create([
                        'body' => $data['invoice_comment'],
                        'commentable_id' => $invoice->id,
                        'commentable_type' => Invoice::class,
                        'author_id' => Auth::id(),
                    ]);
                }

                // 5. The status of the invoice, and of the enrollment, follows its payments
                $invoice->refresh()->refreshStatus();

                return $invoice;
            });

            Notification::make()
                ->title(__('Invoice created successfully'))
                ->success()
                ->send();

            if ($this->enrollment) {
                $this->redirect(route('filament.admin.resources.enrollments.view', $this->enrollment));
            } else {
                $this->redirect(route('filament.admin.resources.invoices.view', $invoice));
            }
        } catch (\Throwable $e) {
            $this->reportError($e, 'CheckoutPage::submit', [
                'enrollment_id' => $this->enrollment?->id,
            ]);

            Notification::make()
                ->title(__('An error occurred while creating the invoice.'))
                ->danger()
                ->send();
        }
    }
}
