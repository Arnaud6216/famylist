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

  it('generates a share link and shows it with a manual copy button (no automatic clipboard write)', async () => {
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
    // Générer le lien ne tente plus de le copier automatiquement : seule la bulle dédiée
    // avec le bouton "Copier" apparaît.
    expect(writeTextMock).not.toHaveBeenCalled()
    expect(wrapper.find('.list-detail-page__copy-feedback').exists()).toBe(false)
    expect(wrapper.find('.list-detail-page__alert--info').exists()).toBe(true)
    expect(wrapper.text()).toContain('/shared/share-abcdef0123456789abcdef0123456789')

    await wrapper.find('.list-detail-page__copy-btn').trigger('click')
    await flushPromises()

    expect(writeTextMock).toHaveBeenCalledWith(
      expect.stringContaining('/shared/share-abcdef0123456789abcdef0123456789')
    )
    // Le message de confirmation s'affiche dans le même cadre que le lien, pas ailleurs.
    const infoBubble = wrapper.find('.list-detail-page__alert--info')
    expect(infoBubble.exists()).toBe(true)
    expect(infoBubble.find('.list-detail-page__copy-feedback--success').text()).toContain(
      'Lien copié'
    )
  })

  it('shows the copy-failure message inside the same link bubble (not a separate banner)', async () => {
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
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await flushPromises()

    await wrapper.find('.wishes-section__share-btn').trigger('click')
    await flushPromises()

    expect(wrapper.find('.list-detail-page__copy-feedback').exists()).toBe(false)
    expect(wrapper.find('.list-detail-page__alert--info').exists()).toBe(true)

    await wrapper.find('.list-detail-page__copy-btn').trigger('click')
    await flushPromises()

    // Le constat d'échec apparaît dans le même cadre que le lien, pas dans une bannière
    // séparée ailleurs sur la page.
    const infoBubble = wrapper.find('.list-detail-page__alert--info')
    expect(infoBubble.exists()).toBe(true)
    expect(infoBubble.find('.list-detail-page__copy-feedback--error').text()).toContain(
      'Impossible de copier automatiquement le lien de partage'
    )
    expect(infoBubble.find('.list-detail-page__copy-feedback--success').exists()).toBe(false)
    expect(infoBubble.text()).toContain('/shared/share-abcdef0123456789abcdef0123456789')

    // Un nouveau clic sur "Copier" réussit cette fois : l'erreur disparaît, le lien reste.
    await wrapper.find('.list-detail-page__copy-btn').trigger('click')
    await flushPromises()

    expect(writeTextMock).toHaveBeenCalledTimes(2)
    expect(infoBubble.find('.list-detail-page__copy-feedback--error').exists()).toBe(false)
    expect(infoBubble.find('.list-detail-page__copy-feedback--success').text()).toContain(
      'Lien copié'
    )
  })

  it('keeps the link and the failure message together when the manual retry copy also fails', async () => {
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

    await wrapper.find('.list-detail-page__copy-btn').trigger('click')
    await flushPromises()

    expect(writeTextMock).toHaveBeenCalledTimes(2)
    // Le constat d'échec et le lien (avec son bouton "Copier" pour réessayer) restent
    // affichés ensemble, dans le même cadre.
    const infoBubble = wrapper.find('.list-detail-page__alert--info')
    expect(infoBubble.exists()).toBe(true)
    expect(infoBubble.find('.list-detail-page__copy-feedback--error').exists()).toBe(true)
    expect(infoBubble.text()).toContain('/shared/share-abcdef0123456789abcdef0123456789')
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
