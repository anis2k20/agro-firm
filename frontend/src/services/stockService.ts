import { api } from './api'
import type { ApiEnvelope, StockProduct } from '@/types/portal'

export async function listStock(): Promise<StockProduct[]> {
  const response = await api.get<ApiEnvelope<StockProduct[]>>('/stock')
  return response.data.data
}
