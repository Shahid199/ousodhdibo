<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryMan;
use App\Models\DeliveryManCollection;
use App\Models\TopList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class DeliveryManCollectionController extends Controller
{
    /**
     * Collection dashboard
     */
    public function index(Request $request)
    {
        $deliveryMen = DeliveryMan::query()
            ->where('status', 'Active')
            ->orderBy('name')
            ->get();

        $selectedDeliveryMan = null;

        $currentDue = 0;

        if ($request->filled('delivery_man_id')) {

            $selectedDeliveryMan = DeliveryMan::find(
                $request->delivery_man_id
            );

            if ($selectedDeliveryMan) {

                $currentDue = $this->getCurrentDue(
                    $selectedDeliveryMan->id
                );
            }
        }

        $collections = DeliveryManCollection::with([
            'deliveryMan',
            'toplist'
        ])
        ->when(
            $request->filled('delivery_man_id'),
            function ($query) use ($request) {

                $query->where(
                    'delivery_man_id',
                    $request->delivery_man_id
                );
            }
        )
        ->when(
            $request->filled('from_date'),
            function ($query) use ($request) {

                $query->whereDate(
                    'collection_date',
                    '>=',
                    $request->from_date
                );
            }
        )
        ->when(
            $request->filled('to_date'),
            function ($query) use ($request) {

                $query->whereDate(
                    'collection_date',
                    '<=',
                    $request->to_date
                );
            }
        )
        ->orderByDesc('collection_date')
        ->orderByDesc('id')
        ->paginate(30)
        ->withQueryString();

        return view(
            'admin.delivery_man_collections.index',
            compact(
                'deliveryMen',
                'selectedDeliveryMan',
                'currentDue',
                'collections'
            )
        );
    }


    /**
     * Store normal collection
     */
    public function store(Request $request)
    {
        $validated = $request->validate([

            'delivery_man_id' => [
                'required',
                'exists:delivery_men,id'
            ],

            'toplist_id' => [
                'required'
            ],

            'cash_amount' => [
                'nullable',
                'numeric',
                'min:0'
            ],

            'bank_amount' => [
                'nullable',
                'numeric',
                'min:0'
            ],

            'collection_date' => [
                'required',
                'date'
            ],

            'note' => [
                'nullable',
                'string'
            ],
        ]);

        DB::transaction(function () use ($validated) {

            $deliveryManId =
                $validated['delivery_man_id'];

            /*
            |--------------------------------------------------------------------------
            | Check Toplist
            |--------------------------------------------------------------------------
            */

            $toplist = TopList::query()
                ->where('id', $validated['toplist_id'])
                ->where(
                    'delivery_man_id',
                    $deliveryManId
                )
                ->first();

            if (!$toplist) {

                throw ValidationException::withMessages([
                    'toplist_id' =>
                        'This Toplist does not belong to the selected Delivery Man.'
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Prevent duplicate Toplist collection
            |--------------------------------------------------------------------------
            */

            $alreadyCollected =
                DeliveryManCollection::where(
                    'toplist_id',
                    $toplist->id
                )
                ->where(
                    'entry_type',
                    'collection'
                )
                ->exists();

            if ($alreadyCollected) {

                throw ValidationException::withMessages([
                    'toplist_id' =>
                        'This Toplist has already been collected.'
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Get current due
            |--------------------------------------------------------------------------
            */

            $previousDue =
                $this->getCurrentDue(
                    $deliveryManId
                );

            /*
            |--------------------------------------------------------------------------
            | Amount
            |--------------------------------------------------------------------------
            */

            $toplistAmount =
                DB::table('invoices')
                ->where('delivery_man_id', $deliveryManId)
                ->whereDate('date', $toplist->date)
                ->sum('delivered_amount_after_round');

            $cashAmount =
                (float) (
                    $validated['cash_amount'] ?? 0
                );

            $bankAmount =
                (float) (
                    $validated['bank_amount'] ?? 0
                );

            $totalPaid =
                $cashAmount + $bankAmount;

            $totalDue =
                $previousDue + $toplistAmount;

            $remainingDue =
                $totalDue - $totalPaid;

// dd($totalPaid,$totalDue,$remainingDue);
            /*
            |--------------------------------------------------------------------------
            | Prevent over payment
            |--------------------------------------------------------------------------
            */

            if ($remainingDue < 0) {

                throw ValidationException::withMessages([
                    'cash_amount' =>
                        'Payment cannot be greater than total due.'
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Create collection
            |--------------------------------------------------------------------------
            */

            $collection =
                DeliveryManCollection::create([

                    'delivery_man_id' =>
                        $deliveryManId,

                    'toplist_id' =>
                        $toplist->id,

                    'entry_type' =>
                        'collection',

                    'collection_date' =>
                        $validated['collection_date'],

                    /*
                     * Snapshot of Toplist amount
                     */
                    'toplist_amount' =>
                        $toplistAmount,

                    'previous_due' =>
                        $previousDue,

                    'cash_amount' =>
                        $cashAmount,

                    'bank_amount' =>
                        $bankAmount,

                    'total_paid' =>
                        $totalPaid,

                    'remaining_due' =>
                        $remainingDue,

                    'note' =>
                        $validated['note'] ?? null,

                    'created_by' =>
                        auth()->id(),
                ]);
        });

        return redirect()
            ->route(
                'admin.delivery-man-collections.index',
                [
                    'delivery_man_id' =>
                        $validated['delivery_man_id']
                ]
            )
            ->with(
                'success',
                'Collection successfully recorded.'
            );
    }


    /**
     * Store opening balance
     */
    public function openingBalance(Request $request)
    {
        $validated = $request->validate([

            'delivery_man_id' => [
                'required',
                'exists:delivery_men,id'
            ],

            'opening_due' => [
                'required',
                'numeric',
                'min:0'
            ],

            'collection_date' => [
                'required',
                'date'
            ],

            'note' => [
                'nullable',
                'string'
            ],
        ]);

        DB::transaction(function () use ($validated) {

            $deliveryManId =
                $validated['delivery_man_id'];

            /*
            |--------------------------------------------------------------------------
            | Opening balance can only exist once
            |--------------------------------------------------------------------------
            */

            $exists =
                DeliveryManCollection::where(
                    'delivery_man_id',
                    $deliveryManId
                )
                ->where(
                    'entry_type',
                    'opening'
                )
                ->exists();

            if ($exists) {

                throw ValidationException::withMessages([
                    'opening_due' =>
                        'Opening balance already exists for this Delivery Man.'
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Create opening entry
            |--------------------------------------------------------------------------
            */

            DeliveryManCollection::create([

                'delivery_man_id' =>
                    $deliveryManId,

                'toplist_id' => null,

                'entry_type' => 'opening',

                'collection_date' =>
                    $validated['collection_date'],

                'toplist_amount' => 0,

                'previous_due' => 0,

                'cash_amount' => 0,

                'bank_amount' => 0,

                'total_paid' => 0,

                'remaining_due' =>
                    $validated['opening_due'],

                'note' =>
                    $validated['note']
                    ??
                    'Opening balance',

                'created_by' =>
                    auth()->id(),
            ]);
        });

        return redirect()
            ->route(
                'admin.delivery-man-collections.index',
                [
                    'delivery_man_id' =>
                        $validated['delivery_man_id']
                ]
            )
            ->with(
                'success',
                'Opening balance successfully added.'
            );
    }


    /**
     * Edit page
     */
    public function edit($id)
    {
        $collection =
            DeliveryManCollection::with([
                'deliveryMan',
                'toplist'
            ])->findOrFail($id);

        $deliveryMen =
            DeliveryMan::where(
                'status',
                'Active'
            )
            ->orderBy('name')
            ->get();

        return view(
            'admin.delivery_man_collections.edit',
            compact(
                'collection',
                'deliveryMen'
            )
        );
    }


    /**
     * Update collection/opening entry
     */
    public function update(Request $request, $id)
    {
        $collection =
            DeliveryManCollection::findOrFail($id);
    
        if ($collection->entry_type === 'opening') {
    
            $validated = $request->validate([
                'opening_due' => [
                    'required',
                    'numeric',
                    'min:0'
                ],
    
                'collection_date' => [
                    'required',
                    'date'
                ],
    
                'note' => [
                    'nullable',
                    'string'
                ],
            ]);
    
        } else {
    
            $validated = $request->validate([
                'toplist_id' => [
                    'required'
                ],
    
                'cash_amount' => [
                    'nullable',
                    'numeric',
                    'min:0'
                ],
    
                'bank_amount' => [
                    'nullable',
                    'numeric',
                    'min:0'
                ],
    
                'collection_date' => [
                    'required',
                    'date'
                ],
    
                'note' => [
                    'nullable',
                    'string'
                ],
            ]);
        }
    
        DB::transaction(function () use (
            $collection,
            $validated
        ) {
    
            if ($collection->entry_type === 'opening') {
    
                $collection->remaining_due =
                    (float) $validated['opening_due'];
    
                $collection->collection_date =
                    $validated['collection_date'];
    
                $collection->note =
                    $validated['note'] ?? null;
    
                $collection->save();
    
            } else {
    
                $toplist =
                    TopList::where(
                        'id',
                        $validated['toplist_id']
                    )
                    ->where(
                        'delivery_man_id',
                        $collection->delivery_man_id
                    )
                    ->first();
    
                if (!$toplist) {
    
                    throw ValidationException::withMessages([
                        'toplist_id' =>
                            'Invalid Toplist.'
                    ]);
                }
    
                $duplicate =
                    DeliveryManCollection::where(
                        'toplist_id',
                        $toplist->id
                    )
                    ->where(
                        'entry_type',
                        'collection'
                    )
                    ->where(
                        'id',
                        '!=',
                        $collection->id
                    )
                    ->exists();
    
                if ($duplicate) {
    
                    throw ValidationException::withMessages([
                        'toplist_id' =>
                            'This Toplist is already collected.'
                    ]);
                }
    
                $collection->toplist_id =
                    $toplist->id;
    
                /*
                 * Current Toplist amount snapshot
                 */
                $collection->toplist_amount =
                    DB::table('invoices')
                    ->where('delivery_man_id', $collection->delivery_man_id)
                    ->whereDate('date', $toplist->date)
                    ->sum('delivered_amount_after_round');
    
                $collection->cash_amount =
                    (float) (
                        $validated['cash_amount'] ?? 0
                    );
    
                $collection->bank_amount =
                    (float) (
                        $validated['bank_amount'] ?? 0
                    );
    
                $collection->collection_date =
                    $validated['collection_date'];
    
                $collection->note =
                    $validated['note'] ?? null;
    
                $totalPaid =
                    $collection->cash_amount +
                    $collection->bank_amount;
    
                /*
                 * Prevent over payment after recalculation
                 */
                $previousDue =
                    DeliveryManCollection::where(
                        'delivery_man_id',
                        $collection->delivery_man_id
                    )
                    ->where(
                        'id',
                        '<',
                        $collection->id
                    )
                    ->orderByDesc('collection_date')
                    ->orderByDesc('id')
                    ->value('remaining_due') ?? 0;
    
                $totalDue =
                    (float) $previousDue +
                    (float) $collection->toplist_amount;
    
                if ($totalPaid > $totalDue) {
    
                    throw ValidationException::withMessages([
                        'cash_amount' =>
                            'Total payment cannot exceed total due.'
                    ]);
                }
    
                $collection->save();
            }
    
            /*
            |--------------------------------------------------------------------------
            | Recalculate chain
            |--------------------------------------------------------------------------
            */
    
            $this->recalculateFrom(
                $collection->delivery_man_id,
                $collection->id
            );
        });
    
        return redirect()
            ->route(
                'admin.delivery-man-collections.index',
                [
                    'delivery_man_id' =>
                        $collection->delivery_man_id
                ]
            )
            ->with(
                'success',
                'Entry updated successfully.'
            );
    }


    /**
     * Delete entry
     */
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {

            $collection =
                DeliveryManCollection::findOrFail($id);

            $deliveryManId =
                $collection->delivery_man_id;

            $deletedId =
                $collection->id;

            /*
            |--------------------------------------------------------------------------
            | Delete
            |--------------------------------------------------------------------------
            */

            $collection->delete();

            /*
            |--------------------------------------------------------------------------
            | Recalculate all future entries
            |--------------------------------------------------------------------------
            */

            $nextCollection =
                DeliveryManCollection::where(
                    'delivery_man_id',
                    $deliveryManId
                )
                ->where(
                    'id',
                    '>',
                    $deletedId
                )
                ->orderBy('id')
                ->first();

            if ($nextCollection) {

                $this->recalculateFrom(
                    $deliveryManId,
                    $nextCollection->id
                );
            }
        });

        return back()->with(
            'success',
            'Collection deleted successfully.'
        );
    }


    /**
     * AJAX: Delivery Man current due
     */
    public function getDue($deliveryManId)
    {
        $deliveryMan =
            DeliveryMan::findOrFail(
                $deliveryManId
            );

        $currentDue =
            $this->getCurrentDue(
                $deliveryMan->id
            );

        $openingExists =
            DeliveryManCollection::where(
                'delivery_man_id',
                $deliveryMan->id
            )
            ->where(
                'entry_type',
                'opening'
            )
            ->exists();

        return response()->json([
            'success' => true,

            'delivery_man_id' =>
                $deliveryMan->id,

            'current_due' =>
                round($currentDue, 2),

            'opening_exists' =>
                $openingExists,
        ]);
    }


    /**
     * AJAX: Get Toplist
     */
    // public function getToplist(
    //     Request $request
    // ) {

    //     $request->validate([

    //         'toplist_id' => [
    //             'required'
    //         ],

    //         'delivery_man_id' => [
    //             'required',
    //             'exists:delivery_men,id'
    //         ],
    //     ]);

    //     $toplist =
    //         TopList::query()
    //         ->where(
    //             'id',
    //             $request->toplist_id
    //         )
    //         ->where(
    //             'delivery_man_id',
    //             $request->delivery_man_id
    //         )
    //         ->first();

    //     if (!$toplist) {

    //         return response()->json([
    //             'success' => false,

    //             'message' =>
    //                 'Toplist not found or does not belong to this Delivery Man.'
    //         ], 404);
    //     }

    //     $alreadyCollected =
    //         DeliveryManCollection::where(
    //             'toplist_id',
    //             $toplist->id
    //         )
    //         ->where(
    //             'entry_type',
    //             'collection'
    //         )
    //         ->exists();

    //     return response()->json([

    //         'success' => true,

    //         'id' => $toplist->id,

    //         'amount' =>
    //             (float) $toplist->amount,

    //         'already_collected' =>
    //             $alreadyCollected,
    //     ]);
    // }
    
    
    
    public function getToplist(Request $request)
    {
        $request->validate([
            'toplist_id' => [
                'required'
            ],
    
            'delivery_man_id' => [
                'required',
                'exists:delivery_men,id'
            ],
        ]);
    
        /*
        |--------------------------------------------------------------------------
        | Get TopList
        |--------------------------------------------------------------------------
        */
    
        $toplist = TopList::query()
            ->where('id', $request->toplist_id)
            ->first();
    
        if (!$toplist) {
    
            return response()->json([
                'success' => false,
                'message' => 'Toplist not found.'
            ], 404);
        }
    
    
        /*
        |--------------------------------------------------------------------------
        | Get TopList Date
        |--------------------------------------------------------------------------
        */
    
        $toplistDate = $toplist->date;
    
    
        /*
        |--------------------------------------------------------------------------
        | Calculate TopList Amount
        |--------------------------------------------------------------------------
        |
        | Delivery Man + TopList Date
        |        ↓
        | invoices
        |        ↓
        | SUM(delivered_amount_after_round)
        |
        */
    
        $toplistAmount = DB::table('invoices')
            ->where('delivery_man_id', $request->delivery_man_id)
            ->whereDate('date', $toplistDate)
            ->sum('delivered_amount_after_round');
    
    
        /*
        |--------------------------------------------------------------------------
        | Check Already Collected
        |--------------------------------------------------------------------------
        */
    
        $alreadyCollected = DeliveryManCollection::where(
            'toplist_id',
            $toplist->id
        )
        ->where(
            'entry_type',
            'collection'
        )
        ->exists();
    
    
        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */
    
        return response()->json([
    
            'success' => true,
    
            'id' => $toplist->id,
    
            'date' => $toplistDate,
    
            'amount' => (float) $toplistAmount,
    
            'already_collected' => $alreadyCollected,
    
        ]);
}


    /**
     * Get current due
     */
    private function getCurrentDue(
        $deliveryManId
    ) {

        $last =
            DeliveryManCollection::where(
                'delivery_man_id',
                $deliveryManId
            )
            ->orderByDesc('collection_date')
            ->orderByDesc('id')
            ->first();

        return $last
            ? (float) $last->remaining_due
            : 0;
    }


    /**
     * Recalculate current and all future
     * records for a Delivery Man
     */
    private function recalculateFrom(
        $deliveryManId,
        $fromId
    ) {

        /*
        |--------------------------------------------------------------------------
        | Get previous balance
        |--------------------------------------------------------------------------
        */

        $previous =
            DeliveryManCollection::where(
                'delivery_man_id',
                $deliveryManId
            )
            ->where(
                'id',
                '<',
                $fromId
            )
            ->orderByDesc('collection_date')
            ->orderByDesc('id')
            ->first();

        $previousDue =
            $previous
                ? (float) $previous->remaining_due
                : 0;

        /*
        |--------------------------------------------------------------------------
        | Get current + future
        |--------------------------------------------------------------------------
        */

        $collections =
            DeliveryManCollection::where(
                'delivery_man_id',
                $deliveryManId
            )
            ->where(
                'id',
                '>=',
                $fromId
            )
            ->orderBy('collection_date')
            ->orderBy('id')
            ->get();

        foreach ($collections as $collection) {

            /*
            |--------------------------------------------------------------------------
            | Opening entry
            |--------------------------------------------------------------------------
            */

            if (
                $collection->entry_type
                ===
                'opening'
            ) {

                $previousDue =
                    (float) $collection->remaining_due;

                $collection->previous_due = 0;
                $collection->total_paid = 0;

                $collection->save();

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Normal collection
            |--------------------------------------------------------------------------
            */

            $toplistAmount =
                (float) $collection->toplist_amount;

            $cash =
                (float) $collection->cash_amount;

            $bank =
                (float) $collection->bank_amount;

            $totalPaid =
                $cash + $bank;

            $totalDue =
                $previousDue +
                $toplistAmount;

            $remainingDue =
                $totalDue -
                $totalPaid;

            /*
            |--------------------------------------------------------------------------
            | Save
            |--------------------------------------------------------------------------
            */

            $collection->previous_due =
                $previousDue;

            $collection->total_paid =
                $totalPaid;

            $collection->remaining_due =
                $remainingDue;

            $collection->save();

            $previousDue =
                $remainingDue;
        }
    }
}