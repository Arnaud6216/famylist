import { describe, it, expect, beforeEach, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useGiftListsStore } from '@/stores/giftLists'

describe('useGiftListsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
  })

  const sampleList = {
    id: 1,
    title: 'Noël 2026',
    description: 'Idées de cadeaux pour les fêtes',
    createdAt: '2026-12-01T18:00:00+00:00',
  }

  it('fetches authenticated user lists', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ lists: [sampleList] }),
      })
    )

    const store = useGiftListsStore()
    await store.fetchLists()

    expect(store.lists).toEqual([sampleList])
    expect(store.error).toBeNull()
    expect(store.isLoading).toBe(false)
  })

  it('creates a new list and prepends it to the store', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ message: 'Liste créée avec succès.', list: sampleList }),
      })
    )

    const store = useGiftListsStore()
    const result = await store.createList({ title: 'Noël 2026', description: 'Idées de cadeaux pour les fêtes' })

    expect(result.success).toBe(true)
    expect(store.lists).toHaveLength(1)
    expect(store.lists[0]?.title).toBe('Noël 2026')
  })

  it('returns field errors when createList fails validation (422)', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        json: async () => ({
          message: 'Données non conformes.',
          errors: { title: ['Le titre de la liste est obligatoire.'] },
        }),
      })
    )

    const store = useGiftListsStore()
    const result = await store.createList({ title: '' })

    expect(result.success).toBe(false)
    expect(result.errors?.title).toContain('Le titre de la liste est obligatoire.')
    expect(store.lists).toHaveLength(0)
  })

  it('updates an existing list in store', async () => {
    const updatedList = { ...sampleList, title: 'Noël en Famille' }
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ message: 'Liste mise à jour avec succès.', list: updatedList }),
      })
    )

    const store = useGiftListsStore()
    store.lists = [sampleList]

    const result = await store.updateList(1, { title: 'Noël en Famille' })

    expect(result.success).toBe(true)
    expect(store.lists[0]?.title).toBe('Noël en Famille')
  })

  it('generates a share link for a list', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          shareLink: { token: 'share-abcdef0123456789abcdef0123456789', createdAt: '2026-12-22T10:00:00+00:00' },
        }),
      })
    )

    const store = useGiftListsStore()
    const result = await store.shareList(1)

    expect(result.success).toBe(true)
    expect(result.shareLink?.token).toBe('share-abcdef0123456789abcdef0123456789')
  })

  it('returns an error message when shareList fails', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        json: async () => ({ message: 'Liste introuvable.' }),
      })
    )

    const store = useGiftListsStore()
    const result = await store.shareList(1)

    expect(result.success).toBe(false)
    expect(result.shareLink).toBeUndefined()
    expect(result.message).toBe('Liste introuvable.')
  })

  it('deletes a list and removes it from store', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ message: 'Liste supprimée avec succès.' }),
      })
    )

    const store = useGiftListsStore()
    store.lists = [sampleList]

    const result = await store.deleteList(1)

    expect(result.success).toBe(true)
    expect(store.lists).toHaveLength(0)
  })
})
