import { describe, it, expect, beforeEach, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useLogout } from '@/composables/useLogout'
import { useAuthStore } from '@/stores/auth'

const pushMock = vi.fn()

vi.mock('vue-router', () => ({
  useRouter: () => ({
    push: pushMock,
  }),
}))

describe('useLogout', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
    pushMock.mockClear()
  })

  it('resets isLoggingOut and redirects to /login after a successful logout', async () => {
    const authStore = useAuthStore()
    vi.spyOn(authStore, 'logout').mockResolvedValue()
    const afterRedirect = vi.fn()

    const { isLoggingOut, logout } = useLogout()
    const pending = logout(afterRedirect)
    expect(isLoggingOut.value).toBe(true)

    await pending

    expect(isLoggingOut.value).toBe(false)
    expect(pushMock).toHaveBeenCalledWith('/login')
    expect(afterRedirect).toHaveBeenCalledTimes(1)
  })

  it('still resets isLoggingOut and redirects to /login even if the backend logout call fails', async () => {
    const authStore = useAuthStore()
    vi.spyOn(authStore, 'logout').mockRejectedValue(new Error('network error'))
    const afterRedirect = vi.fn()

    const { isLoggingOut, logout } = useLogout()

    await expect(logout(afterRedirect)).rejects.toThrow('network error')

    expect(isLoggingOut.value).toBe(false)
    expect(pushMock).toHaveBeenCalledWith('/login')
    expect(afterRedirect).toHaveBeenCalledTimes(1)
  })
})
