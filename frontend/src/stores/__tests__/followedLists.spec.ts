import { describe, it, expect, beforeEach, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useFollowedListsStore } from '@/stores/followedLists'

describe('useFollowedListsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
  })

  const sampleFollowedList = {
    listId: 5,
    title: 'Anniversaire de Léo',
    description: "Des idées de cadeaux pour l'anniv",
    ownerLastName: 'Guevaer',
    wishCount: 1,
    token: 'share-abcdef0123456789abcdef0123456789',
  }

  it('fetches the followed lists of the current user', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        status: 200,
        json: async () => ({ followedLists: [sampleFollowedList] }),
      })
    )

    const store = useFollowedListsStore()
    await store.fetchFollowed()

    expect(store.followedLists).toEqual([sampleFollowedList])
    expect(store.error).toBeNull()
    expect(store.isLoading).toBe(false)
  })

  it('sets an error message when fetching followed lists fails', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        status: 500,
        json: async () => ({ message: 'Impossible de charger les listes suivies.' }),
      })
    )

    const store = useFollowedListsStore()
    await store.fetchFollowed()

    expect(store.followedLists).toEqual([])
    expect(store.error).toBe('Impossible de charger les listes suivies.')
  })

  it('follows a list and prepends it to the local list', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 201,
      json: async () => ({ message: 'Liste suivie avec succès.', followedList: sampleFollowedList }),
    })
    vi.stubGlobal('fetch', fetchMock)

    const store = useFollowedListsStore()
    const result = await store.followList(sampleFollowedList.token)

    expect(result.success).toBe(true)
    expect(store.followedLists).toEqual([sampleFollowedList])
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining(`/api/followed-lists/${sampleFollowedList.token}`),
      expect.objectContaining({ method: 'POST' })
    )
  })

  it('does not duplicate an already-followed list on a second follow call', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: true,
        status: 201,
        json: async () => ({ followedList: sampleFollowedList }),
      })
    )

    const store = useFollowedListsStore()
    store.followedLists = [sampleFollowedList]

    await store.followList(sampleFollowedList.token)

    expect(store.followedLists).toHaveLength(1)
  })

  it('returns a failure result when following a list is rejected', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({
        ok: false,
        status: 403,
        json: async () => ({ message: 'Vous ne pouvez pas suivre votre propre liste.' }),
      })
    )

    const store = useFollowedListsStore()
    const result = await store.followList(sampleFollowedList.token)

    expect(result.success).toBe(false)
    expect(result.message).toBe('Vous ne pouvez pas suivre votre propre liste.')
    expect(store.followedLists).toEqual([])
  })

  it('unfollows a list and removes it from the local list', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({ message: 'Liste retirée de vos favoris.' }),
    })
    vi.stubGlobal('fetch', fetchMock)

    const store = useFollowedListsStore()
    store.followedLists = [sampleFollowedList]

    const result = await store.unfollowList(sampleFollowedList.token)

    expect(result.success).toBe(true)
    expect(store.followedLists).toEqual([])
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining(`/api/followed-lists/${sampleFollowedList.token}`),
      expect.objectContaining({ method: 'DELETE' })
    )
  })

  it('resets to the initial state', () => {
    const store = useFollowedListsStore()
    store.followedLists = [sampleFollowedList]
    store.error = 'oops'
    store.isLoading = true

    store.reset()

    expect(store.followedLists).toEqual([])
    expect(store.error).toBeNull()
    expect(store.isLoading).toBe(false)
  })
})
