<?php

namespace App\Http\Controllers;

use App\Services\ErpNext\ItemPullService;
use App\Services\ErpNext\DataTransferObjects\ItemPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class ItemPullController extends Controller
{
    /**
     * Manually trigger an item sync from ERPNext.
     */
    public function __invoke(ItemPullService $service): RedirectResponse
    {
        try {
            $result = $service->pull();
        } catch (ErpNextException $exception) {
            Log::warning('ERPNext item pull failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('items.index')
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Unable to pull items from ERPNext. Please check the integration settings.',
                ]);
        }

        return redirect()
            ->route('items.index')
            ->with('flash', $this->buildFlashPayload($result));
    }

    /**
     * Build a flash payload for the pull result.
     *
     * @return array{type: string, message: string}
     */
    private function buildFlashPayload(ItemPullResult $result): array
    {
        if ($result->disabled) {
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
