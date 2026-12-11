<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SportController extends Controller
{
    public function index()
    {
        return view('admin.sports.index', ['sports' => Sport::withCount('courts')->orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:40|unique:sports,name', 'sort' => 'nullable|integer|min:0']);
        Sport::create(['name' => $data['name'], 'slug' => Str::slug($data['name']), 'sort' => $data['sort'] ?? 0]);

        return back()->with('status', 'Sport added.');
    }

    public function update(Request $request, Sport $sport)
    {
        $data = $request->validate(['name' => 'required|string|max:40|unique:sports,name,'.$sport->id, 'sort' => 'nullable|integer|min:0']);
        $sport->update(['name' => $data['name'], 'sort' => $data['sort'] ?? 0]);

        return back()->with('status', 'Saved.');
    }

    public function destroy(Sport $sport)
    {
        if ($sport->courts()->exists()) {
            return back()->withErrors(['sport' => 'Move or delete its courts first.']);
        }
        $sport->delete();

        return back()->with('status', 'Sport deleted.');
    }
}
