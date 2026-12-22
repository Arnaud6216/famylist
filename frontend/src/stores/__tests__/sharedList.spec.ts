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
  }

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
        json: async () => ({ message: 'Lien de partage introuvable.' }),
      })
    )

    const store = useSharedListStore()
    await store.fetchByToken('share-unknown')

    expect(store.notFound).toBe(true)
    expect(store.list).toBeNull()
    expect(store.error).toBe('Lien de partage introuvable.')
  })

  it('appends the next page of wishes on loadMore', async () => {
    const store = useSharedListStore()
    store.list = sampleList
    store.wishes = [sampleWish]
    store.pagination = { page: 1, limit: 1, total: 2, totalPages: 2 }

    const secondWish = { ...sampleWish, id: 22, title: 'Écharpe en laine' }
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          wishes: [secondWish],
          pagination: { page: 2, limit: 1, total: 2, totalPages: 2 },
        }),
      })
    )

    await store.loadMore('share-abcdef0123456789abcdef0123456789')

    expect(store.wishes).toHaveLength(2)
    expect(store.wishes[1]).toEqual(secondWish)
    expect(store.hasMore).toBe(false)
  })

  it('resets to the initial state', () => {
    const store = useSharedListStore()
    store.list = sampleList
    store.wishes = [sampleWish]
    store.notFound = true
    store.error = 'oops'

    store.reset()

    expect(store.list).toBeNull()
    expect(store.wishes).toEqual([])
    expect(store.notFound).toBe(false)
    expect(store.error).toBeNull()
  })
})
