<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AutocompleteSelect from '@/components/ui/autocomplete/AutocompleteSelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useLazyLoad } from '@/composables/useLazyLoad';

import type { AppPageProps, BreadcrumbItem, Address, Customer, Item } from '@/types';

const page = usePage<AppPageProps<{
  items: Item[];
  defaultAWB: string;
  defaultShippingDate: string;
  formData?: {
    items: Item[];
    delivery_notes: any[];
    statuses: string[];
  };
}>();

// Use lazy load composable
const { isLoading: isLoadingFormData } = useLazyLoad('formData');

const items = computed(() => page.props.items);
const formData = computed(() => page.props.formData);
const deliveryNotes = computed(() => formData.value?.delivery_notes || []);
const statuses = computed(() => formData.value?.statuses || []);

// Store customer data with their addresses
const originCustomerData = ref<Customer | null>(null);
const stopCustomerData = ref<Record<number, Customer>>({});

// Update origin customer data when selected
const updateOriginCustomer = async (customerId: number) => {
  if(!customerId) return
  form.origin_customer_id = customerId;
  form.origin_address_id = null;

  // Fetch customer data with addresses
  try {
    const response = await fetch(`/customers/${customerId}`);
    const data = await response.json();
    originCustomerData.value = data.data || data;
  } catch (error) {
    console.error('Failed to load customer data:', error);
    originCustomerData.value = null;
  }
};

// Update stop customer data when selected
const updateStopCustomer = async (stopIndex: number, customerId: number) => {
  form.stops[stopIndex].customer_id = customerId;
  form.stops[stopIndex].address_id = 0;

  // Fetch customer data with addresses
  try {
    const response = await fetch(`/customers/${customerId}`);
    const data = await response.json();
    stopCustomerData.value[stopIndex] = data.customer || data;
  } catch (error) {
    console.error('Failed to load customer data:', error);
    stopCustomerData.value[stopIndex] = null;
  }
};

// Get addresses for origin customer
const originAddresses = computed(() => {
  console.log(originCustomerData.value)
  return originCustomerData.value?.addresses || [];
});

// Get addresses for specific stop customer
const getAddressesForStop = (stopIndex: number) => {
  return stopCustomerData.value[stopIndex]?.addresses || [];
};

const form = useForm({
  awb: page.props.defaultAWB,
  shipping_date: page.props.defaultShippingDate,
  notes: '',
  origin_customer_id: null as number | null,
  origin_address_id: null as number | null,
  origin_contact_person: '',
  origin_contact_phone: '',
  stops: [
    {
      customer_id: 0 as number,
      customer: {} as Customer | undefined | null,
      address: {} as Address | undefined | null,
      address_id: 0,
      delivery_note_id: null as number | null,
      contact_person: '',
      contact_phone: '',
      sequence: 1,
      is_origin: false,
      status: 'pending',
      stop_notes: '',
      items: [
        {
          item_id: null,
          qty: 1,
          status: 'pending',
          item_notes: '',
        }
      ]
    }
  ]
});

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Shipments', href: '/shipments' },
  { title: 'Create Shipment', href: '/shipments/create' },
];

const submit = () => {
  // Create a copy of the form data
  const formData = {
    awb: form.awb,
    status: 'Draft',
    shipping_date: form.shipping_date,
    notes: form.notes,
    stops: [
      // Add origin stop from the shipment details
      {
        customer_id: form.origin_customer_id,
        address_id: form.origin_address_id,
        delivery_note_id: null,
        contact_person: form.origin_contact_person,
        contact_phone: form.origin_contact_phone,
        sequence: 1,
        is_origin: true,
        status: 'pending',
        stop_notes: '',
        items: []
      },
      // Add destination stops
      ...form.stops.map((stop, index) => ({
        ...stop,
        sequence: index + 2
      }))
    ]
  };

  form.transform(() => formData).post('/shipments', {
    onFinish: () => {
      // Handle completion
    },
  });
};

const addDestination = () => {
  const nextSequence = form.stops.length + 1;
  form.stops.push({
    customer_id: 0,
    customer:  null,
    address_id: 0,
    address: null,
    delivery_note_id: null,
    contact_person: '',
    contact_phone: '',
    sequence: nextSequence,
    is_origin: false,
    status: 'pending',
    stop_notes: '',
    items: [
      {
        item_id: null,
        qty: 1,
        status: 'pending',
        item_notes: '',
      }
    ]
  });
};

const removeStop = (index: number) => {
  if (form.stops.length > 1) {
    form.stops.splice(index, 1);
    // Update sequences
    form.stops.forEach((stop, idx) => {
      stop.sequence = idx + 1;
    });
  }
};

const addItem = (stopIndex: number) => {
  form.stops[stopIndex].items.push({
    item_id: null,
    qty: 1,
    status: 'pending',
    item_notes: '',
  });
};

const removeItem = (stopIndex: number, itemIndex: number) => {
  if (form.stops[stopIndex].items.length > 1) {
    form.stops[stopIndex].items.splice(itemIndex, 1);
  }
};

// No longer needed - using updateStopCustomer instead

