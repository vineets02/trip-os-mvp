<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$days = \App\Models\TripDay::all()->toArray();
echo "ALL DAYS:\n";
echo json_encode($days, JSON_PRETTY_PRINT);

$items = \App\Models\ItineraryItem::all()->toArray();
echo "\nALL ITEMS:\n";
echo json_encode($items, JSON_PRETTY_PRINT);
