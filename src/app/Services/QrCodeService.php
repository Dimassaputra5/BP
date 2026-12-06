<?php

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class QrCodeService
{
    public function generateDataUri(string $payload, int $size = 180): string
    {
        $qrCode = new QrCode(
            data: $payload,
            size: $size,
            margin: 6,
        );

        $writer = new PngWriter();

        return $writer->write($qrCode)->getDataUri();
    }
}
