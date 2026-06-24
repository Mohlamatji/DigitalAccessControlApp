<?php
require __DIR__ . '/vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

$qrFile = __DIR__ . '/public/qrcodes/test.png';

Builder::create()
    ->writer(new PngWriter())
    ->data('Hello Hloni! This is your test QR.')
    ->size(250)
    ->margin(10)
    ->build()
    ->saveToFile($qrFile);

echo "QR code generated at: " . $qrFile;
