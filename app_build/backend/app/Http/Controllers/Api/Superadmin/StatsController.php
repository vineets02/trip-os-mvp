<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AiGenerationLog;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function summary()
    {
        $totalUsers = User::count();
        $totalTrips = Trip::count();
        $totalTokens = AiGenerationLog::sum('token_count');
        
        $aiSuccessRate = 0;
        $totalAiRequests = AiGenerationLog::count();
        if ($totalAiRequests > 0) {
            $successAiRequests = AiGenerationLog::where('status', 'success')->count();
            $aiSuccessRate = round(($successAiRequests / $totalAiRequests) * 100, 2);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'total_users' => $totalUsers,
                'total_trips' => $totalTrips,
                'total_tokens' => $totalTokens,
                'ai_success_rate' => $aiSuccessRate . '%',
                'active_users_24h' => User::where('updated_at', '>=', now()->subDay())->count(),
            ]
        ]);
    }

    public function aiUsage()
    {
        $usageByFeature = AiGenerationLog::select('feature', DB::raw('SUM(token_count) as total_tokens'), DB::raw('COUNT(*) as request_count'))
            ->groupBy('feature')
            ->orderBy('total_tokens', 'desc')
            ->get();

        $usageByModel = AiGenerationLog::select('model', DB::raw('SUM(token_count) as total_tokens'))
            ->groupBy('model')
            ->orderBy('total_tokens', 'desc')
            ->get();

        $dailyTokens = AiGenerationLog::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(token_count) as total_tokens'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'by_feature' => $usageByFeature,
                'by_model' => $usageByModel,
                'daily_tokens_30d' => $dailyTokens,
            ]
        ]);
    }

    public function userGrowth()
    {
        $dailySignups = User::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'daily_signups_30d' => $dailySignups,
            ]
        ]);
    }
}
