<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Customer;
use App\Services\ErpNext\AddressPullService;
use App\Services\ErpNext\DataTransferObjects\AddressPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AddressPullControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_pulls_addresses_successfully(): void
    {
        $result = AddressPullResult::success(5, 3, 2);

        $service = Mockery::mock(AddressPullService::class);
        $service->shouldReceive('pull')->once()->andReturn($result);

        $response = $this->actingAs($this->user())
            ->post(route('addresses.pull'));

        $response->assertRedirect(route('addresses.index'));
        $response->assertSessionHas('flash', [
            'type' => 'success',
            'message' => 'ERPNext address sync complete. Created 5, updated 3, skipped 2.',
        ]);
    }

    public function test_it_shows_warning_when_integration_disabled(): void
    {
        $result = AddressPullResult::disabled();

        $service = Mockery::mock(AddressPullService::class);
        $service->shouldReceive('pull')->once()->andReturn($result);

        $response = $this->actingAs($this->user())
            ->post(route('addresses.pull'));

        $response->assertRedirect(route('addresses.index'));
        $response->assertSessionHas('flash', [
            'type' => 'warning',
            'message' => 'ERPNext integration is not active or configured yet.',
        ]);
    }

    public function test_it_handles_erpnext_exception(): void
    {
        $exception = new ErpNextException('Connection failed');

        $service = Mockery::mock(AddressPullService::class);
        $service->shouldReceive('pull')->once()->andThrow($exception);

        $response = $this->actingAs($this->user())
            ->post(route('addresses.pull'));

        $response->assertRedirect(route('addresses.index'));
        $response->assertSessionHas('flash', [
            'type' => 'error',
            'message' => 'Unable to pull addresses from ERPNext. Please check the integration settings.',
        ]);
    }

    public function test_it_requires_authentication(): void
    {
        $response = $this->post(route('addresses.pull'));

        $response->assertRedirect(route('login'));
    }
}