<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use Illuminate\Http\Request;

class DataDeletionRequestController extends Controller
{
    public function index()
    {
        $requests = DataDeletionRequest::query()->latest()->paginate(20);

        return view('pickdrop.settings.data-requests', compact('requests'));
    }

    public function update(Request $request, DataDeletionRequest $dataRequest)
    {
        $validated = $request->validate(['status' => ['required', 'in:pending,completed,rejected']]);

        $dataRequest->update([
            'status' => $validated['status'],
            'processed_at' => $validated['status'] === 'pending' ? null : now(),
        ]);

        return back()->with('success', 'Request updated.');
    }

    public function destroy(DataDeletionRequest $dataRequest)
    {
        $dataRequest->delete();

        return back()->with('success', 'Request removed.');
    }
}
