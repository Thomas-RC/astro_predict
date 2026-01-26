<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Draw;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DrawController extends Controller
{
    /**
     * Display a listing of draws (public view).
     */
    public function index(Request $request): View
    {
        // Validate filter parameters
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'time_slot' => ['nullable', 'in:afternoon,evening'],
        ]);

        // Build query with filters
        $query = Draw::query()
            ->orderByDesc('draw_date')
            ->orderByDesc('time_slot');

        // Apply date filters
        if (! empty($validated['from'])) {
            $query->whereDate('draw_date', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $query->whereDate('draw_date', '<=', $validated['to']);
        }

        // Apply time slot filter
        if (! empty($validated['time_slot'])) {
            $query->where('time_slot', $validated['time_slot']);
        }

        // Paginate results (20 per page)
        $draws = $query->paginate(20)->withQueryString();

        // Get latest draw for sticky banner
        $latestDraw = Draw::getLatest();

        return view('draws.index', [
            'draws' => $draws,
            'latestDraw' => $latestDraw,
            'filters' => $validated,
        ]);
    }
}
