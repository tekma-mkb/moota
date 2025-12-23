<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem } from '@/types';
import type { Shipment, ShipmentStop } from '@/types/shipment';

const page = usePage<AppPageProps<{
  shipment: Shipment & { shipment_stops: (ShipmentStop & { customer: { name: string }, address: { title: string; detail: string } })[] };
}>>();

const shipment = computed(() => page.props.shipment);

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Shipments', href: '/shipments' },
  { title: shipment.value.awb, href: `/shipments/${shipment.value.id}` },
];

const getStatusColor = (status: string): string => {
  switch (status) {
    case 'Draft':
      return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
    case 'In Progress':
      return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
    case 'Completed':
      return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
    case 'Cancelled':
      return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
    default:
      return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
  }
};

const getStopTypeColor = (type: string): string => {
  return type === 'pickup'
    ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300'
    : 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300';
};

const getStopStatusColor = (status: string): string => {
  switch (status) {
    case 'pending':
      return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
    case 'picked up':
      return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
    case 'delivered':
      return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
    case 'canceled':
      return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
    default:
      return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
  }
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head :title="`Shipment ${shipment.awb}`" />

    <div class="space-y-6 px-6 py-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">{{ shipment.awb }}</h1>
          <p class="text-muted-foreground">Shipment details and tracking</p>
        </div>
        <div class="flex gap-2">
          <Link :href="`/shipments/${shipment.id}/edit`">
            <Button variant="outline">Edit</Button>
          </Link>
          <Link href="/shipments">
            <Button variant="outline">Back to List</Button>
          </Link>
        </div>
      </div>

      <!-- Shipment Details -->
      <div class="rounded-lg border p-6">
        <h2 class="mb-4 text-lg font-semibold">Shipment Details</h2>
        <div class="grid gap-4 md:grid-cols-3">
          <div>
            <p class="text-sm text-muted-foreground">Status</p>
            <p class="mt-1">
              <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold', getStatusColor(shipment.status)]">
                {{ shipment.status }}
              </span>
            </p>
          </div>
          <div>
            <p class="text-sm text-muted-foreground">Shipping Date</p>
            <p class="mt-1 font-medium">{{ new Date(shipment.shipping_date).toLocaleDateString() }}</p>
          </div>
          <div>
            <p class="text-sm text-muted-foreground">Total Items</p>
            <p class="mt-1 font-medium">{{ shipment.total_items }}</p>
          </div>
          <div>
            <p class="text-sm text-muted-foreground">Total Weight</p>
            <p class="mt-1 font-medium">{{ shipment.total_weight.toFixed(3) }} kg</p>
          </div>
          <div class="md:col-span-2">
            <p class="text-sm text-muted-foreground">Notes</p>
            <p class="mt-1 font-medium">{{ shipment.notes || 'No notes' }}</p>
          </div>
        </div>
      </div>

      <!-- Stops Timeline -->
      <div class="rounded-lg border p-6">
        <h2 class="mb-6 text-lg font-semibold">Stops</h2>
        <div class="space-y-6">
          <div
            v-for="(stop, index) in shipment.shipment_stops"
            :key="stop.id"
            class="relative pl-8"
          >
            <!-- Timeline Line -->
            <div
              v-if="index < shipment.shipment_stops.length - 1"
              class="absolute left-[19px] top-10 h-full w-0.5 bg-border"
            />

            <!-- Timeline Dot -->
            <div class="absolute left-0 top-1 flex h-10 w-10 items-center justify-center rounded-full border-4 border-background bg-primary">
              {{ index + 1 }}
            </div>

            <div class="rounded-lg border bg-card p-4">
              <div class="mb-4 flex items-start justify-between">
                <div>
                  <div class="flex items-center gap-2">
                    <h3 class="font-semibold">{{ stop.customer.name }}</h3>
                    <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', getStopTypeColor(stop.type)]">
                      {{ stop.type === 'pickup' ? 'Pickup' : 'Drop-off' }}
                    </span>
                    <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', getStopStatusColor(stop.status)]">
                      {{ stop.status }}
                    </span>
                  </div>
                  <p class="mt-1 text-sm text-muted-foreground">{{ stop.address.title }}</p>
                  <p class="text-sm text-muted-foreground">{{ stop.address.detail }}</p>
                </div>
              </div>

              <div v-if="stop.shipment_stop_items && stop.shipment_stop_items.length > 0" class="mt-4">
                <h4 class="mb-2 text-sm font-medium">Items</h4>
                <div class="overflow-x-auto">
                  <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                      <tr>
                        <th class="px-3 py-2 text-left font-medium">Item</th>
                        <th class="px-3 py-2 text-left font-medium">Quantity</th>
                        <th class="px-3 py-2 text-left font-medium">Action</th>
                        <th class="px-3 py-2 text-left font-medium">Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="item in stop.shipment_stop_items"
                        :key="item.id"
                        class="border-b"
                      >
                        <td class="px-3 py-2">{{ item.item?.name || 'N/A' }}</td>
                        <td class="px-3 py-2">{{ item.qty }}</td>
                        <td class="px-3 py-2 capitalize">{{ item.action }}</td>
                        <td class="px-3 py-2">
                          <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs', getStopStatusColor(item.status)]">
                            {{ item.status }}
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>