<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $erpNextDefaults = [
            'base_url' => null,
            'is_active' => false,
            'api_key' => null,
            'api_secret' => null,
            'allowed_item_group' => [],
            'background_update_interval' => 60,
            'available_customer' => false,
            'available_customer_field_name' => null,
        ];

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'settings' => [
                'erpnext' => Setting::valuesWithPrefix('erpnext.', $erpNextDefaults),
            ],
            'flash' => fn () => array_merge(
                [
                    'message' => null,
                    'type' => null,
                ],
                (array) $request->session()->get('flash', []),
            ),
        ];
    }
}
