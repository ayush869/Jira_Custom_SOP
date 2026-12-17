<?php

namespace App\Http\Controllers;

use App\Models\SavedFilter;
use Illuminate\Http\Request;

class SavedFilterController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60', 'project_id' => 'nullable|integer', 'query' => 'array']);
        abort_if(($data['project_id'] ?? null) && ! $request->user()->projectIds()->contains($data['project_id']), 403);
        $request->user()->savedFilters()->create($data + ['query' => []]);

        return back()->with('success', 'Filter saved.');
    }

    public function destroy(SavedFilter $filter)
    {
        abort_unless($filter->user_id === auth()->id(), 403);
        $filter->delete();

        return back();
    }
}
