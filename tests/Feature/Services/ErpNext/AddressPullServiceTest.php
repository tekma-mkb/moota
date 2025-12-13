<?php

namespace Tests\Feature\Services\ErpNext;

use App\Models\Address;
use App\Models\Customer;
use App\Services\ErpNext\AddressPullService;
use App\Services\ErpNext\ErpNextClient;
use App\Services\ErpNext\ErpNextSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class AddressPullServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::factory()->create([
            'erpnext_docname' => 'CUST-001',
        ]);
    }

    public function test_it_returns_disabled_result_when_settings_not_ready(): void
    {
        $settings = Mockery::mock(ErpNextSettings::class);
        $settings->shouldReceive('isReady')->once()->andReturnFalse();

        $service = new AddressPullService(
            Mockery::mock(ErpNextClient::class),
            $settings
        );

        $result = $service->pull();

        $this->assertTrue($result->wasSkipped());
        $this->assertSame('disabled', $result->status);
    }

    public function test_it_pulls_addresses_from_erpnext(): void
    {
        $erpData = [
            'data' => [
                [
                    'name' => 'ADDR-001',
                    'address_title' => 'Home Address',
                    'address_line1' => '123 Main St',
                    'city' => 'Jakarta',
                    'county' => 'Central Jakarta',
                    'state' => 'DKI Jakarta',
                    'links' => [
                        [
                            'link_doctype' => 'Customer',
                            'link_name' => 'CUST-001',
                        ],
                    ],
                    'is_primary_address' => 1,
                    'phone' => '+62123456789',
                    'custom_koordinat_gps' => '{"type":"Point","coordinates":[106.8456,-6.2088]}',
                ],
                [
                    'name' => 'ADDR-002',
                    'address_title' => 'Office Address',
                    'address_line1' => '456 Office Park',
                    'city' => 'Jakarta',
                    'county' => 'South Jakarta',
                    'state' => 'DKI Jakarta',
                    'customer' => 'CUST-001',
                    'is_primary_address' => 0,
                    'phone' => '+62223456789',
                    'custom_koordinat_gps' => '-6.1234, 106.5678',
                ],
                [
                    'name' => 'ADDR-003',
                    'address_title' => 'Legacy Address',
                    'address_line1' => '789 Legacy St',
                    'city' => 'Jakarta',
                    'county' => 'West Jakarta',
                    'state' => 'DKI Jakarta',
                    'customer' => 'CUST-001',
                    'is_primary_address' => 0,
                    'phone' => '+6233456789',
                    'latitude' => '-6.3000',
                    'longitude' => '106.9000',
                ],
            ],
        ];

        $settings = Mockery::mock(ErpNextSettings::class);
        $settings->shouldReceive('isReady')->once()->andReturnTrue();
        $settings->shouldReceive('shouldFilterAvailableCustomers')->once()->andReturnFalse();

        $client = Mockery::mock(ErpNextClient::class);
        $client->shouldReceive('get')
            ->once()
            ->with('resource/Address', Mockery::type('array'))
            ->andReturn($erpData);

        $service = new AddressPullService($client, $settings);
        $result = $service->pull();

        $this->assertSame('ok', $result->status);
        $this->assertSame(3, $result->created);
        $this->assertSame(0, $result->updated);
        $this->assertSame(0, $result->skipped);

        $this->assertDatabaseHas('addresses', [
            'erpnext_docname' => 'ADDR-001',
            'customer_id' => $this->customer->id,
            'title' => 'Home Address',
            'detail' => '123 Main St',
            'city' => 'Jakarta',
            'district' => 'Central Jakarta',
            'province' => 'DKI Jakarta',
            'is_primary' => true,
            'contact_phone' => '+62123456789',
            'coordinates' => ['lat' => -6.2088, 'lng' => 106.8456],
        ]);

        $this->assertDatabaseHas('addresses', [
            'erpnext_docname' => 'ADDR-002',
            'customer_id' => $this->customer->id,
            'title' => 'Office Address',
            'detail' => '456 Office Park',
            'city' => 'Jakarta',
            'district' => 'South Jakarta',
            'province' => 'DKI Jakarta',
            'is_primary' => false,
            'contact_phone' => '+62223456789',
            'coordinates' => ['lat' => -6.1234, 'lng' => 106.5678],
        ]);

        $this->assertDatabaseHas('addresses', [
            'erpnext_docname' => 'ADDR-003',
            'customer_id' => $this->customer->id,
            'title' => 'Legacy Address',
            'detail' => '789 Legacy St',
            'city' => 'Jakarta',
            'district' => 'West Jakarta',
            'province' => 'DKI Jakarta',
            'is_primary' => false,
            'contact_phone' => '+6233456789',
            'coordinates' => ['lat' => -6.3000, 'lng' => 106.9000],
        ]);
    }

    public function test_it_updates_existing_addresses(): void
    {
        $address = Address::factory()->create([
            'customer_id' => $this->customer->id,
            'erpnext_docname' => 'ADDR-001',
            'title' => 'Old Title',
            'detail' => 'Old Address',
        ]);

        $erpData = [
            'data' => [
                [
                    'name' => 'ADDR-001',
                    'address_title' => 'Updated Title',
                    'address_line1' => 'Updated Address',
                    'city' => 'New City',
                    'customer' => 'CUST-001',
                ],
            ],
        ];

        $settings = Mockery::mock(ErpNextSettings::class);
        $settings->shouldReceive('isReady')->once()->andReturnTrue();
        $settings->shouldReceive('shouldFilterAvailableCustomers')->once()->andReturnFalse();

        $client = Mockery::mock(ErpNextClient::class);
        $client->shouldReceive('get')
            ->once()
            ->with('resource/Address', Mockery::type('array'))
            ->andReturn($erpData);

        $service = new AddressPullService($client, $settings);
        $result = $service->pull();

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->updated);
        $this->assertSame(0, $result->skipped);

        $address->refresh();
        $this->assertSame('Updated Title', $address->title);
        $this->assertSame('Updated Address', $address->detail);
        $this->assertSame('New City', $address->city);
    }

    public function test_it_skips_addresses_without_customer(): void
    {
        $erpData = [
            'data' => [
                [
                    'name' => 'ADDR-001',
                    'address_title' => 'Orphan Address',
                    'address_line1' => '123 Unknown St',
                    'customer' => 'UNKNOWN-CUST',
                ],
            ],
        ];

        $settings = Mockery::mock(ErpNextSettings::class);
        $settings->shouldReceive('isReady')->once()->andReturnTrue();
        $settings->shouldReceive('shouldFilterAvailableCustomers')->once()->andReturnFalse();

        $client = Mockery::mock(ErpNextClient::class);
        $client->shouldReceive('get')
            ->once()
            ->with('resource/Address', Mockery::type('array'))
            ->andReturn($erpData);

        $service = new AddressPullService($client, $settings);
        $result = $service->pull();

        $this->assertSame(0, $result->created);
        $this->assertSame(0, $result->updated);
        $this->assertSame(1, $result->skipped);

        $this->assertDatabaseCount('addresses', 0);

        $this->assertSame(0, $result->created);
        $this->assertSame(0, $result->updated);
        $this->assertSame(1, $result->skipped);
    }

    public function test_it_handles_geolocation_parsing_correctly(): void
    {
        $erpData = [
            'data' => [
                [
                    'name' => 'ADDR-JSON',
                    'address_title' => 'JSON Geolocation',
                    'address_line1' => '123 JSON St',
                    'links' => [
                        [
                            'link_doctype' => 'Customer',
                            'link_name' => 'CUST-001',
                        ],
                    ],
                    'custom_koordinat_gps' => '{"type":"Point","coordinates":[106.8456,-6.2088]}',
                ],
                [
                    'name' => 'ADDR-COMMA',
                    'address_title' => 'Comma Geolocation',
                    'address_line1' => '456 Comma St',
                    'links' => [
                        [
                            'link_doctype' => 'Customer',
                            'link_name' => 'CUST-001',
                        ],
                    ],
                    'custom_koordinat_gps' => '-6.1234, 106.5678',
                ],
                [
                    'name' => 'ADDR-INVALID',
                    'address_title' => 'Invalid Geolocation',
                    'address_line1' => '789 Invalid St',
                    'links' => [
                        [
                            'link_doctype' => 'Customer',
                            'link_name' => 'CUST-001',
                        ],
                    ],
                    'custom_koordinat_gps' => 'invalid geolocation',
                ],
            ],
        ];

        $settings = Mockery::mock(ErpNextSettings::class);
        $settings->shouldReceive('isReady')->once()->andReturnTrue();
        $settings->shouldReceive('shouldFilterAvailableCustomers')->once()->andReturnFalse();

        $client = Mockery::mock(ErpNextClient::class);
        $client->shouldReceive('get')
            ->once()
            ->with('resource/Address', Mockery::type('array'))
            ->andReturn($erpData);

        $service = new AddressPullService($client, $settings);
        $result = $service->pull();

        $this->assertSame(3, $result->created);
        $this->assertSame(0, $result->updated);
        $this->assertSame(0, $result->skipped);

        $this->assertDatabaseHas('addresses', [
            'erpnext_docname' => 'ADDR-JSON',
            'title' => 'JSON Geolocation',
            'coordinates' => ['lat' => -6.2088, 'lng' => 106.8456],
        ]);

        $this->assertDatabaseHas('addresses', [
            'erpnext_docname' => 'ADDR-COMMA',
            'title' => 'Comma Geolocation',
            'coordinates' => ['lat' => -6.1234, 'lng' => 106.5678],
        ]);

        $this->assertDatabaseHas('addresses', [
            'erpnext_docname' => 'ADDR-INVALID',
            'title' => 'Invalid Geolocation',
            'coordinates' => null,
        ]);
    }
}