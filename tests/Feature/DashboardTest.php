<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_dashboard_renders_tasks_and_assets(): void
    {
        $user = User::factory()->create(['email' => 'qa.tester@example.test']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Account dashboard')
            ->assertSee('qa.tester@example.test')
            ->assertSee('Onboarding queue')
            ->assertSee('Write Welcome email')
            ->assertSee('12/9/2026')
            ->assertSee('Review first-week feedback')
            ->assertSee('1/4/2027')
            ->assertSee('dashboard.css')
            ->assertSee('dashboard.js');
    }

    public function test_dashboard_script_implements_case_insensitive_search_dynamic_progress_and_date_sorting(): void
    {
        $script = file_get_contents(public_path('dashboard.js'));
        $this->assertIsString($script);

        $this->assertStringContainsString('.toLowerCase()', $script);
        $this->assertStringContainsString('function updateProgress()', $script);
        $this->assertStringContainsString('function parseDueDate(', $script);
        $this->assertStringNotContainsString('localeCompare', $script);
    }

    public function test_dashboard_stylesheet_meets_contrast_and_mobile_layout_rules(): void
    {
        $css = file_get_contents(public_path('dashboard.css'));
        $this->assertIsString($css);

        $this->assertStringContainsString('color: #493c00;', $css);
        $this->assertStringNotContainsString('#9c894a', $css);
        $this->assertStringContainsString('grid-template-columns: minmax(0, 1fr);', $css);
        $this->assertStringContainsString('overflow-x: auto;', $css);
        $this->assertStringContainsString('flex-wrap: wrap;', $css);
        $this->assertStringNotContainsString('210px 690px', $css);
        $this->assertStringNotContainsString('width: max-content;', $css);
    }
}
