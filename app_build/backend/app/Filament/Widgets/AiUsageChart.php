<?php

namespace App\Filament\Widgets;

use App\Models\AiGenerationLog;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AiUsageChart extends ChartWidget
{
    protected ?string $pollingInterval = '3s';
    protected ?string $heading = 'AI Token Consumption (Last 30 Days)';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = AiGenerationLog::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(token_count) as total_tokens'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Tokens Used',
                    'data' => $data->pluck('total_tokens')->toArray(),
                    'fill' => 'start',
                    'borderColor' => '#6366f1',
                    'backgroundColor' => '#6366f133',
                ],
            ],
            'labels' => $data->pluck('date')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
