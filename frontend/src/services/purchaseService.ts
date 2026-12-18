import { api } from './api'
import type {
  ApiEnvelope,
  PageResult,
  PaginatedEnvelope,
  Purchase,
  PurchaseDetail,
} from '@/types/portal'

export async function listPurchases(page = 1): Promise<PageResult<Purchase>> {
  const response = await api.get<PaginatedEnvelope<Purchase[]>>('/purchases', {
    params: { page },
  })
  return { data: response.data.data, meta: response.data.meta }
}

export async function getPurchase(id: number): Promise<PurchaseDetail> {
  const response = await api.get<ApiEnvelope<PurchaseDetail>>(`/purchases/${id}`)
  return response.data.data
}

export async function getPurchaseReceipt(id: number): Promise<Blob> {
  const response = await api.get<Blob>(`/purchases/${id}/receipt`, {
    params: { format: 'a4' },
    responseType: 'blob',
  })
  return response.data
}
