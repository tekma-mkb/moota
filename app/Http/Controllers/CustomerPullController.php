<?php

namespace App\Http\Controllers;

use App\Services\ErpNext\CustomerPullService;
use App\Services\ErpNext\DataTransferObjects\CustomerPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class CustomerPullController extends Controller
{
    /**
     * Manually trigger a customer sync from ERPNext.
     */
    public function __invoke(CustomerPullService $service): RedirectResponse
    {
        try {
            $result = $service->pull();
        } catch (ErpNextException $exception) {
            Log::warning('ERPNext customer pull failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('customers.index')
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Unable to pull customers from ERPNext. Please check the integration settings.',
                ]);
        }

        return redirect()
            ->route('customers.index')
            ->with('flash', $this->buildFlashPayload($result));
    }

    /**
     * Build a flash payload for the pull result.
     *
     * @return array{type: string, message: string}
     */
    private function buildFlashPayload(CustomerPullResult $result): array
    {
        if ($result->wasSkipped()) {
            return [
                'type' => 'warning',
                'message' => 'ERPNext integration is not active or configured yet.',
            ];
        }

        return [
            'type' => 'success',
            'message' => sprintf(
                'ERPNext sync complete. Created %d, updated %d, skipped %d.',
                $result->created,
                $result->updated,
                $result->skipped,
            ),
        ];
    }
}

