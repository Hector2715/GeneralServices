<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppRoutesAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_successfully(): void
    {
        $this->seed();

        $this->get(route('diagnostic.index'))->assertOk();
        $this->get(route('catalog.index'))->assertOk();
        $this->get(route('advisor.index'))->assertOk();
    }

    public function test_customer_cannot_access_admin_or_technician_panels(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get(route('admin.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('technician.index'))
            ->assertForbidden();
    }
}