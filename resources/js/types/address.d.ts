export type Address = {
    id: number;
    customer_id: number;
    is_primary: boolean;
    contact_name: string;
    contact_phone: string;
    title: string;
    type: string;
    detail: string;
    district: string;
    city: string;
    province: string;
    notes: string;
    coordinates: {
        lat: number;
        lng: number;
        [key: string]: unknown;
    };
    created_at: string;
    updated_at: string;
    customer?: {
        id: number;
        name: string;
    };
};
