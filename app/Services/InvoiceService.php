<?php

namespace App\Services;

use App\Mail\InvoiceMail;
use App\Mail\PartialPaymentMail;
use App\Mail\RefundMail;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\PickDropCharge;
use App\Models\PickupRequest;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class InvoiceService
{
    public function __construct(
        private readonly StripeService $stripe,
        private readonly AppNotificationService $notifier
    ) {
    }

    /**
     * @param  array<int, array{description: string, quantity: float|int|string, unit_price: float|int|string}>  $items
     */
    public function create(array $payload, array $items, ?int $issuedBy = null): Invoice
    {
        $settings = PaymentSetting::current();
        $charge = PickDropCharge::query()->first();
        $send = ! array_key_exists('send', $payload) || (bool) $payload['send'];
        unset($payload['send']);

        $invoice = DB::transaction(function () use ($payload, $items, $issuedBy, $settings, $charge) {
            $invoice = Invoice::create([
                'invoice_number' => Invoice::nextNumber($settings->invoice_prefix),
                'user_id' => $payload['user_id'],
                'student_id' => $payload['student_id'] ?? null,
                'pickup_request_id' => $payload['pickup_request_id'] ?? null,
                'issued_by' => $issuedBy,
                'status' => Invoice::STATUS_DRAFT,
                'currency' => strtoupper($payload['currency'] ?? $charge?->currency ?? 'PKR'),
                'tax_percent' => (float) ($payload['tax_percent'] ?? $settings->tax_percent),
                'issue_date' => $payload['issue_date'] ?? now()->toDateString(),
                'due_date' => $payload['due_date'] ?? now()->addDays(7)->toDateString(),
                'notes' => $payload['notes'] ?? null,
                'terms' => $payload['terms'] ?? 'Payment is due by the date shown on this invoice.',
                'kind' => $payload['kind'] ?? 'shift',
            ]);

            $this->syncItems($invoice, $items);
            $this->recalculate($invoice);

            return $invoice->fresh(['items', 'customer', 'student']);
        });

        if ($send) {
            Notification::create([
                'title' => 'Invoice created',
                'message' => $invoice->invoice_number . ' was created for ' . ($invoice->customer?->name ?? 'a customer') . '.',
                'type' => 'info',
            ]);

            $this->sendQuietly($invoice);
        } elseif ($invoice->status === Invoice::STATUS_DRAFT) {
            $invoice->update(['status' => Invoice::STATUS_UNPAID]);
        }

        return $invoice->fresh(['items', 'customer', 'student']);
    }

    public function createForAcceptedShift(PickupRequest $pickupRequest, bool $send = true): Invoice
    {
        $existing = Invoice::query()
            ->where('pickup_request_id', $pickupRequest->id)
            ->whereNotIn('status', [Invoice::STATUS_CANCELLED])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing->load(['items', 'customer', 'student']);
        }

        $fare = app(ShiftFareService::class);
        $quote = $fare->quoteFromRequest($pickupRequest);
        $fare->apply($pickupRequest);
        $pickupRequest->save();

        $invoice = $this->create([
            'user_id' => $pickupRequest->parent_id,
            'student_id' => $pickupRequest->student_id,
            'pickup_request_id' => $pickupRequest->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'currency' => $quote['currency'],
            'notes' => sprintf(
                'Advance payment for %d-month pick-drop service (request #%d). Service starts after this invoice is paid.',
                $quote['duration_months'],
                $pickupRequest->id
            ),
            'terms' => 'This is an advance monthly service fee. The shift starts only after full payment. Minimum duration is 1 month. The driver is paid separately by PickDrop at month end.',
            'send' => $send,
        ], [
            [
                'description' => sprintf(
                    'Advance monthly pick-drop: %s km one-way × %d trips (%d month%s, %s to %s)',
                    number_format($quote['distance_km'], 2),
                    $quote['trip_count'],
                    $quote['duration_months'],
                    $quote['duration_months'] === 1 ? '' : 's',
                    $quote['shift_start_date'],
                    $quote['shift_end_date']
                ),
                'quantity' => $quote['trip_count'],
                'unit_price' => $quote['per_trip_amount'],
            ],
        ]);

        $pickupRequest->update([
            'payment_status' => $pickupRequest->payment_status === PickupRequest::PAYMENT_PAID
                ? PickupRequest::PAYMENT_PAID
                : PickupRequest::PAYMENT_UNPAID,
            'estimated_amount' => $invoice->total,
        ]);

        return $invoice;
    }

    /**
     * Keep the open distance bill in step with the request fare after an edit.
     */
    public function syncOpenShiftQuote(PickupRequest $pickupRequest): ?Invoice
    {
        $existing = Invoice::query()
            ->where('pickup_request_id', $pickupRequest->id)
            ->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_PAID, Invoice::STATUS_REFUNDED])
            ->latest('id')
            ->first();

        if (! $existing) {
            return null;
        }

        $locked = $existing->payments()
            ->whereIn('status', [Payment::STATUS_COMPLETED, Payment::STATUS_PENDING])
            ->exists();

        if ($locked) {
            return $existing->load(['items', 'customer', 'student']);
        }

        $quote = app(ShiftFareService::class)->quoteFromRequest($pickupRequest);
        $this->syncItems($existing, [[
            'description' => sprintf(
                'Advance monthly pick-drop: %s km one-way × %d trips (%d month%s, %s to %s)',
                number_format($quote['distance_km'], 2),
                $quote['trip_count'],
                $quote['duration_months'],
                $quote['duration_months'] === 1 ? '' : 's',
                $quote['shift_start_date'],
                $quote['shift_end_date']
            ),
            'quantity' => $quote['trip_count'],
            'unit_price' => $quote['per_trip_amount'],
        ]]);
        $this->recalculate($existing);
        $existing = $existing->fresh(['items', 'customer', 'student']);

        $pickupRequest->update([
            'estimated_amount' => $existing->total,
        ]);

        return $existing;
    }

    public function syncPickupRequestPayment(Invoice $invoice): void
    {
        if (!$invoice->pickup_request_id) {
            return;
        }

        $pickupRequest = PickupRequest::query()->find($invoice->pickup_request_id);
        if (!$pickupRequest) {
            return;
        }

        if ($invoice->isPaid()) {
            $pickupRequest->update(['payment_status' => PickupRequest::PAYMENT_PAID]);
            $this->applyPaidRenewal($invoice, $pickupRequest);
            $this->notifier->notifyShiftPaymentReceived($pickupRequest, $invoice);
            if ($pickupRequest->parent) {
                app(ReferralService::class)->creditOnFirstPaidInvoice($pickupRequest->parent);
            }

            return;
        }

        $pendingBank = $invoice->payments()
            ->where('method', Payment::METHOD_BANK)
            ->where('status', Payment::STATUS_PENDING)
            ->exists();

        $pickupRequest->update([
            'payment_status' => $pendingBank
                ? PickupRequest::PAYMENT_PENDING
                : PickupRequest::PAYMENT_UNPAID,
        ]);
    }

    public function cancelOpenShiftInvoice(PickupRequest $pickupRequest): void
    {
        Invoice::query()
            ->where('pickup_request_id', $pickupRequest->id)
            ->whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED, Invoice::STATUS_REFUNDED])
            ->get()
            ->each(function (Invoice $invoice) {
                $this->cancel($invoice);
            });
    }

    /**
     * @param  array<int, array{description: string, quantity: float|int|string, unit_price: float|int|string}>  $items
     */
    public function syncItems(Invoice $invoice, array $items): void
    {
        $invoice->items()->delete();

        foreach ($items as $row) {
            $qty = max(0.01, (float) ($row['quantity'] ?? 1));
            $price = max(0, (float) ($row['unit_price'] ?? 0));
            $invoice->items()->create([
                'description' => $row['description'],
                'quantity' => $qty,
                'unit_price' => $price,
                'total' => round($qty * $price, 2),
            ]);
        }
    }

    public function recalculate(Invoice $invoice): void
    {
        $subtotal = round((float) $invoice->items()->sum('total'), 2);
        $tax = round($subtotal * ((float) $invoice->tax_percent / 100), 2);
        $total = round($subtotal + $tax, 2);

        $paid = round((float) $invoice->payments()->where('status', Payment::STATUS_COMPLETED)->sum('amount'), 2);
        $hasRefund = $invoice->payments()->where('status', Payment::STATUS_REFUNDED)->exists();

        $status = $invoice->status;
        if ($status !== Invoice::STATUS_CANCELLED) {
            if ($paid >= $total && $total > 0) {
                $status = Invoice::STATUS_PAID;
            } elseif ($hasRefund && $paid <= 0) {
                // everything that was paid has been given back
                $status = Invoice::STATUS_REFUNDED;
            } elseif ($invoice->due_date && $invoice->due_date->lt(now()->startOfDay()) && $paid < $total) {
                $status = Invoice::STATUS_OVERDUE;
            } elseif ($paid > 0 && $paid < $total) {
                // some money in, but not everything
                $status = Invoice::STATUS_PARTIAL;
            } elseif (in_array($status, [Invoice::STATUS_PAID, Invoice::STATUS_REFUNDED, Invoice::STATUS_PARTIAL], true) && $paid < $total) {
                $status = Invoice::STATUS_UNPAID;
            }
        }

        $invoice->update([
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total' => $total,
            'amount_paid' => $paid,
            'status' => $status,
            'paid_at' => $status === Invoice::STATUS_PAID ? ($invoice->paid_at ?? now()) : null,
        ]);
    }

    public function send(Invoice $invoice, bool $markUnpaid = true): void
    {
        $invoice->loadMissing(['items', 'customer', 'student', 'payments']);

        if (!$invoice->customer?->email) {
            throw new RuntimeException('Customer does not have an email address.');
        }

        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw new RuntimeException('Cancelled invoices cannot be sent.');
        }

        if ($invoice->items->isEmpty()) {
            throw new RuntimeException('Add at least one line item before sending.');
        }

        $this->deliverInvoiceMail($invoice);

        // Only a draft/unpaid/overdue invoice becomes "unpaid" when sent; a partial or refunded invoice keeps its status.
        $invoice->update([
            'sent_at' => now(),
            'status' => $invoice->isPaid()
                ? Invoice::STATUS_PAID
                : ($markUnpaid && in_array($invoice->status, [Invoice::STATUS_DRAFT, Invoice::STATUS_UNPAID, Invoice::STATUS_OVERDUE], true)
                    ? Invoice::STATUS_UNPAID
                    : $invoice->status),
        ]);
        $invoice->syncOverdueStatus();

        $this->notifier->notify(
            (int) $invoice->user_id,
            'invoice_sent',
            'Invoice ' . $invoice->invoice_number,
            'A new invoice of ' . $invoice->formattedTotal() . ' is ready. Please complete payment.',
            ['invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number],
            'payment_reminders'
        );
    }

    public function sendQuietly(Invoice $invoice): void
    {
        try {
            $this->send($invoice);
        } catch (Throwable $e) {
            Log::error('Failed to auto-send invoice', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function recordPayment(
        Invoice $invoice,
        string $method,
        float $amount,
        string $status = Payment::STATUS_COMPLETED,
        array $extra = [],
        ?int $recordedBy = null
    ): Payment {
        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw new RuntimeException('Cancelled invoices cannot accept payment.');
        }

        $payment = DB::transaction(function () use ($invoice, $method, $amount, $status, $extra, $recordedBy) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'user_id' => $invoice->user_id,
                'amount' => round($amount, 2),
                'currency' => $invoice->currency,
                'method' => $method,
                'status' => $status,
                'receipt_status' => $extra['receipt_status'] ?? (
                    $status === Payment::STATUS_COMPLETED
                        ? Payment::RECEIPT_RECEIVED
                        : Payment::RECEIPT_PENDING
                ),
                'reference' => $extra['reference'] ?? null,
                'stripe_payment_intent_id' => $extra['stripe_payment_intent_id'] ?? null,
                'proof_path' => $extra['proof_path'] ?? null,
                'notes' => $extra['notes'] ?? null,
                'recorded_by' => $recordedBy,
                'paid_at' => $status === Payment::STATUS_COMPLETED ? now() : null,
            ]);

            $this->recalculate($invoice->fresh());

            if ($status === Payment::STATUS_COMPLETED) {
                $invoice->refresh();
                if ($invoice->isPaid()) {
                    $invoice->update(['payment_method' => $method]);
                }
            }

            return $payment;
        });

        $this->paymentEmailSent = null;

        if ($status === Payment::STATUS_COMPLETED) {
            $this->notifyPayment($invoice->fresh(['customer', 'items', 'student', 'payments']), $payment);
        } else {
            $fresh = $invoice->fresh(['customer', 'items', 'student', 'payments']);
            $this->emailInvoicePdfQuietly($fresh);
            $this->notifyBankTransferSubmitted($fresh);
            $this->syncPickupRequestPayment($fresh);
        }

        return $payment;
    }

    public function confirmBankPayment(Payment $payment, ?int $recordedBy = null): Payment
    {
        if ($payment->method !== Payment::METHOD_BANK || $payment->status !== Payment::STATUS_PENDING) {
            throw new RuntimeException('This bank transfer is not waiting for confirmation.');
        }

        $payment->update([
            'status' => Payment::STATUS_COMPLETED,
            'receipt_status' => Payment::RECEIPT_RECEIVED,
            'paid_at' => now(),
            'recorded_by' => $recordedBy,
        ]);

        $invoice = $payment->invoice()->firstOrFail();
        $this->recalculate($invoice);
        $invoice->refresh();
        if ($invoice->isPaid()) {
            $invoice->update(['payment_method' => Payment::METHOD_BANK]);
        }

        $this->notifyPayment($invoice->fresh(['customer', 'items', 'student', 'payments']), $payment->fresh());

        return $payment->fresh();
    }

    public function submitBankTransfer(Invoice $invoice, string $reference, ?UploadedFile $proof = null, ?string $notes = null): Payment
    {
        if (!$invoice->isPayable()) {
            throw new RuntimeException('This invoice cannot accept a bank transfer.');
        }

        $settings = PaymentSetting::current();
        if (!$settings->hasBankDetails()) {
            throw new RuntimeException('Bank transfer is not available.');
        }

        $path = null;
        if ($proof) {
            $path = \App\Services\ImageShrinker::store($proof, 'payment-proofs/' . $invoice->id);
        }

        return $this->recordPayment(
            $invoice,
            Payment::METHOD_BANK,
            $invoice->balance(),
            Payment::STATUS_PENDING,
            [
                'reference' => $reference,
                'proof_path' => $path,
                'notes' => $notes,
                'receipt_status' => $path ? Payment::RECEIPT_NOT_RECEIVED : Payment::RECEIPT_PENDING,
            ]
        );
    }

    public function submitPaymentScreenshot(
        Invoice $invoice,
        UploadedFile $proof,
        string $method = Payment::METHOD_BANK,
        ?string $reference = null,
        ?string $notes = null
    ): Payment {
        if ($invoice->isPaid() || $invoice->status === Invoice::STATUS_CANCELLED) {
            throw new RuntimeException('This invoice cannot accept a payment screenshot.');
        }

        if ($invoice->receiptStatus() === Payment::RECEIPT_RECEIVED) {
            throw new RuntimeException('This payment screenshot is already marked received.');
        }

        $allowed = [
            Payment::METHOD_BANK,
            Payment::METHOD_JAZZCASH,
            Payment::METHOD_EASYPAISA,
            Payment::METHOD_MANUAL,
        ];
        if (! in_array($method, $allowed, true)) {
            $method = Payment::METHOD_MANUAL;
        }

        $existing = $invoice->payments()
            ->where('receipt_status', Payment::RECEIPT_NOT_RECEIVED)
            ->where('status', Payment::STATUS_PENDING)
            ->latest('id')
            ->first();

        $path = \App\Services\ImageShrinker::store($proof, 'payment-proofs/'.$invoice->id);

        if ($existing) {
            if ($existing->proof_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($existing->proof_path);
            }
            $existing->update([
                'method' => $method,
                'reference' => $reference,
                'proof_path' => $path,
                'notes' => $notes,
                'receipt_status' => Payment::RECEIPT_NOT_RECEIVED,
                'status' => Payment::STATUS_PENDING,
            ]);

            return $existing->fresh();
        }

        return $this->recordPayment(
            $invoice,
            $method,
            $invoice->balance(),
            Payment::STATUS_PENDING,
            [
                'reference' => $reference,
                'proof_path' => $path,
                'notes' => $notes,
                'receipt_status' => Payment::RECEIPT_NOT_RECEIVED,
            ]
        );
    }

    public function markReceiptStatus(Payment $payment, string $receiptStatus, ?int $recordedBy = null): Payment
    {
        if (! in_array($receiptStatus, [Payment::RECEIPT_NOT_RECEIVED, Payment::RECEIPT_RECEIVED], true)) {
            throw new RuntimeException('Status must be received or not received.');
        }

        if ($payment->status === Payment::STATUS_REFUNDED) {
            // Changing the receipt state would silently undo the refund (payment back to pending/completed).
            throw new RuntimeException('This payment was refunded, so its receipt status can no longer be changed.');
        }

        if (! $payment->proof_path) {
            throw new RuntimeException('This payment has no screenshot yet.');
        }

        if ($receiptStatus === Payment::RECEIPT_RECEIVED) {
            $payment->update([
                'receipt_status' => Payment::RECEIPT_RECEIVED,
                'status' => Payment::STATUS_COMPLETED,
                'paid_at' => $payment->paid_at ?? now(),
                'recorded_by' => $recordedBy,
                'rejected_at' => null,
                'reject_reason' => null,
            ]);
        } else {
            $payment->update([
                'receipt_status' => Payment::RECEIPT_NOT_RECEIVED,
                'status' => Payment::STATUS_PENDING,
                'paid_at' => null,
                'recorded_by' => $recordedBy,
            ]);
        }

        $invoice = $payment->invoice()->firstOrFail();
        $this->recalculate($invoice);
        $invoice->refresh();
        if ($invoice->isPaid()) {
            $invoice->update(['payment_method' => $payment->method]);
        }
        $this->syncPickupRequestPayment($invoice->fresh());

        if ($receiptStatus === Payment::RECEIPT_RECEIVED) {
            $this->notifyPayment($invoice->fresh(['customer', 'items', 'student', 'payments']), $payment->fresh());
        }

        return $payment->fresh();
    }

    public function payWithWallet(Invoice $invoice, User $user): Payment
    {
        if ((int) $invoice->user_id !== (int) $user->id) {
            throw new RuntimeException('Invoice not found');
        }

        if (!$invoice->isPayable()) {
            throw new RuntimeException('This invoice is not payable.');
        }

        return DB::transaction(function () use ($invoice, $user) {
            $lockedUser = User::query()->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $lockedInvoice = Invoice::query()->where('id', $invoice->id)->lockForUpdate()->firstOrFail();

            if (!$lockedInvoice->isPayable()) {
                throw new RuntimeException('This invoice is not payable.');
            }

            $amount = $lockedInvoice->balance();
            $balance = (float) $lockedUser->referral_balance;

            if ($amount <= 0) {
                throw new RuntimeException('This invoice is already paid.');
            }

            if ($balance + 0.001 < $amount) {
                throw new RuntimeException(
                    'Wallet balance is not enough. Available PKR ' . number_format($balance, 2) . '.'
                );
            }

            $lockedUser->decrement('referral_balance', $amount);

            WalletTransaction::query()->create([
                'user_id' => $lockedUser->id,
                'amount' => $amount,
                'type' => 'debit',
                'reason' => 'invoice_payment',
                'pickup_request_id' => $lockedInvoice->pickup_request_id,
            ]);

            return $this->recordPayment(
                $lockedInvoice->fresh(),
                Payment::METHOD_WALLET,
                $amount,
                Payment::STATUS_COMPLETED,
                ['reference' => 'WALLET-' . $lockedInvoice->invoice_number]
            );
        });
    }

    public function createStripeCheckout(Invoice $invoice, ?string $successUrl = null, ?string $cancelUrl = null): array
    {
        if (!$invoice->isPayable()) {
            throw new RuntimeException('This invoice is not payable.');
        }

        $invoice->loadMissing(['items', 'customer']);

        if ($invoice->status === Invoice::STATUS_DRAFT) {
            $invoice->update(['status' => Invoice::STATUS_UNPAID]);
        }

        if (!$invoice->sent_at) {
            $this->sendQuietly($invoice);
        }

        $success = $successUrl ?: route('payments.stripe.complete') . '?session_id={CHECKOUT_SESSION_ID}';
        $cancel = $cancelUrl ?: route('payments.stripe.cancel', $invoice);

        return $this->stripe->createCheckoutSession($invoice, $success, $cancel);
    }

    public function markPaidFromStripeSession(array $session): ?Invoice
    {
        $invoiceId = (int) ($session['metadata']['invoice_id'] ?? $session['client_reference_id'] ?? 0);
        if ($invoiceId < 1) {
            return null;
        }

        $invoice = Invoice::query()->find($invoiceId);
        if (!$invoice || $invoice->isPaid()) {
            return $invoice;
        }

        $paymentIntent = $session['payment_intent'] ?? null;
        $intentId = is_array($paymentIntent) ? ($paymentIntent['id'] ?? null) : $paymentIntent;

        if ($intentId && Payment::query()->where('stripe_payment_intent_id', $intentId)->exists()) {
            return $invoice;
        }

        $amount = $invoice->balance();
        $invoice->update([
            'stripe_checkout_session_id' => $session['id'] ?? $invoice->stripe_checkout_session_id,
            'stripe_payment_intent_id' => $intentId ?: $invoice->stripe_payment_intent_id,
        ]);

        $this->recordPayment(
            $invoice,
            Payment::METHOD_STRIPE,
            $amount,
            Payment::STATUS_COMPLETED,
            [
                'reference' => $session['id'] ?? null,
                'stripe_payment_intent_id' => $intentId,
            ]
        );

        return $invoice->fresh();
    }

    public function delete(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice->payments()->delete();
            $invoice->items()->delete();
            $invoice->delete();
        });
    }

    public function cancel(Invoice $invoice): void
    {
        if ($invoice->isPaid()) {
            throw new RuntimeException('Paid invoices cannot be cancelled.');
        }

        $invoice->update([
            'status' => Invoice::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);
    }

    public function markOverdueInvoices(): int
    {
        return Invoice::query()
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL, Invoice::STATUS_OVERDUE])
            ->whereDate('due_date', '<', now()->toDateString())
            ->whereColumn('amount_paid', '<', 'total')
            ->update(['status' => Invoice::STATUS_OVERDUE]);
    }

    private function deliverInvoiceMail(Invoice $invoice): void
    {
        Mail::to($invoice->customer->email)->send(new InvoiceMail($invoice, PaymentSetting::current()));
    }

    private function emailInvoicePdfQuietly(Invoice $invoice): bool
    {
        $invoice->loadMissing(['items', 'customer', 'student', 'payments']);

        if (!$invoice->customer?->email || $invoice->status === Invoice::STATUS_CANCELLED || $invoice->items->isEmpty()) {
            Log::warning('Invoice PDF email skipped', [
                'invoice_id' => $invoice->id,
                'email' => $invoice->customer?->email,
                'status' => $invoice->status,
                'items' => $invoice->items->count(),
            ]);

            return false;
        }

        try {
            $this->deliverInvoiceMail($invoice);
            if (!$invoice->sent_at) {
                $invoice->update(['sent_at' => now()]);
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Failed to send invoice PDF email', [
                'invoice_id' => $invoice->id,
                'email' => $invoice->customer->email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Payment confirmation for an invoice that is not fully paid yet: how much was paid and how much remains.
     * Like the other invoice emails it never throws; a mail failure is logged only.
     */
    private function emailPartialPaymentQuietly(Invoice $invoice, Payment $payment): bool
    {
        $invoice->loadMissing(['items', 'customer', 'student', 'payments']);

        if (!$invoice->customer?->email || $invoice->status === Invoice::STATUS_CANCELLED) {
            Log::warning('Partial payment email skipped', [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
                'email' => $invoice->customer?->email,
                'status' => $invoice->status,
            ]);

            return false;
        }

        try {
            Mail::to($invoice->customer->email)->send(new PartialPaymentMail($invoice, $payment, PaymentSetting::current()));
            if (!$invoice->sent_at) {
                $invoice->update(['sent_at' => now()]);
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Failed to send partial payment email', [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
                'email' => $invoice->customer->email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private ?bool $paymentEmailSent = null;

    /** Whether the last recorded payment's confirmation email went out (null = no payment email attempted). */
    public function paymentEmailWasSent(): ?bool
    {
        return $this->paymentEmailSent;
    }

    private function notifyBankTransferSubmitted(Invoice $invoice): void
    {
        $this->notifier->notify(
            (int) $invoice->user_id,
            'bank_transfer_submitted',
            'Bank payment received',
            'We received your bank transfer for invoice ' . $invoice->invoice_number . '. The invoice PDF has been emailed to ' . ($invoice->customer?->email ?: 'you') . '.',
            ['invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number],
            'payment_reminders'
        );

        Notification::create([
            'title' => 'Bank transfer submitted',
            'message' => $invoice->invoice_number . ' bank transfer submitted by ' . ($invoice->customer?->name ?? 'customer') . '. Invoice PDF emailed.',
            'type' => 'warning',
        ]);
    }

    private function notifyPayment(Invoice $invoice, ?Payment $payment = null): void
    {
        if ($invoice->isPaid()) {
            // fully paid: invoice + receipt PDFs
            $this->paymentEmailSent = $this->emailInvoicePdfQuietly($invoice);
        } else {
            // partly paid: tell the customer what was paid and what is still remaining
            $payment ??= $invoice->payments()->where('status', Payment::STATUS_COMPLETED)->latest('id')->first();
            $this->paymentEmailSent = $payment
                ? $this->emailPartialPaymentQuietly($invoice, $payment)
                : $this->emailInvoicePdfQuietly($invoice);
        }

        $title = $invoice->isPaid() ? 'Payment received' : 'Partial payment received';
        $body = $invoice->isPaid()
            ? 'Thank you. Invoice ' . $invoice->invoice_number . ' of ' . $invoice->formattedTotal() . ' has been paid.'
            : 'We received a payment toward invoice ' . $invoice->invoice_number . '. Remaining balance: ' . $invoice->formatMoney($invoice->balance()) . '.';

        $this->notifier->notify(
            (int) $invoice->user_id,
            'invoice_paid',
            $title,
            $body,
            ['invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number],
            'payment_reminders'
        );

        Notification::create([
            'title' => $invoice->isPaid() ? 'Invoice paid' : 'Invoice payment received',
            'message' => $invoice->invoice_number . ' payment recorded for ' . ($invoice->customer?->name ?? 'customer') . '.',
            'type' => 'success',
        ]);

        $this->syncPickupRequestPayment($invoice);
    }

    public function rejectBankPayment(Payment $payment, string $reason, ?int $recordedBy = null): Payment
    {
        if ($payment->method !== Payment::METHOD_BANK || $payment->status !== Payment::STATUS_PENDING) {
            throw new RuntimeException('Only pending bank transfers can be rejected.');
        }

        $payment->update([
            'status' => Payment::STATUS_FAILED,
            'rejected_at' => now(),
            'reject_reason' => $reason,
            'recorded_by' => $recordedBy,
        ]);

        $invoice = $payment->invoice()->firstOrFail();
        $this->recalculate($invoice);
        $this->syncPickupRequestPayment($invoice->fresh());

        $this->notifier->notify(
            (int) $invoice->user_id,
            'bank_transfer_rejected',
            'Bank payment rejected',
            sprintf(
                'Your bank transfer for invoice %s was rejected. %s Please submit payment again.',
                $invoice->invoice_number,
                $reason
            ),
            ['invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number],
            'payment_reminders'
        );

        Notification::create([
            'title' => 'Bank transfer rejected',
            'message' => $invoice->invoice_number . ' bank transfer was rejected. Customer can retry.',
            'type' => 'warning',
        ]);

        return $payment->fresh();
    }

    private ?bool $refundEmailSent = null;

    public function refundPayment(Payment $payment, string $reason, ?int $recordedBy = null): Payment
    {
        $this->refundEmailSent = null;

        if ($payment->status !== Payment::STATUS_COMPLETED) {
            throw new RuntimeException('Only completed payments can be refunded.');
        }

        $payment->update([
            'status' => Payment::STATUS_REFUNDED,
            'refunded_at' => now(),
            'refund_reason' => $reason,
            'recorded_by' => $recordedBy ?: $payment->recorded_by,
        ]);

        $invoice = $payment->invoice()->firstOrFail();
        $this->recalculate($invoice);
        $invoice->refresh();
        $this->syncPickupRequestPayment($invoice);

        $this->notifier->notify(
            (int) $invoice->user_id,
            'payment_refunded',
            'Payment refunded',
            sprintf(
                'A payment on invoice %s was refunded. Remaining balance: %s.',
                $invoice->invoice_number,
                $invoice->formatMoney($invoice->balance())
            ),
            ['invoice_id' => $invoice->id],
            'payment_reminders'
        );

        Notification::create([
            'title' => 'Payment refunded',
            'message' => $invoice->invoice_number . ' payment refunded for ' . ($invoice->customer?->name ?? 'customer') . '.',
            'type' => 'warning',
        ]);

        $this->refundEmailSent = $this->emailRefundQuietly($invoice, $payment->fresh());

        return $payment->fresh();
    }

    /** Whether the last refundPayment() call emailed the customer (null = no email address / nothing sent). */
    public function refundEmailWasSent(): ?bool
    {
        return $this->refundEmailSent;
    }

    /**
     * Email the refund confirmation to the customer. Like the invoice email this never throws: a mail
     * failure is logged and must not undo or block the refund itself.
     */
    private function emailRefundQuietly(Invoice $invoice, Payment $payment): bool
    {
        $invoice->loadMissing(['items', 'customer', 'student', 'payments']);

        if (! $invoice->customer?->email) {
            Log::warning('Refund email skipped: customer has no email', [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
            ]);

            return false;
        }

        try {
            Mail::to($invoice->customer->email)->send(new RefundMail($invoice->fresh(['customer', 'student']), $payment, PaymentSetting::current()));

            return true;
        } catch (Throwable $e) {
            Log::error('Failed to send refund email', [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
                'email' => $invoice->customer->email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function createRenewalInvoice(PickupRequest $pickupRequest, int $months = 1): Invoice
    {
        $pickupRequest->loadMissing('stops');
        $months = max(1, $months);
        $start = $pickupRequest->shift_end_date
            ? $pickupRequest->shift_end_date->copy()->addDay()
            : now()->startOfDay();

        $fare = app(ShiftFareService::class);
        $quote = $fare->quote(
            (float) $pickupRequest->pickup_lat,
            (float) $pickupRequest->pickup_lng,
            (float) $pickupRequest->drop_lat,
            (float) $pickupRequest->drop_lng,
            $pickupRequest->days ?? [],
            $months,
            $start->toDateString(),
            $pickupRequest->stops->map(fn ($stop) => [
                'type' => $stop->type,
                'point' => $stop->point,
                'lat' => $stop->lat,
                'lng' => $stop->lng,
                'time' => $stop->formattedTime(),
                'area_id' => $stop->area_id,
            ])->values()->all() ?: [],
            $pickupRequest->city_id ? (int) $pickupRequest->city_id : null
        );

        $invoice = $this->create([
            'user_id' => $pickupRequest->parent_id,
            'student_id' => $pickupRequest->student_id,
            'pickup_request_id' => $pickupRequest->id,
            'issue_date' => now()->toDateString(),
            'due_date' => $pickupRequest->shift_end_date?->toDateString() ?? now()->addDays(3)->toDateString(),
            'currency' => $quote['currency'],
            'kind' => 'renewal',
            'notes' => sprintf(
                'Renewal invoice for request #%d (%d additional month%s, %s to %s). Current service continues until the current end date. New dates apply after this invoice is paid.',
                $pickupRequest->id,
                $months,
                $months === 1 ? '' : 's',
                $quote['shift_start_date'],
                $quote['shift_end_date']
            ),
            'terms' => 'Pay this invoice before the current shift ends to keep the same driver without a break.',
        ], [
            [
                'description' => sprintf(
                    'Shift renewal: %s km × %d trips (%d month%s, %s to %s)',
                    number_format($quote['distance_km'], 2),
                    $quote['trip_count'],
                    $months,
                    $months === 1 ? '' : 's',
                    $quote['shift_start_date'],
                    $quote['shift_end_date']
                ),
                'quantity' => $quote['trip_count'],
                'unit_price' => $quote['per_trip_amount'],
            ],
        ]);

        $pickupRequest->update([
            'renewal_status' => 'notified',
            'renewal_notified_at' => $pickupRequest->renewal_notified_at ?: now(),
        ]);

        return $invoice;
    }

    private function applyPaidRenewal(Invoice $invoice, PickupRequest $pickupRequest): void
    {
        if (($invoice->kind ?? 'shift') !== 'renewal') {
            return;
        }

        $months = max(1, (int) ($pickupRequest->duration_months ?: 1));
        $extra = 1;
        if (preg_match('/(\d+) additional month/', (string) $invoice->notes, $m)) {
            $extra = max(1, (int) $m[1]);
        }

        $currentEnd = $pickupRequest->shift_end_date ?: now();
        $newEnd = $currentEnd->copy()->addMonths($extra);
        $rate = (float) $pickupRequest->driver_monthly_rate;

        $pickupRequest->update([
            'duration_months' => $months + $extra,
            'shift_end_date' => $newEnd->toDateString(),
            'driver_payout_amount' => round($rate * ($months + $extra), 2),
            'driver_payout_due_on' => $newEnd->copy()->endOfMonth()->toDateString(),
            'renewal_status' => 'renewed',
            'auto_renew' => $pickupRequest->auto_renew,
        ]);
    }
}
