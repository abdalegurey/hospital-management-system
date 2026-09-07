<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$a = App\Models\Admission::find(6);
echo "admission_date: {$a->admission_date}\n";
echo "days: {$a->calculateDays()}\n";
echo "nightly_rate: {$a->nightly_rate}\n";
