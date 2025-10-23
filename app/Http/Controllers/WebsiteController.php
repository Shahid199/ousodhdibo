<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    public function index()
    {
        $products = Product::query()->get();
       return view('website.index',compact('products'));
    }
}
