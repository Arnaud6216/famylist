import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { requestJson, type ApiRequestResult } from '@/utils/api'
import type { GiftList } from '@/types/giftList'
import type { Wish, WishMutationResult, WishPagination, WishPayload } from '@/types/wish'

export const useWishesStore = defineStore('wishes', () => {
  const currentList = ref<GiftList | null>(null)
  const wishes = ref<Wish[]>([])
  const pagination = ref<WishPagination | null>(null)
  const isLoading = ref<boolean>(false)
  const isLoadingMore = ref<boolean>(false)
  const error = ref<string | null>(null)

  const hasMore = computed(() =>
    pagination.value !== null && pagination.value.page < pagination.value.totalPages
  )

  function setError(message: string | null): void {
    error.value = message
  }

  function toMutationResult(
    result: ApiRequestResult<{ message?: string; wish: Wish }>,
    onSuccess: (wish: Wish) => void
  ): WishMutationResult {
    if (result.ok && result.data) {
      onSuccess(result.data.wish)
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

  async function fetchListWithWishes(listId: number): Promise<void> {
    isLoading.value = true
    error.value = null
    currentList.value = null
    wishes.value = []
    pagination.value = null

    try {
      const [listResult, wishesResult] = await Promise.all([
        requestJson<{ list: GiftList }>(
          `/api/lists/${listId}`,
          { method: 'GET' },
          'Impossible de charger cette liste.'
        ),
        requestJson<{ wishes: Wish[]; pagination?: WishPagination }>(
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
      pagination.value = wishesResult.data.pagination ?? null
    } finally {
      isLoading.value = false
    }
  }

  async function loadMoreWishes(listId: number): Promise<void> {
    if (!hasMore.value || isLoadingMore.value || !pagination.value) {
      return
    }

    isLoadingMore.value = true

    try {
      const nextPage = pagination.value.page + 1
      const result = await requestJson<{ wishes: Wish[]; pagination?: WishPagination }>(
        `/api/lists/${listId}/wishes?page=${nextPage}&limit=${pagination.value.limit}`,
        { method: 'GET' },
        'Impossible de charger les souhaits suivants.'
      )

      if (!result.ok || !result.data) {
        error.value = result.message || 'Impossible de charger les souhaits suivants.'
        return
      }

      const existingIds = new Set(wishes.value.map((wish) => wish.id))
      const appended = result.data.wishes.filter((wish) => !existingIds.has(wish.id))
      wishes.value = [...wishes.value, ...appended]
      pagination.value = result.data.pagination ?? null
    } finally {
      isLoadingMore.value = false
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

    return toMutationResult(result, (wish) => {
      wishes.value = [wish, ...wishes.value]
      if (pagination.value) {
        pagination.value = { ...pagination.value, total: pagination.value.total + 1 }
      }
    })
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

    return toMutationResult(result, (wish) => {
      wishes.value = wishes.value.map((item) => (item.id === wishId ? wish : item))
    })
  }

  async function deleteWish(wishId: number): Promise<{ success: boolean; message?: string }> {
    const result = await requestJson<{ message?: string }>(
      `/api/wishes/${wishId}`,
      { method: 'DELETE' },
      'Impossible de supprimer le souhait.'
    )

    if (result.ok) {
      wishes.value = wishes.value.filter((item) => item.id !== wishId)
      if (pagination.value) {
        pagination.value = {
          ...pagination.value,
          total: Math.max(0, pagination.value.total - 1),
        }
      }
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
    pagination.value = null
    error.value = null
    isLoading.value = false
    isLoadingMore.value = false
  }

  return {
    currentList,
    wishes,
    pagination,
    isLoading,
    isLoadingMore,
    hasMore,
    error,
    setError,
    fetchListWithWishes,
    loadMoreWishes,
    createWish,
    updateWish,
    deleteWish,
    resetWishes,
  }
})
