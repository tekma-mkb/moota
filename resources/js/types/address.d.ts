export type Address = {
    id: number;
    customer_id: number;
    erpnext_docname: string | null;
    is_primary: boolean;
    contact_name: string;
    contact_phone: string;
    title: string;
    type: string;
    detail: string;
    district: string;
    city: string;
    province: string;
    postal_code: string;
    notes: string;
    latitude: number;
    longitude: number;
    created_at: string;
    updated_at: string;
    customer?: {
        id: number;
        name: string;
    };
};
