import { defineStore } from 'pinia'
import { ref } from 'vue'
import { requestJson } from '@/utils/api'
import type { FollowedList } from '@/types/followedList'

export const useFollowedListsStore = defineStore('followedLists', () => {
  const followedLists = ref<FollowedList[]>([])
  const isLoading = ref<boolean>(false)
  const error = ref<string | null>(null)

  async function fetchFollowed(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const result = await requestJson<{ followedLists: FollowedList[] }>(
        '/api/followed-lists',
        { method: 'GET' },
        'Impossible de charger les listes suivies.'
      )

      if (result.ok && result.data) {
        followedLists.value = result.data.followedLists
      } else {
        error.value = result.message || 'Impossible de charger les listes suivies.'
      }
    } finally {
      isLoading.value = false
    }
  }

  async function followList(token: string): Promise<{ success: boolean; message?: string }> {
    const result = await requestJson<{ message?: string; followedList: FollowedList }>(
      `/api/followed-lists/${token}`,
      { method: 'POST' },
      'Impossible de suivre cette liste.'
    )

    if (result.ok && result.data) {
      const alreadyPresent = followedLists.value.some((item) => item.token === token)
      if (!alreadyPresent) {
        followedLists.value = [result.data.followedList, ...followedLists.value]
      }
      return { success: true, message: result.message }
    }

    return { success: false, message: result.message }
  }

  async function unfollowList(token: string): Promise<{ success: boolean; message?: string }> {
    const result = await requestJson<{ message?: string }>(
      `/api/followed-lists/${token}`,
      { method: 'DELETE' },
      'Impossible de ne plus suivre cette liste.'
    )

    if (result.ok) {
      followedLists.value = followedLists.value.filter((item) => item.token !== token)
      return { success: true, message: result.message }
    }

    return { success: false, message: result.message }
  }

  function reset(): void {
    followedLists.value = []
    isLoading.value = false
    error.value = null
  }

  return {
    followedLists,
    isLoading,
    error,
    fetchFollowed,
    followList,
    unfollowList,
    reset,
  }
})
