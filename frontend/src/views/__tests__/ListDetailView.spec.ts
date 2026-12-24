import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ListDetailView from '@/views/ListDetail/ListDetailView.vue'
import { useWishesStore } from '@/stores/wishes'
import { useGiftListsStore } from '@/stores/giftLists'

const pushMock = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '5' },
  }),
  useRouter: () => ({
    push: pushMock,
  }),
}))

describe('ListDetailView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
    pushMock.mockClear()
  })

  it('loads list wishes and supports adding and deleting a wish', async () => {
    const wishesStore = useWishesStore()
    vi.spyOn(wishesStore, 'fetchListWithWishes').mockImplementation(async () => {
      wishesStore.currentList = {
        id: 5,
        title: 'Noël 2026',
        description: 'Idées de fêtes',
        createdAt: '2026-12-01T10:00:00Z',
      }
      wishesStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: 'Édition reliée',
          price: '25.00',
          websiteUrl: 'https://example.com/livre',
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
        },
      ]
    })

    const createSpy = vi.spyOn(wishesStore, 'createWish').mockResolvedValue({
      success: true,
      message: 'Souhait ajouté avec succès.',
      wish: {
        id: 22,
        title: 'Écharpe en laine',
        comment: null,
        price: null,
        websiteUrl: null,
        pictureUrl: null,
        createdAt: '2026-12-05T11:00:00Z',
      },
    })

    const deleteSpy = vi.spyOn(wishesStore, 'deleteWish').mockResolvedValue({
      success: true,
      message: 'Souhait supprimé avec succès.',
    })

    const wrapper = mount(ListDetailView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    expect(wrapper.find('.wishes-section__title').text()).toBe('Noël 2026')
    expect(wrapper.text()).toContain('Livre SF')

    // Ajout rapide d'un souhait
    await wrapper.find('.wishes-section__add-btn').trigger('click')
    await wrapper.find('#wish-title').setValue('Écharpe en laine')
    await wrapper.find('.wish-modal__form').trigger('submit.prevent')
    await flushPromises()

    expect(createSpy).toHaveBeenCalledWith(5, {
      title: 'Écharpe en laine',
      price: null,
      websiteUrl: null,
      pictureUrl: null,
      comment: null,
    })

    // Suppression d'un souhait
    await wrapper.find('.wish-card__btn--delete').trigger('click')
    await wrapper.find('.confirm-modal__btn--danger').trigger('click')
    await flushPromises()

    expect(deleteSpy).toHaveBeenCalledWith(21)
  })

  it('generates a share link and copies it to the clipboard', async () => {
    const wishesStore = useWishesStore()
    vi.spyOn(wishesStore, 'fetchListWithWishes').mockImplementation(async () => {
      wishesStore.currentList = {
        id: 5,
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      wishesStore.wishes = []
    })

    const giftListsStore = useGiftListsStore()
    const shareSpy = vi.spyOn(giftListsStore, 'shareList').mockResolvedValue({
      success: true,
      shareLink: { token: 'share-abcdef0123456789abcdef0123456789', createdAt: '2026-12-22T10:00:00Z' },
    })

    const writeTextMock = vi.fn().mockResolvedValue(undefined)
    Object.defineProperty(navigator, 'clipboard', {
      value: { writeText: writeTextMock },
      configurable: true,
    })

    const wrapper = mount(ListDetailView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    await wrapper.find('.wishes-section__share-btn').trigger('click')
    await flushPromises()

    expect(shareSpy).toHaveBeenCalledWith(5)
    expect(writeTextMock).toHaveBeenCalledWith(
      expect.stringContaining('/shared/share-abcdef0123456789abcdef0123456789')
    )
    expect(wrapper.text()).toContain('Lien de partage copié')
  })

  it('shows a dedicated info bubble (not the error one) with a manual copy button when the clipboard write fails', async () => {
    const wishesStore = useWishesStore()
    vi.spyOn(wishesStore, 'fetchListWithWishes').mockImplementation(async () => {
      wishesStore.currentList = {
        id: 5,
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      wishesStore.wishes = []
    })

    const giftListsStore = useGiftListsStore()
    vi.spyOn(giftListsStore, 'shareList').mockResolvedValue({
      success: true,
      shareLink: { token: 'share-abcdef0123456789abcdef0123456789', createdAt: '2026-12-22T10:00:00Z' },
    })

    const writeTextMock = vi
      .fn()
      .mockRejectedValueOnce(new Error('denied'))
      .mockResolvedValueOnce(undefined)
    Object.defineProperty(navigator, 'clipboard', {
      value: { writeText: writeTextMock },
      configurable: true,
    })

    const wrapper = mount(ListDetailView, {
      attachTo: document.body,
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    await wrapper.find('.wishes-section__share-btn').trigger('click')
    await flushPromises()

    expect(wrapper.text()).not.toContain('Lien de partage copié dans le presse-papier')
    expect(wrapper.find('.list-detail-page__alert--error').exists()).toBe(false)
    expect(wrapper.find('.list-detail-page__alert--info').exists()).toBe(true)
    expect(wrapper.text()).toContain('Copie automatique impossible')
    expect(wrapper.text()).toContain('/shared/share-abcdef0123456789abcdef0123456789')

    // Un nouveau clic sur "Copier" relance la copie depuis un vrai geste utilisateur, qui
    // réussit cette fois (contrairement à la première tentative lancée après l'attente réseau).
    await wrapper.find('.list-detail-page__copy-btn').trigger('click')
    await flushPromises()

    expect(writeTextMock).toHaveBeenCalledTimes(2)
    expect(wrapper.text()).toContain('Lien de partage copié dans le presse-papier')
    expect(wrapper.find('.list-detail-page__alert--info').exists()).toBe(false)
    expect(wrapper.find('.list-detail-page__alert--error').exists()).toBe(false)

    // Le bouton "Copier" disparaît avec la bulle : le focus doit revenir sur un élément
    // stable (le bouton "Partager") plutôt que de retomber sur <body>.
    expect(document.activeElement).toBe(wrapper.find('.wishes-section__share-btn').element)

    wrapper.unmount()
  })

  it('keeps only the info bubble (no error banner) when the manual retry copy also fails', async () => {
    const wishesStore = useWishesStore()
    vi.spyOn(wishesStore, 'fetchListWithWishes').mockImplementation(async () => {
      wishesStore.currentList = {
        id: 5,
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      wishesStore.wishes = []
    })

    const giftListsStore = useGiftListsStore()
    vi.spyOn(giftListsStore, 'shareList').mockResolvedValue({
      success: true,
      shareLink: { token: 'share-abcdef0123456789abcdef0123456789', createdAt: '2026-12-22T10:00:00Z' },
    })

    const writeTextMock = vi.fn().mockRejectedValue(new Error('denied'))
    Object.defineProperty(navigator, 'clipboard', {
      value: { writeText: writeTextMock },
      configurable: true,
    })

    const wrapper = mount(ListDetailView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    await wrapper.find('.wishes-section__share-btn').trigger('click')
    await flushPromises()

    await wrapper.find('.list-detail-page__copy-btn').trigger('click')
    await flushPromises()

    expect(writeTextMock).toHaveBeenCalledTimes(2)
    // Ne surtout pas empiler une bannière d'erreur à côté de la bulle info : ça recréerait
    // la confusion que cette bulle dédiée est censée éviter.
    expect(wrapper.find('.list-detail-page__alert--error').exists()).toBe(false)
    expect(wrapper.find('.list-detail-page__alert--info').exists()).toBe(true)
    expect(wrapper.text()).toContain('/shared/share-abcdef0123456789abcdef0123456789')
  })

  it('shows an error when share link generation fails', async () => {
    const wishesStore = useWishesStore()
    vi.spyOn(wishesStore, 'fetchListWithWishes').mockImplementation(async () => {
      wishesStore.currentList = {
        id: 5,
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      wishesStore.wishes = []
    })

    const giftListsStore = useGiftListsStore()
    vi.spyOn(giftListsStore, 'shareList').mockResolvedValue({
      success: false,
      message: 'Impossible de générer le lien de partage.',
    })

    const wrapper = mount(ListDetailView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    await wrapper.find('.wishes-section__share-btn').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Impossible de générer le lien de partage.')
  })

  it('renders and triggers load-more button when pagination has more pages', async () => {
    const wishesStore = useWishesStore()
    vi.spyOn(wishesStore, 'fetchListWithWishes').mockImplementation(async () => {
      wishesStore.currentList = {
        id: 5,
        title: 'Noël 2026',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      }
      wishesStore.wishes = [
        {
          id: 21,
          title: 'Livre SF',
          comment: null,
          price: '25.00',
          websiteUrl: null,
          pictureUrl: null,
          createdAt: '2026-12-05T10:00:00Z',
        },
      ]
      wishesStore.pagination = { page: 1, limit: 20, total: 25, totalPages: 2 }
    })

    const loadMoreSpy = vi.spyOn(wishesStore, 'loadMoreWishes').mockResolvedValue()

    const wrapper = mount(ListDetailView, {
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    const loadMoreBtn = wrapper.find('.wishes-section__load-more-btn')
    expect(loadMoreBtn.exists()).toBe(true)
    await loadMoreBtn.trigger('click')
    expect(loadMoreSpy).toHaveBeenCalledWith(5)
  })
})
