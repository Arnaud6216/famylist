import { describe, it, expect, beforeEach, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useSharedListStore } from '@/stores/sharedList'

describe('useSharedListStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
  })

  const sampleList = {
    title: 'Noël 2026',
    description: 'Idées de cadeaux pour les fêtes',
    createdAt: '2026-12-01T18:00:00+00:00',
  }

  const sampleWish = {
    id: 21,
    title: 'Livre SF',
    comment: null,
    price: '25.00',
    websiteUrl: null,
    pictureUrl: null,
    createdAt: '2026-12-05T10:00:00Z',
    reserved: false,
    reservedByMe: false,
  }

  it('discards a stale response for a token that is no longer the active one', async () => {
    const store = useSharedListStore()

    let resolveFirst: (value: unknown) => void = () => {}
    const firstResponse = new Promise((resolve) => {
      resolveFirst = resolve
    })

    const fetchMock = vi
      .fn()
      .mockImplementationOnce(() => firstResponse)
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: true,
          status: 200,
          json: async () => ({
            list: { ...sampleList, title: 'Liste B' },
            wishes: [],
            pagination: { page: 1, limit: 20, total: 0, totalPages: 1 },
          }),
        })
      )
    vi.stubGlobal('fetch', fetchMock)

    const staleFetch = store.fetchByToken('share-token-a')
    await store.fetchByToken('share-token-b')

    expect(store.list?.title).toBe('Liste B')

    resolveFirst({
      ok: true,
      status: 200,
      json: async () => ({
        list: { ...sampleList, title: 'Liste A (périmée)' },
        wishes: [],
        pagination: { page: 1, limit: 20, total: 0, totalPages: 1 },
      }),
    })
    await staleFetch

    expect(store.list?.title).toBe('Liste B')
  })

  it('discards a stale loadMore response after the active token has changed', async () => {
    const store = useSharedListStore()

    let resolveLoadMore: (value: unknown) => void = () => {}
    const loadMoreResponse = new Promise((resolve) => {
      resolveLoadMore = resolve
    })

    const fetchMock = vi
      .fn()
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: true,
          status: 200,
          json: async () => ({
            list: { ...sampleList, title: 'Liste A' },
            wishes: [sampleWish],
            pagination: { page: 1, limit: 1, total: 2, totalPages: 2 },
          }),
        })
      )
      .mockImplementationOnce(() => loadMoreResponse)
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: true,
          status: 200,
          json: async () => ({
            list: { ...sampleList, title: 'Liste B' },
            wishes: [],
            pagination: { page: 1, limit: 20, total: 0, totalPages: 1 },
          }),
        })
      )
    vi.stubGlobal('fetch', fetchMock)

    await store.fetchByToken('share-token-a')
    expect(store.list?.title).toBe('Liste A')

    const staleLoadMore = store.loadMore('share-token-a')
    await store.fetchByToken('share-token-b')

    expect(store.list?.title).toBe('Liste B')
    expect(store.wishes).toHaveLength(0)

    resolveLoadMore({
      ok: true,
      status: 200,
      json: async () => ({
        wishes: [{ ...sampleWish, id: 99, title: 'Souhait périmé' }],
        pagination: { page: 2, limit: 1, total: 2, totalPages: 2 },
      }),
    })
    await staleLoadMore

    expect(store.wishes).toHaveLength(0)
    expect(store.list?.title).toBe('Liste B')
  })

  it('discards a stale loadMore response even when revisiting the same token (A -> B -> A)', async () => {
    const store = useSharedListStore()

    let resolveStaleLoadMore: (value: unknown) => void = () => {}
    const staleLoadMoreResponse = new Promise((resolve) => {
      resolveStaleLoadMore = resolve
    })

    const freshFetch = (title: string) => () =>
      Promise.resolve({
        ok: true,
        status: 200,
        json: async () => ({
          list: { ...sampleList, title },
          wishes: [sampleWish],
          pagination: { page: 1, limit: 1, total: 2, totalPages: 2 },
        }),
      })

    const fetchMock = vi
      .fn()
      .mockImplementationOnce(freshFetch('Liste A (1ère visite)')) // fetchByToken('A')
      .mockImplementationOnce(() => staleLoadMoreResponse) // loadMore('A'), reste bloqué
      .mockImplementationOnce(freshFetch('Liste B')) // fetchByToken('B')
      .mockImplementationOnce(freshFetch('Liste A (2e visite)')) // fetchByToken('A') à nouveau
    vi.stubGlobal('fetch', fetchMock)

    await store.fetchByToken('share-token-a')
    const staleLoadMore = store.loadMore('share-token-a')

    await store.fetchByToken('share-token-b')
    await store.fetchByToken('share-token-a')
    expect(store.list?.title).toBe('Liste A (2e visite)')

    // La requête loadMore de la toute première visite finit enfin par répondre, en
    // partageant le même jeton ('share-token-a') que la session actuelle sans lui appartenir.
    resolveStaleLoadMore({
      ok: true,
      status: 200,
      json: async () => ({
        wishes: [{ ...sampleWish, id: 99, title: 'Souhait de la 1ère visite' }],
        pagination: { page: 2, limit: 1, total: 2, totalPages: 2 },
      }),
    })
    await staleLoadMore

    expect(store.list?.title).toBe('Liste A (2e visite)')
    expect(store.wishes).toEqual([sampleWish])
  })

  it('fetches a shared list by its token', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          list: sampleList,
          wishes: [sampleWish],
          pagination: { page: 1, limit: 20, total: 1, totalPages: 1 },
        }),
      })
    )

    const store = useSharedListStore()
    await store.fetchByToken('share-abcdef0123456789abcdef0123456789')

    expect(store.list).toEqual(sampleList)
    expect(store.wishes).toEqual([sampleWish])
    expect(store.notFound).toBe(false)
    expect(store.hasMore).toBe(false)
  })

  it('marks the list as not found on a 404 response', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        status: 404,
        json: async () => ({ message: 'Lien de partage introuvable.' }),
      })
    )

    const store = useSharedListStore()
    await store.fetchByToken('share-unknown')

    expect(store.notFound).toBe(true)
    expect(store.list).toBeNull()
    // Un vrai 404 n'est pas une "erreur" générique à afficher/retenter : l'état dédié
    // notFound suffit, error reste vide pour ne pas déclencher le bandeau "Réessayer".
    expect(store.error).toBeNull()
  })

  it('sets a retryable error (not notFound) on a non-404 failure', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        status: 500,
        json: async () => ({ message: 'Erreur interne du serveur.' }),
      })
    )

    const store = useSharedListStore()
    await store.fetchByToken('share-abcdef0123456789abcdef0123456789')

    expect(store.notFound).toBe(false)
    expect(store.error).toBe('Erreur interne du serveur.')
  })

  it('ignores a loadMore call already in flight (re-entrancy guard)', async () => {
    const store = useSharedListStore()
    store.list = sampleList
    store.wishes = [sampleWish]
    store.pagination = { page: 1, limit: 1, total: 2, totalPages: 2 }
    store.isLoadingMore = true

    const fetchSpy = vi.fn()
    vi.stubGlobal('fetch', fetchSpy)

    await store.loadMore('share-abcdef0123456789abcdef0123456789')

    expect(fetchSpy).not.toHaveBeenCalled()
    expect(store.wishes).toHaveLength(1)
  })

  it('appends the next page of wishes on loadMore', async () => {
    const store = useSharedListStore()
    const secondWish = { ...sampleWish, id: 22, title: 'Écharpe en laine' }

    const fetchMock = vi
      .fn()
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: true,
          status: 200,
          json: async () => ({
            list: sampleList,
            wishes: [sampleWish],
            pagination: { page: 1, limit: 1, total: 2, totalPages: 2 },
          }),
        })
      )
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: true,
          status: 200,
          json: async () => ({
            wishes: [secondWish],
            pagination: { page: 2, limit: 1, total: 2, totalPages: 2 },
          }),
        })
      )
    vi.stubGlobal('fetch', fetchMock)

    // fetchByToken seed activeRequestToken ; loadMore le vérifie désormais lui aussi
    // (cf. le test de garde ci-dessus), donc on passe par le vrai flux plutôt que
    // d'injecter directement l'état du store.
    await store.fetchByToken('share-abcdef0123456789abcdef0123456789')
    await store.loadMore('share-abcdef0123456789abcdef0123456789')

    expect(store.wishes).toHaveLength(2)
    expect(store.wishes[1]).toEqual(secondWish)
    expect(store.hasMore).toBe(false)
  })

  it('sets an error message when loadMore fails, without discarding the loaded list', async () => {
    const store = useSharedListStore()

    const fetchMock = vi
      .fn()
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: true,
          status: 200,
          json: async () => ({
            list: sampleList,
            wishes: [sampleWish],
            pagination: { page: 1, limit: 1, total: 2, totalPages: 2 },
          }),
        })
      )
      .mockImplementationOnce(() =>
        Promise.resolve({
          ok: false,
          status: 500,
          json: async () => ({ message: 'Impossible de charger plus de souhaits.' }),
        })
      )
    vi.stubGlobal('fetch', fetchMock)

    await store.fetchByToken('share-abcdef0123456789abcdef0123456789')
    await store.loadMore('share-abcdef0123456789abcdef0123456789')

    expect(store.wishes).toHaveLength(1)
    expect(store.list).toEqual(sampleList)
    expect(store.error).toBe('Impossible de charger plus de souhaits.')
  })

  it('reserves a wish and replaces it with the updated server state', async () => {
    const store = useSharedListStore()
    store.wishes = [sampleWish]

    const reservedWish = { ...sampleWish, reserved: true, reservedByMe: true }
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({ message: 'Réservation effectuée avec succès.', wish: reservedWish }),
    })
    vi.stubGlobal('fetch', fetchMock)

    await store.reserveWish('share-abcdef0123456789abcdef0123456789', sampleWish.id)

    expect(store.wishes[0]).toEqual(reservedWish)
    expect(store.reserveError).toBeNull()
    expect(store.reservingWishId).toBeNull()
    // Le jeton de partage doit être transmis au backend : lui seul prouve que ce visiteur
    // a bien reçu cette liste précise, faute de quoi WishVoter::RESERVE laisserait n'importe
    // quel utilisateur authentifié réserver un souhait en devinant son identifiant.
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining('/api/shared-lists/share-abcdef0123456789abcdef0123456789/wishes/21/reserve'),
      expect.anything()
    )
  })

  it('marks a wish as reserved by someone else on a 409 conflict, without crediting the viewer', async () => {
    const store = useSharedListStore()
    store.wishes = [sampleWish]

    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        status: 409,
        json: async () => ({ message: "Ce cadeau vient tout juste d'être réservé par un autre proche." }),
      })
    )

    await store.reserveWish('share-abcdef0123456789abcdef0123456789', sampleWish.id)

    expect(store.wishes[0]).toEqual({ ...sampleWish, reserved: true, reservedByMe: false })
    expect(store.reserveError).toBe("Ce cadeau vient tout juste d'être réservé par un autre proche.")
    expect(store.reservingWishId).toBeNull()
  })

  it('ignores a reserveWish call while another reservation is already in flight', async () => {
    const store = useSharedListStore()
    store.wishes = [sampleWish]
    store.reservingWishId = 99

    const fetchSpy = vi.fn()
    vi.stubGlobal('fetch', fetchSpy)

    await store.reserveWish('share-abcdef0123456789abcdef0123456789', sampleWish.id)

    expect(fetchSpy).not.toHaveBeenCalled()
  })

  it('cancels a reservation and replaces the wish with the updated server state', async () => {
    const store = useSharedListStore()
    const reservedWish = { ...sampleWish, reserved: true, reservedByMe: true }
    store.wishes = [reservedWish]

    const cancelledWish = { ...sampleWish, reserved: false, reservedByMe: false }
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({ message: 'Réservation annulée avec succès.', wish: cancelledWish }),
    })
    vi.stubGlobal('fetch', fetchMock)

    await store.cancelReservation('share-abcdef0123456789abcdef0123456789', sampleWish.id)

    expect(store.wishes[0]).toEqual(cancelledWish)
    expect(store.cancelError).toBeNull()
    expect(store.cancellingWishId).toBeNull()
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining('/api/shared-lists/share-abcdef0123456789abcdef0123456789/wishes/21/reserve'),
      expect.objectContaining({ method: 'DELETE' })
    )
  })

  it('marks a wish as available on a 409 conflict when the reservation was already cancelled', async () => {
    const store = useSharedListStore()
    const reservedWish = { ...sampleWish, reserved: true, reservedByMe: true }
    store.wishes = [reservedWish]

    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        status: 409,
        json: async () => ({ message: 'Cette réservation a déjà été annulée.' }),
      })
    )

    await store.cancelReservation('share-abcdef0123456789abcdef0123456789', sampleWish.id)

    expect(store.wishes[0]).toEqual({ ...sampleWish, reserved: false, reservedByMe: false })
    expect(store.cancelError).toBe('Cette réservation a déjà été annulée.')
    expect(store.cancellingWishId).toBeNull()
  })

  it('ignores a cancelReservation call while another cancellation is already in flight', async () => {
    const store = useSharedListStore()
    store.wishes = [{ ...sampleWish, reserved: true, reservedByMe: true }]
    store.cancellingWishId = 99

    const fetchSpy = vi.fn()
    vi.stubGlobal('fetch', fetchSpy)

    await store.cancelReservation('share-abcdef0123456789abcdef0123456789', sampleWish.id)

    expect(fetchSpy).not.toHaveBeenCalled()
  })

  it('resets to the initial state', () => {
    const store = useSharedListStore()
    store.list = sampleList
    store.isOwner = true
    store.wishes = [sampleWish]
    store.notFound = true
    store.error = 'oops'
    store.reservingWishId = sampleWish.id
    store.reserveError = 'oops'
    store.cancellingWishId = sampleWish.id
    store.cancelError = 'oops'

    store.reset()

    expect(store.list).toBeNull()
    expect(store.isOwner).toBe(false)
    expect(store.wishes).toEqual([])
    expect(store.notFound).toBe(false)
    expect(store.error).toBeNull()
    expect(store.reservingWishId).toBeNull()
    expect(store.reserveError).toBeNull()
    expect(store.cancellingWishId).toBeNull()
    expect(store.cancelError).toBeNull()
  })
})
