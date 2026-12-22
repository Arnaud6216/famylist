export interface ApiRequestResult<T> {
  ok: boolean
  data: T | null
  status?: number
  message?: string
  errors?: Record<string, string[] | string>
}

export const API_BASE_URL =
  (import.meta.env.VITE_API_BASE_URL as string | undefined) || 'http://localhost:8080'

export async function requestJson<T>(
  path: string,
  options: RequestInit,
  fallbackErrorMessage: string
): Promise<ApiRequestResult<T>> {
  try {
    const response = await fetch(`${API_BASE_URL}${path}`, {
      ...options,
      headers: {
        Accept: 'application/json',
        ...options.headers,
      },
      credentials: 'include',
    })

    const body = (await response.json().catch(() => ({}))) as T & {
      message?: string
      errors?: Record<string, string[] | string>
    }

    if (response.ok) {
      return {
        ok: true,
        data: body,
        status: response.status,
        message: body.message,
      }
    }

    return {
      ok: false,
      data: null,
      status: response.status,
      message: body.message || fallbackErrorMessage,
      errors: body.errors,
    }
  } catch {
    return {
      ok: false,
      data: null,
      message: 'Impossible de contacter le serveur. Veuillez vérifier votre connexion.',
    }
  }
}
