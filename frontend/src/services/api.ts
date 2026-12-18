import axios, { AxiosError } from 'axios'

const configuredBaseUrl = import.meta.env.VITE_API_BASE_URL?.trim()
const baseURL = (configuredBaseUrl || '/api/v1').replace(/\/$/, '')

export interface ApiErrorDetails {
  status?: number
  message: string
  errors: Record<string, string[]>
}

interface ApiErrorBody {
  success?: boolean
  message?: string
  errors?: Record<string, string[]>
}

let tokenProvider: () => string | null = () => null
let unauthorizedHandler: () => void = () => {}

export function configureApi(options: {
  getToken: () => string | null
  onUnauthorized: () => void
}): void {
  tokenProvider = options.getToken
  unauthorizedHandler = options.onUnauthorized
}

export const api = axios.create({
  baseURL,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 20000,
})

api.interceptors.request.use((config) => {
  const token = tokenProvider()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (axios.isAxiosError(error) && error.response?.status === 401) {
      unauthorizedHandler()
    }
    return Promise.reject(error)
  },
)

export function extractApiError(error: unknown): ApiErrorDetails {
  if (axios.isAxiosError(error)) {
    const axiosError = error as AxiosError<ApiErrorBody>
    const body = axiosError.response?.data
    return {
      status: axiosError.response?.status,
      message: typeof body?.message === 'string' ? body.message : '',
      errors: body?.errors && typeof body.errors === 'object' ? body.errors : {},
    }
  }

  return { message: '', errors: {} }
}
