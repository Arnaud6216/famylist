import { defineStore } from 'pinia'
import { ref } from 'vue'
import { requestJson } from '@/utils/api'
import type {
  GiftList,
  GiftListMutationResult,
  GiftListPayload,
  ShareLink,
  ShareLinkResult,
} from '@/types/giftList'

export const useGiftListsStore = defineStore('giftLists', () => {
  const lists = ref<GiftList[]>([])
  const isLoading = ref<boolean>(false)
  const error = ref<string | null>(null)

  async function fetchLists(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const result = await requestJson<{ lists: GiftList[] }>(
        '/api/lists',
        { method: 'GET' },
        'Impossible de charger vos listes.'
      )

      if (result.ok && result.data) {
        lists.value = result.data.lists
      } else {
        error.value = result.message || 'Impossible de charger vos listes.'
      }
    } finally {
      isLoading.value = false
    }
  }

  async function createList(payload: GiftListPayload): Promise<GiftListMutationResult> {
    const result = await requestJson<{ message?: string; list: GiftList }>(
      '/api/lists',
      {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      },
      'Données non conformes.'
    )

    if (result.ok && result.data) {
      lists.value = [result.data.list, ...lists.value]
      return {
        success: true,
        list: result.data.list,
        message: result.message,
      }
    }

    return {
      success: false,
      message: result.message,
      errors: result.errors,
    }
  }

  async function updateList(id: number, payload: GiftListPayload): Promise<GiftListMutationResult> {
    const result = await requestJson<{ message?: string; list: GiftList }>(
      `/api/lists/${id}`,
      {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      },
      'Impossible de modifier la liste.'
    )

    if (result.ok && result.data) {
      lists.value = lists.value.map((item) => (item.id === id ? result.data!.list : item))
      return {
        success: true,
        list: result.data.list,
        message: result.message,
      }
    }

    return {
      success: false,
      message: result.message,
      errors: result.errors,
    }
  }

  async function deleteList(id: number): Promise<{ success: boolean; message?: string }> {
    const result = await requestJson<{ message?: string }>(
      `/api/lists/${id}`,
      { method: 'DELETE' },
      'Impossible de supprimer la liste.'
    )

    if (result.ok) {
      lists.value = lists.value.filter((item) => item.id !== id)
      return {
        success: true,
        message: result.message || 'Liste supprimée avec succès.',
      }
    }

    return {
      success: false,
      message: result.message,
    }
  }

  async function shareList(id: number): Promise<ShareLinkResult> {
    const result = await requestJson<{ shareLink: ShareLink }>(
      `/api/lists/${id}/share`,
      { method: 'POST' },
      'Impossible de générer le lien de partage.'
    )

    if (result.ok && result.data) {
      return {
        success: true,
        shareLink: result.data.shareLink,
      }
    }

    return {
      success: false,
      message: result.message,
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
    shareList,
    resetLists,
  }
})
