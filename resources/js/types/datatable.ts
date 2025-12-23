export interface DataTableResponse {
    rows: any[];
    columns: DataColumn[];
    meta: {
        page: number;
        perPage: number;
        total: number;
        from: number;
        to: number;
    };
    sort: {
        sortBy: string | null;
        sortDirection: 'asc' | 'desc' | null;
    };
    search: string | null;
    filters: Record<string, any>;
}

export interface DataColumn {
    key: string;
    label: string;
    sortable?: boolean;
    searchable?: boolean;
    align?: 'left' | 'center' | 'right';
}