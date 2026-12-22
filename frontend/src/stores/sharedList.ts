import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { requestJson } from '@/utils/api'
import type { SharedList, SharedListPagination, SharedWish } from '@/types/sharedList'

export const useSharedListStore = defineStore('sharedList', () => {
  const list = ref<SharedList | null>(null)
  const wishes = ref<SharedWish[]>([])
  const pagination = ref<SharedListPagination | null>(null)
  const isLoading = ref<boolean>(false)
  const isLoadingMore = ref<boolean>(false)
  const notFound = ref<boolean>(false)
  const error = ref<string | null>(null)

  const hasMore = computed(
    () => !!pagination.value && pagination.value.page < pagination.value.totalPages
  )

  async function fetchByToken(token: string): Promise<void> {
    isLoading.value = true
    error.value = null
    notFound.value = false

    const result = await requestJson<{
      list: SharedList
      wishes: SharedWish[]
      pagination: SharedListPagination
    }>(`/api/shared-lists/${token}`, { method: 'GET' }, 'Ce lien de partage est introuvable.')

    if (result.ok && result.data) {
      list.value = result.data.list
      wishes.value = result.data.wishes
      pagination.value = result.data.pagination
    } else {
      notFound.value = true
      error.value = result.message || 'Ce lien de partage est introuvable.'
    }

    isLoading.value = false
  }

  async function loadMore(token: string): Promise<void> {
    if (!pagination.value || pagination.value.page >= pagination.value.totalPages) {
      return
    }

    isLoadingMore.value = true
    const nextPage = pagination.value.page + 1

    const result = await requestJson<{
      wishes: SharedWish[]
      pagination: SharedListPagination
    }>(
      `/api/shared-lists/${token}?page=${nextPage}`,
      { method: 'GET' },
      'Impossible de charger plus de souhaits.'
    )

    if (result.ok && result.data) {
      wishes.value = [...wishes.value, ...result.data.wishes]
      pagination.value = result.data.pagination
    }

    isLoadingMore.value = false
  }

  function reset(): void {
    list.value = null
    wishes.value = []
    pagination.value = null
    isLoading.value = false
    isLoadingMore.value = false
    notFound.value = false
    error.value = null
  }

  return {
    list,
    wishes,
    pagination,
    isLoading,
    isLoadingMore,
    notFound,
    error,
    hasMore,
    fetchByToken,
    loadMore,
    reset,
  }
})
