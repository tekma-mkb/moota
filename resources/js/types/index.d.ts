import { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';
export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SettingsErpNext {
    base_url: string | null;
    is_active: boolean;
    api_key: string | null;
    api_secret: string | null;
    allowed_item_group: string[];
    background_update_interval: number;
    available_customer: boolean;
    available_customer_field_name: string | null;
}

export interface ErpNextDocument {
    docname: string;
    name?: string;
    disabled?: boolean;
}

export interface ErpNextApiError {
    message: string;
    status?: number;
    details?: Record<string, unknown>;
}

export interface ErpNextPullResult {
    created: number;
    updated: number;
    skipped: number;
    success: boolean;
    message?: string;
}

export interface Settings {
    erpnext: SettingsErpNext;
}

export interface FlashMessage {
    type: string | null;
    message: string | null;
}

export type AppPageProps<
T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    sidebarOpen: boolean;
    settings: Settings;
    flash: FlashMessage;
};

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export type Paginated<T> = {
    data: T[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    total: number;
    per_page: number;
    current_page: number;
    from: number | null;
    to: number | null;
};
export * from './address'
export * from './customer'
export * from './datatable'
export * from './delivery-note'
