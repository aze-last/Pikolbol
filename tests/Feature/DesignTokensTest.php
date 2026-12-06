<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignTokensTest extends TestCase
{
    public function test_css_contains_design_tokens(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('--paper: #FAF7F0', $css);
        $this->assertStringContainsString('--card: #FFFFFF', $css);
        $this->assertStringContainsString('--ink: #12211B', $css);
        $this->assertStringContainsString('--ink-soft: #55645D', $css);
        $this->assertStringContainsString('--court: #0E5A44', $css);
        $this->assertStringContainsString('--court-dark: #093D2E', $css);
        $this->assertStringContainsString('--ball: #D6F23A', $css);
        $this->assertStringContainsString('--sky: #3BA3E6', $css);
        $this->assertStringContainsString('--clay: #E8573C', $css);
        $this->assertStringContainsString('--amber: #F2B233', $css);
        $this->assertStringContainsString('--line: #E6E1D6', $css);
        $this->assertStringContainsString("'Bricolage Grotesque'", $css);
        $this->assertStringContainsString("'DM Sans'", $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString('tabular-nums', $css);
    }
}
