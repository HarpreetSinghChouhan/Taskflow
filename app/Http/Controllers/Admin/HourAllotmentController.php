<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaskHourAllotment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HourAllotmentController extends Controller
{
    /**
     * Pending requests and recent decisions.
     */
    public function index(): View
    {
        $pending = TaskHourAllotment::where('status', 'pending')
            ->with(['task.project', 'task.employee', 'requester'])
            ->oldest('id')
            ->get();

        $history = TaskHourAllotment::where('status', '!=', 'pending')
            ->with(['task.project', 'requester', 'decider'])
            ->latest('decided_at')
            ->limit(20)
            ->get();

        return view('admin.hours.index', compact('pending', 'history'));
    }

    /**
     * Approve (max 40 hours) or reject a request.
     */
    public function decide(Request $request, TaskHourAllotment $allotment): RedirectResponse
    {
        if ($allotment->status !== 'pending') {
            return back()->with('error', 'This request is already decided.');
        }

        $data = $request->validate([
            'decision'       => ['required', 'in:approve,reject'],
            'approved_hours' => ['required_if:decision,approve', 'nullable', 'numeric', 'min:0.25', 'max:40'],
            'admin_note'     => ['required_if:decision,reject', 'nullable', 'string', 'max:1000'],
        ], [
            'approved_hours.max'     => 'You can add at most 40 hours (one week) at a time.',
            'admin_note.required_if' => 'Please write a reason for rejecting.',
        ]);

        $approve = $data['decision'] === 'approve';

        $allotment->update([
            'status'         => $approve ? 'approved' : 'rejected',
            'approved_hours' => $approve ? $data['approved_hours'] : null,
            'admin_note'     => $data['admin_note'] ?? null,
            'decided_by'     => Auth::id(),
            'decided_at'     => now(),
        ]);

        return back()->with('success', $approve
            ? "{$data['approved_hours']} hours approved."
            : 'Request rejected.');
    }

    /**
     * Edit approved working hours (and optional note) after approval.
     */
    public function updateHours(Request $request, TaskHourAllotment $allotment): RedirectResponse|JsonResponse
    {
        if ($allotment->status !== 'approved') {
            $msg = 'Only approved hour requests can be edited.';

            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $data = $request->validate([
            'approved_hours' => ['required', 'numeric', 'min:0.25', 'max:40'],
            'admin_note'     => ['nullable', 'string', 'max:1000'],
        ], [
            'approved_hours.max' => 'You can approve at most 40 hours (one week) at a time.',
        ]);

        $task = $allotment->task;
        $otherApproved = (float) $task->hourAllotments()
            ->where('status', 'approved')
            ->where('id', '!=', $allotment->id)
            ->sum('approved_hours');
        $newTotal = round($otherApproved + (float) $data['approved_hours'], 2);
        $logged = round($task->loggedHours(), 2);

        if ($newTotal < $logged) {
            $msg = "Total approved hours ({$newTotal} h) cannot be less than the {$logged} h already logged on this task.";

            if ($request->expectsJson()) {
                return response()->json(['errors' => ['approved_hours' => [$msg]]], 422);
            }

            return back()->withInput()->withErrors(['approved_hours' => $msg]);
        }

        $allotment->update([
            'approved_hours' => $data['approved_hours'],
            'admin_note'     => array_key_exists('admin_note', $data) ? $data['admin_note'] : $allotment->admin_note,
            'decided_by'     => Auth::id(),
        ]);

        $successMsg = "Approved hours updated to {$data['approved_hours']} h.";

        return $request->expectsJson()
            ? response()->json(['message' => $successMsg])
            : back()->with('success', $successMsg);
    }
}