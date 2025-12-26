import { Address } from "./address";

export type Customer = {
    id: number;
    erpnext_docname: string | null;
    name: string;
    phone: string;
    created_at: string;
    updated_at: string;
    addresses?: Address[]
};

