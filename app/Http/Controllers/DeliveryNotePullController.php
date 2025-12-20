<?php

namespace App\Http\Controllers;

use App\Services\ErpNext\DeliveryNotePullService;
use App\Services\ErpNext\DataTransferObjects\DeliveryNotePullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class DeliveryNotePullController extends Controller
{
    /**
     * Manually trigger a delivery note sync from ERPNext.
     */
    public function __invoke(DeliveryNotePullService $service): RedirectResponse
    {
        try {
            $result = $service->pull();
        } catch (ErpNextException $exception) {
            Log::warning('ERPNext delivery note pull failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('delivery-notes.index')
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Unable to pull delivery notes from ERPNext. Please check the integration settings.',
                ]);
        }

        return redirect()
            ->route('delivery-notes.index')
            ->with('flash', $this->buildFlashPayload($result));
    }

    /**
     * Build a flash payload for the pull result.
     *
     * @return array{type: string, message: string}
     */
    private function buildFlashPayload(DeliveryNotePullResult $result): array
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