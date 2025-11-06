<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use App\Services\ErpNext\CustomerPullService;
use App\Services\ErpNext\DataTransferObjects\CustomerPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPullControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_trigger_pull(): void
    {
        $this->post(route('customers.pull'))
            ->assertRedirect(route('login'));
    }

    public function test_successful_pull_sets_success_flash(): void
    {
        $this->actingAsVerifiedUser();

        $this->mock(CustomerPullService::class)
            ->shouldReceive('pull')
            ->once()
            ->andReturn(CustomerPullResult::success(1, 2, 3));

        $response = $this->post(route('customers.pull'));

        $response->assertRedirect(route('customers.index'));
        $response->assertSessionHas('flash.type', 'success');
        $response->assertSessionHas('flash.message', 'ERPNext sync complete. Created 1, updated 2, skipped 3.');
    }

    public function test_disabled_integration_sets_warning_flash(): void
    {
        $this->actingAsVerifiedUser();

        $this->mock(CustomerPullService::class)
            ->shouldReceive('pull')
            ->once()
            ->andReturn(CustomerPullResult::disabled());

        $response = $this->post(route('customers.pull'));

        $response->assertRedirect(route('customers.index'));
        $response->assertSessionHas('flash.type', 'warning');
        $response->assertSessionHas('flash.message', 'ERPNext integration is not active or configured yet.');
    }

    public function test_exception_sets_error_flash(): void
    {
        $this->actingAsVerifiedUser();

        $this->mock(CustomerPullService::class)
            ->shouldReceive('pull')
            ->once()
            ->andThrow(new ErpNextException('Test failure'));

        $response = $this->post(route('customers.pull'));

        $response->assertRedirect(route('customers.index'));
        $response->assertSessionHas('flash.type', 'error');
        $response->assertSessionHas('flash.message', 'Unable to pull customers from ERPNext. Please check the integration settings.');
    }

    private function actingAsVerifiedUser(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);
    }
}

