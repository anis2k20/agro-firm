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
