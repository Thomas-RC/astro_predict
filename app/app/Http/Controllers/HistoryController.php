<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use App\Models\PredictionSession;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;

class HistoryController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the history of prediction sessions.
     *
     * This view uses client-side data fetching (Alpine.js + API)
     * instead of server-side rendering to enable:
     * - Lazy loading pagination
     * - Optimistic UI updates on delete
     * - Consistent API-first approach
     */
    public function index(): View
    {
        return view('history.index', [
            'title' => 'Historia Sesji',
        ]);
    }

    /**
     * Display the details of a specific prediction session.
     *
     * This view uses server-side rendering for initial data
     * and Alpine.js for interactive elements (tabs, delete modal).
     */
    public function show(PredictionSession $session): View
    {
        // Authorization check - ensure user owns this session
        $this->authorize('view', $session);

        // Eager load coupons ordered by strategy and id
        $session->load([
            'coupons' => function ($query) {
                $query->orderBy('strategy')->orderBy('id');
            },
        ]);

        // Group coupons by strategy
        $baskets = [
            'core' => $session->coupons->where('strategy', 'core')->values(),
            'shadow' => $session->coupons->where('strategy', 'shadow')->values(),
            'astro' => $session->coupons->where('strategy', 'astro')->values(),
        ];

        // Get draw result if available
        $draw = Draw::findByDateAndSlot(
            $session->target_draw_date,
            $session->target_time_slot
        );
        $drawResult = $draw?->numbers;

        return view('history.show', [
            'title' => 'Szczegóły Sesji',
            'session' => $session,
            'baskets' => $baskets,
            'drawResult' => $drawResult,
        ]);
    }
}
