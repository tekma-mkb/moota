export type DeliveryNote = {
    id: number;
    customer_id: number;
    customer: {
        id: number;
        name: string;
        erpnext_docname: string | null;
    };
    shipping_address_id: number;
    shipping_address: {
        id: number;
        title: string;
        type: string;
        detail: string;
        district: string;
        city: string;
        province: string;
        contact_name: string;
        contact_phone: string;
    };
    erpnext_docname: string | null;
    status: 'Draft' | 'To Bill' | 'Completed' | 'Return Issued' | 'Cancelled' | 'Closed';
    formatted_status: {
        text: string;
        color: string;
    };
    delivery_date: string;
    notes: string | null;
    items: DeliveryNoteItem[];
    created_at: string;
    updated_at: string;
};

export type DeliveryNoteItem = {
    id: number;
    delivery_note_id: number;
    item_id: number;
    item: {
        id: number;
        name: string;
        item_group: string;
        uom: string;
        erpnext_docname: string | null;
    };
    erpnext_docname: string | null;
    quantity: number;
    description: string | null;
    created_at: string;
    updated_at: string;
};

export type Customer = {
    id: number;
    name: string;
};

export type Address = {
    id: number;
    title: string;
    type: string;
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
    erpnext_docname: string | null;
};