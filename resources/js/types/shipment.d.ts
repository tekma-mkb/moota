export type Shipment = {
    id: number;
    awb: string;
    status: 'Draft' | 'In Progress' | 'Completed' | 'Cancelled';
    formatted_status: {
        text: string;
        color: string;
    };
    shipping_date: string;
    total_items: number;
    total_weight: number;
    total_dimension: Record<string, number> | null;
    notes: string | null;
    created_by: number;
    updated_by: number | null;
    created_at: string;
    updated_at: string;
};

export type ShipmentStop = {
    id?: number;
    shipment_id?: number;
    customer_id: number;
    customer?: {
        id: number;
        name: string;
    };
    address_id: number;
    address?: {
        id: number;
        title: string;
        detail: string;
    };
    delivery_note_id?: number | null;
    delivery_note?: {
        id: number;
        erpnext_docname: string;
    };
    contact_person?: string | null;
    contact_phone?: string | null;
    sequence: number;
    type: 'pickup' | 'drop-off';
    status?: 'pending' | 'picked up' | 'delivered' | 'canceled';
    actual_arrival_time?: string | null;
    stop_notes?: string | null;
    items: ShipmentStopItem[];
};

export type ShipmentStopItem = {
    id?: number;
    shipment_stop_id?: number;
    item_id: number;
    item?: {
        id: number;
        name: string;
        item_group: string;
        uom: string;
        weight: number;
        dimension?: Record<string, number>;
    };
    qty: number;
    action: 'pickup' | 'dropoff' | 'transfer';
    status?: 'pending' | 'completed' | 'canceled';
    item_notes?: string | null;
};

export type Customer = {
    id: number;
    name: string;
    phone: string;
};

export type Address = {
    id: number;
    title: string;
    customer_id: number;
    customer: {
        id: number;
        name: string;
    };
};

export type Item = {
    id: number;
    name: string;
    item_group: string;
    uom: string;
    weight: number;
    dimension?: Record<string, number>;
};

export type DeliveryNote = {
    id: number;
    erpnext_docname: string;
    customer_id: number;
    customer: {
        id: number;
        name: string;
    };
    shipping_address_id: number;
    shipping_address: {
        id: number;
        title: string;
    };
};