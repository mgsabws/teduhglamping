<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function payment(string $orderCode): View
    {
        return view('public.payment', ['orderCode' => $orderCode]);
    }

    public function posFood(): View
    {
        return view('pos.index', ['foodOnly' => true]);
    }
}
