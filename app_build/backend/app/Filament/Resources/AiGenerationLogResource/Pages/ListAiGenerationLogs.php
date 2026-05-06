<?php

namespace App\Filament\Resources\AiGenerationLogResource\Pages;

use App\Filament\Resources\AiGenerationLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAiGenerationLogs extends ListRecords
{
    protected static string $resource = AiGenerationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action since logs are system generated
        ];
    }
}
