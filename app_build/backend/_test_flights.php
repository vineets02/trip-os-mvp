<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Test the flightSuggest endpoint locally
$controller = $app->make(\App\Http\Controllers\Api\Ai\TripAiController::class);
$openAI = $app->make(\App\Services\OpenAIService::class);
$trip = \App\Models\Trip::find(1);

$request = \Illuminate\Http\Request::create('/api/v1/trips/1/ai/flight/suggest', 'POST', [
    'source' => 'New Delhi',
    'destination' => 'Dubai',
    'date' => '2026-06-20',
]);
$user = \App\Models\User::find(1);
$request->setUserResolver(function() use ($user) { return $user; });

try {
    $response = $controller->flightSuggest($request, $trip, $openAI);
    echo "SUCCESS:\n";
    echo $response->getContent();
} catch (\Exception $e) {
    echo "ERROR:\n";
    echo $e->getMessage();
}