const handleDeliveryNoteChange = async (stopIndex: number, deliveryNoteId: number | null) => {
  const stop = form.stops[stopIndex];
  stop.delivery_note_id = deliveryNoteId;

  if (deliveryNoteId) {
    try {
      const response = await fetch(`/delivery-notes/${deliveryNoteId}/shipment-data`);
      const data = await response.json();
      stop.customer = data.customer
      stop.address = data.shipping_address
      stop.customer_id = data.customer.id;
      stop.address_id = data.shipping_address.id;
      stop.contact_person = data.contact_person || '';
      stop.contact_phone = data.contact_phone || '';

      stop.items = data.items.map((item: any) => ({
        item_id: item.item_id,
        qty: item.qty,
        status: 'pending',
        item_notes: item.item_notes || '',
      }));
    } catch (error) {
      console.error('Failed to load delivery note data:', error);
    }
  } else {
    stop.customer_id = 0;
    stop.address_id = 0;
    stop.contact_person = '';
    stop.contact_phone = '';
    stop.items = [
      {
        item_id: null,
        qty: 1,
        status: 'pending',
        item_notes: '',
      }
    ];
  }
};

const getStopLabel = (stop: any) => {
  return stop.is_origin ? 'Origin (Pickup)' : `Destination ${stop.sequence}`;
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head title="Create Shipment" />

    <div class="space-y-4 px-4 py-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold tracking-tight">Create Shipment</h1>
          <p class="text-sm text-muted-foreground">Create a new shipment with multiple stops</p>
        </div>
        <Link href="/shipments">
          <Button variant="outline" size="sm">Cancel</Button>
        </Link>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <!-- Shipment Details Card -->
        <div class="rounded-lg border">
          <div class="p-4 border-b">
            <h2 class="text-base font-semibold">Shipment Details</h2>
          </div>

          <div v-if="isLoadingFormData" class="p-8 text-center text-muted-foreground">
            Loading form data...
          </div>

          <div v-else class="p-4">
            <div class="grid gap-4 md:grid-cols-2">
              <!-- Left Column - Shipment Details -->
              <div class="space-y-3">
                <h3 class="text-sm font-medium text-muted-foreground">Shipment Information</h3>

                <div class="space-y-2">
                  <Label for="awb">AWB (Air Waybill)</Label>
                  <Input
                    id="awb"
                    v-model="form.awb"
                    placeholder="AWB Number"
                    readonly
                    class="bg-muted"
                  />
                </div>

                <div class="space-y-2">
                  <Label for="shipping_date">Shipping Date</Label>
                  <Input
                    id="shipping_date"
                    v-model="form.shipping_date"
                    type="date"
                    required
                  />
                </div>

                <div class="space-y-2">
                  <Label for="notes">Notes</Label>
                  <Textarea
                    id="notes"
                    v-model="form.notes"
                    placeholder="Additional notes..."
                    rows="3"
                  />
                </div>
              </div>

              <!-- Right Column - Origin Information -->
              <div class="space-y-3 border-l pl-4">
                <h3 class="text-sm font-medium text-blue-700">Origin (Pickup)</h3>

                <div class="space-y-2">
                  <Label for="origin_customer">Customer</Label>
                  <AutocompleteSelect
                    :model-value="form.origin_customer_id"
                    @update:model-value="updateOriginCustomer($event)"
                    route="/customers/search"
                    label-field="name"
                    value-field="id"
                    placeholder="Search origin customer..."
                  />
                </div>

                <div class="space-y-2">
                  <Label for="origin_address">Address</Label>
                  <Select
                    :model-value="form.origin_address_id"
                    @update:model-value="form.origin_address_id = $event"
                    :disabled="!form.origin_customer_id || originAddresses.length === 0"
                  >
                    <SelectTrigger class="w-full">
                      <SelectValue placeholder="Select address" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem
                        v-for="address in originAddresses"
                        :key="address.id"
                        :value="address.id"
                      >
                        {{ address.title }}
                      </SelectItem>
                    </SelectContent>
                  </Select>
                  <p v-if="form.origin_customer_id && originAddresses.length === 0" class="text-xs text-muted-foreground">
                    No addresses found for this customer
                  </p>
                </div>

                <div class="space-y-2">
                  <Label for="origin_contact">Contact Person</Label>
                  <Input
                    id="origin_contact"
                    v-model="form.origin_contact_person"
                    placeholder="Contact person"
                  />
                </div>

                <div class="space-y-2">
                  <Label for="origin_phone">Contact Phone</Label>
                  <Input
                    id="origin_phone"
                    v-model="form.origin_contact_phone"
                    placeholder="Contact phone"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Destinations -->
        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold">Destinations</h2>
            <Button type="button" variant="outline" size="sm" @click="addDestination">
              + Add Destination
            </Button>
          </div>

          <!-- Destination Stops -->
          <div
            v-for="(stop, stopIndex) in form.stops.filter(s => !s.is_origin)"
            :key="stopIndex"
            class="rounded-lg border p-4"
          >
            <div class="mb-3 flex items-center justify-between">
              <h3 class="text-sm font-semibold">
                {{ getStopLabel(stop) }}
              </h3>
              <Button
                v-if="form.stops.length > 1"
                type="button"
                variant="destructive"
                size="sm"
                @click="removeStop(form.stops.indexOf(stop))"
              >
                Remove
              </Button>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-customer`">Customer</Label>
                <AutocompleteSelect
                  :model-value="stop.customer_id"
                  @update:model-value="updateStopCustomer(form.stops.indexOf(stop), $event)"
                  route="/customers/search"
                  label-field="name"
                  value-field="id"
                  placeholder="Search customer..."
                  :options="[form.stops[form.stops.indexOf(stop)].customer as Customer]"
                  :disabled="stop.delivery_note_id !== null"
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-address`">Address</Label>
                <Select
                  :model-value="stop.address_id"
                  @update:model-value="stop.address_id = $event"
                  :disabled="!stop.customer_id || getAddressesForStop(form.stops.indexOf(stop)).length === 0 || stop.delivery_note_id !== null"
                >
                  <SelectTrigger class="w-full">
                    <SelectValue placeholder="Select address" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem
                      v-for="address in getAddressesForStop(form.stops.indexOf(stop))"
                      :key="address.id"
                      :value="address.id"
                    >
                      {{ address.title }}
                    </SelectItem>
                  </SelectContent>
                </Select>
                <p v-if="stop.customer_id && getAddressesForStop(form.stops.indexOf(stop)).length === 0" class="text-xs text-muted-foreground">
                  No addresses found for this customer
                </p>
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-delivery-note`">Delivery Note (Optional)</Label>
                <AutocompleteSelect
                  :model-value="stop.delivery_note_id"
                  @update:model-value="handleDeliveryNoteChange(form.stops.indexOf(stop), $event)"
                  route="/delivery-notes/search"
                  label-field="name"
                  value-field="id"
                  placeholder="Search delivery note..."
                  :disabled="isLoadingFormData"
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-contact`">Contact Person (Optional)</Label>
                <Input
                  :id="`stop-${stopIndex}-contact`"
                  v-model="stop.contact_person"
                  placeholder="Auto-filled from delivery note or customer"
                  :disabled="stop.delivery_note_id !== null"
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-phone`">Contact Phone (Optional)</Label>
                <Input
                  :id="`stop-${stopIndex}-phone`"
                  v-model="stop.contact_phone"
                  placeholder="Auto-filled from delivery note or customer"
                  :disabled="stop.delivery_note_id !== null"
                />
              </div>

              <div class="space-y-2 md:col-span-2">
                <Label :for="`stop-${stopIndex}-notes`">Stop Notes</Label>
                <Textarea
                  :id="`stop-${stopIndex}-notes`"
                  v-model="stop.stop_notes"
                  placeholder="Notes for this stop..."
                  rows="2"
                />
              </div>
            </div>

            <!-- Items -->
            <div class="mt-4 space-y-3">
              <div class="flex items-center justify-between">
                <h4 class="text-sm font-medium">Items ({{ stop.items.length }})</h4>
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  @click="addItem(form.stops.indexOf(stop))"
                  :disabled="stop.delivery_note_id !== null"
                >
                  + Add Item
                </Button>
              </div>

              <!-- Items Table -->
              <div class="rounded-lg border overflow-hidden">
                <table class="w-full">
                  <thead class="bg-muted">
                    <tr>
                      <th class="px-3 py-2 text-left text-xs font-medium">No.</th>
                      <th class="px-3 py-2 text-left text-xs font-medium">Item *</th>
                      <th class="px-3 py-2 text-left text-xs font-medium">Quantity *</th>
                      <th class="px-3 py-2 text-left text-xs font-medium w-16"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(item, itemIndex) in stop.items"
                      :key="itemIndex"
                      class="border-t"
                    >
                      <td class="px-3 py-2 text-xs">{{ itemIndex + 1 }}</td>
                      <td class="px-3 py-2">
                        <Select v-model="item.item_id" :disabled="stop.delivery_note_id !== null">
                          <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select item" />
                          </SelectTrigger>
                          <SelectContent>
                            <SelectItem v-for="i in items" :key="i.id" :value="i.id">
                              {{ i.name }}
                            </SelectItem>
                          </SelectContent>
                        </Select>
                      </td>
                      <td class="px-3 py-2">
                        <Input
                          v-model.number="item.qty"
                          type="number"
                          min="1"
                          class="w-20 h-8 text-sm"
                          :disabled="stop.delivery_note_id !== null"
                        />
                      </td>
                      <td class="px-3 py-2">
                        <Button
                          v-if="stop.items.length > 1 && stop.delivery_note_id === null"
                          type="button"
                          variant="destructive"
                          size="sm"
                          @click="removeItem(form.stops.indexOf(stop), itemIndex)"
                        >
                          Remove
                        </Button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
          <Link href="/shipments">
            <Button type="button" variant="outline" size="sm">Cancel</Button>
          </Link>
          <Button type="submit" :disabled="form.processing" size="sm">
            {{ form.processing ? 'Creating...' : 'Create Shipment' }}
          </Button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>