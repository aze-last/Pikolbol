<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackPageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        try {
            if (! Schema::hasTable('page_views')) {
                return $response;
            }

            $todayManila = CarbonImmutable::now('Asia/Manila')->toDateString();
            $ua = substr((string) $request->userAgent(), 0, 200);
            $visitorHash = hash('sha256', $todayManila.'|'.($request->ip() ?? '0.0.0.0').'|'.$ua.'|'.config('app.key'));

            PageView::query()->create([
                'path' => $this->normalizedPath($request),
                'visitor_hash' => $visitorHash,
                'viewed_date' => $todayManila,
                'created_at' => CarbonImmutable::now('UTC'),
            ]);
        } catch (\Throwable) {
            // Never interrupt a customer page load if analytics logging fails
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return false;
        }

        if ($request->hasHeader('X-Livewire') || $request->ajax()) {
            return false;
        }

        if ($request->is(
            'admin',
            'admin/*',
            'front-desk',
            'front-desk/*',
            'staff',
            'staff/*',
            'livewire/*',
            'api/*',
            'up',
            'sitemap.xml',
            'payments/*',
            'venue/payment-qr',
            'bookings/*/calendar.ics',
        )) {
            return false;
        }

        $ua = strtolower((string) $request->userAgent());
        if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|curl|wget|python-requests/', $ua) === 1) {
            return false;
        }

        return true;
    }

    private function normalizedPath(Request $request): string
    {
        if ($request->is('bookings/*/pay')) {
            return '/bookings/[pass]/pay';
        }

        if ($request->is('bookings/*')) {
            return '/bookings/[pass]';
        }

        $raw = '/'.ltrim($request->path(), '/');

        return substr($raw === '//' ? '/' : $raw, 0, 191);
    }
}
