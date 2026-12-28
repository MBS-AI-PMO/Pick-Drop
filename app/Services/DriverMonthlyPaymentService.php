<?php

namespace App\Services;

use App\Models\DriverMonthlyInvoice;
use App\Models\PickupRequest;
use App\Models\ShiftDayRun;
use App\Models\ShiftReplacement;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DriverMonthlyPaymentService
{
    /**
     * Kilometres and trip count from this driver's completed day runs.
     * A cover driver is credited for the days they actually drove.
     *
     * @return array{
     *     month: string,
     *     month_label: string,
     *     total_trips: int,
     *     total_km: float,
     *     missing_distance: int,
     *     trips: list<array{date: string, student: string, route_km: float, counted_km: float, round_trip: bool}>
     * }
     */
    public function summarize(int $driverId, string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $runs = ShiftDayRun::query()
            ->with(['pickupRequest.student'])
            ->where('status', ShiftDayRun::COMPLETED)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->where(function ($query) use ($driverId) {
                $query->whereHas('pickupRequest', fn ($request) => $request->where('driver_id', $driverId))
                    ->orWhereExists(function ($sub) use ($driverId) {
                        $sub->selectRaw('1')
                            ->from('shift_replacements')
                            ->whereColumn('shift_replacements.pickup_request_id', 'shift_day_runs.pickup_request_id')
                            ->whereColumn('shift_replacements.date', 'shift_day_runs.date')
                            ->where('shift_replacements.status', ShiftReplacement::ACCEPTED)
                            ->where('shift_replacements.replacement_driver_id', $driverId);
                    });
            })
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $coveredBySomeoneElse = ShiftReplacement::query()
            ->where('status', ShiftReplacement::ACCEPTED)
            ->where('original_driver_id', $driverId)
            ->where('replacement_driver_id', '!=', $driverId)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get()
            ->mapWithKeys(fn (ShiftReplacement $row) => [
                $row->pickup_request_id . '|' . $row->date->toDateString() => true,
            ]);

        $trips = [];
        $totalKm = 0.0;
        $missingDistance = 0;

        foreach ($runs as $run) {
            $key = $run->pickup_request_id . '|' . $run->date->toDateString();
            if ($coveredBySomeoneElse->has($key)) {
                continue;
            }

            $request = $run->pickupRequest;
            if (! $request) {
                continue;
            }

            $routeKm = round(max(0, (float) ($request->distance_km ?? 0)), 2);
            $roundTrip = $request->tripMode() === PickupRequest::TRIP_ROUND;
            $countedKm = round($routeKm * ($roundTrip ? 2 : 1), 2);

            if ($routeKm <= 0) {
                $missingDistance++;
            }

            $totalKm += $countedKm;
            $trips[] = [
                'date' => $run->date->toDateString(),
                'student' => $request->student?->name ?: ('Shift #' . $request->id),
                'route_km' => $routeKm,
                'counted_km' => $countedKm,
                'round_trip' => $roundTrip,
            ];
        }

        return [
            'month' => $month,
            'month_label' => $start->format('F Y'),
            'total_trips' => count($trips),
            'total_km' => round($totalKm, 2),
            'missing_distance' => $missingDistance,
            'trips' => $trips,
        ];
    }

    public function existing(int $driverId, string $month): ?DriverMonthlyInvoice
    {
        return DriverMonthlyInvoice::query()
            ->where('driver_id', $driverId)
            ->where('month', $month)
            ->first();
    }

    public function generate(User $driver, string $month, float $perKmRate, User $admin): DriverMonthlyInvoice
    {
        if (strcasecmp((string) $driver->role, 'driver') !== 0) {
            throw new RuntimeException('Select a driver.');
        }

        try {
            return $this->storeInvoice($driver, $month, $perKmRate, $admin);
        } catch (QueryException $e) {
            $duplicate = (int) ($e->errorInfo[1] ?? 0) === 1062
                || str_contains(strtolower($e->getMessage()), 'unique');

            if ($duplicate) {
                throw new RuntimeException('An invoice already exists for this driver and month.');
            }

            throw $e;
        }
    }

    private function storeInvoice(User $driver, string $month, float $perKmRate, User $admin): DriverMonthlyInvoice
    {
        return DB::transaction(function () use ($driver, $month, $perKmRate, $admin) {
            $existing = DriverMonthlyInvoice::query()
                ->where('driver_id', $driver->id)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new RuntimeException('An invoice already exists for this driver and month (' . $existing->invoice_number . ').');
            }

            $summary = $this->summarize((int) $driver->id, $month);

            if ($summary['total_trips'] < 1) {
                throw new RuntimeException('This driver has no completed trips in ' . $summary['month_label'] . '.');
            }

            $rate = round($perKmRate, 2);
            $payment = round($summary['total_km'] * $rate, 2);

            return DriverMonthlyInvoice::query()->create([
                'invoice_number' => $this->nextInvoiceNumber(),
                'driver_id' => $driver->id,
                'month' => $month,
                'driver_name' => $driver->name,
                'driver_phone' => $driver->phone,
                'driver_email' => $driver->email,
                'total_trips' => $summary['total_trips'],
                'total_km' => $summary['total_km'],
                'per_km_rate' => $rate,
                'total_payment' => $payment,
                'status' => DriverMonthlyInvoice::UNPAID,
                'generated_by' => $admin->id,
            ]);
        });
    }

    public function markPaid(DriverMonthlyInvoice $invoice, User $admin): DriverMonthlyInvoice
    {
        if ($invoice->isPaid()) {
            throw new RuntimeException('This invoice is already paid.');
        }

        $invoice->update([
            'status' => DriverMonthlyInvoice::PAID,
            'paid_at' => now(),
            'paid_by' => $admin->id,
        ]);

        return $invoice->fresh();
    }

    public function pdfBinary(DriverMonthlyInvoice $invoice): string
    {
        app(InvoicePdfService::class)->ensureDompdfAutoload();

        $html = view('pickdrop.driver-payments.pdf', [
            'invoice' => $invoice,
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $last = DriverMonthlyInvoice::query()
            ->where('invoice_number', 'like', "DMI-{$year}-%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('invoice_number');

        $seq = 1;
        if ($last && preg_match('/DMI-\d{4}-(\d+)/', $last, $matches)) {
            $seq = (int) $matches[1] + 1;
        }

        return sprintf('DMI-%s-%04d', $year, $seq);
    }
}
