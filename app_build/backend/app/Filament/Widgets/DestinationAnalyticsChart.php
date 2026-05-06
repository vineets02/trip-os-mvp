<?php

namespace App\Filament\Widgets;

use App\Models\Trip;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class DestinationAnalyticsChart extends ChartWidget
{
    protected ?string $heading = 'Most Planned Destinations';
    
    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $data = Trip::query()
            ->select('destination', DB::raw('count(*) as count'))
            ->groupBy('destination')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Number of Trips',
                    'data' => $data->pluck('count')->toArray(),
                    'backgroundColor' => [
                        '#36A2EB', '#FF6384', '#FFCE56', '#4BC0C0', '#9966FF', 
                        '#FF9F40', '#C9CBCF', '#7BC225', '#EB6F33', '#257BC2'
                    ],
                ],
            ],
            'labels' => $data->pluck('destination')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
