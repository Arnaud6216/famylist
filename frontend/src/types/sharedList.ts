export interface SharedList {
  title: string
  description: string | null
  createdAt: string
}

export interface SharedWish {
  id: number
  title: string
  comment: string | null
  price: string | null
  websiteUrl: string | null
  pictureUrl: string | null
  createdAt: string
  reserved: boolean
  reservedByMe: boolean
}

export interface SharedListPagination {
  page: number
  limit: number
  total: number
  totalPages: number
}
