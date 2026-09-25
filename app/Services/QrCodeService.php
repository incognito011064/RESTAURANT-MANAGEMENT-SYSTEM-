<?php

namespace App\Services;

use App\Models\Employee;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QrCodeService
{
    public function generate(Employee $employee, bool $rotateToken = true): string
    {
        if ($rotateToken || ! $employee->qr_token) {
            $employee->update(['qr_token' => Str::uuid()]);
        }
        $payload = route('attendance.scan', ['token' => $employee->qr_token]);
        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 360,
            margin: 12,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(15, 15, 17),
            backgroundColor: new Color(255, 255, 255),
        );

        $directory = 'qr-codes';
        Storage::disk('local')->makeDirectory($directory);
        $path = $directory.'/'.$employee->id.'.svg';
        Storage::disk('local')->put($path, (new SvgWriter())->write($qrCode)->getString());

        return $path;
    }
}
