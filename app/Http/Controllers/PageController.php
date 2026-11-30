<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function terms(): View
    {
        return view('pages.terms');
    }

    public function copyright(): View
    {
        return view('pages.copyright');
    }

    public function faq(): View
    {
        return view('pages.faq');
    }
}
