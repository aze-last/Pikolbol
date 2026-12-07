<?php

namespace Tests\Feature\Customer;

use App\Support\QrSvg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerLayoutAndQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_svg_renders_valid_iso_qr_matrix(): void
    {
        $svg = QrSvg::render('pikolbol:booking:abc123XYZ098', 180);

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('role="img"', $svg);
        $this->assertStringContainsString('aria-label="Check-in QR code"', $svg);
        $this->assertStringContainsString('<rect', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }

    public function test_customer_layout_includes_mobile_native_meta_and_tokens(): void
    {
        $html = view('layouts.customer', [
            'title' => 'Pikolbol — Book',
            'slot' => '<div>Content</div>',
        ])->render();

        $this->assertStringContainsString('viewport-fit=cover', $html);
        $this->assertStringContainsString('overflow-x-clip', $html);
        $this->assertStringContainsString('min-h-[100dvh]', $html);
        $this->assertStringContainsString('safe-area-inset-bottom', $html);
        $this->assertStringContainsString('min-h-12', $html);
    }
}
