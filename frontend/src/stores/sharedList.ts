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

  // Jeton de la dernière requête fetchByToken lancée. SharedListView réutilise le même
  // composant en changeant de route (/shared/:token) : si un visiteur passe rapidement d'un
  // lien à un autre, une réponse tardive pour l'ancien jeton ne doit pas écraser l'état déjà
  // chargé pour le nouveau.
  let activeRequestToken: string | null = null

  async function fetchByToken(token: string): Promise<void> {
    activeRequestToken = token
    isLoading.value = true
    error.value = null
    notFound.value = false

    const result = await requestJson<{
      list: SharedList
      wishes: SharedWish[]
      pagination: SharedListPagination
    }>(`/api/shared-lists/${token}`, { method: 'GET' }, 'Ce lien de partage est introuvable.')

    if (activeRequestToken !== token) {
      // Une requête plus récente pour un autre jeton a pris le relais entre-temps.
      return
    }

    if (result.ok && result.data) {
      list.value = result.data.list
      wishes.value = result.data.wishes
      pagination.value = result.data.pagination
    } else if (404 === result.status) {
      notFound.value = true
    } else {
      // Erreur réseau ou serveur (ex: 500, hors ligne) : distincte d'un jeton réellement
      // inconnu, pour ne pas afficher à tort "Liste introuvable" sur un incident temporaire.
      error.value = result.message || 'Impossible de charger la liste. Veuillez réessayer.'
    }

    isLoading.value = false
  }

  async function loadMore(token: string): Promise<void> {
    if (isLoadingMore.value || !pagination.value || pagination.value.page >= pagination.value.totalPages) {
      return
    }

    isLoadingMore.value = true
    error.value = null
    const nextPage = pagination.value.page + 1

    const result = await requestJson<{
      wishes: SharedWish[]
      pagination: SharedListPagination
    }>(
      `/api/shared-lists/${token}?page=${nextPage}&limit=${pagination.value.limit}`,
      { method: 'GET' },
      'Impossible de charger plus de souhaits.'
    )

    if (activeRequestToken !== token) {
      // Le visiteur a changé de lien de partage pendant le chargement de la page suivante :
      // ne surtout pas fusionner ces souhaits avec la liste désormais affichée.
      return
    }

    if (result.ok && result.data) {
      wishes.value = [...wishes.value, ...result.data.wishes]
      pagination.value = result.data.pagination
    } else {
      error.value = result.message || 'Impossible de charger plus de souhaits.'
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
