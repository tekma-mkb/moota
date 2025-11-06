<?php

namespace Tests\Feature\Services\ErpNext;

use App\Models\Customer;
use App\Models\Setting;
use App\Services\ErpNext\CustomerPullService;
use App\Services\ErpNext\DataTransferObjects\CustomerPullResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerPullServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_skips_when_integration_not_ready(): void
    {
        Http::preventStrayRequests();

        $service = app(CustomerPullService::class);

        $result = $service->pull();

        $this->assertInstanceOf(CustomerPullResult::class, $result);
        $this->assertTrue($result->wasSkipped());
        $this->assertSame('disabled', $result->status);
        $this->assertSame(0, $result->created);
        $this->assertSame(0, $result->updated);
    }

    public function test_it_pulls_and_creates_customers_with_filter(): void
    {
        $this->configureErpNextSettings([
            'erpnext.base_url' => 'https://erp.test',
            'erpnext.is_active' => true,
            'erpnext.api_key' => 'api-key',
            'erpnext.api_secret' => 'api-secret',
            'erpnext.available_customer' => true,
            'erpnext.available_customer_field_name' => 'available_for_sync',
        ]);

        $requestAssertions = [];
        $callIndex = 0;

        Http::fake(function (Request $request) use (&$requestAssertions, &$callIndex) {
            $callIndex++;

            $this->assertSame('GET', $request->method());
            $this->assertStringStartsWith('https://erp.test/api/resource/Customer', $request->url());
            $requestAssertions[] = $request;

            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            $this->assertArrayHasKey('filters', $query);
            $filters = json_decode($query['filters'], true, flags: JSON_THROW_ON_ERROR);

            $this->assertContains(
                ['Customer', 'available_for_sync', '=', 1],
                $filters,
                'Availability filter should be forwarded to ERPNext.',
            );

            if ($callIndex === 1) {
                return Http::response([
                    'data' => [
                        [
                            'name' => 'CUST-0001',
                            'customer_name' => 'Acme Inc',
                            'mobile_no' => '123456',
                        ],
                        [
                            'name' => 'CUST-0002',
                            'customer_name' => 'Globex',
                            'phone' => '654321',
                        ],
                    ],
                ]);
            }

            return Http::response([
                'data' => [],
            ]);
        });

        $result = app(CustomerPullService::class)->pull();

        $this->assertSame('ok', $result->status);
        $this->assertSame(2, $result->created);
        $this->assertSame(0, $result->updated);
        $this->assertSame(0, $result->skipped);

        $this->assertDatabaseHas('customers', [
            'erpnext_docname' => 'CUST-0001',
            'name' => 'Acme Inc',
            'phone' => '123456',
        ]);

        $this->assertDatabaseHas('customers', [
            'erpnext_docname' => 'CUST-0002',
            'name' => 'Globex',
            'phone' => '654321',
        ]);

        $this->assertGreaterThanOrEqual(1, count($requestAssertions));
    }

    public function test_it_updates_existing_customers(): void
    {
        $this->configureErpNextSettings([
            'erpnext.base_url' => 'https://erp.test',
            'erpnext.is_active' => true,
            'erpnext.api_key' => 'api-key',
            'erpnext.api_secret' => 'api-secret',
            'erpnext.available_customer' => false,
        ]);

        Customer::create([
            'erpnext_docname' => 'CUST-0001',
            'name' => 'Legacy Name',
            'phone' => '999',
        ]);

        Http::fakeSequence()
            ->push([
                'data' => [
                    [
                        'name' => 'CUST-0001',
                        'customer_name' => 'Updated Name',
                        'mobile_no' => '111',
                    ],
                    [
                        'name' => 'CUST-0002',
                        'customer_name' => 'New Customer',
                        'mobile_no' => '222',
                    ],
                ],
            ])
            ->push(['data' => []]);

        $result = app(CustomerPullService::class)->pull();

        $this->assertSame('ok', $result->status);
        $this->assertSame(1, $result->updated);
        $this->assertSame(1, $result->created);
        $this->assertSame(0, $result->skipped);

        $this->assertDatabaseHas('customers', [
            'erpnext_docname' => 'CUST-0001',
            'name' => 'Updated Name',
            'phone' => '111',
        ]);

        $this->assertDatabaseHas('customers', [
            'erpnext_docname' => 'CUST-0002',
            'name' => 'New Customer',
            'phone' => '222',
        ]);
    }

    /**
     * Seed the Setting store with ERPNext config values.
     *
     * @param  array<string, mixed>  $settings
     */
    private function configureErpNextSettings(array $settings): void
    {
        foreach ($settings as $key => $value) {
            $dataType = $this->inferSettingDataType($value);

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'data_type' => $dataType,
                    'value' => Setting::normalizeValue($value, $dataType),
                ],
            );
        }
    }

    /**
     * Infer the data type constant for a given value.
     */
    private function inferSettingDataType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => Setting::DATA_TYPE_BOOLEAN,
            is_int($value) => Setting::DATA_TYPE_INTEGER,
            is_array($value) => Setting::DATA_TYPE_ARRAY,
            default => Setting::DATA_TYPE_STRING,
        };
    }
}
