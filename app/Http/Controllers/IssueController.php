<?php

namespace App\Http\Controllers;

use App\Models\IssueCategory;
use App\Models\IssueReport;
use App\Support\AppPagination;
use Illuminate\Http\Request;

class IssueController extends Controller
{
    public function index(Request $request)
    {
        $query = IssueReport::with(['user', 'pickupRequest.parent', 'pickupRequest.driver'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $issues = $query->paginate(AppPagination::PER_PAGE)->withQueryString();
        $titles = IssueCategory::query()->orderBy('sort_order')->orderBy('id')->get();
        $counts = [
            'all' => IssueReport::count(),
            'open' => IssueReport::where('status', 'open')->count(),
            'in_progress' => IssueReport::where('status', 'in_progress')->count(),
            'resolved' => IssueReport::whereIn('status', ['resolved', 'closed'])->count(),
        ];

        return view('pickdrop.issues.index', compact('issues', 'counts', 'titles'));
    }

    public function storeTitle(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
        ]);

        $title = trim($validated['title']);
        $exists = IssueCategory::query()
            ->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])
            ->exists();

        if ($exists) {
            return redirect()
                ->route('issues.index')
                ->with('error', 'This issue title already exists.');
        }

        IssueCategory::create([
            'title' => $title,
            'sort_order' => ((int) IssueCategory::query()->max('sort_order')) + 1,
            'status' => 'Active',
        ]);

        return redirect()
            ->route('issues.index')
            ->with('success', 'Issue title added. It will show in the app dropdown.');
    }

    public function destroyTitle(IssueCategory $issueCategory)
    {
        $issueCategory->delete();

        return redirect()
            ->route('issues.index')
            ->with('success', 'Issue title removed from the app dropdown.');
    }

    public function show(IssueReport $issueReport)
    {
        $issueReport->load(['user', 'pickupRequest.parent', 'pickupRequest.driver', 'pickupRequest.student', 'resolver']);

        return view('pickdrop.issues.show', ['issue' => $issueReport]);
    }

    public function updateStatus(Request $request, IssueReport $issueReport)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $issueReport->status = $validated['status'];
        $issueReport->admin_notes = $validated['admin_notes'] ?? $issueReport->admin_notes;

        if (in_array($validated['status'], ['resolved', 'closed'], true)) {
            $issueReport->resolved_by = $request->user()->id;
            $issueReport->resolved_at = now();
        } else {
            $issueReport->resolved_by = null;
            $issueReport->resolved_at = null;
        }

        $issueReport->save();

        if ($issueReport->user_id) {
            app(\App\Services\AppNotificationService::class)->notify(
                (int) $issueReport->user_id,
                'issue_updated',
                'Issue update',
                sprintf('Your issue "%s" is now %s.', $issueReport->subject, $issueReport->statusLabel()),
                ['issue_id' => $issueReport->id]
            );
        }

        return redirect()
            ->route('issues.index')
            ->with('success', 'Issue updated.');
    }

    public function destroy(IssueReport $issueReport)
    {
        $issueReport->delete();

        return redirect()
            ->route('issues.index')
            ->with('success', 'Complaint deleted.');
    }

    public function clear()
    {
        IssueReport::query()->delete();

        return redirect()
            ->route('issues.index')
            ->with('success', 'All complaints cleared.');
    }
}
