<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as indexDeliveryNotes, edit as editDeliveryNote } from '@/routes/delivery-notes';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ArrowLeft, Edit, Package, MapPin, Calendar, FileText, ExternalLink } from 'lucide-vue-next';

import type { AppPageProps, BreadcrumbItem, DeliveryNote } from '@/types';

const page = usePage<AppPageProps<{ deliveryNote: DeliveryNote }>>();

const deliveryNote = computed(() => page.props.deliveryNote);
const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url);

const getErpNextDocumentUrl = (docname: string) => {
    if (!erpNextBaseUrl.value || !docname) {
        return null;
    }
    return `${erpNextBaseUrl.value}/app/delivery-note/${docname}`;
};

const getStatusBadgeClass = (status: string) => {
    switch (status) {
        case 'Completed':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200';
        case 'To Bill':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200';
        case 'Return Issued':
            return 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-200';
        case 'Cancelled':
            return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200';
        case 'Closed':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200';
        case 'Draft':
        default:
            return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-200';
    }
};

const getStatusText = (status: string) => {
    return status || 'Unknown';
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Delivery Notes',
        href: indexDeliveryNotes().url,
    },
    {
        title: deliveryNote.value.erpnext_docname || `Delivery Note #${deliveryNote.value.id}`,
        href: '#',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Delivery Note - ${deliveryNote.erpnext_docname || `#${deliveryNote.id}`}`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1">
                    <HeadingSmall
                        :title="deliveryNote.erpnext_docname || `Delivery Note #${deliveryNote.id}`"
                        description="Delivery note details and items"
                    />
                    <div class="flex items-center gap-2">
                        <span
                            :class="getStatusBadgeClass(deliveryNote.status)"
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                        >
                            {{ getStatusText(deliveryNote.status) }}
                        </span>
                        <div v-if="deliveryNote.erpnext_docname" class="flex items-center gap-2">
                            <span class="font-mono text-xs bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200 px-2 py-1 rounded">
                                {{ deliveryNote.erpnext_docname }}
                            </span>
                            <a
                                v-if="getErpNextDocumentUrl(deliveryNote.erpnext_docname)"
                                :href="getErpNextDocumentUrl(deliveryNote.erpnext_docname)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-md border border-input bg-background p-1 text-xs font-medium ring-offset-background transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                title="Open in ERPNext"
                            >
                                <ExternalLink class="h-3 w-3" />
                            </a>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button as-child variant="outline">
                        <Link :href="indexDeliveryNotes().url">
                            <ArrowLeft class="h-4 w-4 mr-2" />
                            Back
                        </Link>
                    </Button>
                    <Button as-child>
                        <Link :href="editDeliveryNote({ delivery_note: deliveryNote.id }).url">
                            <Edit class="h-4 w-4 mr-2" />
                            Edit
                        </Link>
                    </Button>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <!-- Customer Information -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <Package class="h-5 w-5" />
                            Customer Information
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <p class="text-sm font-medium text-foreground">Customer</p>
                            <p class="text-sm text-muted-foreground">{{ deliveryNote.customer.name }}</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Shipping Address -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <MapPin class="h-5 w-5" />
                            Shipping Address
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <p class="text-sm font-medium text-foreground">{{ deliveryNote.shipping_address.title }}</p>
                            <p class="text-sm text-muted-foreground">{{ deliveryNote.shipping_address.type }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-muted-foreground">{{ deliveryNote.shipping_address.detail }}</p>
                        </div>
                        <div class="text-sm text-muted-foreground">
                            <p>{{ deliveryNote.shipping_address.district }}</p>
                            <p>{{ deliveryNote.shipping_address.city }}</p>
                            <p>{{ deliveryNote.shipping_address.province }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-foreground">Contact</p>
                            <p class="text-sm text-muted-foreground">
                                {{ deliveryNote.shipping_address.contact_name }}
                                <span v-if="deliveryNote.shipping_address.contact_phone">
                                    - {{ deliveryNote.shipping_address.contact_phone }}
                                </span>
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Delivery Details -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <Calendar class="h-5 w-5" />
                            Delivery Details
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <p class="text-sm font-medium text-foreground">Delivery Date</p>
                            <p class="text-sm text-muted-foreground">{{ deliveryNote.delivery_date }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-foreground">Status</p>
                            <span
                                :class="getStatusBadgeClass(deliveryNote.status)"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getStatusText(deliveryNote.status) }}
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Additional Information -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <FileText class="h-5 w-5" />
                            Additional Information
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div v-if="deliveryNote.notes">
                            <p class="text-sm font-medium text-foreground">Notes</p>
                            <p class="text-sm text-muted-foreground">{{ deliveryNote.notes }}</p>
                        </div>
                        <div v-else>
                            <p class="text-sm text-muted-foreground italic">No notes provided</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Items Section -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Package class="h-5 w-5" />
                        Delivery Items ({{ deliveryNote.delivery_note_items?.length || 0 }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div v-if="(deliveryNote.delivery_note_items?.length || 0) === 0" class="text-center py-8 text-muted-foreground">
                        No items in this delivery note.
                    </div>
                    <div v-else class="space-y-4">
                        <div
                            v-for="item in deliveryNote.delivery_note_items"
                            :key="item.id"
                            class="grid gap-4 md:grid-cols-2 p-4 border border-border/60 rounded-lg"
                        >
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-foreground">{{ item.item.name }}</p>
                                    <span
                                        v-if="item.item.erpnext_docname"
                                        class="font-mono text-xs bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200 px-2 py-1 rounded"
                                    >
                                        {{ item.item.erpnext_docname }}
                                    </span>
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{ item.item.item_group }} • {{ item.item.uom }}
                                </p>
                                <p v-if="item.description" class="text-sm text-muted-foreground">{{ item.description }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-medium text-foreground">Quantity</p>
                                <p class="text-lg font-bold text-foreground">{{ item.quantity }}</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>