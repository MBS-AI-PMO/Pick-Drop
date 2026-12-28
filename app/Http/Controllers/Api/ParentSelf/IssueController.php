<?php

namespace App\Http\Controllers\Api\ParentSelf;

use App\Models\IssueCategory;
use App\Models\IssueReport;
use App\Models\PickupRequest;
use App\Services\AppNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class IssueController extends BaseApiController
{
    public function types(): JsonResponse
    {
        try {
            return $this->successResponse($this->issueTypeRows(), 'Issue types');
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to fetch issue types');
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            if ($request->boolean('mine') || $request->query('scope') === 'reports') {
                return $this->successResponse($this->userIssues($request), 'Issues');
            }

            // The parent app dropdown calls GET /parent/issues and reads data.data.
            // That list is the choice of issue titles, not this parent's past reports.
            $types = $this->issueTypeRows();

            return $this->successResponse([
                'current_page' => 1,
                'data' => $types,
                'from' => $types->isEmpty() ? null : 1,
                'last_page' => 1,
                'per_page' => max($types->count(), 1),
                'to' => $types->count(),
                'total' => $types->count(),
                'next_page_url' => null,
                'prev_page_url' => null,
            ], 'Issues');
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to fetch issues');
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function issueTypeRows()
    {
        return IssueCategory::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title'])
            ->map(fn (IssueCategory $row) => [
                'id' => $row->id,
                'title' => $row->title,
                'name' => $row->title,
                'subject' => $row->title,
                'type' => $row->title,
            ])
            ->values();
    }

    private function userIssues(Request $request)
    {
        $issues = IssueReport::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(\App\Support\AppPagination::PER_PAGE);

        $issues->getCollection()->transform(fn (IssueReport $row) => $row->toApiArray());

        return $issues;
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'pickup_request_id' => ['nullable', 'integer', 'exists:pickup_requests,id'],
                'subject' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'type' => ['nullable', 'string', 'max:120'],
            ]);

            if (!empty($validated['pickup_request_id'])) {
                $pr = PickupRequest::where('id', $validated['pickup_request_id'])
                    ->where('parent_id', $request->user()->id)
                    ->first();
                if (!$pr) {
                    return $this->errorResponse('Invalid pickup_request_id', 422);
                }
            }

            $issue = IssueReport::create([
                'user_id' => $request->user()->id,
                'pickup_request_id' => $validated['pickup_request_id'] ?? null,
                'type' => $validated['type'] ?? 'general',
                'reporter_role' => $request->user()->role,
                'subject' => $validated['subject'],
                'description' => $validated['description'] ?? null,
                'status' => 'open',
            ]);

            if (!empty($validated['pickup_request_id']) && isset($pr) && $pr->driver_id) {
                app(AppNotificationService::class)->notify(
                    (int) $pr->driver_id,
                    'issue_reported',
                    'New issue reported',
                    sprintf('%s reported an issue: %s', $request->user()->name ?? 'Parent', $validated['subject']),
                    [
                        'pickup_request_id' => $pr->id,
                        'issue_id' => $issue->id,
                    ]
                );
            }

            return $this->successResponse($issue->toApiArray(), 'Issue reported', 201);
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to create issue');
        }
    }
}

