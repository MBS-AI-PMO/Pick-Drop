<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\InvoicePdfService;
use App\Services\InvoiceService;
use App\Services\StripeService;
use App\Support\AppPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly StripeService $stripe
    ) {
    }

    public function screenshots(Request $request)
    {
        $payments = Payment::query()
            ->with(['invoice.customer', 'invoice.student', 'user'])
            ->whereNotNull('proof_path')
            ->when($request->filled('receipt_status'), function ($query) use ($request) {
                $filter = (string) $request->string('receipt_status');

                if ($filter === Payment::STATUS_REFUNDED) {
                    $query->where('status', Payment::STATUS_REFUNDED);
                } else {
                    // a refunded payment is no longer "received" / "not received"
                    $query->where('receipt_status', $filter)
                        ->where('status', '!=', Payment::STATUS_REFUNDED);
                }
            })
            ->latest('id')
            ->paginate(AppPagination::PER_PAGE);

        return view('pickdrop.payments.screenshots', compact('payments'));
    }

    public function updateReceipt(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'receipt_status' => ['required', 'in:received,not_received'],
        ]);

        try {
            $this->invoices->markReceiptStatus($payment, $validated['receipt_status'], $request->user()->id);
            $label = $validated['receipt_status'] === Payment::RECEIPT_RECEIVED ? 'Received' : 'Not received';

            return back()->with('success', 'Screenshot status updated to '.$label.'.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function index(Request $request)
    {
        $this->invoices->markOverdueInvoices();

        $query = Invoice::with(['customer', 'student'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $invoices = $query->paginate(AppPagination::PER_PAGE)->withQueryString();
        $customers = User::query()
            ->whereIn('role', ['parent', 'self'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);
        $studentsByParent = Student::query()
            ->whereIn('parent_id', $customers->pluck('id'))
            ->get(['id', 'parent_id', 'name'])
            ->groupBy('parent_id')
            ->map(fn ($rows) => $rows->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values());
        $settings = PaymentSetting::current();

        $summary = [
            // money actually received: every completed payment, whatever state its invoice is in
            // (paid, partial, overdue, even cancelled). Refunded / pending / failed payments are not completed.
            'collected' => (float) Payment::query()->where('status', Payment::STATUS_COMPLETED)->sum('amount'),
            'pending' => (float) Invoice::query()->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])->selectRaw('SUM(total - amount_paid) as bal')->value('bal'),
            'overdue' => (float) Invoice::query()->where('status', Invoice::STATUS_OVERDUE)->selectRaw('SUM(total - amount_paid) as bal')->value('bal'),
            'count' => Invoice::count(),
        ];

        return view('pickdrop.payments.index', compact('invoices', 'customers', 'settings', 'summary', 'studentsByParent'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $customer = User::findOrFail($validated['user_id']);
        if (!in_array(strtolower((string) $customer->role), ['parent', 'self'], true)) {
            return back()->withInput()->with('error', 'Invoices can only be issued to parent or self accounts.');
        }

        if (!empty($validated['student_id'])) {
            $owns = Student::where('id', $validated['student_id'])->where('parent_id', $customer->id)->exists();
            if (!$owns) {
                return back()->withInput()->with('error', 'Selected student does not belong to this customer.');
            }
        }

        try {
            $invoice = $this->invoices->create($validated, $validated['items'], $request->user()->id);

            return redirect()
                ->route('payments.show', $invoice)
                ->with('success', 'Invoice created and emailed to the customer.');
        } catch (Throwable $e) {
            Log::error('Failed to create invoice', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', friendly_error($e));
        }
    }

    public function show(Invoice $invoice)
    {
        $invoice->syncOverdueStatus();
        $invoice->load(['customer', 'student', 'items', 'payments.recorder', 'issuer', 'pickupRequest']);
        $settings = PaymentSetting::current();
        $banks = \App\Support\PakistaniBanks::names();

        return view('pickdrop.payments.show', compact('invoice', 'settings', 'banks'));
    }

    public function print(Request $request, Invoice $invoice)
    {
        $invoice->load(['customer', 'student', 'items', 'payments']);
        $settings = PaymentSetting::current();
        $isReceipt = $this->wantsReceipt($request, $invoice);

        return view('pickdrop.payments.print', compact('invoice', 'settings', 'isReceipt'));
    }

    public function pdf(Request $request, Invoice $invoice, InvoicePdfService $pdf)
    {
        $isReceipt = $this->wantsReceipt($request, $invoice);
        $filename = ($isReceipt ? 'Receipt-' : 'Invoice-') . $invoice->invoice_number . '.pdf';

        return response($pdf->output($invoice, PaymentSetting::current(), $isReceipt), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /** Only a fully paid invoice has a receipt. */
    private function wantsReceipt(Request $request, Invoice $invoice): bool
    {
        return $request->query('type') === 'receipt' && $invoice->isPaid();
    }

    public function send(Invoice $invoice)
    {
        try {
            $this->invoices->send($invoice);

            return back()->with('success', 'Invoice emailed to ' . $invoice->customer?->email . '.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $invoice->balance()],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'amount.max' => $invoice->balance() > 0
                ? 'The amount cannot be more than the remaining balance of ' . $invoice->formatMoney($invoice->balance()) . '.'
                : 'This invoice has no remaining balance to pay.',
        ]);

        $note = 'Bank: ' . $validated['bank_name'];
        if (filled($validated['notes'] ?? null)) {
            $note .= '. ' . $validated['notes'];
        }

        try {
            $this->invoices->recordPayment(
                $invoice,
                Payment::METHOD_BANK,
                (float) $validated['amount'],
                Payment::STATUS_COMPLETED,
                [
                    'reference' => $validated['reference'] ?? null,
                    'notes' => $note,
                ],
                $request->user()->id
            );

            $fresh = $invoice->fresh(['customer']);
            $email = $fresh?->customer?->email;
            $sent = $this->invoices->paymentEmailWasSent();
            $amount = $fresh ? $fresh->formatMoney((float) $validated['amount']) : number_format((float) $validated['amount'], 2);

            if ($fresh && ! $fresh->isPaid()) {
                $message = "Payment of {$amount} recorded. Remaining balance: {$fresh->formatMoney($fresh->balance())}.";
                $emailNote = $sent === true && $email
                    ? " A payment confirmation with the remaining balance was emailed to {$email}."
                    : ' The payment confirmation email could not be sent.';
            } else {
                $message = "Payment of {$amount} recorded. The invoice is now fully paid.";
                $emailNote = $sent === true && $email
                    ? " The invoice and receipt were emailed to {$email}."
                    : ' The invoice email could not be sent.';
            }

            return back()->with('success', $message . $emailNote);
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function confirmBank(Request $request, Payment $payment)
    {
        try {
            $this->invoices->confirmBankPayment($payment, $request->user()->id);

            return back()->with('success', 'Bank transfer confirmed. Receipt emailed to the customer.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function rejectBank(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->invoices->rejectBankPayment($payment, $validated['reason'], $request->user()->id);

            return back()->with('success', 'Bank transfer rejected. Customer can submit payment again.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function refundPayment(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->invoices->refundPayment($payment, $validated['reason'], $request->user()->id);

            $invoice = $payment->invoice()->first();
            $amount = $invoice ? $invoice->formatMoney((float) $payment->amount) : number_format((float) $payment->amount, 2);
            $message = $invoice && $invoice->status === Invoice::STATUS_REFUNDED
                ? "Refund of {$amount} recorded. Invoice {$invoice->invoice_number} is now marked as Refunded."
                : "Refund of {$amount} recorded. The invoice balance has been updated.";

            $email = $invoice?->customer?->email;
            $sent = $this->invoices->refundEmailWasSent();
            if ($sent === true && $email) {
                $message .= " A refund confirmation was emailed to {$email}.";
            } elseif ($sent === false && ! $email) {
                $message .= ' No confirmation email was sent because the customer has no email address.';
            } elseif ($sent === false) {
                $message .= ' The refund confirmation email could not be sent.';
            }

            return back()->with('success', $message);
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function stripeCheckout(Invoice $invoice)
    {
        try {
            $session = $this->invoices->createStripeCheckout($invoice);

            return redirect()->away($session['url']);
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function stripeComplete(Request $request)
    {
        $sessionId = (string) $request->query('session_id', '');
        $message = 'If the payment succeeded, the invoice will be marked paid shortly.';
        $invoice = null;

        if ($sessionId !== '') {
            try {
                $session = $this->stripe->retrieveSession($sessionId);
                if (($session['payment_status'] ?? null) === 'paid') {
                    $invoice = $this->invoices->markPaidFromStripeSession($session);
                    $message = $invoice
                        ? 'Payment received. A receipt has been emailed.'
                        : $message;
                }
            } catch (Throwable $e) {
                Log::warning('Stripe complete page failed', ['error' => $e->getMessage()]);
            }
        }

        return view('pickdrop.payments.stripe-complete', [
            'invoice' => $invoice,
            'message' => $message,
            'success' => (bool) $invoice?->isPaid(),
        ]);
    }

    public function stripeCancel(Invoice $invoice)
    {
        if (auth()->check()) {
            return redirect()
                ->route('payments.show', $invoice)
                ->with('error', 'Stripe checkout was cancelled. The invoice is still unpaid.');
        }

        return view('pickdrop.payments.stripe-complete', [
            'invoice' => $invoice,
            'message' => 'Payment was cancelled. You can try again from the PickDrop app.',
            'success' => false,
        ]);
    }

    public function destroy(Invoice $invoice)
    {
        $number = $invoice->invoice_number;

        try {
            $this->invoices->delete($invoice);

            return redirect()
                ->route('payments.index')
                ->with('success', $number . ' deleted.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function cancel(Invoice $invoice)
    {
        try {
            $this->invoices->cancel($invoice);

            return back()->with('success', 'Invoice cancelled.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function destroyPayment(Payment $payment)
    {
        $invoice = $payment->invoice;

        try {
            $payment->delete();
            if ($invoice) {
                $this->invoices->recalculate($invoice->fresh());
            }

            return back()->with('success', 'Payment deleted.');
        } catch (Throwable $e) {
            return back()->with('error', friendly_error($e));
        }
    }

    public function export(Request $request)
    {
        $this->invoices->markOverdueInvoices();

        $rows = Invoice::with(['customer', 'student'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->get();

        $filename = 'invoices-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Customer', 'Email', 'Role', 'Student', 'Issue Date', 'Due Date', 'Total', 'Paid', 'Balance', 'Status', 'Method']);
            foreach ($rows as $invoice) {
                fputcsv($out, [
                    $invoice->invoice_number,
                    $invoice->customer?->name,
                    $invoice->customer?->email,
                    $invoice->customer?->role ? ucfirst(strtolower((string) $invoice->customer->role)) : '',
                    $invoice->student?->name,
                    $invoice->issue_date?->format('Y-m-d'),
                    $invoice->due_date?->format('Y-m-d'),
                    number_format($invoice->total, 2, '.', ''),
                    number_format($invoice->amount_paid, 2, '.', ''),
                    number_format($invoice->balance(), 2, '.', ''),
                    $invoice->status,
                    $invoice->payment_method,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
