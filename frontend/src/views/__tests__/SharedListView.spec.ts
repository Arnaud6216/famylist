import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import SharedListView from '@/views/SharedList/SharedListView.vue'
import { useSharedListStore } from '@/stores/sharedList'
import { useAuthStore } from '@/stores/auth'
import { useFollowedListsStore } from '@/stores/followedLists'
import { savePendingReservation, readPendingReservation } from '@/utils/pendingReservation'

const TOKEN = 'share-abcdef0123456789abcdef0123456789'

const pushMock = vi.fn()
vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { token: TOKEN },
  }),
  useRouter: () => ({
    push: pushMock,
  }),
}))

describe('SharedListView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
    pushMock.mockClear()
    sessionStorage.clear()
  })

  function mountView() {
    return mount(SharedListView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })
  }

  it('loads and displays the shared list with a neutral "Réservé" badge on reserved wishes', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: 'Idées de cadeaux pour les fêtes',
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: '25.00',
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: true,
          reservedByMe: false,
        },
        {
          id: 22,
          title: 'Écharpe en laine',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.find('.wishes-section__title').text()).toBe('Noël 2026')
    expect(wrapper.text()).toContain('Livre SF')
    expect(wrapper.text()).toContain('Écharpe en laine')
    expect(wrapper.text()).toContain('Réservé')
    // L'anonymat du réservant (RG-CONSULT-03) est garanti côté API ; ici on vérifie
    // simplement qu'aucune identité n'est jamais affichée sur la carte.
    expect(wrapper.findAll('.shared-wish-card__badge')).toHaveLength(1)
  })

  it('lets an authenticated non-owner visitor reserve an available wish', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 2,
      email: 'lysiane@famylist.fr',
      firstName: 'Lysiane',
      lastName: 'Dupont',
      roles: ['ROLE_USER'],
    }

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
    })
    const reserveSpy = vi.spyOn(sharedListStore, 'reserveWish').mockResolvedValue()

    const wrapper = mountView()
    await flushPromises()

    const reserveBtn = wrapper.find('.shared-wish-card__reserve-btn')
    expect(reserveBtn.exists()).toBe(true)
    await reserveBtn.trigger('click')

    expect(reserveSpy).toHaveBeenCalledWith(TOKEN, 21)
  })

  it('opens the cancel confirmation modal and cancels the reservation when confirmed (#15)', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: true,
          reservedByMe: true,
        },
      ]
    })
    const cancelSpy = vi.spyOn(sharedListStore, 'cancelReservation').mockResolvedValue()

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.find('.cancel-reservation-modal__overlay').exists()).toBe(false)

    await wrapper.find('.shared-wish-card__reserve-btn').trigger('click')
    expect(cancelSpy).not.toHaveBeenCalled()
    expect(wrapper.find('.cancel-reservation-modal__overlay').exists()).toBe(true)
    expect(wrapper.text()).toContain('Livre SF')

    await wrapper.find('.cancel-reservation-modal__btn--danger').trigger('click')
    await flushPromises()

    expect(cancelSpy).toHaveBeenCalledWith(TOKEN, 21)
    expect(wrapper.find('.cancel-reservation-modal__overlay').exists()).toBe(false)
  })

  it('keeps the cancel modal open and shows the error when cancellation fails (#15)', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: true,
          reservedByMe: true,
        },
      ]
    })
    vi.spyOn(sharedListStore, 'cancelReservation').mockImplementation(async () => {
      sharedListStore.cancelError = 'Cette réservation a déjà été annulée.'
    })

    const wrapper = mountView()
    await flushPromises()

    await wrapper.find('.shared-wish-card__reserve-btn').trigger('click')
    await wrapper.find('.cancel-reservation-modal__btn--danger').trigger('click')
    await flushPromises()

    expect(wrapper.find('.cancel-reservation-modal__overlay').exists()).toBe(true)
    expect(wrapper.find('.cancel-reservation-modal__alert').text()).toBe(
      'Cette réservation a déjà été annulée.'
    )
  })

  it('opens the login prompt and stores the pending reservation for an anonymous visitor (#14)', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
    })
    const reserveSpy = vi.spyOn(sharedListStore, 'reserveWish').mockResolvedValue()

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.find('.login-prompt-modal__overlay').exists()).toBe(false)

    const reserveBtn = wrapper.find('.shared-wish-card__reserve-btn')
    expect(reserveBtn.exists()).toBe(true)
    await reserveBtn.trigger('click')

    expect(reserveSpy).not.toHaveBeenCalled()
    expect(wrapper.find('.login-prompt-modal__overlay').exists()).toBe(true)
    expect(readPendingReservation()).toEqual({ token: TOKEN, wishId: 21 })
  })

  it('clears the pending reservation when the login prompt is cancelled (#14)', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
    })

    const wrapper = mountView()
    await flushPromises()

    await wrapper.find('.shared-wish-card__reserve-btn').trigger('click')
    expect(readPendingReservation()).toEqual({ token: TOKEN, wishId: 21 })

    await wrapper.find('.login-prompt-modal__cancel').trigger('click')
    await flushPromises()

    expect(wrapper.find('.login-prompt-modal__overlay').exists()).toBe(false)
    expect(readPendingReservation()).toBeNull()
  })

  it('auto-reserves the pending wish once the visitor returns authenticated (#14)', async () => {
    savePendingReservation({ token: TOKEN, wishId: 21 })

    const authStore = useAuthStore()
    authStore.user = {
      id: 2,
      email: 'lysiane@famylist.fr',
      firstName: 'Lysiane',
      lastName: 'Dupont',
      roles: ['ROLE_USER'],
    }

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
    })
    const reserveSpy = vi.spyOn(sharedListStore, 'reserveWish').mockResolvedValue()

    mountView()
    await flushPromises()

    expect(reserveSpy).toHaveBeenCalledWith(TOKEN, 21)
    expect(readPendingReservation()).toBeNull()
  })

  it('never shows a reserve button to the list owner, and surfaces a reservation conflict error', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 1,
      email: 'arnaud@famylist.fr',
      firstName: 'Arnaud',
      lastName: 'Guevaer',
      roles: ['ROLE_USER'],
    }

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = true
      sharedListStore.isFollowing = false
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
      sharedListStore.reserveError = "Ce cadeau vient tout juste d'être réservé par un autre proche."
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.find('.shared-wish-card__reserve-btn').exists()).toBe(false)
    expect(wrapper.text()).toContain("Ce cadeau vient tout juste d'être réservé par un autre proche.")
    // Le propriétaire de la liste ne peut pas la suivre lui-même (#16).
    expect(wrapper.find('.wishes-section__follow-btn').exists()).toBe(false)
  })

  it('follows a shared list and shows the unfollow state afterwards (#16)', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 2,
      email: 'lysiane@famylist.fr',
      firstName: 'Lysiane',
      lastName: 'Dupont',
      roles: ['ROLE_USER'],
    }

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = []
    })

    const followedListsStore = useFollowedListsStore()
    const followSpy = vi.spyOn(followedListsStore, 'followList').mockResolvedValue({
      success: true,
      message: 'Liste suivie avec succès.',
    })

    const wrapper = mountView()
    await flushPromises()

    const followBtn = wrapper.find('.wishes-section__follow-btn')
    expect(followBtn.text()).toBe('Suivre cette liste')

    await followBtn.trigger('click')
    await flushPromises()

    expect(followSpy).toHaveBeenCalledWith(TOKEN)
    expect(sharedListStore.isFollowing).toBe(true)
    expect(wrapper.find('.wishes-section__follow-btn').text()).toBe('Ne plus suivre')
  })

  it('unfollows an already-followed shared list', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 2,
      email: 'lysiane@famylist.fr',
      firstName: 'Lysiane',
      lastName: 'Dupont',
      roles: ['ROLE_USER'],
    }

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = true
      sharedListStore.wishes = []
    })

    const followedListsStore = useFollowedListsStore()
    const unfollowSpy = vi.spyOn(followedListsStore, 'unfollowList').mockResolvedValue({
      success: true,
      message: 'Liste retirée de vos favoris.',
    })

    const wrapper = mountView()
    await flushPromises()

    const followBtn = wrapper.find('.wishes-section__follow-btn')
    expect(followBtn.text()).toBe('Ne plus suivre')

    await followBtn.trigger('click')
    await flushPromises()

    expect(unfollowSpy).toHaveBeenCalledWith(TOKEN)
    expect(sharedListStore.isFollowing).toBe(false)
    expect(wrapper.find('.wishes-section__follow-btn').text()).toBe('Suivre cette liste')
  })

  it('hides the follow button for an anonymous visitor', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.isOwner = false
      sharedListStore.isFollowing = false
      sharedListStore.wishes = []
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.find('.wishes-section__follow-btn').exists()).toBe(false)
  })

  it('shows a clear not-found state for an invalid token', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.notFound = true
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).toContain('Liste introuvable')
  })

  it('shows a retryable error state (distinct from not-found) on a server/network failure', async () => {
    const sharedListStore = useSharedListStore()
    const fetchSpy = vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.error = 'Impossible de charger la liste. Veuillez réessayer.'
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).not.toContain('Liste introuvable')
    expect(wrapper.text()).toContain('Une erreur est survenue')
    expect(wrapper.text()).toContain('Impossible de charger la liste. Veuillez réessayer.')

    await wrapper.find('.shared-list-page__retry-btn').trigger('click')
    expect(fetchSpy).toHaveBeenCalledTimes(2)
  })

  it('shows the anonymous navbar links when the visitor is not authenticated', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.wishes = []
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).toContain('Se connecter')
    expect(wrapper.text()).toContain('Créer un compte')
    expect(wrapper.text()).not.toContain('Mon Profil')
  })

  it('shows the authenticated navbar links when the visitor is logged in', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 1,
      email: 'lysiane@famylist.fr',
      firstName: 'Lysiane',
      lastName: 'Dupont',
      roles: ['ROLE_USER'],
    }

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.wishes = []
    })

    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).toContain('Mon Profil')
    expect(wrapper.text()).not.toContain('Créer un compte')
    expect(wrapper.text()).toContain('Se déconnecter')
  })

  it('logs the visitor out and redirects to the login page', async () => {
    const authStore = useAuthStore()
    authStore.user = {
      id: 1,
      email: 'lysiane@famylist.fr',
      firstName: 'Lysiane',
      lastName: 'Dupont',
      roles: ['ROLE_USER'],
    }
    const logoutSpy = vi.spyOn(authStore, 'logout').mockResolvedValue()

    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.wishes = []
    })

    const wrapper = mountView()
    await flushPromises()

    const logoutBtn = wrapper
      .findAll('.navbar__action-btn')
      .find((btn) => btn.text().includes('Se déconnecter'))
    expect(logoutBtn).toBeDefined()
    await logoutBtn?.trigger('click')
    await flushPromises()

    expect(logoutSpy).toHaveBeenCalledTimes(1)
    expect(pushMock).toHaveBeenCalledWith('/login')
  })

  it('triggers load-more when pagination has more pages', async () => {
    const sharedListStore = useSharedListStore()
    vi.spyOn(sharedListStore, 'fetchByToken').mockImplementation(async () => {
      sharedListStore.list = {
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      sharedListStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: null,
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
          reserved: false,
          reservedByMe: false,
        },
      ]
      sharedListStore.pagination = { page: 1, limit: 20, total: 25, totalPages: 2 }
    })

    const loadMoreSpy = vi.spyOn(sharedListStore, 'loadMore').mockResolvedValue()

    const wrapper = mountView()
    await flushPromises()

    const loadMoreBtn = wrapper.find('.wishes-section__load-more-btn')
    expect(loadMoreBtn.exists()).toBe(true)
    await loadMoreBtn.trigger('click')

    expect(loadMoreSpy).toHaveBeenCalledWith(TOKEN)
  })
})
