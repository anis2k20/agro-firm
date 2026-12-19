export interface AuthUser {
    id: number;
    name: string;
    role: string | null;
}

export interface AuthProps {
    user: AuthUser | null;
    permissions: string[];
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
}

/**
 * Shared Inertia props. Keep this in sync with
 * App\Http\Middleware\HandleInertiaRequests::share().
 */
export interface AppPageProps {
    auth: AuthProps;
    flash: FlashMessages;
    errors?: Record<string, string | undefined>;
    locale: string;
    appName: string;
    [key: string]: unknown;
}

export interface TableColumn {
    key: string;
    label: string;
    class?: string;
}

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator<T> {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PaginatorLink[];
    data: T[];
}

/** Column metadata sent by MasterDataController::indexColumns(). */
export interface MasterDataColumn {
    key: string;
    label: string;
    type: 'text' | 'enum' | 'bool';
}

/**
 * Explicit whitelisted row built by MasterDataController::indexRow().
 * Contains only the configured column keys, id and (when permitted) URLs.
 */
export interface MasterDataRow {
    id: number;
    edit_url?: string;
    destroy_url?: string;
    [key: string]: string | number | boolean | null | undefined;
}

export type MasterDataFieldType = 'text' | 'tel' | 'email' | 'number' | 'select' | 'checkbox' | 'textarea' | 'pairs';

/** Field metadata sent by MasterDataController::formFields(). */
export interface MasterDataField {
    name: string;
    label: string;
    type: MasterDataFieldType;
    required?: boolean;
    maxlength?: number;
    min?: number | string;
    max?: number | string;
    step?: number | string;
    default?: string | number | boolean | null;
    options?: Record<string, string>;
    rows?: number;
    placeholder?: string;
    hint?: string;
}

export interface MasterDataCan {
    create: boolean;
    update: boolean;
    delete: boolean;
}

export interface MasterDataIndexLabels {
    new: string;
    search: string;
    actions: string;
    edit: string;
    delete: string;
    no_records: string;
    active: string;
    inactive: string;
    none: string;
    confirm_delete: string;
    cancel: string;
    previous: string;
    next: string;
}

export interface MasterDataEditLabels {
    save: string;
    cancel: string;
    back: string;
    none: string;
}

export type MasterDataFormValue = string | number | boolean | null;

export type MasterDataFormData = Record<string, MasterDataFormValue>;

export type MasterDataRecord = Record<string, MasterDataFormValue>;

export interface MasterDataIndexProps {
    title: string;
    columns: MasterDataColumn[];
    enumLabels: Record<string, string>;
    records: Paginator<MasterDataRow>;
    filters: { q: string };
    can: MasterDataCan;
    urls: { index: string; create: string };
    labels: MasterDataIndexLabels;
}

export interface MasterDataEditProps {
    title: string;
    record: MasterDataRecord;
    fields: MasterDataField[];
    urls: { store?: string; update?: string; index: string };
    labels: MasterDataEditLabels;
}
