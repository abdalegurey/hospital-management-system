<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\PharmacistController;
use App\Models\Medicine;
use App\Models\Prescription;
use Illuminate\Support\Facades\Route;

$p = Prescription::find(15);
if (! $p) {
    echo "Prescription 15 not found\n";
    exit(1);
}

$catalog = Medicine::with(['typeOfMedicine', 'category'])->orderBy('name')->get();
$controller = app(PharmacistController::class);
$method = new ReflectionMethod($controller, 'buildPrescriptionInventoryAlerts');
$method->setAccessible(true);
$alerts = $method->invoke($controller, $p->medicines_data ?? [], $catalog);

echo json_encode($alerts, JSON_PRETTY_PRINT) . "\n";
