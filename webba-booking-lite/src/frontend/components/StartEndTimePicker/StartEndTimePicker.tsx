import { useCallback, useEffect, useMemo, useState } from 'react'
import apiFetch from '@wordpress/api-fetch'
import { addQueryArgs } from '@wordpress/url'
import { __ } from '@wordpress/i18n'
import classNames from 'classnames'
import { useBookingContext } from '../../providers/BookingFormProvider/BookingFormProvider'
import { useWording } from '../../hooks/useWording'
import { IPlace } from '../Services/types'
import './StartEndTimePicker.scss'

interface IRangeOption {
    time: number
    formatted_time: string
}

interface StartEndTimePickerProps {
    serviceId: number
    selectedDate: Date
    day: number
    offset: number
    staffId?: string | null
    places?: IPlace[]
    onChange: (place: IPlace | null) => void
}

export const StartEndTimePicker = ({
    serviceId,
    selectedDate,
    day,
    offset,
    staffId,
    places,
    onChange,
}: StartEndTimePickerProps) => {
    const wording = useWording()
    const { timezone } = useBookingContext()
    const [starts, setStarts] = useState<IRangeOption[]>([])
    const [ends, setEnds] = useState<IRangeOption[]>([])
    const [loadingStarts, setLoadingStarts] = useState(false)
    const [loadingEnds, setLoadingEnds] = useState(false)

    const currentPlace = useMemo(() => {
        if (!places?.length) {
            return null
        }
        return (
            places.find(
                (place) =>
                    place.date.getDate() === selectedDate.getDate() &&
                    place.date.getMonth() === selectedDate.getMonth() &&
                    place.date.getFullYear() === selectedDate.getFullYear()
            ) || places[0]
        )
    }, [places, selectedDate])

    const selectedStart = currentPlace?.timeslot ?? null
    const selectedEnd = currentPlace?.end_time ?? null

    const fetchOptions = useCallback(
        async (start?: number | null) => {
            const queryParams: Record<string, string | number> = {
                date: day,
                service_id: serviceId,
                offset,
            }
            if (staffId != null && staffId !== '') {
                queryParams.staff_member_id = staffId
            }
            if (start != null) {
                queryParams.start = start
            }
            const lang =
                typeof window !== 'undefined'
                    ? (window as any)?.wbk_locale || undefined
                    : undefined
            if (lang) {
                queryParams.lang = lang
            }

            return (await apiFetch({
                path: addQueryArgs(
                    '/webba-booking/v1/get-service-time-range-options/',
                    queryParams
                ),
                method: 'GET',
            })) as {
                starts: IRangeOption[]
                ends: IRangeOption[]
            }
        },
        [day, offset, serviceId, staffId]
    )

    useEffect(() => {
        let cancelled = false
        setLoadingStarts(true)
        fetchOptions()
            .then((response) => {
                if (cancelled) {
                    return
                }
                setStarts(Array.isArray(response?.starts) ? response.starts : [])
            })
            .catch(() => {
                if (!cancelled) {
                    setStarts([])
                }
            })
            .finally(() => {
                if (!cancelled) {
                    setLoadingStarts(false)
                }
            })
        return () => {
            cancelled = true
        }
    }, [fetchOptions, timezone])

    useEffect(() => {
        if (selectedStart == null) {
            setEnds([])
            return
        }
        let cancelled = false
        setLoadingEnds(true)
        fetchOptions(selectedStart)
            .then((response) => {
                if (cancelled) {
                    return
                }
                setEnds(Array.isArray(response?.ends) ? response.ends : [])
            })
            .catch(() => {
                if (!cancelled) {
                    setEnds([])
                }
            })
            .finally(() => {
                if (!cancelled) {
                    setLoadingEnds(false)
                }
            })
        return () => {
            cancelled = true
        }
    }, [fetchOptions, selectedStart])

    const emitPlace = useCallback(
        (start: number | null, end?: number | null) => {
            if (start == null) {
                onChange(null)
                return
            }
            onChange({
                date: selectedDate,
                day,
                timeslot: start,
                ...(end != null ? { end_time: end } : {}),
            })
        },
        [day, onChange, selectedDate]
    )

    const handleStartChange = (value: string) => {
        if (!value) {
            onChange(null)
            return
        }
        emitPlace(Number(value))
    }

    const handleEndChange = (value: string) => {
        if (selectedStart == null) {
            return
        }
        if (!value) {
            emitPlace(selectedStart)
            return
        }
        emitPlace(selectedStart, Number(value))
    }

    if (!loadingStarts && starts.length === 0) {
        return (
            <div className="wbk_start_end_time_picker wbk_start_end_time_picker--empty">
                <p>
                    {wording?.no_available_time_ranges ||
                        __('No available time ranges', 'webba-booking-lite')}
                </p>
            </div>
        )
    }

    return (
        <div className="wbk_start_end_time_picker">
            <label className="wbk_start_end_time_picker__field">
                <span>
                    {wording?.select_start_time ||
                        __('Start time', 'webba-booking-lite')}
                </span>
                <select
                    className={classNames('wbk_start_end_time_picker__select', {
                        'wbk_start_end_time_picker__select--loading':
                            loadingStarts,
                    })}
                    value={selectedStart != null ? String(selectedStart) : ''}
                    onChange={(event) => handleStartChange(event.target.value)}
                    disabled={loadingStarts}
                >
                    <option value="">
                        {wording?.select_start_time ||
                            __('Start time', 'webba-booking-lite')}
                    </option>
                    {starts.map((option) => (
                        <option key={option.time} value={String(option.time)}>
                            {option.formatted_time}
                        </option>
                    ))}
                </select>
            </label>
            <label className="wbk_start_end_time_picker__field">
                <span>
                    {wording?.select_end_time ||
                        __('End time', 'webba-booking-lite')}
                </span>
                <select
                    className={classNames('wbk_start_end_time_picker__select', {
                        'wbk_start_end_time_picker__select--loading':
                            loadingEnds,
                    })}
                    value={selectedEnd != null ? String(selectedEnd) : ''}
                    onChange={(event) => handleEndChange(event.target.value)}
                    disabled={selectedStart == null || loadingEnds}
                >
                    <option value="">
                        {wording?.select_end_time ||
                            __('End time', 'webba-booking-lite')}
                    </option>
                    {ends.map((option) => (
                        <option key={option.time} value={String(option.time)}>
                            {option.formatted_time}
                        </option>
                    ))}
                </select>
            </label>
        </div>
    )
}
