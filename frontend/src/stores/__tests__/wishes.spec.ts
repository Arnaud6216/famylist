import { describe, it, expect, beforeEach, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useWishesStore } from '@/stores/wishes'

describe('useWishesStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
  })

  const sampleList = {
    id: 1,
    title: 'Noël 2026',
    description: 'Cadeaux famille',
    createdAt: '2026-12-01T10:00:00Z',
  }

  const sampleWish = {
    id: 10,
    title: 'Livre SF',
    comment: 'Édition reliée',
    price: '25.00',
    websiteUrl: 'https://example.com/livre',
    pictureUrl: 'https://example.com/livre.jpg',
    createdAt: '2026-12-05T10:00:00Z',
  }

  it('fetches list metadata and wishes in parallel', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({ list: sampleList }),
        })
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({ wishes: [sampleWish] }),
        })
    )

    const store = useWishesStore()
    await store.fetchListWithWishes(1)

    expect(store.currentList).toEqual(sampleList)
    expect(store.wishes).toEqual([sampleWish])
    expect(store.error).toBeNull()
  })

  it('creates a wish and prepends it to the store', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ message: 'Souhait ajouté avec succès.', wish: sampleWish }),
      })
    )

    const store = useWishesStore()
    const result = await store.createWish(1, { title: 'Livre SF', price: 25 })

    expect(result.success).toBe(true)
    expect(store.wishes).toHaveLength(1)
    expect(store.wishes[0]?.title).toBe('Livre SF')
  })

  it('returns field errors when createWish fails validation (422)', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        json: async () => ({
          message: 'Données non conformes.',
          errors: { price: ['Le prix doit être positif ou nul.'] },
        }),
      })
    )

    const store = useWishesStore()
    const result = await store.createWish(1, { title: 'Livre SF', price: -15 })

    expect(result.success).toBe(false)
    expect(result.errors?.price).toContain('Le prix doit être positif ou nul.')
  })

  it('updates and deletes a wish in store', async () => {
    const updatedWish = { ...sampleWish, title: 'Livre SF Collector', price: '30.00' }

    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({ message: 'Souhait mis à jour avec succès.', wish: updatedWish }),
        })
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({ message: 'Souhait supprimé avec succès.' }),
        })
    )

    const store = useWishesStore()
    store.wishes = [sampleWish]

    const updateResult = await store.updateWish(10, { title: 'Livre SF Collector', price: 30 })
    expect(updateResult.success).toBe(true)
    expect(store.wishes[0]?.title).toBe('Livre SF Collector')

    const deleteResult = await store.deleteWish(10)
    expect(deleteResult.success).toBe(true)
    expect(store.wishes).toHaveLength(0)
  })

  it('loads additional pages with loadMoreWishes', async () => {
    const wishPage2 = { ...sampleWish, id: 11, title: 'Souhait page 2' }

    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({ list: sampleList }),
        })
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({
            wishes: [sampleWish],
            pagination: { page: 1, limit: 1, total: 2, totalPages: 2 },
          }),
        })
        .mockResolvedValueOnce({
          ok: true,
          json: async () => ({
            wishes: [wishPage2],
            pagination: { page: 2, limit: 1, total: 2, totalPages: 2 },
          }),
        })
    )

    const store = useWishesStore()
    await store.fetchListWithWishes(1)

    expect(store.hasMore).toBe(true)

    await store.loadMoreWishes(1)

    expect(store.wishes).toHaveLength(2)
    expect(store.wishes[1]?.title).toBe('Souhait page 2')
    expect(store.hasMore).toBe(false)
  })
})
