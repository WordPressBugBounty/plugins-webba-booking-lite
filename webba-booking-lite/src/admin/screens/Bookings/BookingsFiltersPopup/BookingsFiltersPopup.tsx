import { __ } from '@wordpress/i18n'
import { useCallback, useEffect } from 'react'
import { useSidebar } from '../../../components/Sidebar/SidebarContext'
import { FilterForm } from '../../../components/Filter/FilterForm'
import { applyFiltersToFields } from '../../../components/Filter/utils'
import { IFilterField } from '../../../components/Filter/types'
import closeIcon from '../../../../../public/images/icon-close.svg'
import './BookingsFiltersPopup.scss'

interface BookingsFiltersPopupProps {
    filterFields: IFilterField[]
    currentFilters: { name: string; value: any }[]
    onFiltersChange: (filters: { name: string; value: any }[]) => void
}

export const BookingsFiltersPopup = ({
    filterFields,
    currentFilters,
    onFiltersChange,
}: BookingsFiltersPopupProps) => {
    const sidebar = useSidebar()

    const handleClose = useCallback(() => {
        sidebar.close()
    }, [sidebar])

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                handleClose()
            }
        }

        window.addEventListener('keydown', onKeyDown)
        return () => window.removeEventListener('keydown', onKeyDown)
    }, [handleClose])

    return (
        <div className="wbk_bookingsFiltersPopup">
            <div className="wbk_bookingsFiltersPopup__header">
                <h2 className="wbk_bookingsFiltersPopup__title">
                    {__('Filters', 'webba-booking-lite')}
                </h2>
                <button
                    type="button"
                    onClick={handleClose}
                    className="wbk_bookingsFiltersPopup__closeBtn"
                    aria-label={__('Close', 'webba-booking-lite')}
                >
                    <img src={closeIcon} alt="" />
                </button>
            </div>
            <div className="wbk_bookingsFiltersPopup__content">
                <FilterForm
                    fields={applyFiltersToFields(filterFields, currentFilters)}
                    model="appointments"
                    columnCount={1}
                    onFiltersChange={onFiltersChange}
                    classes="wbk_bookingsFiltersPopup__filterForm"
                />
            </div>
        </div>
    )
}
