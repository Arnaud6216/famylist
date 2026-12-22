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

  // Compteur de génération : incrémenté à chaque fetchByToken(), y compris pour revisiter
  // le même jeton (SharedListView réutilise le même composant en changeant de route
  // /shared/:token). Comparer un identifiant de jeton seul ne suffit pas : un aller-retour
  // A -> B -> A relance fetchByToken('A') une seconde fois, et une requête loadMore('A')
  // restée bloquée depuis la première visite partagerait alors le même jeton que la
  // session courante sans lui appartenir. Chaque appel capture la génération en cours à
  // son lancement et ne commit son résultat que si elle n'a pas changé entre-temps.
  let requestGeneration = 0

  async function fetchByToken(token: string): Promise<void> {
    const generation = ++requestGeneration
    isLoading.value = true
    error.value = null
    notFound.value = false

    const result = await requestJson<{
      list: SharedList
      wishes: SharedWish[]
      pagination: SharedListPagination
    }>(`/api/shared-lists/${token}`, { method: 'GET' }, 'Ce lien de partage est introuvable.')

    if (generation !== requestGeneration) {
      // Une requête plus récente (même pour le même jeton) a pris le relais entre-temps.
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

    const generation = requestGeneration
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

    if (generation !== requestGeneration) {
      // Le visiteur a changé de lien de partage (ou revisité celui-ci) pendant le chargement
      // de la page suivante : ne surtout pas fusionner ces souhaits avec la liste actuelle.
      // isLoadingMore reste cohérent avec le chemin normal ci-dessous plutôt que de rester
      // bloqué à true si un futur appelant ne passe pas par reset() avant une telle requête.
      isLoadingMore.value = false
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
