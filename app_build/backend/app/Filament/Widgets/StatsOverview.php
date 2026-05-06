<?php

namespace App\Filament\Widgets;

use App\Models\AiGenerationLog;
use App\Models\Trip;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected ?string $pollingInterval = '3s';

    protected function getStats(): array
    {
        $totalUsers = User::count();
        $totalTrips = Trip::count();
        
        // Token Tracking
        $monthlyTokenLimit = (int) env('AI_MONTHLY_TOKEN_LIMIT', 1000000);
        $monthlyTokensUsed = AiGenerationLog::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('token_count');
        $tokensLeft = max(0, $monthlyTokenLimit - $monthlyTokensUsed);
        $usagePercent = ($monthlyTokenLimit > 0) ? round(($monthlyTokensUsed / $monthlyTokenLimit) * 100, 1) : 0;
        
        $aiSuccessRate = 0;
        $totalAiRequests = AiGenerationLog::count();
        if ($totalAiRequests > 0) {
            $successAiRequests = AiGenerationLog::where('status', 'success')->count();
            $aiSuccessRate = round(($successAiRequests / $totalAiRequests) * 100, 2);
        }

        return [
            Stat::make('Total Users', $totalUsers)
                ->description('Registered accounts')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),
            Stat::make('Token Budget', number_format($monthlyTokenLimit))
                ->description('Monthly limit')
                ->descriptionIcon('heroicon-m-adjustments-horizontal')
                ->color('info'),
            Stat::make('Tokens Left', number_format($tokensLeft))
                ->description($usagePercent . '% consumed')
                ->descriptionIcon('heroicon-m-battery-50')
                ->color($usagePercent > 80 ? 'danger' : ($usagePercent > 50 ? 'warning' : 'success')),
            Stat::make('AI Success Rate', $aiSuccessRate . '%')
                ->description('Prompt stability')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color($aiSuccessRate > 90 ? 'success' : 'warning'),
        ];
    }
}
