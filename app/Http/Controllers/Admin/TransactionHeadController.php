<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TransactionHead;

class TransactionHeadController extends Controller
{
    public function show()
    {
        $data = TransactionHead::withoutGlobalScope('active_only')
            ->orderBy('is_active','DESC')
            ->get()
            ->transform(function ($item) {
                if ($item->transaction_type) {
                    $item->transaction_type = $item->transaction_type == 1 ? __('cruds.transactions.1') : __('cruds.transactions.2');
                }
                return $item;
            });
        return view('admin.transaction.head_view', compact('data'));
    }

    public function create()
    {
        return view('admin.transaction.head_create');
    }
    public function store(Request $request)
    {
        try {
            $thead = new TransactionHead;
            $thead->name = $request->name;
            $thead->short_description = $request->short_description;
            $thead->is_active = (int)$request->is_active;
            $thead->transaction_type = (int)$request->transaction_type;
            $thead->created_by = auth()->id();
            $thead->last_modified_by = auth()->id();
            $thead->save();
        } catch (\Throwable $th) {
            return redirect()->route('admin.transaction.head.show')->withErrors($th->getMessage());
        }
        return redirect()->route('admin.transaction.head.show')->with('success', 'New Transaction Head Created');
    }

    public function toggle_head_status($id, Request $request)
    {
        $thead = TransactionHead::withoutGlobalScope('active_only')->findOrFail($id);
        $thead->is_active = (int)$request->check;
        $thead->last_modified_by = auth()->id();
        $thead->save();

        return redirect()->route('admin.transaction.head.show')->with('success', 'Transaction Head Status Changed');
    }
}
