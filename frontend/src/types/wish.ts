export interface Wish {
  id: number
  title: string
  comment: string | null
  price: string | null
  websiteUrl: string | null
  pictureUrl: string | null
  createdAt: string
}

export interface WishPayload {
  title: string
  comment?: string | null
  price?: number | null
  websiteUrl?: string | null
  pictureUrl?: string | null
}

export interface WishMutationResult {
  success: boolean
  wish?: Wish
  message?: string
  errors?: Record<string, string[] | string>
}
