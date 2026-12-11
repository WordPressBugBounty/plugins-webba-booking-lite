import { useEffect, useRef } from 'react'
import { useBookingContext } from '../../../../providers/BookingFormProvider/BookingFormProvider'

/**
 * Boots a dashboard package booking: locks package payment.
 * Single-service packages are preselected via attrService by the parent.
 */
export const PackageBookingBootstrap = ({ packageId }) => {
    const { setFormData } = useBookingContext()
    const didPrefill = useRef(false)

    useEffect(() => {
        if (didPrefill.current || !packageId) {
            return
        }
        setFormData('package_id', packageId)
        setFormData('payment_method', 'package')
        didPrefill.current = true
    }, [packageId, setFormData])

    return null
}
