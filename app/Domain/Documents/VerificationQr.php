<?php

namespace App\Domain\Documents;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

final class VerificationQr
{
    public function svg(string $url): string
    {
        return (new SvgWriter)->write(new QrCode(data: $url, size: 220, margin: 10))->getString();
    }
}
