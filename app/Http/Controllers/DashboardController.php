<?php

namespace App\Http\Controllers;

use App\Repositories\TransactionRepository;
use App\Services\AlertService;
use App\Services\StatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StatsService $stats,
        private readonly AlertService $alerts,
        private readonly TransactionRepository $transactions,
    ) {}

    public function index(): View
    {
        return view('dashboard.index', [
            'summary' => $this->stats->summary(),
            'series' => $this->stats->monthlySeries(6),
            'byType' => $this->stats->byType(),
            'topCases' => $this->stats->topCases(5),
            'recent' => $this->transactions->recent(8),
            'alerts' => $this->alerts->all(),
        ]);
    }
}
