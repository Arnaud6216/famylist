import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { GiftList, GiftListMutationResult, GiftListPayload } from '@/types/giftList'

export const useGiftListsStore = defineStore('giftLists', () => {
  const lists = ref<GiftList[]>([])
  const isLoading = ref<boolean>(false)
  const error = ref<string | null>(null)

  const apiBaseUrl =
    (import.meta.env.VITE_API_BASE_URL as string | undefined) || 'http://localhost:8080'

  async function fetchLists(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const response = await fetch(`${apiBaseUrl}/api/lists`, {
        method: 'GET',
        headers: {
          Accept: 'application/json',
        },
        credentials: 'include',
      })

      if (response.ok) {
        const data = (await response.json()) as { lists: GiftList[] }
        lists.value = data.lists
      } else {
        const errorData = (await response.json().catch(() => ({}))) as { message?: string }
        error.value = errorData.message || 'Impossible de charger vos listes.'
      }
    } catch {
      error.value = 'Impossible de contacter le serveur. Veuillez vérifier votre connexion.'
    } finally {
      isLoading.value = false
    }
  }

  async function createList(payload: GiftListPayload): Promise<GiftListMutationResult> {
    try {
      const response = await fetch(`${apiBaseUrl}/api/lists`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify(payload),
      })

      if (response.ok) {
        const data = (await response.json()) as { message?: string; list: GiftList }
        lists.value = [data.list, ...lists.value]
        return {
          success: true,
          list: data.list,
          message: data.message,
        }
      }

      const errorData = (await response.json().catch(() => ({}))) as {
        message?: string
        errors?: Record<string, string[] | string>
      }

      return {
        success: false,
        message: errorData.message || 'Données non conformes.',
        errors: errorData.errors,
      }
    } catch {
      return {
        success: false,
        message: 'Impossible de contacter le serveur. Veuillez vérifier votre connexion.',
      }
    }
  }

  async function updateList(id: number, payload: GiftListPayload): Promise<GiftListMutationResult> {
    try {
      const response = await fetch(`${apiBaseUrl}/api/lists/${id}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify(payload),
      })

      if (response.ok) {
        const data = (await response.json()) as { message?: string; list: GiftList }
        lists.value = lists.value.map((item) => (item.id === id ? data.list : item))
        return {
          success: true,
          list: data.list,
          message: data.message,
        }
      }

      const errorData = (await response.json().catch(() => ({}))) as {
        message?: string
        errors?: Record<string, string[] | string>
      }

      return {
        success: false,
        message: errorData.message || 'Impossible de modifier la liste.',
        errors: errorData.errors,
      }
    } catch {
      return {
        success: false,
        message: 'Impossible de contacter le serveur. Veuillez vérifier votre connexion.',
      }
    }
  }

  async function deleteList(id: number): Promise<{ success: boolean; message?: string }> {
    try {
      const response = await fetch(`${apiBaseUrl}/api/lists/${id}`, {
        method: 'DELETE',
        headers: {
          Accept: 'application/json',
        },
        credentials: 'include',
      })

      if (response.ok) {
        const data = (await response.json().catch(() => ({}))) as { message?: string }
        lists.value = lists.value.filter((item) => item.id !== id)
        return {
          success: true,
          message: data.message || 'Liste supprimée avec succès.',
        }
      }

      const errorData = (await response.json().catch(() => ({}))) as { message?: string }
      return {
        success: false,
        message: errorData.message || 'Impossible de supprimer la liste.',
      }
    } catch {
      return {
        success: false,
        message: 'Impossible de contacter le serveur. Veuillez vérifier votre connexion.',
      }
    }
  }

  function resetLists(): void {
    lists.value = []
    error.value = null
    isLoading.value = false
  }

  return {
    lists,
    isLoading,
    error,
    fetchLists,
    createList,
    updateList,
    deleteList,
    resetLists,
  }
})
