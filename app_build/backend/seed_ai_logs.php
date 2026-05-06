<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AiGenerationLog;
use Carbon\Carbon;

for($i=0; $i<100; $i++) {
    AiGenerationLog::create([
        'trip_id' => 1,
        'feature' => ['itinerary', 'packing', 'smart_split', 'budget_forecast'][rand(0,3)],
        'model' => 'gpt-4o-mini',
        'prompt_hash' => md5(rand()),
        'token_count' => rand(500, 3500),
        'status' => rand(0, 10) > 1 ? 'success' : 'failure',
        'created_by_user_id' => 1,
        'created_at' => Carbon::now()->subDays(rand(0, 30)),
    ]);
}
echo "Seeded 100 logs.\n";
