<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\City;
use App\Models\DriverPayroll;
use App\Models\DriverPayrollBill;
use App\Models\DriverPayrollItem;
use App\Models\DriverVehicleVerification;
use App\Models\DriverVerification;
use App\Models\Holiday;
use App\Models\Invoice;
use App\Models\ParentSelfVerification;
use App\Models\Payment;
use App\Models\School;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class SectionClearController extends Controller
{
    public function __invoke(string $section, InvoiceService $invoices): RedirectResponse
    {
        if ($section === 'schools' && ! auth()->user()?->isPanelAdmin()) {
            abort(403);
        }

        $redirect = $this->redirectRoute($section);
        if ($redirect === null) {
            abort(404);
        }

        try {
            [$deleted, $failed] = match ($section) {
                'users' => $this->clearUsers(request('role')),
                'invoices' => $this->clearInvoices($invoices),
                'payrolls' => $this->clearPayrolls(),
                'payment-screenshots' => $this->deleteIds(Payment::query()->whereNotNull('proof_path')),
                default => $this->clearModel($this->modelClass($section)),
            };
        } catch (Throwable $e) {
            Log::error('Failed to clear section', [
                'section' => $section,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route($redirect)->with('error', 'Failed to clear this section: '.friendly_error($e));
        }

        if ($deleted === 0 && $failed === 0) {
            return redirect()->route($redirect)->with('success', 'There is no data to clear.');
        }

        if ($deleted === 0) {
            return redirect()->route($redirect)->with('error', 'Could not delete this data because it is still used elsewhere.');
        }

        if ($failed > 0) {
            return redirect()->route($redirect)->with('success', $deleted.' deleted. '.$failed.' could not be deleted because they are still in use.');
        }

        return redirect()->route($redirect)->with('success', 'All data in this section has been deleted.');
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function clearUsers(mixed $role = null): array
    {
        $query = User::query()
            ->where('id', '!=', auth()->id())
            ->whereRaw('LOWER(role) NOT IN (?, ?)', ['admin', 'super admin']);

        $role = strtolower(trim((string) $role));
        if (in_array($role, ['driver', 'parent', 'self'], true)) {
            $query->whereRaw('LOWER(role) = ?', [$role]);
        }

        return $this->deleteIds($query);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function clearInvoices(InvoiceService $invoices): array
    {
        $deleted = 0;
        $failed = 0;

        foreach (Invoice::query()->pluck('id') as $id) {
            $invoice = Invoice::query()->find($id);
            if (! $invoice) {
                continue;
            }

            try {
                $invoices->delete($invoice);
                $deleted++;
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Failed to delete invoice while clearing section', [
                    'id' => $id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [$deleted, $failed];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function clearPayrolls(): array
    {
        [$itemDeleted, $itemFailed] = $this->deleteIds(DriverPayrollItem::query());
        [$payrollDeleted, $payrollFailed] = $this->deleteIds(DriverPayroll::query());

        return [$itemDeleted + $payrollDeleted, $itemFailed + $payrollFailed];
    }

    /**
     * @param  class-string  $model
     * @return array{0: int, 1: int}
     */
    private function clearModel(string $model): array
    {
        return $this->deleteIds($model::query());
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function deleteIds($query): array
    {
        $deleted = 0;
        $failed = 0;
        $model = $query->getModel();

        foreach ((clone $query)->pluck($model->getKeyName()) as $id) {
            $row = $model->newQuery()->find($id);
            if (! $row) {
                continue;
            }

            try {
                $row->delete();
                $deleted++;
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Failed to delete record while clearing section', [
                    'model' => $model::class,
                    'id' => $id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [$deleted, $failed];
    }

    private function modelClass(string $section): string
    {
        return match ($section) {
            'driver-verifications' => DriverVerification::class,
            'parent-self-verifications' => ParentSelfVerification::class,
            'vehicle-verifications' => DriverVehicleVerification::class,
            'vehicles' => Vehicle::class,
            'vehicle-categories' => VehicleCategory::class,
            'cities' => City::class,
            'areas' => Area::class,
            'holidays' => Holiday::class,
            'schools' => School::class,
            'driver-bills' => DriverPayrollBill::class,
            default => abort(404),
        };
    }

    private function redirectRoute(string $section): ?string
    {
        return match ($section) {
            'users' => 'users.index',
            'driver-verifications' => 'driver-verifications.index',
            'parent-self-verifications' => 'parent-self-verifications.index',
            'vehicle-verifications' => 'vehicle-verifications.index',
            'vehicles' => 'vehicles.index',
            'vehicle-categories' => 'vehicle-categories.index',
            'cities' => 'locations.cities.index',
            'areas' => 'locations.areas.index',
            'holidays' => 'holidays.index',
            'schools' => 'schools.index',
            'invoices' => 'payments.index',
            'payrolls' => 'payrolls.index',
            'driver-bills' => 'driver-payroll.index',
            'payment-screenshots' => 'payments.screenshots',
            default => null,
        };
    }
}
