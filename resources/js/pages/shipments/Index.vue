<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import Pagination from '@/components/Pagination.vue';
import SearchForm from '@/components/SearchForm.vue';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import type { AppPageProps, BreadcrumbItem, Paginated } from '@/types';

interface Shipment {
  id: number;
  awb: string;
  status: string;
  shipping_date: string;
  total_items: number;
  total_weight: number;
  notes?: string;
  created_at: string;
}

const page = usePage<AppPageProps<{
  shipments: Paginated<Shipment>;
  filters: { search?: string | null; status?: string | null; date_from?: string | null; date_to?: string | null };
  statuses: string[];
}>>();

const shipments = computed(() => page.props.shipments);
const filters = computed(() => page.props.filters ?? {});
const statuses = computed(() => page.props.statuses);
const search = ref(filters.value.search ?? '');
const status = ref(filters.value.status ?? null);
const dateFrom = ref(filters.value.date_from ?? '');
const dateTo = ref(filters.value.date_to ?? '');

const activeSearch = computed(() => filters.value.search ?? '');
const activeStatus = computed(() => filters.value.status ?? null);
const flash = computed(() => page.props.flash);

const resolveFlashClasses = (type: string | null | undefined): string => {
  switch (type) {
    case 'success':
      return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-900/20 dark:text-emerald-200';
    case 'warning':
      return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-900/20 dark:text-amber-200';
    case 'error':
      return 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200';
    default:
      return 'border-primary/30 bg-primary/10 text-primary-700 dark:border-primary/40 dark:bg-primary/10 dark:text-primary-200';
  }
};

const flashAlert = computed(() => {
  const message = flash.value?.message;

  if (!message) {
    return null;
  }

  return {
    message,
    classes: resolveFlashClasses(flash.value?.type),
  };
});

watch(
  () => filters.value.search,
  (value) => {
    search.value = value ?? '';
  },
  { immediate: true },
);

watch(
  () => filters.value.status,
  (value) => {
    status.value = value ?? null;
  },
  { immediate: true },
);

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Shipments',
    href: '/shipments',
  },
];

const resultsSummary = computed(() => {
  if (!shipments.value) {
    return '';
  }

  if (shipments.value.data.length === 0) {
    return (activeSearch.value || activeStatus.value || dateFrom.value || dateTo.value)
      ? 'No shipments match your filters yet.'
      : 'No shipments yet.';
  }

  const from = shipments.value.from ?? 0;
  const to = shipments.value.to ?? shipments.value.data.length;
  return `Showing ${from}–${to} of ${shipments.value.total} shipments`;
});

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

const applyFilters = () => {
  router.get('/shipments', {
    search: search.value || null,
    status: status.value || null,
    date_from: dateFrom.value || null,
    date_to: dateTo.value || null,
  }, {
    preserveState: true,
    replace: true,
  });
};

const clearFilters = () => {
  search.value = '';
  status.value = null;
  dateFrom.value = '';
  dateTo.value = '';
  router.get('/shipments', {}, {
    preserveState: true,
    replace: true,
  });
};

const deleteShipment = (id: number) => {
  if (confirm('Are you sure you want to delete this shipment?')) {
    router.delete(`/shipments/${id}`);
  }
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head title="Shipments" />

    <div class="space-y-8">
      <HeadingSmall title="Shipments" description="Manage your shipments and tracking">
        <template #actions>
          <Link href="/shipments/create">
            <Button class="text-xs">
              Create Shipment
            </Button>
          </Link>
        </template>
      </HeadingSmall>

      <div v-if="flashAlert" :class="['rounded-lg border px-4 py-3 text-sm', flashAlert.classes]">
        {{ flashAlert.message }}
      </div>

      <div class="space-y-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex flex-1 items-center gap-2">
            <SearchForm v-model="search" placeholder="Search by AWB..." @submit="applyFilters" />
          </div>
        </div>

        <div class="flex flex-wrap gap-3">
          <Select v-model="status" @update:model-value="applyFilters">
            <SelectTrigger class="h-9 w-[180px]">
              <SelectValue placeholder="Filter by status" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem :value="null">All Statuses</SelectItem>
              <SelectItem v-for="s in statuses" :key="s" :value="s">
                {{ s }}
              </SelectItem>
            </SelectContent>
          </Select>

          <input
            v-model="dateFrom"
            type="date"
            class="h-9 rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
            placeholder="From date"
            @change="applyFilters"
          />

          <input
            v-model="dateTo"
            type="date"
            class="h-9 rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
            placeholder="To date"
            @change="applyFilters"
          />

          <Button v-if="activeSearch || activeStatus || dateFrom || dateTo" variant="ghost" size="sm" @click="clearFilters">
            Clear filters
          </Button>
        </div>
      </div>

      <div class="rounded-lg border shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="border-b bg-muted/50">
              <tr class="transition-colors hover:bg-muted/50">
                <th class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
                  AWB
                </th>
                <th class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
                  Status
                </th>
                <th class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
                  Shipping Date
                </th>
                <th class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
                  Items
                </th>
                <th class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
                  Weight (kg)
                </th>
                <th class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
                  Notes
                </th>
                <th class="h-12 px-4 text-right align-middle font-medium text-muted-foreground">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="shipment in shipments?.data"
                :key="shipment.id"
                class="border-b transition-colors hover:bg-muted/50"
              >
                <td class="px-4 py-3 align-middle font-medium">
                  <Link :href="`/shipments/${shipment.id}`" class="hover:underline">
                    {{ shipment.awb }}
                  </Link>
                </td>
                <td class="px-4 py-3 align-middle">
                  <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2', getStatusColor(shipment.status)]">
                    {{ shipment.status }}
                  </span>
                </td>
                <td class="px-4 py-3 align-middle">
                  {{ new Date(shipment.shipping_date).toLocaleDateString() }}
                </td>
                <td class="px-4 py-3 align-middle">
                  {{ shipment.total_items }}
                </td>
                <td class="px-4 py-3 align-middle">
                  {{ shipment.total_weight.toFixed(3) }}
                </td>
                <td class="max-w-xs truncate px-4 py-3 align-middle">
                  {{ shipment.notes || '-' }}
                </td>
                <td class="px-4 py-3 text-right align-middle">
                  <div class="flex justify-end gap-2">
                    <Link :href="`/shipments/${shipment.id}`">
                      <Button variant="ghost" size="sm" class="h-8 w-8 p-0">
                        <span class="sr-only">View</span>
                        👁
                      </Button>
                    </Link>
                    <Link :href="`/shipments/${shipment.id}/edit`">
                      <Button variant="ghost" size="sm" class="h-8 w-8 p-0">
                        <span class="sr-only">Edit</span>
                        ✏️
                      </Button>
                    </Link>
                    <Button variant="ghost" size="sm" class="h-8 w-8 p-0" @click="deleteShipment(shipment.id)">
                      <span class="sr-only">Delete</span>
                      🗑
                    </Button>
                  </div>
                </td>
              </tr>
              <tr v-if="!shipments?.data.length">
                <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">
                  {{ resultsSummary }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="shipments && shipments.data.length > 0" class="flex items-center justify-between border-t px-4 py-3">
          <p class="text-sm text-muted-foreground">
            {{ resultsSummary }}
          </p>
          <Pagination :links="shipments.links" />
        </div>
      </div>
    </div>
  </AppLayout>
</template>