<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignTokensTest extends TestCase
{
    public function test_css_contains_design_tokens(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('--paper: #FAFAF7', $css);
        $this->assertStringContainsString('--mist: #EFF3EF', $css);
        $this->assertStringContainsString('--card: #FFFFFF', $css);
        $this->assertStringContainsString('--ink: #102019', $css);
        $this->assertStringContainsString('--ink-soft: #4F6359', $css);
        $this->assertStringContainsString('--court: #0B4F3E', $css);
        $this->assertStringContainsString('--court-dark: #07362A', $css);
        $this->assertStringContainsString('--ball: #D9F94A', $css);
        $this->assertStringContainsString('--sky: #2596E8', $css);
        $this->assertStringContainsString('--clay: #E85D3F', $css);
        $this->assertStringContainsString('--amber: #F5B02E', $css);
        $this->assertStringContainsString('--line: #DCE3DD', $css);
        $this->assertStringContainsString("'Bricolage Grotesque'", $css);
        $this->assertStringContainsString("'DM Sans'", $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString('tabular-nums', $css);
    }
}
