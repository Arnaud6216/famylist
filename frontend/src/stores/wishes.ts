import { defineStore } from 'pinia'
import { ref } from 'vue'
import { requestJson } from '@/utils/api'
import type { GiftList } from '@/types/giftList'
import type { Wish, WishMutationResult, WishPayload } from '@/types/wish'

export const useWishesStore = defineStore('wishes', () => {
  const currentList = ref<GiftList | null>(null)
  const wishes = ref<Wish[]>([])
  const isLoading = ref<boolean>(false)
  const error = ref<string | null>(null)

  async function fetchListWithWishes(listId: number): Promise<void> {
    isLoading.value = true
    error.value = null
    currentList.value = null
    wishes.value = []

    try {
      const [listResult, wishesResult] = await Promise.all([
        requestJson<{ list: GiftList }>(
          `/api/lists/${listId}`,
          { method: 'GET' },
          'Impossible de charger cette liste.'
        ),
        requestJson<{ wishes: Wish[] }>(
          `/api/lists/${listId}/wishes`,
          { method: 'GET' },
          'Impossible de charger les souhaits.'
        ),
      ])

      if (!listResult.ok || !listResult.data) {
        error.value = listResult.message || 'Impossible de charger cette liste.'
        return
      }

      if (!wishesResult.ok || !wishesResult.data) {
        error.value = wishesResult.message || 'Impossible de charger les souhaits.'
        return
      }

      currentList.value = listResult.data.list
      wishes.value = wishesResult.data.wishes
    } finally {
      isLoading.value = false
    }
  }

  async function createWish(listId: number, payload: WishPayload): Promise<WishMutationResult> {
    const result = await requestJson<{ message?: string; wish: Wish }>(
      `/api/lists/${listId}/wishes`,
      {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      },
      'Données non conformes.'
    )

    if (result.ok && result.data) {
      wishes.value = [result.data.wish, ...wishes.value]
      return {
        success: true,
        wish: result.data.wish,
        message: result.message,
      }
    }

    return {
      success: false,
      message: result.message,
      errors: result.errors,
    }
  }

  async function updateWish(wishId: number, payload: WishPayload): Promise<WishMutationResult> {
    const result = await requestJson<{ message?: string; wish: Wish }>(
      `/api/wishes/${wishId}`,
      {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      },
      'Impossible de modifier le souhait.'
    )

    if (result.ok && result.data) {
      wishes.value = wishes.value.map((item) => (item.id === wishId ? result.data!.wish : item))
      return {
        success: true,
        wish: result.data.wish,
        message: result.message,
      }
    }

    return {
      success: false,
      message: result.message,
      errors: result.errors,
    }
  }

  async function deleteWish(wishId: number): Promise<{ success: boolean; message?: string }> {
    const result = await requestJson<{ message?: string }>(
      `/api/wishes/${wishId}`,
      { method: 'DELETE' },
      'Impossible de supprimer le souhait.'
    )

    if (result.ok) {
      wishes.value = wishes.value.filter((item) => item.id !== wishId)
      return {
        success: true,
        message: result.message || 'Souhait supprimé avec succès.',
      }
    }

    return {
      success: false,
      message: result.message,
    }
  }

  function resetWishes(): void {
    currentList.value = null
    wishes.value = []
    error.value = null
    isLoading.value = false
  }

  return {
    currentList,
    wishes,
    isLoading,
    error,
    fetchListWithWishes,
    createWish,
    updateWish,
    deleteWish,
    resetWishes,
  }
})
