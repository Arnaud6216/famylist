import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ListDetailView from '@/views/ListDetail/ListDetailView.vue'
import { useWishesStore } from '@/stores/wishes'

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
