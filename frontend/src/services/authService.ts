import { api } from './api'
import type { ApiEnvelope, LoginData, MeData } from '@/types/portal'

export async function loginRequest(phone: string, password: string): Promise<LoginData> {
  const response = await api.post<ApiEnvelope<LoginData>>('/login', { phone, password })
  return response.data.data
}

export async function logoutRequest(): Promise<void> {
  await api.post<ApiEnvelope<null>>('/logout')
}

export async function meRequest(): Promise<MeData> {
  const response = await api.get<ApiEnvelope<MeData>>('/me')
  return response.data.data
}
