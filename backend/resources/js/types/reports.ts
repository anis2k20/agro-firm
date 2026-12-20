export interface ReportFilterValues {
    date_from: string | null;
    date_to: string | null;
    sector: string | null;
    unit_id: number | null;
    product_id: number | null;
    item_type: string | null;
}

export interface ReportFilterOptions {
    sectors?: Record<string, string>;
    units?: Record<string, string>;
    products?: Record<string, string>;
    item_types?: Record<string, string>;
}

export interface ReportFilterLabels {
    filter: string;
    reset: string;
    export: string;
    none: string;
    date_from: string;
    date_to: string;
    sector: string;
    unit: string;
    product: string;
    item_type: string;
}

export interface ReportUrls {
    index: string;
    export: string;
}
