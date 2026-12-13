import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

/**
 * Centralise la séquence déconnexion -> redirection partagée par toutes les
 * vues authentifiées (Dashboard, ListDetail, Profile) :
 * - `isLoggingOut` permet aux templates d'éviter tout flash d'UI obsolète ou
 *   anonyme pendant que la redirection vers /login est en cours (authStore.user
 *   est mis à null avant que la navigation ne se termine).
 * - Le `try/finally` garantit que l'état est réinitialisé et que la redirection
 *   a lieu même si l'appel réseau `authStore.logout()` échoue.
 * - `afterRedirect` ne s'exécute qu'une fois la navigation résolue, pour éviter
 *   de vider un store (listes, souhaits) pendant que le composant est encore monté.
 */
export function useLogout() {
  const router = useRouter()
  const authStore = useAuthStore()
  const isLoggingOut = ref<boolean>(false)

  async function logout(afterRedirect?: () => void): Promise<void> {
    isLoggingOut.value = true
    try {
      await authStore.logout()
    } finally {
      isLoggingOut.value = false
      await router.push('/login')
      afterRedirect?.()
    }
  }

  return { isLoggingOut, logout }
}
