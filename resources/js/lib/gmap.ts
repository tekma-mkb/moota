type ParsedAddress = {
  // high-level
  formattedAddress: string | null

  country: string | null
  countryCode: string | null

  province: string | null      // admin_area_level_1
  state: string | null         // alias (buat global, sama dengan province)
  city: string | null          // locality / admin_area_level_2
  district: string | null      // admin_area_level_3
  subDistrict: string | null   // admin_area_level_4

  postalCode: string | null

  // detail-level components
  street: string | null        // route
  streetNumber: string | null  // street_number
  neighborhood: string | null  // neighborhood
  subLocality: string | null   // sublocality

  // gabungan alamat detail (semua di bawah level 3)
  detail: string | null

  // koordinat
  lat: number | null
  lng: number | null
}

type AddressComponent = google.maps.GeocoderAddressComponent

const COMPONENT_TYPE_MAP: Record<
  keyof Omit<
    ParsedAddress,
    'formattedAddress' | 'lat' | 'lng' | 'countryCode' | 'detail' | 'state'
  >,
  string[]
> = {
  // high-level
  country: ['country'],
  province: ['administrative_area_level_1'],
  city: ['locality', 'administrative_area_level_2'],
  district: ['administrative_area_level_3'],
  subDistrict: ['administrative_area_level_4'],
  postalCode: ['postal_code'],

  // detail-level
  street: ['route'],
  streetNumber: ['street_number'],
  neighborhood: ['neighborhood'],
  subLocality: ['sublocality', 'sublocality_level_1'],
}

function getComponent(
  components: AddressComponent[],
  targetTypes: string[]
): AddressComponent | undefined {
  return components.find((c) =>
    targetTypes.some((t) => c.types.includes(t))
  )
}

export function parseGoogleAddressFromPlace(
  place: google.maps.places.PlaceResult
): ParsedAddress {
  const components = place.address_components ?? []
  const geometry = place.geometry

  const result: ParsedAddress = {
    formattedAddress: place.formatted_address ?? null,

    country: null,
    countryCode: null,

    province: null,
    state: null,
    city: null,
    district: null,
    subDistrict: null,

    postalCode: null,

    street: null,
    streetNumber: null,
    neighborhood: null,
    subLocality: null,

    detail: null,

    lat: null,
    lng: null,
  }

  // isi field dasar dari COMPONENT_TYPE_MAP
  ;(Object.keys(COMPONENT_TYPE_MAP) as (keyof typeof COMPONENT_TYPE_MAP)[])
    .forEach((key) => {
      const comp = getComponent(components, COMPONENT_TYPE_MAP[key])
      if (!comp) return

      if (key === 'country') {
        result.country = comp.long_name
        result.countryCode = comp.short_name
      } else {
        result[key] = comp.long_name
      }
    })

  // alias: state = province (buat naming global: state/province)
  if (result.province && !result.state) {
    result.state = result.province
  }

  if (geometry?.location) {
    result.lat = geometry.location.lat()
    result.lng = geometry.location.lng()
  }

  // 🔎 Build "detail" → hanya komponen DI BAWAH level 3
  // (jadi: streetNumber, street, neighborhood, subLocality, subDistrict, postalCode)
  const line1 = [result.streetNumber, result.street]
    .filter(Boolean)
    .join(' ') // "12 Jl. Soekarno Hatta" / "Jl. Soekarno Hatta"

  const line2 = [
    result.neighborhood,
    result.subLocality,
    result.subDistrict, // kelurahan/desa kalau ada
  ]
    .filter(Boolean)
    .join(', ')

  const line3 = result.postalCode ?? ''

  const detailParts = [line1, line2, line3]
    .map((p) => (p ?? '').trim())
    .filter((p) => p.length > 0)

  result.detail = detailParts.length ? detailParts.join(', ') : null

  return result
}

function isFiniteNumber(value: number | string) {
  const num = typeof value === 'string' ? Number(value.trim()) : value;
  return typeof num === 'number' && Number.isFinite(num);
}

export function isValidLatitude(lat: number) {
  if (!isFiniteNumber(lat)) return false;
  const num = Number(lat);
  return num >= -90 && num <= 90;
}

export function isValidLongitude(lng: number) {
  if (!isFiniteNumber(lng)) return false;
  const num = Number(lng);
  return num >= -180 && num <= 180;
}

export function isValidCoordinates(lat: number, lng: number) {
  return isValidLatitude(lat) && isValidLongitude(lng);
}
