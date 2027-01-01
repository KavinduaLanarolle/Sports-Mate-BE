<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VenueClaim;
use Illuminate\Http\Request;

/** Owners who asked to claim a court on the map or list a new one. */
class ClaimController extends Controller
{
    public function index()
    {
        return view('admin.claims.index', [
            'claims' => VenueClaim::with('listing')->orderByRaw("case when status = 'new' then 0 else 1 end")->latest()->paginate(50),
        ]);
    }

    public function update(Request $request, VenueClaim $claim)
    {
        $claim->update($request->validate(['status' => 'required|in:'.implode(',', VenueClaim::STATUSES)]));

        return back()->with('status', "Marked {$claim->venue_name} as {$claim->status}.");
    }
}
