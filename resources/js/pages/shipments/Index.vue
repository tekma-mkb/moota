<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import { debounce } from 'lodash-es'
import Layout from '@/layouts/AppLayout.vue'
import Pagination from '@/components/Pagination.vue'
import SearchInput from '@/components/SearchInput.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { index, create, show, edit, updateStatus, destroy } from '@/routes/shipments'

interface Shipment {
  id: number
  awb: string
  status: string
  status_label: string
  status_color: string
  shipping_date: string
  total_items: number
  total_weight: number
  notes?: string
  created_by: {
    id: number
    name: string
  }
  stops_count: number
  pickup_stops_count: number
  dropoff_stops_count: number
  created_at: string
  updated_at: string
}

interface Filters {
  search?: string
  status?: string
  shipping_date?: string
}

const props = defineProps<{
  shipments: {
    data: Shipment[]
    links: any[]
    meta: any
  }
  filters: Filters
  statusOptions: Record<string, string>
}>()

const search = ref(props.filters.search || '')
const status = ref(props.filters.status || '')
const shippingDate = ref(props.filters.shipping_date || '')

const isLoading = ref(false)

// Debounced search function
const debouncedSearch = debounce(() => {
  applyFilters()
}, 300)

// Watch for changes
watch([search, status, shippingDate], debouncedSearch)

function applyFilters() {
  isLoading.value = true
  
  const params: any = {}
  
  if (search.value) params.search = search.value
  if (status.value) params.status = status.value
  if (shippingDate.value) params.shipping_date = shippingDate.value
  
  router.get(index().url, params, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => isLoading.value = false,
  })
}

function clearFilters() {
  search.value = ''
  status.value = ''
  shippingDate.value = ''
  applyFilters()
}

function deleteShipment(shipment: Shipment) {
  if (confirm(`Are you sure you want to delete shipment ${shipment.awb}?`)) {
    router.delete(destroy({ shipment: shipment.id }).url)
  }
}

function updateShipmentStatus(shipment: Shipment, newStatus: string) {
  router.patch(
    updateStatus({ shipment: shipment.id }).url,
    { status: newStatus },
    {
      preserveScroll: true,
      onSuccess: () => {
        // Status will be updated via inertia
      }
    }
  )
}
</script>

<template>
  <Head title="Shipments" />

  <Layout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">
            Shipments
          </h1>
          <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Manage your multi-stop shipments and track delivery progress
          </p>
        </div>
        
        <Link
          :href="create().url"
          class="inline-flex items-center px-4 py-2 bg-blue-600 dark:bg-blue-500 text-white rounded-md hover:bg-blue-700 dark:hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
        >
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          New Shipment
        </Link>
      </div>

      <!-- Filters -->
      <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <!-- Search -->
          <div>
            <SearchInput
              v-model="search"
              placeholder="Search by AWB or notes..."
              :is-loading="isLoading"
            />
          </div>

          <!-- Status Filter -->
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Status
            </label>
            <select
              v-model="status"
              class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"
              @change="applyFilters"
            >
              <option value="">All Status</option>
              <option
                v-for="(label, value) in statusOptions"
                :key="value"
                :value="value"
              >
                {{ label }}
              </option>
            </select>
          </div>

          <!-- Shipping Date -->
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Shipping Date
            </label>
            <input
              v-model="shippingDate"
              type="date"
              class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"
              @change="applyFilters"
            />
          </div>

          <!-- Clear Filters -->
          <div class="flex items-end">
            <button
              @click="clearFilters"
              class="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
            >
              Clear Filters
            </button>
          </div>
        </div>
      </div>

      <!-- Shipments List -->
      <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
        <div v-if="shipments.data.length === 0" class="p-8 text-center">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293H8a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 014.586 13H2" />
          </svg>
          <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">
            No shipments found
          </h3>
          <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Get started by creating your first shipment.
          </p>
          <div class="mt-6">
            <Link
              :href="create().url"
              class="inline-flex items-center px-4 py-2 bg-blue-600 dark:bg-blue-500 text-white rounded-md hover:bg-blue-700 dark:hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Create Shipment
            </Link>
          </div>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-900">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  AWB
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Shipping Date
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Stops
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Items
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Weight
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Created By
                </th>
                <th class="relative px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
              <tr v-for="shipment in shipments.data" :key="shipment.id" class="hover:bg-gray-50 dark:hover:bg-gray-700">
                <td class="whitespace-nowrap px-6 py-4">
                  <Link
                    :href="show({ shipment: shipment.id }).url"
                    class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 font-medium"
                  >
                    {{ shipment.awb }}
                  </Link>
                </td>
                <td class="whitespace-nowrap px-6 py-4">
                  <StatusBadge
                    :label="shipment.status_label"
                    :color="shipment.status_color"
                  />
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                  {{ new Date(shipment.shipping_date).toLocaleDateString() }}
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                  <div class="flex space-x-2">
                    <span class="text-blue-600 dark:text-blue-400">
                      {{ shipment.pickup_stops_count }} pickup
                    </span>
                    <span class="text-green-600 dark:text-green-400">
                      {{ shipment.dropoff_stops_count }} drop-off
                    </span>
                  </div>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                  {{ shipment.total_items }}
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                  {{ shipment.total_weight?.toFixed?.(2) }} kg
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                  {{ shipment.created_by?.name }}
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <!-- View -->
                    <Link
                      :href="show({ shipment: shipment.id }).url"
                      class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300"
                      title="View"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </Link>

                    <!-- Edit -->
                    <Link
                      v-if="shipment.status !== 'Completed'"
                      :href="edit({ shipment: shipment.id }).url"
                      class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300"
                      title="Edit"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 0l2.829 2.829A2 2 0 0115.829 3.171V14a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h6" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2z" />
                      </svg>
                    </Link>

                    <!-- Status Update -->
                    <div v-if="shipment.status === 'Draft'" class="relative">
                      <button
                        @click="updateShipmentStatus(shipment, 'In Progress')"
                        class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300"
                        title="Mark as In Progress"
                      >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                      </button>
                    </div>

                    <!-- Delete -->
                    <button
                      v-if="shipment.status !== 'Completed'"
                      @click="deleteShipment(shipment)"
                      class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300"
                      title="Delete"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Pagination -->
      <Pagination :links="shipments.links" />
    </div>
  </Layout>
</template>
