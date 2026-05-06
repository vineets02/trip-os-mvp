<?php

namespace App\Filament\Widgets;

use App\Models\AiGenerationLog;
use Filament\Widgets\ChartWidget;

class AiGenerationStats extends ChartWidget
{
    protected ?string $heading = 'AI Generation Success Rate';
    
    protected static ?int $sort = 4;

    protected function getData(): array
    {
        $success = AiGenerationLog::where('status', 'success')->count();
        $fail = AiGenerationLog::where('status', 'fail')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Generations',
                    'data' => [$success, $fail],
                    'backgroundColor' => ['#4ade80', '#f87171'],
                ],
            ],
            'labels' => ['Success', 'Failed'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
