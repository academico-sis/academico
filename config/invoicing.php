<?php

/*
 * Institution settings. These are defaults: the values saved in the Settings area
 * override them (see App\Services\Settings).
 */
return [
    'accounting_enabled' => false,

    /*
     * 'auto' numbers invoices per type and year, 'manual' uses the receipt number entered at checkout.
     */
    'invoice_numbering' => 'auto',

    'allow_empty_payment_methods' => false,

    /*
     * Whether staff can give the Paid status to an enrollment by hand. When off, enrollments become paid
     * only through the payments of their invoices.
     */
    'enrollments_can_be_marked_as_paid_by_hand' => true,

    'skip_invoice_data_step' => false,

    'add_books_to_invoices' => true,

    'invoices_contain_enrollments_only' => false,

    'invoice_footer' => null,
];
