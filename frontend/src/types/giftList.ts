export interface GiftList {
  id: number
  title: string
  description: string | null
  createdAt: string
}

export interface GiftListPayload {
  title: string
  description?: string | null
}

export interface GiftListMutationResult {
  success: boolean
  list?: GiftList
  message?: string
  errors?: Record<string, string[] | string>
}
