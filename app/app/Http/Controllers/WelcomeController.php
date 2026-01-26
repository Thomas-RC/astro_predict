<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PredictionSession;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function index(): View
    {
        return view('welcome', [
            'userCount' => $this->getCachedUserCount(),
            'sessionCount' => $this->getCachedSessionCount(),
        ]);
    }

    private function getCachedUserCount(): int
    {
        return Cache::remember('stats:user_count', 3600, fn () => User::count());
    }

    private function getCachedSessionCount(): int
    {
        return Cache::remember('stats:session_count', 3600, fn () => PredictionSession::count());
    }
}
