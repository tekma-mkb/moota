export type Item = {
    id: number;
    erpnext_docname: string | null;
    name: string;
    item_group: string;
    uom: string;
    weight: number | null;
    dimension: {
        length: number | null;
        width: number | null;
        height: number | null;
    } | null;
    created_at: string;
    updated_at: string;
};