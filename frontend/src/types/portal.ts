export interface ApiEnvelope<T> {
  success: boolean
  message: string
  data: T
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface PaginatedEnvelope<T> extends ApiEnvelope<T> {
  meta: PaginationMeta
}

export interface CustomerSummary {
  name: string | null
  phone: string
}

export interface LoginData {
  customer: CustomerSummary
  token: string
}

export interface MeData {
  name: string | null
  phone: string
  total_due: string
  voucher_balance: string
}

export interface Purchase {
  id: number
  invoice_no: string
  sold_on: string | null
  total: string
  paid_total: string
  due_amount: string
  status: string
}

export interface PurchaseItem {
  product_name: string
  quantity: string
  unit: string
  unit_price: string
  net_total: string
}

export interface SalePayment {
  method: string
  amount: string
  paid_on: string | null
}

export interface PurchaseDetail extends Purchase {
  items: PurchaseItem[]
  payments: SalePayment[]
}

export interface Voucher {
  code: string
  amount: string
  balance: string
  expires_on: string | null
  status: string
}

export interface StockProduct {
  product_name: string
  unit: string
  price: string
  available?: number | boolean
}

export interface PageResult<T> {
  data: T[]
  meta: PaginationMeta
}
