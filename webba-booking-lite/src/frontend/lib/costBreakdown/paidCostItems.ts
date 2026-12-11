import { isHidePriceEnabled } from '../hidePrice/areAllSelectedPricesHidden'
import { HidePriceValue } from '../hidePrice/types'
import {
    IBookingCostLine,
    IHidePriceSource,
    IPaymentCostItem,
} from './types'

export const isFreeBookingCost = (
    price: number,
    hidePrice?: IBookingCostLine['hidePrice']
): boolean => {
    const numericPrice = Number(price)
    return (
        !Number.isFinite(numericPrice) ||
        numericPrice <= 0 ||
        isHidePriceEnabled(hidePrice)
    )
}

export const isPaymentBookingItem = (item: unknown): boolean => {
    if (!item || typeof item !== 'object') {
        return true
    }

    const paymentItem = item as IPaymentCostItem
    const itemId = paymentItem.id
    if (itemId === 'Service fee') {
        return false
    }
    if (typeof itemId === 'string' && itemId.startsWith('extra:')) {
        return false
    }
    if (
        (paymentItem.booking_id === null ||
            paymentItem.booking_id === undefined ||
            paymentItem.booking_id === '') &&
        (itemId === 0 || itemId === '0')
    ) {
        return false
    }
    if (
        paymentItem.booking_id !== null &&
        paymentItem.booking_id !== undefined &&
        paymentItem.booking_id !== ''
    ) {
        return true
    }

    const numericId = Number(itemId)
    return Number.isFinite(numericId) && numericId > 0
}

export const resolveServiceHidePrice = (
    serviceId: unknown,
    sources: Array<readonly IHidePriceSource[] | undefined>
): IBookingCostLine['hidePrice'] => {
    const id = Number(serviceId)
    if (!Number.isFinite(id) || id <= 0) {
        return undefined
    }

    for (const source of sources) {
        const match = source?.find((service) => Number(service?.id) === id)
        if (
            match &&
            match.hide_price !== undefined &&
            match.hide_price !== null
        ) {
            return match.hide_price
        }
    }

    return undefined
}

export const hidePriceSourcesFromBookingData = (
    bookingData: unknown
): IHidePriceSource[] => {
    if (!bookingData || typeof bookingData !== 'object') {
        return []
    }

    return Object.values(bookingData as Record<string, unknown>).map(
        (entry) => {
            const record = (entry || {}) as {
                service_id?: unknown
                hide_price?: HidePriceValue
            }
            return {
                id: record.service_id,
                hide_price: record.hide_price,
            }
        }
    )
}

export const resolvePaymentItemHidePrice = (
    paymentItem: IPaymentCostItem | undefined,
    sources: Array<readonly IHidePriceSource[] | undefined>
): IBookingCostLine['hidePrice'] => {
    if (
        paymentItem &&
        paymentItem.hide_price !== undefined &&
        paymentItem.hide_price !== null
    ) {
        return paymentItem.hide_price
    }

    return resolveServiceHidePrice(paymentItem?.id, sources)
}

export const shouldShowCostBreakdown = (
    items: readonly IBookingCostLine[],
    fallbackAmount = 0
): boolean => {
    const bookingLines = items.filter((item) => item.isBooking !== false)
    if (bookingLines.length === 0) {
        const amount = Number(fallbackAmount)
        return Number.isFinite(amount) && amount > 0
    }

    return bookingLines.some(
        (item) => !isFreeBookingCost(item.price, item.hidePrice)
    )
}

export const visibleCostBreakdownItems = <T extends IBookingCostLine>(
    items: readonly T[]
): T[] =>
    items.filter(
        (item) =>
            item.isBooking === false ||
            !isFreeBookingCost(item.price, item.hidePrice)
    )
