<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignTokensTest extends TestCase
{
    public function test_css_contains_design_tokens(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('--paper: #FFFFFF', $css);
        $this->assertStringContainsString('--mist: #F4F7F9', $css);
        $this->assertStringContainsString('--card: #FFFFFF', $css);
        $this->assertStringContainsString('--ink: #0B192C', $css);
        $this->assertStringContainsString('--ink-soft: #5B6B7C', $css);
        $this->assertStringContainsString('--court: #0B192C', $css);
        $this->assertStringContainsString('--court-dark: #13294B', $css);
        $this->assertStringContainsString('--ball: #D6F23A', $css);
        $this->assertStringContainsString('--sky: #3BA3E6', $css);
        $this->assertStringContainsString('--clay: #E8573C', $css);
        $this->assertStringContainsString('--amber: #F2B233', $css);
        $this->assertStringContainsString('--line: #E6EAF0', $css);
        $this->assertStringContainsString("'Bricolage Grotesque'", $css);
        $this->assertStringContainsString("'DM Sans'", $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString('tabular-nums', $css);
    }
}
