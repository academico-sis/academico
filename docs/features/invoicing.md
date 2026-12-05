# Invoicing and payments

The checkout turns an enrollment into an invoice, and records what the student paid. Academico keeps the invoices and payments, prints the invoices as PDF, and marks the enrollment as paid once its invoice is paid in full.

Academico is not accounting software: it records what the school billed and received for its courses, so that the secretary knows who has paid. Accounting itself is left to the tools of the school.

## The need

At the front desk, the secretary must bill a student in a minute: the course, perhaps a registration fee and a book, a discount for a sibling, and a payment in cash or by card, sometimes in two parts. The student often needs an invoice with the name of whoever pays, such as a parent or an employer. Later, the school needs to know who still owes money.

## How it works

Checkout is opened from the page of a pending enrollment that has no invoice yet (or only canceled ones), by users who can edit invoices (`invoices.edit`). Enrollments in a module are invoiced with their parent course. It has three steps.

1. **Cart.** It starts with:
   - the [fees](../glossary.md#invoicing-and-payments) marked as default, such as a registration fee;
   - the enrollment, at its price;
   - the books of the course, when the *Add the course books to the cart at checkout* setting is on (it is by default).

   Each line has a tax, the default tax when there is one. The secretary can change prices, quantities and taxes, and add a book, a fee or a discount (a percentage of a line, price times quantity, added as a negative line with the tax of that line). The cart shows the total, and the tax it includes. The cart must contain the enrollment.
2. **Invoice data.** The client is filled in from the student: name, email, phone, ID number and address. The secretary can change it, for example to bill an employer, and chooses the invoice type and date. With manual numbering, the receipt number is entered here: it is required, and must not be used by another invoice.
3. **Payment.** One or more payments, each with a payment method, an amount and a date. The first payment is filled in with the total; the secretary lowers it when the student pays a deposit.

Everything is checked again when the checkout is saved. Saving creates the invoice, its lines and its payments, and gives the invoice its number.

While the invoice is not paid in full, the enrollment page shows *Add a payment*, for users who can edit invoices: the payment is recorded on the invoice, and is filled in with what remains to be paid.

Invoices and payments are listed in the *Accounting* menu, which is shown when *Show invoices and payments* is on in the settings. Users who can view invoices (`invoices.view`) see them, their payments and their PDF; users who can edit invoices (`invoices.edit`) also add, correct or remove payments, and cancel invoices. Administrators and secretaries have both permissions by default.

## Invoice statuses

| Status | Meaning |
|---|---|
| Unpaid | Nothing was paid yet. |
| Partially paid | The payments cover part of the total. |
| Paid | The payments cover the total. An invoice of 0, such as a course given for free, is paid. |
| Canceled | Nothing is owed on the invoice any more. It keeps its number and its payments. |

The status of an invoice follows its payments: it is computed again each time a payment is added, corrected or removed. Only the cancellation is chosen by hand.

## Rules

- **An enrollment is paid when its invoices are paid in full.** Each time the status of an invoice changes, its pending or paid enrollments become *paid* when all their invoices that are not canceled are paid, and *pending* otherwise. Canceled, transferred and refunded enrollments are never changed by a payment.
- **An enrollment is invoiced once.** Checkout is not offered for an enrollment that has an invoice that is not canceled: further payments go to that invoice.
- **Payments never exceed the total of the invoice.** Academico does not keep credit for a client, so an overpayment could not be accounted for.
- **Amounts are added up in cents**, so that an invoice paid to the cent has a balance of exactly 0.
- **Invoices are kept as issued.** The lines, client, type, date and number of an invoice cannot be changed, and invoices cannot be deleted. To correct an invoice, cancel it and check out the enrollment again.
- **Canceling.** The *Cancel the invoice* action asks for the new status of the enrollments the invoice bills, if any: they keep their status when none is chosen. Choose *Pending* to check the enrollment out again. Canceling cannot be undone. Changing the status of an enrollment to *Canceled* or *Refund* offers, the other way round, to cancel its invoices (on by default); see [Enrollments](enrollments.md#statuses).
- **Invoice numbers.** With automatic numbering, invoices are numbered from 1 for each invoice type and each year of their date, and referenced by the name of the type, the year and the number: `FA26-7` is the 7th invoice of type *FA* in 2026. With manual numbering, the reference is the receipt number entered at checkout, for schools whose receipts are numbered outside Academico. The reference is given when the invoice is issued, and kept: changing the numbering setting or renaming an invoice type does not change the references of existing invoices. Two checkouts saved at the same time cannot get the same number.
- **A default invoice type.** New institutions get an invoice type named *FAC*.
- **Prices are given before tax.** Each line keeps the name and rate of its tax. Its tax is its price times its quantity times the rate, rounded to the cent on each line. The invoice adds them up: total before tax, each tax (by name and rate), and total with tax, which is what the client pays and what the payments are checked against. A line without tax costs its price: when no tax applies, prices are what the client pays. The default tax is chosen in *Settings > Taxes*.
- **The PDF shows what the invoice kept.** Lines show their name, quantity, price, tax and comment, as issued: the course, period and level of the enrollment, read when the PDF was printed, are no longer shown, since they changed with the enrollment. When the invoice has taxes, the PDF shows the totals before tax, each tax, and the total with tax.
- **Paid by hand.** Staff can give the *Paid* status to an enrollment from its page, unless *Enrollments can be marked as paid by hand* is off: enrollments then become paid only through the payments of their invoices.
- **The invoice PDF is printed in the institution language,** with the name, address, tax ID and phone of the institution, the footer of the settings, and the notes of the invoice type.
- **Invoices keep what was billed.** Each line stores its name, price and quantity at the time of the checkout: changing the price of a course or a fee later does not change existing invoices.
- **Payment method.** Each payment needs a method, unless *Allow payments without a payment method* is on.

## Scholarships

Scholarships identify the enrollments they are given to: for example, a school that gives ten scholarships each term finds the enrollments that hold one with the *Scholarship* filter of the list of enrollments. They are created in *Settings > Scholarships*, and given to an enrollment from its page, by users who can edit enrollments.

- **Places.** A scholarship may have a number of places per period. Pending and paid enrollments in a course of the period take a place. Giving the scholarship beyond its places is allowed, with a warning: the school decides. The list of scholarships shows how many enrollments hold each one in the current period.
- **Reduction.** A scholarship is not a reduction by itself: the reduction is a [discount](../glossary.md#invoicing-and-payments). When the scholarship has a discount, the checkout adds it to the cart, on the line of the enrollment, where it can still be changed or removed. Giving a scholarship to an enrollment that is already invoiced does not change its invoice.

## Edge cases

- An enrollment that is on an invoice, even a canceled one, cannot be deleted. See [Enrollments](enrollments.md#deleting-an-enrollment).
- Transferring an enrollment does not cancel its invoices, since the payment usually follows the student.
- Fees, books and discounts are lines of the invoice, not separate products with their own status: only enrollments are marked as paid.
- Invoices issued before taxes were kept on each line show their taxes as separate lines, without tax: their totals do not change.

## Decisions

- **Paying in several times is one invoice with several payments.** The Backpack versions had *scheduled payments*: installments of an enrollment, each one invoiced on its own, the enrollment being paid with the last one. They could no longer be created in the Filament version, and they doubled the normal path, so they were removed in favour of one invoice that receives several payments. Following the due dates of the installments is not covered.
- **Partially paid is a status of the invoice, not of the enrollment.** The enrollment stays *pending* until it is paid in full: the statuses of enrollments decide who counts in the statistics and takes a spot, and a student who paid a deposit is enrolled like one who has not paid yet.
- **No overpayment, no credit.** An overpayment would have to become a credit for the client, which Academico does not have: payments are refused beyond the total.
- **Invoices are canceled, not deleted or changed.** Deleting an invoice left the enrollment paid, lost its payments and gave its number to the next invoice. The *Invoices can be deleted* setting was removed. A canceled invoice keeps its number, so the numbering has no gap.
- **Price categories were removed.** Courses had three prices (A, B and C) and students a category, a feature made for a single institution. A price set on the enrollment, or a discount at checkout, does the same.
- **Taxes are a rate on each line, not a line.** Taxes used to be separate lines, computed once when the checkout opened, on the price of the enrollment only: they were wrong as soon as the cart changed, ignored quantities, and the PDF could not tell the price before tax from the tax.
- **Reductions are discounts.** Coupons could be defined in the settings since 2019, but no checkout ever used them, and the checkout is only used by staff, who apply a discount or enter a negative line instead. They were removed.

## Open questions

- The PDF reads the institution details and the notes of the invoice type when it is printed: changing them changes the PDF of past invoices.
- Refunds are not recorded: a refunded enrollment's invoice is canceled, but the money given back is not.
- Invoice types can only be created by the seeders.

## In the code

- `App\Filament\Pages\CheckoutPage`: the checkout, and `validateCart()`.
- Models: `App\Models\Invoice` (statuses in `refreshStatus()` and `cancel()`, numbering in `setNumber()`), `InvoiceDetail` and `Payment` (which refresh the status of their invoice), `Enrollment` (`canBeCheckedOut()`, `refreshPaymentStatus()`, `cancelInvoices()`), `Fee`, `Book`, `Discount`, `Tax`.
- `App\Filament\Actions\CancelInvoiceAction`, and the payment fields in `PaymentsRelationManager::paymentFields()`, also used by *Add a payment* on the enrollment page.
- `App\Services\InvoiceService`: the invoice PDF. Taxes: `InvoiceDetail::subtotalInCents()`, `taxInCents()`, `Invoice::taxBreakdown()`; the checkout computes its cart with the same unsaved invoice lines (`CheckoutPage::cartLines()`).
