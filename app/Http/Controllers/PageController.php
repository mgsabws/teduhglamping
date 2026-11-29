<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function checkout(Request $request): View
    {
        return view('public.checkout', ['orderCode' => $request->input('order_code')]);
    }

    public function payment(string $orderCode): RedirectResponse
    {
        return redirect('/checkout?order_code='.urlencode($orderCode));
    }

    public function posFood(): View
    {
        return view('pos.index', ['foodOnly' => true]);
    }
}
