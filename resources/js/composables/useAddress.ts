import { isValidCoordinates } from '@/lib/gmap'
import type { Address } from '@/types'
import { ref, computed } from 'vue'

export function useAddress() {
    const addressModel = ref<Partial<Address>>({})

    const formatAddress = () => computed(() => {
        const { district, city, province } = addressModel.value
        return [district, city, province].filter(Boolean).join(', ')
    })

    const formatAddressDetail = () => computed(() => {
        const { detail, postal_code } = addressModel.value
        return [detail, formatAddress().value, postal_code].filter(Boolean).join(', ')
    })
    const pinndedAddresIsValid = () => computed(() => {
        const {latitude, longitude, district, city, province} = addressModel.value
        return isValidCoordinates(latitude as number, longitude as number) && (district || city || province)
    })
    return {
        addressModel,
        formatAddress,
        formatAddressDetail,
        pinndedAddresIsValid
    }
}
