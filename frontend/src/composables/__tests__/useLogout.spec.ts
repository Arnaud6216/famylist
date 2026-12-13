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
    pushMock.mockReset()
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

  it('keeps isLoggingOut true until the redirect to /login has actually resolved', async () => {
    const authStore = useAuthStore()
    vi.spyOn(authStore, 'logout').mockResolvedValue()

    let resolvePush: () => void = () => {}
    pushMock.mockImplementation(
      () =>
        new Promise<void>((resolve) => {
          resolvePush = resolve
        })
    )

    const { isLoggingOut, logout } = useLogout()
    const pending = logout()

    // Laisse authStore.logout() (déjà résolu) se propager jusqu'au `finally`
    // sans pour autant laisser router.push('/login') se résoudre.
    await Promise.resolve()
    await Promise.resolve()
    expect(isLoggingOut.value).toBe(true)

    resolvePush()
    await pending

    expect(isLoggingOut.value).toBe(false)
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
