<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Station;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = Entry::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $byStation = Station::withCount([
            'entries',
            'entries as approved_count' => fn ($q) => $q->where('status', Entry::APPROVED),
            'entries as pending_count' => fn ($q) => $q->where('status', Entry::PENDING),
        ])->orderByDesc('entries_count')->get();

        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());
        $perDay = Entry::where('created_at', '>=', $days->first())
            ->get(['created_at'])
            ->groupBy(fn ($e) => $e->created_at->toDateString())
            ->map->count();

        return view('admin.dashboard', [
            'total' => $counts->sum(),
            'pending' => (int) ($counts[Entry::PENDING] ?? 0),
            'approved' => (int) ($counts[Entry::APPROVED] ?? 0),
            'rejected' => (int) ($counts[Entry::REJECTED] ?? 0),
            'byStation' => $byStation,
            'days' => $days->map(fn ($d) => ['date' => $d, 'count' => (int) ($perDay[$d->toDateString()] ?? 0)]),
            'draw' => Draw::where('status', Draw::VALID)->first(),
        ]);
    }
}
