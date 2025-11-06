<script setup lang="ts">
import ErpNextSettingsController from '@/actions/App/Http/Controllers/Settings/ErpNextSettingsController';
import InputError from '@/components/InputError.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/erpnext-settings';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem } from '@/types';

const page = usePage<AppPageProps>();

const erpNextSettings = computed(() => page.props.settings.erpnext);

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'ERPNext settings',
        href: edit().url,
    },
];

const allowedItemGroupsDefault = computed(() =>
    (erpNextSettings.value.allowed_item_group ?? []).join('\n'),
);

const resolveAllowedItemGroupError = (
    errors: Record<string, string | undefined>,
) => {
    if (errors.allowed_item_group) {
        return errors.allowed_item_group;
    }

    const nested = Object.entries(errors).find(([key]) =>
        key.startsWith('allowed_item_group.'),
    );

    return nested ? nested[1] ?? '' : '';
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="ERPNext settings" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="ERPNext integration"
                    description="Configure how this application connects to ERPNext"
                />

                <Form
                    v-bind="ErpNextSettingsController.update.form()"
                    :options="{ preserveScroll: true }"
                    class="space-y-6"
                    v-slot="{ errors, processing, recentlySuccessful }"
                >
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        type="hidden"
                        name="available_customer"
                        value="0"
                    />

                    <div class="grid gap-6">
                        <div class="grid gap-2">
                            <Label for="base_url">Base URL</Label>
                            <Input
                                id="base_url"
                                name="base_url"
                                type="url"
                                :default-value="erpNextSettings.base_url ?? ''"
                                placeholder="https://erp.example.com"
                                autocomplete="off"
                                required
                            />
                            <InputError :message="errors.base_url" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="api_key">API key</Label>
                            <Input
                                id="api_key"
                                name="api_key"
                                :default-value="erpNextSettings.api_key ?? ''"
                                autocomplete="off"
                                required
                            />
                            <InputError :message="errors.api_key" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="api_secret">API secret</Label>
                            <Input
                                id="api_secret"
                                name="api_secret"
                                type="password"
                                :default-value="erpNextSettings.api_secret ?? ''"
                                autocomplete="off"
                                required
                            />
                            <InputError :message="errors.api_secret" />
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="grid gap-2">
                            <Label for="background_update_interval"
                                >Background update interval (minutes)</Label
                            >
                            <Input
                                id="background_update_interval"
                                name="background_update_interval"
                                type="number"
                                min="1"
                                :default-value="
                                    erpNextSettings.background_update_interval ??
                                    60
                                "
                                placeholder="60"
                            />
                            <p class="text-sm text-muted-foreground">
                                Determines how often the ERPNext background job
                                should pull updates.
                            </p>
                            <InputError
                                :message="errors.background_update_interval"
                            />
                        </div>

                        <div class="flex items-start gap-3">
                            <Checkbox
                                id="is_active"
                                name="is_active"
                                :default-value="erpNextSettings.is_active"
                                value="1"
                            />
                            <div class="flex-1 space-y-1">
                                <Label for="is_active">Enable ERPNext</Label>
                                <p class="text-sm text-muted-foreground">
                                    Toggle to activate or disable ERPNext API
                                    pull updates.
                                </p>
                            </div>
                        </div>
                        <InputError :message="errors.is_active" />
                    </div>

                    <div class="grid gap-4">
                        <div class="flex items-start gap-3">
                            <Checkbox
                                id="available_customer"
                                name="available_customer"
                                :default-value="
                                    erpNextSettings.available_customer
                                "
                                value="1"
                            />
                            <div class="flex-1 space-y-1">
                                <Label for="available_customer"
                                    >Expose customer availability</Label
                                >
                                <p class="text-sm text-muted-foreground">
                                    Retrieve updates from ERPNext about customer
                                    availability when enabled.
                                </p>
                            </div>
                        </div>
                        <InputError
                            :message="errors.available_customer"
                        />

                        <div class="grid gap-2">
                            <Label for="available_customer_field_name"
                                >Customer field name</Label
                            >
                            <Input
                                id="available_customer_field_name"
                                name="available_customer_field_name"
                                :default-value="
                                    erpNextSettings
                                        .available_customer_field_name ?? ''
                                "
                                placeholder="Available field identifier"
                                autocomplete="off"
                            />
                            <p class="text-sm text-muted-foreground">
                                Leave empty to use the ERPNext default field.
                            </p>
                            <InputError
                                :message="
                                    errors.available_customer_field_name
                                "
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="allowed_item_group"
                            >Allowed item groups</Label
                        >
                        <textarea
                            id="allowed_item_group"
                            name="allowed_item_group"
                            :value="allowedItemGroupsDefault"
                            class="placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground dark:bg-input/30 border-input min-h-[8rem] w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] md:text-sm"
                            placeholder="One group per line"
                        />
                        <p class="text-sm text-muted-foreground">
                            Specify ERPNext item groups that can be pulled. One
                            group per line.
                        </p>
                        <InputError
                            :message="resolveAllowedItemGroupError(errors)"
                        />
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="processing">Save</Button>

                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0"
                        >
                            <p
                                v-show="recentlySuccessful"
                                class="text-sm text-neutral-600"
                            >
                                Saved.
                            </p>
                        </Transition>
                    </div>
                </Form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
