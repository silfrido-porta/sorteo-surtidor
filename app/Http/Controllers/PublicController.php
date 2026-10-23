<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use App\Models\Station;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'stations' => Station::active()->orderBy('name')->get(),
        ]);
    }

    public function terms(): View
    {
        return view('public.terms');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function winners(): View
    {
        $draw = Draw::where('status', Draw::VALID)
            ->where('published', true)
            ->with(['winners.entry.station', 'substitutes.entry.station'])
            ->first();

        return view('public.winners', ['draw' => $draw]);
    }
}
