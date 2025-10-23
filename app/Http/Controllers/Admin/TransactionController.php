<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryMan;
use App\Models\EmployeeDetails;
use App\Models\Invoice;
use App\Models\Purchase;
use App\Models\TopList;
use App\Models\TopListInvoice;
use App\Models\Transaction;
use App\Models\TransactionHead;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use App\Models\Users;
class TransactionController extends Controller
{
    protected $trxheads;
    protected $userTypes = [
        'admin' => 1,
        'dm' => 2,
        'emp' => 3
    ];

    public function __construct()
    {
        $this->trxheads = TransactionHead::all();
    }

    public function index(Request $request)
    {
        $f;
        if ($request->ajax()) {
            
            //$table = DataTables::of(Transaction::query());
            $table = DataTables::of(Transaction::with('user_detail')
                           ->select('transactions.*', 'users.name')
                           ->join('users', 'users.id', '=', 'transactions.created_by')
                           ->orderBy('transactions.id','desc'));
            //dd($table);
            $table->editColumn('id', function ($row) {
                return '<a target="_blank" class="btn btn-xs btn-info" href="' . route('admin.transaction.show', $row->id) . '">' . $row->id . '</a>';
            });


            $table->editColumn('referenced_to', function ($row) {
                $targetLink = ' <a class="btn btn-xs btn-primary" href="javascript:void(0)">' . $row->reference_of . '</a>';
                if ($row->transaction_head == 2) {
                    $targetLink = ' <a target="_blank" class="btn btn-xs btn-primary" href="' . route('admin.toplist.show', $row->referenced_to) . '">' . $row->referenced_to . '</a>';
                } 
                // else if ($row->transaction_head == 3) {
                //     $targetLink = ' <a target="_blank" class="btn btn-xs btn-primary" href="' . route('admin.toplist.show', $row->referenced_to) . '">' . $row->referenced_to . '</a>';
                // } 
                else if ($row->transaction_head == 1 || $row->transaction_head == 5) {
                    $targetLink = ' <a target="_blank" class="btn btn-xs btn-primary" href="' . route('admin.purchase.show', $row->referenced_to) . '">' . $row->referenced_to . '</a>';
                }
                return $targetLink;
            });
            $table->editColumn('transaction_type', function ($row) {
                return __('cruds.transactions.' . $row->transaction_type);
            });

            // filters
            
            $table->filterColumn('transaction_head', function ($query, $keyword) {
                $query->where('transaction_head', $keyword);
            });
            $table->filterColumn('transaction_type', function ($query, $keyword) {
                $query->where('transaction_type', $keyword);
            });
            $table->filterColumn('name', function ($query, $keyword) {
                $query->where('name','like', $keyword . "%");
            });
            $table->filterColumn('created_at', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                // $date1 = Carbon::parse(explode(' ',$date[0])[0]);
                // $date2 = Carbon::parse(explode(' ',$date[1])[0]);
                
                $date1 = Carbon::parse($date[0]);
                $date2 = Carbon::parse($date[1])->addDay();
                $query->where('created_at','>=',$date1)->where('created_at','<=',$date2);
            });
            $table->rawColumns(['id', 'referenced_to', 'transaction_type']);

            return $table->make(true);
        }
        return view('admin.transaction.index', [
            'trxheads' => $this->trxheads
        ]);
    }
    /**
     * Show single transaction record of given ID
     * @param Transaction
     * @return admin.transaction.show
     */
    public function show(Transaction $transaction)
    {
        $transaction->load('creator'/*, 'parent', 'children'*/);
        //dd($transaction->creator);
        switch ($transaction->transaction_head) {
            case 1:
                $transaction->data = Purchase::with('products', 'products.product')->where('id', $transaction->referenced_to)->first();
                $transaction->ref_link = route('admin.purchase.show', $transaction->referenced_to);
                break;
            case 5:
                $transaction->data = Purchase::with('products', 'products.product')->where('id', $transaction->referenced_to)->first();
                $transaction->ref_link = route('admin.purchase.show', $transaction->referenced_to);
                break;
            case 2:
                $transaction->data = TopList::with('delivery')->where('id', $transaction->referenced_to)->first();

                $transaction->toplistinvoice = TopListInvoice::with('customer', 'invoice')->groupBy('shop_id')->selectRaw('*,sum(total) as total')
                    ->where('top_list_id', $transaction->referenced_to)->get();
                $transaction->ref_link = route('admin.toplist.show', $transaction->referenced_to);
                break;
            case 3:
                // $transaction->data = TopList::with('products', 'products.product')->where('id', $transaction->referenced_to)->first();
                if ($transaction->user_type == 2) {
                    $transaction->data = DeliveryMan::where('id', $transaction->referenced_to)->first();
                }
                else {
                    $transaction->data = EmployeeDetails::where('employee_id', $transaction->referenced_to)->first();
                    $transaction->users = DB::select('select * from users where id='.$transaction->referenced_to);
                }
                break;
            case 4:
                if ($transaction->user_type == 2) {
                    $transaction->data = DeliveryMan::where('id', $transaction->referenced_to)->first();
                }
                else {
                    $transaction->data = EmployeeDetails::where('employee_id', $transaction->referenced_to)->first();
                    $transaction->users = DB::select('select * from users where id='.$transaction->referenced_to);
                }
                break;
             case 6:
            //     $transaction->data = TopList::with('products', 'products.product')->where('id', $transaction->referenced_to)->first();
                if ($transaction->user_type == 2) {
                    $transaction->data = DeliveryMan::where('id', $transaction->referenced_to)->first();
                }
                else {
                    $transaction->data = EmployeeDetails::where('employee_id', $transaction->referenced_to)->first();
                    $transaction->users = DB::select('select * from users where id='.$transaction->referenced_to);
                }
                break;
             case 7:
            //     $transaction->data = TopList::with('products', 'products.product')->where('id', $transaction->referenced_to)->first();
                if ($transaction->user_type == 2) {
                    $transaction->data = DeliveryMan::where('id', $transaction->referenced_to)->first();
                }
                else {
                    $transaction->data = EmployeeDetails::where('employee_id', $transaction->referenced_to)->first();
                    $transaction->users = DB::select('select * from users where id='.$transaction->referenced_to);
                }
                break;
            default:
                # code...
                $transaction->ref_link = "javascript:void(0)";
                break;
        }
        // dd($transaction->toArray());
        return view('admin.transaction.show', compact('transaction'));
    }

    /**
     * Show new transaction create form
     */
    public function create()
    {
        return view('admin.transaction.create', ['trxheads' => $this->trxheads]);
    }
    /**
     * Store new transaction request to database after proper validation
     * @param Request
     * @return redirect
     */
    public function store(Request $request)
    {
        //dd($request->user_type);
        if ($request->transaction_head <= 6) {
            $request->validate([
                'transaction_head' => 'required',
                'referenced_to' => 'required',
                'received_amount' => 'required|numeric|min:1'
            ]);
        } else {
            $request->validate([
                'transaction_head' => 'required',
                'received_amount' => 'required|numeric|min:1'
            ]);
        }
        $request->merge([
            'payable_amount' => abs($request->payable_amount),
            'received_amount' => abs($request->received_amount),
            'due_amount' => abs($request->due_amount)
        ]);

        try {
            $head = $this->trxheads->where('id', $request->transaction_head)->first();

            $trx = new Transaction;
            $trx->transaction_head = $request->transaction_head;
            $trx->reference_of = $head->name;
            $trx->referenced_to = $request->referenced_to;
            $trx->transaction_type = $head->transaction_type;
            $trx->received_amount = $request->received_amount;
            $trx->is_complete = 0;
            $trx->transaction_note = $request->transaction_note;
            $trx->created_by = auth()->id();

            $oldTrx = Transaction::where('referenced_to', $request->referenced_to)->where('transaction_head', $request->transaction_head)->orderBy('id', 'ASC')->get();

            $total = 0;
            if ($head->id == 2) {
                $tlInvoices = TopListInvoice::with('invoice')->where('top_list_id', $request->referenced_to)->get();
                $trx->user_type = $this->userTypes['admin'];
                $total = $tlInvoices->map(function ($o) {
                    $val = 0;
                    $discount_value = 0;
                    $discount_value = round((($o->invoice->order_amount - $o->invoice->short_amount) / 100) * $o->invoice->discount);
                    $val = round((($o->invoice->order_amount - $o->invoice->short_amount) - $discount_value) - $o->invoice->return_amount);
                    return $val;
                })->sum();

                if ($request->received_amount > $total) {
                    return redirect()->back()->withErrors('Received amount cannot be higher than total amount');
                }

                $trx->payable_amount = $total;

                $trx->due_amount = $total - $request->received_amount;
                if (count($oldTrx) > 0) {
                    $trx->transaction_parent = $oldTrx->first()->id;
                    $trx->due_amount = $total - ($request->received_amount + $oldTrx->sum('received_amount'));
                    if ($trx->due_amount == 0) {
                        $trx->is_complete = 1;
                    }
                }
                if ($trx->due_amount == 0) {
                    $trx->is_complete = 1;
                }
            } else if ($head->id == 3) {
                $trx->is_complete = 1;
                $trx->user_type = $this->userTypes[$request->user_type];
                $trx->payable_amount = $request->payable_amount;
                //$trx->received_amount = $request->payable_amount;

                $ref = Transaction::where('transaction_head', $head->id)
                    ->where('referenced_to', $request->referenced_to)
                    ->whereDate('created_at', '>=', \Carbon\Carbon::today()->firstOfMonth()->toDateString())
                    ->get();
                //dd($ref);
                if ($ref->where('is_complete', 1)->count() > 0) {
                    return redirect()->back()->withErrors('User already got salary once this month');
                }
                if ((int)$request->received_amount != (int)$request->payable_amount) {
                    return redirect()->back()->withErrors('Received amount cannot be higher than salary amount');
                }
                //dd($receive_amouunt);
                $role_id = 1;
                $data = [];
                $request->received_amount=(int)$request->received_amount;
                if ($request->user_type == "dm") {
                    $role_id = 4;
                    DeliveryMan::$withoutAppends = true;
                    $data = DeliveryMan::with('detail')->where('id', $request->referenced_to)->where('status', 'Active')->first();
                    if (is_null($data)) {
                        return redirect()->back()->withErrors('DeliveryMan is not active');
                    }
                    $employee_data = DB::select("select * from employee_details where employee_id = ?",[$request->referenced_to]);
                    if(count($employee_data) != 0){
                        DB::select("UPDATE employee_details SET current_salary = ? WHERE employee_id = ?",[$request->received_amount,$request->referenced_to]);
                        
                    }else{
                        $q = "INSERT INTO employee_details (employee_id, name, role_id, current_salary) VALUES (?, ?, ?, ?)";
                        $params = [$employee_id, $name, $role_id, $current_salary];
                        $r = DB::select($q, $params);
                    }
                } 
                if ($request->user_type == "emp") {
                    $data = DB::select('select * from users where id=?',[$request->referenced_to]);
                    $employee_data = DB::select("select * from employee_details where employee_id = ?",[$request->referenced_to]);
                    $employee_id = $request->referenced_to;
                    $name = $data[0]->name;
                    $role_id = 3;
                    $current_salary = $request->received_amount;
                    //dd($employee_data);
                    if(count($employee_data) != 0){
                        DB::select("UPDATE employee_details SET current_salary = ? WHERE employee_id = ?",[$request->received_amount,$request->referenced_to]);
                        
                    }else{
                        $q = "INSERT INTO employee_details (employee_id, name, role_id, current_salary) VALUES (?, ?, ?, ?)";
                         $params = [$employee_id, $name, $role_id, $current_salary];
                        $r = DB::select($q, $params);
                    }
                }
            } else if ($head->id == 1) {
                $purchase = Purchase::findOrFail($request->referenced_to);
                $total = abs($purchase->amount);

                if ($request->received_amount > $total) {
                    return redirect()->back()->withErrors('Received amount cannot be higher than total amount');
                }

                $trx->payable_amount = $total;

                $trx->due_amount = $total - $request->received_amount;
                if (count($oldTrx) > 0) {
                    $trx->transaction_parent = $oldTrx->first()->id;
                    $trx->due_amount = $total - ($request->received_amount + $oldTrx->sum('received_amount'));
                    if ($trx->due_amount == 0) {
                        $trx->is_complete = 1;
                    }
                }
                if ($trx->due_amount == 0) {
                    $trx->is_complete = 1;
                }
            } else if ($head->id == 5) {
                $purchase = Purchase::findOrFail($request->referenced_to);
                $total = abs($purchase->amount);

                if ($request->received_amount > $total) {
                    return redirect()->back()->withErrors('Received amount cannot be higher than total amount');
                }

                $trx->payable_amount = $total;

                $trx->due_amount = $total - $request->received_amount;
                if (count($oldTrx) > 0) {
                    $trx->transaction_parent = $oldTrx->first()->id;
                    $trx->due_amount = $total - ($request->received_amount + $oldTrx->sum('received_amount'));
                    if ($trx->due_amount == 0) {
                        $trx->is_complete = 1;
                    }
                }
                if ($trx->due_amount == 0) {
                    $trx->is_complete = 1;
                }
            } else if ($head->id == 4) {
                $trx->is_complete = 1;
                $trx->due_amount = $request->received_amount;
                $trx->payable_amount = $request->received_amount;
                $trx->user_type = $this->userTypes[$request->user_type];
                $ref = Transaction::where('transaction_head', $head->id)
                    ->where('referenced_to', $request->referenced_to)
                    ->where('is_complete', 0)
                    ->get();
                if ((int)$request->received_amount != (int)$request->payable_amount) {
                    return redirect()->back()->withErrors('Received amount cannot be higher than salary amount');
                }
                $role_id = 1;
                $data = [];
                if ($request->user_type == "dm") {
                    $role_id = 4;
                    DeliveryMan::$withoutAppends = true;
                    $data = DeliveryMan::with('detail')->where('id', $request->referenced_to)->where('status', 'Active')->first();
                    if (is_null($data)) {
                        return redirect()->back()->withErrors('DeliveryMan is not active');
                    }
                    $str = "{$data->id},\"{$data->name}\",{$role_id},{$request->received_amount}";
                    DB::SELECT(
                        "INSERT INTO `employee_details`(`employee_id`, `name`, `role_id`,`current_loan`) VALUES (" . $str . ") ON DUPLICATE KEY UPDATE `name`=:empname,`role_id`=:role_id,current_loan=`current_loan`+:curr_loan",
                        ["empname" => $data->name, "role_id" => $role_id, "curr_loan" => $request->received_amount]
                    );
                } else if ($request->user_type == "emp") {
                    $role_id = 3;
                    // $data = User::has('employees')->where('id', $request->referenced_to)->first();
                    $data = DB::select('select * from users where id=?',[$request->referenced_to]);
                    
                    //dd($data[0]);
                    $str = "{$data[0]->id},\"{$data[0]->name}\",{$role_id},{$request->received_amount}";
                    DB::SELECT(
                        "INSERT INTO `employee_details`(`employee_id`, `name`, `role_id`,`current_loan`) VALUES (" . $str . ") ON DUPLICATE KEY UPDATE `name`=:empname,`role_id`=:role_id,current_loan=`current_loan`+:curr_loan",
                        ["empname" => $data[0]->name, "role_id" => $role_id, "curr_loan" => $request->received_amount]
                    );
                }
            }else if ($head->id == 6) {
                $trx->payable_amount = $request->received_amount;
                $trx->is_complete = 1;
                $trx->user_type = $this->userTypes[$request->user_type];
                $loans = Transaction::where('transaction_head', 4)->where('referenced_to', $request->referenced_to)->where('due_amount', '>', 0)
                    ->orderBy('due_amount')->get();

                $received = $request->received_amount;
                foreach ($loans as $loan) {
                    if ($received <= 0) {
                        break;
                    } else if ($received > 0) {
                        if ($loan->due_amount > $received) {
                            $loan->due_amount = $loan->due_amount - $received;
                            $received = 0;
                        } else if ($loan->due_amount <= $received) {
                            $received = $received - $loan->due_amount;
                            $loan->due_amount = 0;
                            $loan->is_complete = 1;
                        }
                        $loan->save();
                    }
                }
                $str = "{$request->referenced_to},{$request->received_amount}";
                DB::SELECT(
                    "INSERT INTO `employee_details`(`employee_id`,`current_loan`) VALUES (" . $str . ") ON DUPLICATE KEY UPDATE current_loan=`current_loan`-:curr_loan",
                    ["curr_loan" => $request->received_amount]
                );
            } else if ($head->id == 7) {
                $trx->user_type = $this->userTypes[$request->user_type];
                $trx->is_complete = 1;
                $trx->payable_amount = $request->payable_amount;
            } else {
                if (floatval($request->received_amount - $request->payable_amount) != floatval(0)) {
                    return redirect()->back()->withErrors('Received amount and Payable Amount must be same');
                }
                $trx->payable_amount = $request->payable_amount;
                $trx->due_amount = 0;
                $trx->is_complete = 1;
            }
            $trx->save();
            return redirect()->back()->with('success', 'Operation Successful');
        }catch (\Throwable $th) {
            throw $th;
        }
    }


    /**
     * API required for fetching data before creating a transaction
     */

    public function fetch_ref_details(Request $request)
    {
        $trxhead = TransactionHead::find($request->head_id);
        $ref = "";
        $response = [];
        if ($trxhead->name == "Toplist") {
            $ref = TopList::with(['invoice', 'delivery'])->find((int)$request->ref);
            $invoices = Invoice::whereIn('id', $ref->invoice->pluck('invoice_id')->toArray())
                ->where('status', 'Completed')->get();
            if ($ref->invoice->count() == $invoices->count()) {
                $ref->invoices = $invoices;
                $response = [
                    "name" => "Toplist",
                    "data" => $ref
                ];
            } else {
                return response()->json(['message' => 'Topilist contains incomplete invoices'], 422);
            }
        }

        return response()->json($response);
    }

    public function getdata(Request $request)
    {

        $head = $this->trxheads->where('id', $request->head)->first();
        $data = [];
        if ($head->id == 2) {
            function toplistParse($data)
            {
                $len = count($data);
                $total = 0;
                for ($i = 0; $i < $len; $i++) {
                    if ($data[$i]->invoices->whereIn('status', ['Pending', 'Canceled', 'On The Way'])->count() > 0) {
                        yield -1;
                    } else {
                        if ($data[$i]->transactions->count() > 0 && $data[$i]->transactions->where('is_complete', 1)->count() > 0) {
                            yield -1;
                        } else {

                            $tmp = 0;

                            $tmp = $data[$i]->invoices->map(function ($o) {
                                $val = 0;
                                $discount_value = 0;
                                $discount_value = round((($o->order_amount - $o->short_amount) / 100) * $o->discount);
                                $val = round((($o->order_amount - $o->short_amount) - $discount_value) - $o->return_amount);
                                return $val;
                            })->sum();

                            $total = (int)$tmp > 0 ? $tmp : 0;
                            yield $total;
                        }
                    }
                }
            }
            $data = TopList::with(['delivery', 'invoices', 'transactions'])->where('date', '=', $request->date)->get();
            if (count($data) == 0) {
                return response(["message" => "No valid toplists found for {$request->date}"], 400);
            }
            foreach (toplistParse($data) as $key => $toplistParsed) {
                if ($toplistParsed == -1) {
                    unset($data[$key]);
                } else {
                    $data[$key]->setAttribute('totalSum', number_format(round($toplistParsed), 2, '.', ','));
                }
            }

            return response()->json(array_values($data->toArray()));
        } else if ($head->id == 3) {
        } else if ($head->id == 1) {
            $completedPurchase = array_column(DB::select("SELECT referenced_to from `transactions` WHERE transaction_head=1 AND created_at BETWEEN DATE_SUB(NOW(),INTERVAL 1 YEAR) AND NOW() AND is_complete = 1"), 'referenced_to');
            $data = Purchase::with('executive')->whereNotIn('id', $completedPurchase)->where('dates', '=', $request->date)->get();
            return response()->json($data);
        } else if ($head->id == 5) {
            $completedPurchase = array_column(DB::select("SELECT referenced_to from `transactions` WHERE transaction_head=1 AND created_at BETWEEN DATE_SUB(NOW(),INTERVAL 1 YEAR) AND NOW() AND is_complete = 1"), 'referenced_to');
            $data = Purchase::with('executive')
                ->where([
                    ['dates', '=', $request->date],
                    ['amount', '<', 0]
                ])
                ->whereNotIn('id', $completedPurchase)
                ->get()
                ->transform(function ($p) {
                    $p->amount = abs($p->amount);
                    $p->paid = abs($p->paid);
                    return $p;
                });
            return response()->json($data);
        }
        return response()->json('ok');
    }

    public function get_salary_loan_data(Request $request)
    {
        $data = [];
        if ($request->head == 4) {
            if ($request->userType == "dm") {
                DeliveryMan::$withoutAppends = true;
                $data = DeliveryMan::with('detail')->get();
            } else if ($request->userType == "emp") {
                // $data = User::has('employees')->get();
                 $data = DB::select('select id,name,phone,email from users where id NOT IN (select user_id from customers)');
            }
        } else if ($request->head == 3) {
            if ($request->userType == "dm") {
                DeliveryMan::$withoutAppends = true;
                $data = DeliveryMan::with('detail')->where('status', 'Active')->get();
            } else if ($request->userType == "emp") {
                // $data = User::has('employees')->get();
                 $data = DB::select('select id,name,phone,email from users where id NOT IN (select user_id from customers)');
            }
        } else if ($request->head == 6) {
            if ($request->userType == "dm") {
                $data = Transaction::with(['delivery_man' => function () {
                    DeliveryMan::$withoutAppends = true;
                }])
                    ->select('id', 'referenced_to', 'transaction_head', 'transaction_note', DB::raw('SUM(due_amount) due_amount'))
                    ->where('transaction_head', 4)->where('due_amount', '>', 0)->groupBy('referenced_to')->get();
            } else if ($request->userType == "emp") {
                $data = Transaction::whereHas('user')->with('user')
                    ->select('id', 'referenced_to', 'transaction_head', 'transaction_note', DB::raw('SUM(due_amount) due_amount'))
                    ->where('transaction_head', 4)->where('due_amount', '>', 0)->groupBy('referenced_to')->get();
            }
        }else if ($request->head == 7) {
            if ($request->userType == "dm") {
                DeliveryMan::$withoutAppends = true;
                $data = DeliveryMan::with('detail')->where('status', 'Active')->get();
            } else if ($request->userType == "emp") {
                // $data = User::has('employees')->get();
                 $data = DB::select('select id,name,phone,email from users where id NOT IN (select user_id from customers)');
            }
        } else {
            if ($request->userType == "dm") {
                DeliveryMan::$withoutAppends = true;
                $data = DeliveryMan::with('detail')->where('status', 'Active')->get();
            } else if ($request->userType == "emp") {
                // $data = User::has('employees')->get();
                $data = DB::select('select id,name,phone,email from users where id NOT IN (select user_id from customers)');
            }
        }
        return response()->json($data);
    }

    public function reference_data(Request $request)
    {
        if (!$request->head || !$request->ref_id) {
            return response()->json(['message' => 'Insufficient data given'], 422);
        }

        $head = $this->trxheads->where('id', $request->head)->first();
        if (is_null($head)) {
            return response()->json(['message' => 'Transaction head reference not found'], 404);
        }
        $data = ["due_amount" => 0.00, "new_transaction" => true];
        if ($head->id == 1 || $head->id == 2 || $head->id == 5) {
            $ref = Transaction::where('referenced_to', $request->ref_id)
                ->where('transaction_head', $request->head)
                ->orderBy('id', 'DESC')
                ->get();
            if (count($ref) > 0) {
                $data["due_amount"] = $ref->first()->due_amount;
                $data["new_transaction"] = false;
            }
        } else if ($head->id == 3) {
            $ref = Transaction::where('transaction_head', $head->id)
                ->where('referenced_to', $request->ref_id)
                ->whereDate('created_at', '>=', \Carbon\Carbon::today()->firstOfMonth()->toDateString())
                ->get();
            if ($ref->where('is_complete', 1)->count() > 0) {
                return response()->json(['message' => 'User already got salary once this month'], 400);
            }
            $data = EmployeeDetails::where('employee_id', $request->ref_id)->first();
            $data = [
                'current_salary' => $data->current_salary ?? 1.00,
                'current_loan' => $data->current_loan ?? 0.00,
            ];
        } else if ($head->id == 4) {
            $loan = Transaction::where('transaction_head', $head->id)
                ->where('referenced_to', $request->ref_id)
                ->where('is_complete', 0)
                ->get();
            $repay = Transaction::where('transaction_head', 6)
                ->where([
                    ['referenced_to', '=', $request->ref_id],
                    ['is_complete', '=', 0]
                ])
                ->get();
            $data = [
                'current_salary' => 1.00,
                'current_loan' => 0.00,
            ];
            if ($loan) {
                $data['current_loan'] = $loan->sum('received_amount');
                $data['current_loan'] = $data['current_loan'] - $repay->sum('received_amount');
            }
        }




        return response()->json($data);
    }
}
