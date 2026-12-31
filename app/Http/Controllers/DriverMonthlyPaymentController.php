<?php

namespace App\Http\Controllers;

use App\Models\DriverMonthlyInvoice;
use App\Models\PickDropCharge;
use App\Models\User;
use App\Services\DriverMonthlyPaymentService;
use App\Support\AppPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use RuntimeException;

class DriverMonthlyPaymentController extends Controller
{
    public function index(Request $request, DriverMonthlyPaymentService $payments)
    {
        $drivers = User::query()
            ->whereRaw('LOWER(role) = ?', ['driver'])
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $month = $this->month($request->query('month', old('month', now()->format('Y-m'))));
        $driverId = (int) $request->query('driver_id', old('driver_id', 0));
        $selected = $driverId > 0
            ? $drivers->firstWhere('id', $driverId)
            : null;

        $preview = null;
        $existing = null;
        if ($selected) {
            $preview = $payments->summarize($selected->id, $month);
            $existing = $payments->existing($selected->id, $month);
        }

        $invoices = DriverMonthlyInvoice::query()
            ->with('driver')
            ->when($request->filled('status'), function ($query) use ($request) {
                $status = $request->string('status')->toString();
                if (in_array($status, [DriverMonthlyInvoice::PAID, DriverMonthlyInvoice::UNPAID], true)) {
                    $query->where('status', $status);
                }
            })
            ->when($request->filled('invoice_month'), function ($query) use ($request) {
                $value = $this->monthOrNull($request->query('invoice_month'));
                if ($value) {
                    $query->where('month', $value);
                }
            })
            ->latest('id')
            ->paginate(AppPagination::PER_PAGE)
            ->withQueryString();

        $defaultRate = (float) (PickDropCharge::query()->value('per_km_rate') ?? 0);

        return view('pickdrop.driver-payments.index', [
            'drivers' => $drivers,
            'selected' => $selected,
            'month' => $month,
            'preview' => $preview,
            'existing' => $existing,
            'invoices' => $invoices,
            'defaultRate' => $defaultRate,
        ]);
    }

    public function store(Request $request, DriverMonthlyPaymentService $payments)
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'month' => ['required', 'date_format:Y-m'],
            'per_km_rate' => ['required', 'numeric', 'min:0.01', 'max:999999'],
        ]);

        $driver = User::query()->findOrFail($validated['driver_id']);

        try {
            $invoice = $payments->generate(
                $driver,
                $validated['month'],
                (float) $validated['per_km_rate'],
                $request->user()
            );
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', friendly_error($e));
        }

        return redirect()
            ->route('driver-payroll.index', [
                'driver_id' => $driver->id,
                'month' => $validated['month'],
            ])
            ->with('success', 'Invoice ' . $invoice->invoice_number . ' generated for ' . $invoice->formattedPayment() . '.');
    }

    public function pdf(DriverMonthlyInvoice $invoice, DriverMonthlyPaymentService $payments)
    {
        return response($payments->pdfBinary($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $invoice->invoice_number . '.pdf"',
        ]);
    }

    public function markPaid(Request $request, DriverMonthlyInvoice $invoice, DriverMonthlyPaymentService $payments)
    {
        try {
            $payments->markPaid($invoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', friendly_error($e));
        }

        return back()->with('success', $invoice->invoice_number . ' marked as paid.');
    }

    private function month(mixed $value): string
    {
        return $this->monthOrNull($value) ?? now()->format('Y-m');
    }

    private function monthOrNull(mixed $value): ?string
    {
        $value = (string) $value;
        try {
            return Carbon::createFromFormat('Y-m', $value)->format('Y-m');
        } catch (\Throwable) {
            return null;
        }
    }
}
