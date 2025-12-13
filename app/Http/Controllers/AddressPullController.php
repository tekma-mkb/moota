<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\ErpNext\AddressPullService;
use App\Services\ErpNext\DataTransferObjects\AddressPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AddressPullController extends Controller
{
    /**
     * Manually trigger an address sync from ERPNext.
     * Can pull all addresses or only for a specific customer.
     */
    public function __invoke(Request $request, AddressPullService $service): RedirectResponse
    {
        $customerId = $request->input('customer_id');
        $customer = null;

        if ($customerId) {
            $customer = Customer::find($customerId);
            if (! $customer) {
                return redirect()
                    ->route('addresses.index')
                    ->with('flash', [
                        'type' => 'error',
                        'message' => 'Customer not found.',
                    ]);
            }
        }

        try {
            $result = $customer
                ? $service->pullForCustomer($customer)
                : $service->pull();
        } catch (ErpNextException $exception) {
            Log::warning('ERPNext address pull failed.', [
                'exception' => $exception->getMessage(),
                'customer_id' => $customerId,
            ]);

            return redirect()
                ->route('addresses.index')
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Unable to pull addresses from ERPNext. Please check the integration settings.',
                ]);
        }

        return redirect()
            ->route('addresses.index')
            ->with('flash', $this->buildFlashPayload($result, $customer));
    }

    /**
     * Build a flash payload for the pull result.
     *
     * @return array{type: string, message: string}
     */
    private function buildFlashPayload(AddressPullResult $result, ?Customer $customer = null): array
    {
        if ($result->wasSkipped()) {
            return [
                'type' => 'warning',
                'message' => 'ERPNext integration is not active or configured yet.',
            ];
        }

        $customerInfo = $customer ? " for {$customer->name}" : '';
        $message = sprintf(
            'ERPNext address sync%s complete. Created %d, updated %d, skipped %d.',
            $customerInfo,
            $result->created,
            $result->updated,
            $result->skipped,
        );

        return [
            'type' => 'success',
            'message' => $message,
        ];
    }
}