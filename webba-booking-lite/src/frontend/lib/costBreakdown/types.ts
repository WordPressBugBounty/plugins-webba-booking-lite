import { HidePriceValue } from '../hidePrice/types'

export interface IHidePriceSource {
    id?: unknown
    hide_price?: HidePriceValue
}

export interface IPaymentCostItem {
    id?: unknown
    booking_id?: unknown
    hide_price?: HidePriceValue
}

export interface IBookingCostLine {
    price: number
    hidePrice?: HidePriceValue
    isBooking?: boolean
}
