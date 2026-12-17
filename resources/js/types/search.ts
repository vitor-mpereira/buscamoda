export interface SearchOffer {
  id: number
  slug: string
  title: string
  unit_price_cents: number | null
  currency: 'BRL'
  min_order_qty: number | null
  availability: 'available' | 'unavailable' | 'unknown'
  observed_at: string | null
  last_confirmed_at: string | null
  images: { url: string, alt: string }[]
  category: { slug: string, name: string }
  supplier: { slug: string, name: string, city: string, state: string, neighborhood: string | null }
}

export interface PublicSupplier {
  slug: string
  name: string
  description: string | null
  city: string
  state: string
  neighborhood: string | null
  offers_count: number | null
  contact?: { label: string, url: string } | null
}

export interface OfferDetailData extends SearchOffer {
  description: string | null
  color: string | null
  material: string | null
  size_info: string | null
  supplier: PublicSupplier
}

export interface SearchResponse {
  data: SearchOffer[] | { id: string, status: string, offers?: SearchOffer[], fallback?: { message: string, search_url: string } }
  meta?: { page: number, per_page: number, total: number, last_page: number }
}
