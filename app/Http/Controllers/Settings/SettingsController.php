<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreSettingRequest;
use App\Http\Requests\Settings\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SettingsController extends Controller
{
    /**
     * Return all settings ordered by key.
     */
    public function index(): JsonResponse
    {
        $settings = Setting::query()
            ->orderBy('key')
            ->get()
            ->map(fn (Setting $setting) => $setting->toApiArray());

        return response()->json([
            'data' => $settings,
        ]);
    }

    /**
     * Persist a new setting using the provided payload.
     */
    public function store(StoreSettingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $setting = Setting::create([
            'key' => $validated['key'],
            'data_type' => $validated['data_type'],
            'value' => Setting::normalizeValue($validated['value'], $validated['data_type']),
        ]);

        return response()->json([
            'data' => $setting->fresh()->toApiArray(),
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Setting $setting): JsonResponse
    {
        return response()->json([
            'data' => $setting->toApiArray(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSettingRequest $request, Setting $setting): JsonResponse
    {
        $validated = $request->validated();
        $dataType = $validated['data_type'] ?? $setting->data_type;

        $setting->fill([
            'key' => $validated['key'],
            'data_type' => $dataType,
            'value' => Setting::normalizeValue($validated['value'], $dataType),
        ]);

        $setting->save();

        return response()->json([
            'data' => $setting->fresh()->toApiArray(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Setting $setting): Response
    {
        $setting->delete();

        return response()->noContent();
    }
}
