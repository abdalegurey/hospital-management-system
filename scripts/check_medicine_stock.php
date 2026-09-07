<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (['ceftriaxon', 'ceftriaxone', 'metro', 'metronidazole'] as $n) {
    $matches = App\Models\Medicine::where('name', 'like', '%' . $n . '%')->get(['id', 'name', 'stock_quantity']);
    echo $n . ': ';
    if ($matches->isEmpty()) {
        echo "NOT FOUND\n";
    } else {
        foreach ($matches as $m) {
            echo "{$m->name} (id={$m->id}, stock={$m->stock_quantity}) ";
        }
        echo "\n";
    }
}
