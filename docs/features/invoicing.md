# Invoicing and payments

The checkout turns an enrollment into an invoice, and records what the student paid. Academico keeps the invoices and payments, prints the invoices as PDF, and marks the enrollment as paid once the invoice is paid in full.

Academico is not accounting software: it records what the school billed and received for its courses, so that the secretary knows who has paid. Accounting itself is left to the tools of the school.

## The need

At the front desk, the secretary must bill a student in a minute: the course, perhaps a registration fee and a book, a discount for a sibling, and a payment in cash or by card, sometimes in two parts. The student often needs an invoice with the name of whoever pays, such as a parent or an employer. Later, the school needs to know who still owes money.

## How it works

Checkout is opened from the page of an unpaid enrollment, by users who can edit enrollments. It has three steps.

1. **Cart.** It starts with:
   - the [fees](../glossary.md#invoicing-and-payments) marked as default, such as a registration fee;
   - the enrollment, at its price;
   - the books of the course, when the *Add the course books to the cart at checkout* setting is on (it is by default);
   - the taxes marked as default, computed on the price of the enrollment.

   The secretary can change prices and quantities, add a book, a fee, a discount (a percentage of a line, added as a negative line) or a tax, and, when price categories are on, switch the enrollment to price A, B or C.
2. **Invoice data.** The client is filled in from the student: name, email, phone, ID number and address. The secretary can change it, for example to bill an employer, and chooses the invoice type and date. With manual numbering, the receipt number is entered here.
3. **Payment.** One or more payments, each with a payment method, an amount and a date. The first payment is filled in with the total.

Saving creates the invoice, its lines and its payments. When the payments cover the total, the enrollment becomes *paid*.

Invoices and payments are listed in the *Accounting* menu, which is shown when *Show invoices and payments* is on in the settings. From an invoice, staff can download the PDF, edit the client and the lines, and add or remove payments.

## Rules

- **An enrollment is paid when its invoice is paid in full.** A partial payment leaves the enrollment *pending*.
- **Invoice numbers.** With automatic numbering, invoices are numbered from 1 for each invoice type and each year, and referenced by the name of the type, the year and the number: `FA26-7` is the 7th invoice of type *FA* in 2026. With manual numbering, the reference is the receipt number entered at checkout, for schools whose receipts are numbered outside Academico.
- **The invoice PDF is printed in the institution language,** with the name, address, tax ID and phone of the institution, the footer of the settings, and the notes of the invoice type.
- **Invoices keep what was billed.** Each line stores its name, price and quantity at the time of the checkout: changing the price of a course or a fee later does not change existing invoices.
- **Payment method.** Each payment needs a method, unless *Allow payments without a payment method* is on.

## Price categories

When *Price categories* is on, a course has three prices (A, B and C), and each student can have a category. The price of an enrollment is then the price of the course for the student's category, unless a price was set by hand for this enrollment. This lets a school apply reduced prices to some groups of students without adding a discount at each checkout.

## Scholarships

Scholarships are attached to enrollments from the enrollment page, and listed in the *Finance* menu.

## Edge cases

- Deleting an enrollment deletes its invoice lines, and the invoices left without any line. When *Invoices can be deleted* is off in the settings, invoices are kept once issued, and the enrollments they bill cannot be deleted. See [Enrollments](enrollments.md#deleting-an-enrollment).
- Fees, books, discounts and taxes are lines of the invoice, not separate products with their own status: only enrollments are marked as paid.

## Decisions

- **Paying in several times is one invoice with several payments.** The Backpack versions had *scheduled payments*: installments of an enrollment, each one invoiced on its own, the enrollment being paid with the last one. They could no longer be created in the Filament version, and they doubled the normal path, so they were removed in favour of one invoice that receives several payments. Following the due dates of the installments is not covered.
- **Reductions are discounts.** Coupons could be defined in the settings since 2019, but no checkout ever used them, and the checkout is only used by staff, who apply a discount or enter a negative line instead. They were removed.

## Open questions

- Payments added to an invoice after the checkout do not mark the enrollment as paid, even when they complete the total: the status has to be changed by hand.
- Deleting an invoice does not mark its enrollment as unpaid again.

## In the code

- `App\Filament\Pages\CheckoutPage`: the checkout, and `markPaidProductsIfFullyPaid()`.
- Models: `App\Models\Invoice` (numbering in `setNumber()` and `getInvoiceReferenceAttribute()`), `InvoiceDetail`, `Payment`, `Fee`, `Book`, `Discount`, `Tax`.
- `App\Services\InvoiceService`: the invoice PDF.
- Listeners: `MarkProductsAsUnpaid` (deleted invoices), `DeleteEnrollmentData` (deleted enrollments).
