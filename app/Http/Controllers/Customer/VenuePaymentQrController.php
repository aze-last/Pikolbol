<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VenuePaymentQrController extends Controller
{
    public function __invoke(Request $request, SettingService $settings): StreamedResponse
    {
        $qrPath = trim((string) $settings->get('payment_qr_path', ''));

        $disk = null;
        if ($qrPath !== '' && Storage::disk('local')->exists($qrPath)) {
            $disk = 'local';
        } elseif ($qrPath !== '' && Storage::disk('public')->exists($qrPath)) {
            $disk = 'public';
        }

        if ($disk === null) {
            abort(404);
        }

        if ($request->boolean('download')) {
            $ext = pathinfo($qrPath, PATHINFO_EXTENSION);
            $slug = Str::slug(app(SiteSettingService::class)->venueName()) ?: 'venue';
            $filename = $ext !== '' ? "{$slug}-payment-qr.{$ext}" : "{$slug}-payment-qr.png";

            return Storage::disk($disk)->download($qrPath, $filename);
        }

        return Storage::disk($disk)->response($qrPath, null, [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
