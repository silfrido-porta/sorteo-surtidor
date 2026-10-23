<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Station;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StationController extends Controller
{
    public function index(): View
    {
        return view('admin.stations', [
            'stations' => Station::withCount('entries')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $station = Station::create($this->validated($request) + ['active' => true]);
        ActivityLog::record('station_saved', $station, ['nombre' => $station->name]);

        return back()->with('success', 'Estación agregada.');
    }

    public function update(Request $request, Station $station): RedirectResponse
    {
        $station->update($this->validated($request) + ['active' => $request->boolean('active')]);
        ActivityLog::record('station_saved', $station, ['nombre' => $station->name, 'activa' => $station->active]);

        return back()->with('success', 'Estación actualizada.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
        ]);
    }
}
