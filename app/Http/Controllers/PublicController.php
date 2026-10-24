<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use App\Models\Station;
use App\Support\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicController extends Controller
{
    /** La home tiene el formulario y, una vez publicados, los ganadores. */
    public function home(): View
    {
        return view('public.home', [
            'stations' => Station::active()->orderBy('name')->get(),
            'status' => Promotion::status(),
            'draw' => Draw::published(),
        ]);
    }

    public function participate(): RedirectResponse
    {
        return redirect()->to(route('home').'#participar');
    }

    public function winners(): RedirectResponse
    {
        return redirect()->to(route('home').(Draw::published() ? '#ganadores' : ''));
    }

    public function terms(): View
    {
        return view('public.terms');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }
}
