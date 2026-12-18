import { api } from './api'
import type { ApiEnvelope, Voucher } from '@/types/portal'

export async function listVouchers(): Promise<Voucher[]> {
  const response = await api.get<ApiEnvelope<Voucher[]>>('/vouchers')
  return response.data.data
}
