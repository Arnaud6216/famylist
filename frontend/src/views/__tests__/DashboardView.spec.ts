import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import DashboardView from '@/views/Dashboard/DashboardView.vue'
import { useAuthStore } from '@/stores/auth'
import { useGiftListsStore } from '@/stores/giftLists'
import { useFollowedListsStore } from '@/stores/followedLists'

const pushMock = vi.fn()

vi.mock('vue-router', () => ({
  useRouter: () => ({
    push: pushMock,
  }),
}))

describe('DashboardView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
    pushMock.mockClear()
  })

  it('displays user lists and supports creating, editing and deleting a list', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 1,
      email: 'arnaud@famylist.fr',
      firstName: 'Arnaud',
      lastName: 'Guevaer',
      roles: ['ROLE_USER'],
    }

    const giftListsStore = useGiftListsStore()
    vi.spyOn(giftListsStore, 'fetchLists').mockImplementation(async () => {
      giftListsStore.lists = [
        {
          id: 10,
          title: 'Noël 2026',
          description: 'Cadeaux hiver',
          createdAt: '2026-12-01T10:00:00Z',
        },
      ]
    })

    const createSpy = vi.spyOn(giftListsStore, 'createList').mockResolvedValue({
      success: true,
      message: 'Liste créée avec succès.',
      list: {
        id: 11,
        title: 'Anniversaire Arnaud',
        description: null,
        createdAt: '2026-12-01T11:00:00Z',
      },
    })

    const deleteSpy = vi.spyOn(giftListsStore, 'deleteList').mockResolvedValue({
      success: true,
      message: 'Liste supprimée avec succès.',
    })

    const followedListsStore = useFollowedListsStore()
    vi.spyOn(followedListsStore, 'fetchFollowed').mockResolvedValue()

    const wrapper = mount(DashboardView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    expect(wrapper.text()).toContain('Noël 2026')

    // Ouverture de la modale de création
    await wrapper.find('.lists-section__create-btn').trigger('click')
    await wrapper.find('#gift-list-title').setValue('Anniversaire Arnaud')
    await wrapper.find('.gift-list-modal__form').trigger('submit.prevent')
    await flushPromises()

    expect(createSpy).toHaveBeenCalledWith({
      title: 'Anniversaire Arnaud',
      description: null,
    })

    // Ouverture de la confirmation de suppression
    await wrapper.find('.gift-list-card__btn--delete').trigger('click')
    await wrapper.find('.confirm-modal__btn--danger').trigger('click')
    await flushPromises()

    expect(deleteSpy).toHaveBeenCalledWith(10)
  })

  it('switches to the followed-lists tab and shows the lists followed by the user (#16)', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 1,
      email: 'arnaud@famylist.fr',
      firstName: 'Arnaud',
      lastName: 'Guevaer',
      roles: ['ROLE_USER'],
    }

    const giftListsStore = useGiftListsStore()
    vi.spyOn(giftListsStore, 'fetchLists').mockResolvedValue()

    const followedListsStore = useFollowedListsStore()
    vi.spyOn(followedListsStore, 'fetchFollowed').mockImplementation(async () => {
      followedListsStore.followedLists = [
        {
          listId: 5,
          title: 'Anniversaire de Léo',
          description: "Des idées de cadeaux pour l'anniv",
          ownerLastName: 'Guevaer',
          wishCount: 1,
          token: 'share-abcdef0123456789abcdef0123456789',
        },
      ]
    })

    const wrapper = mount(DashboardView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })
    await flushPromises()

    expect(wrapper.text()).not.toContain('Anniversaire de Léo')

    const tabs = wrapper.findAll('.dashboard-tabs__tab')
    const followedTab = tabs.find((tab) => tab.text().includes('Listes partagées'))
    await followedTab?.trigger('click')

    expect(wrapper.text()).toContain('Anniversaire de Léo')
    expect(wrapper.text()).toContain('Par GUEVAER')
    expect(wrapper.text()).toContain('1 envie')
  })

  it('unfollows a list from the followed-lists tab (#16)', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 1,
      email: 'arnaud@famylist.fr',
      firstName: 'Arnaud',
      lastName: 'Guevaer',
      roles: ['ROLE_USER'],
    }

    const giftListsStore = useGiftListsStore()
    vi.spyOn(giftListsStore, 'fetchLists').mockResolvedValue()

    const followedListsStore = useFollowedListsStore()
    vi.spyOn(followedListsStore, 'fetchFollowed').mockImplementation(async () => {
      followedListsStore.followedLists = [
        {
          listId: 5,
          title: 'Anniversaire de Léo',
          description: null,
          ownerLastName: 'Guevaer',
          wishCount: 0,
          token: 'share-abcdef0123456789abcdef0123456789',
        },
      ]
    })
    const unfollowSpy = vi.spyOn(followedListsStore, 'unfollowList').mockImplementation(async (token) => {
      followedListsStore.followedLists = followedListsStore.followedLists.filter(
        (item) => item.token !== token
      )
      return { success: true, message: 'Liste retirée de vos favoris.' }
    })

    const wrapper = mount(DashboardView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })
    await flushPromises()

    const followedTab = wrapper.findAll('.dashboard-tabs__tab').find((tab) => tab.text().includes('Listes partagées'))
    await followedTab?.trigger('click')

    await wrapper.find('.followed-list-card__unfollow-btn').trigger('click')
    await flushPromises()

    expect(unfollowSpy).toHaveBeenCalledWith('share-abcdef0123456789abcdef0123456789')
    expect(wrapper.text()).not.toContain('Anniversaire de Léo')
  })
})
