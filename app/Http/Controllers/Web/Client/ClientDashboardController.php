<?php
namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientDashboardResource;
use App\Services\ClientDashboardService;
use Illuminate\Http\Request;

class ClientDashboardController extends Controller
{
    public function __construct(
        private ClientDashboardService $dashboardService
    ) {}

    /**
     * Get client dashboard data
     */
    public function index(Request $request)
    {
        $client = \Illuminate\Support\Facades\Auth::user()->client ?? \Illuminate\Support\Facades\Auth::user();
        $dashboardData = $this->dashboardService->getDashboardData($client->id);

        return new ClientDashboardResource($dashboardData);
    }

    /**
     * Get client summary
     */
    public function summary(Request $request)
    {
        $client = \Illuminate\Support\Facades\Auth::user()->client ?? \Illuminate\Support\Facades\Auth::user();
        $summary = $this->dashboardService->getClientSummary($client->id);

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }
}
