<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Holiday;

class HolidayController extends Controller
{
    // LIST
    public function index()
    {
        $holidays = Holiday::orderBy('id', 'desc')->get();
        //  dd($holidays);
        return view('admin.holiday.index', compact('holidays'));
    }

    // CREATE FORM
    public function create()
    {
        return view('admin.holiday.create');
    }

    // STORE
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
        ]);

        Holiday::create([
            'name' => $request->name,
            'date' => $request->date,
            'del'  => 0,
        ]);

        return redirect()->route('admin.holiday.index')
            ->with('success', 'Holiday created successfully');
    }

    // SHOW
    public function show($id)
    {
        $holiday = Holiday::findOrFail($id);
        return view('admin.holiday.show', compact('holiday'));
    }

    // EDIT FORM
    public function edit($id)
    {
        $holiday = Holiday::findOrFail($id);
        return view('admin.holiday.edit', compact('holiday'));
    }

    // UPDATE
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
        ]);

        $holiday = Holiday::findOrFail($id);

        $holiday->update([
            'name' => $request->name,
            'date' => $request->date,
        ]);

        return redirect()->route('admin.holiday.index')
            ->with('success', 'Holiday updated successfully');
    }

    // SOFT DELETE
    public function destroy($id)
    {
        $holiday = Holiday::findOrFail($id);
        $holiday->delete(); // Soft delete if model uses SoftDeletes

        return redirect()->route('admin.holiday.index')
            ->with('success', 'Holiday deleted successfully');
    }

    // TRASH LIST
    public function trash()
    {
        $holidays = Holiday::onlyTrashed()->latest()->get();
        return view('admin.holiday.trash', compact('holidays'));
    }

    // RESTORE
    public function restore($id)
    {
        $holiday = Holiday::onlyTrashed()->where('id', $id)->firstOrFail();
        $holiday->restore();

        return redirect()->route('admin.holiday.trash')
            ->with('success', 'Holiday restored successfully');
    }

    // FORCE DELETE
    public function forceDelete($id)
    {
        $holiday = Holiday::onlyTrashed()->where('id', $id)->firstOrFail();
        $holiday->forceDelete();

        return redirect()->route('admin.holiday.trash')
            ->with('success', 'Holiday permanently deleted');
    }
}