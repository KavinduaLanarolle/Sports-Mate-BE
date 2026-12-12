<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlanPayment;
use App\Models\Venue;
use Illuminate\Http\Request;

/** Owner plan payments: check the bank receipt, then approve to extend the plan. */
class PlanPaymentController extends Controller
{
    public function index()
    {
        return view('admin.plan-payments.index', [
            'payments' => PlanPayment::with('venue.owner')->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest()->paginate(50),
            'owned' => Venue::whereNotNull('owner_id')->with('owner')->orderBy('trial_ends_at')->get(),
        ]);
    }

    public function receipt(PlanPayment $payment)
    {
        return response(base64_decode($payment->receipt_data), 200, [
            'Content-Type' => $payment->receipt_mime,
            'Content-Disposition' => 'inline; filename="'.addcslashes($payment->receipt_name, '"\\').'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'",
        ]);
    }

    public function update(Request $request, PlanPayment $payment)
    {
        $data = $request->validate(['action' => 'required|in:approve,reject', 'admin_note' => 'nullable|string|max:300']);
        abort_unless($payment->status === 'pending', 422, 'Already reviewed.');
        $venue = $payment->venue;

        if ($data['action'] === 'approve') {
            // Extend from the later of today and the current end of the plan, so nobody loses days.
            $from = $venue->planEndsAt()->gt(now()) ? $venue->planEndsAt()->copy()->startOfDay() : today();
            $venue->update(['paid_until' => $from->copy()->addMonthsNoOverflow($payment->months)->subDay()]);
        }
        $payment->update([
            'status' => $data['action'] === 'approve' ? 'approved' : 'rejected',
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_at' => now(),
        ]);

        return back()->with('status', $data['action'] === 'approve'
            ? "Approved. {$venue->name} is paid until {$venue->paid_until->format('j M Y')}."
            : 'Rejected. The owner sees your note on their dashboard.');
    }
}
