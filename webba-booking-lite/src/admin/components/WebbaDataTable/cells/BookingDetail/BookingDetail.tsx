import { CellContext, flexRender } from '@tanstack/react-table'
import './BookingDetail.scss'
import { __ } from '@wordpress/i18n'
import { Button } from '../../../Button/Button'
import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import apiFetch from '@wordpress/api-fetch'
import { useDispatch, useSelect } from '@wordpress/data'
import { store, store_name } from '../../../../../store/backend'
import { wbkFormat } from '../../../Form/utils/dateTime'
import { decodeHtmlEntities, mapServiceCategories, minutesToText } from '../../utils'
import classNames from 'classnames'
import { CellProvider } from '../../context/CellProvider'
import { customActionCells, ignoreMappingCells } from '../../TableMobile'
import { useWording } from '../../../../../frontend/hooks/useWording'
import { fromUnixTime } from 'date-fns'
import { formatPrice } from '../../../../utils/currency'
import { ServiceName } from '../ServiceName/ServiceName'
import { LocationNames } from '../LocationNames/LocationNames'
import { UnitName } from '../UnitName/UnitName'

type BookingDetailProps = CellContext<any, any> & {
    compactRow?: boolean
}

function formatCreatedAt(
    createdOn: unknown,
    dateFormat?: string,
    timezone?: string
): string {
    if (createdOn == null) return ''
    const num = Number(createdOn)
    if (!Number.isFinite(num)) return ''
    const date = fromUnixTime(num)
    if (Number.isNaN(date.getTime())) return ''
    try {
        return wbkFormat(date, dateFormat ?? '', timezone ?? '')
    } catch {
        return ''
    }
}

function parseBookingExtras(
    bookingExtraRaw: unknown
): Array<{ extraId: string; quantity: string }> {
    if (!bookingExtraRaw) return []
    let parsed: unknown = bookingExtraRaw
    if (typeof bookingExtraRaw === 'string') {
        const trimmed = bookingExtraRaw.trim()
        if (!trimmed) return []
        try {
            parsed = JSON.parse(trimmed)
        } catch {
            return []
        }
    }

    if (Array.isArray(parsed)) {
        return parsed
            .map((row: Record<string, unknown>) => ({
                extraId: String(row?.extra_id ?? row?.id ?? ''),
                quantity: String(row?.quantity ?? ''),
            }))
            .filter((row) => row.extraId !== '' && row.quantity !== '')
    }

    if (parsed && typeof parsed === 'object') {
        return Object.entries(parsed as Record<string, unknown>)
            .map(([extraId, quantity]) => ({
                extraId: String(extraId),
                quantity: String(quantity ?? ''),
            }))
            .filter((row) => row.extraId !== '' && row.quantity !== '')
    }

    return []
}

export const BookingDetail = ({
    cell,
    row,
    compactRow = false,
    ...cellContext
}: BookingDetailProps) => {
    const {
        id,
        service_id,
        amount_paid,
        coupon,
        phone,
        email,
        payment_method,
        moment_price,
        quantity,
        created_by,
        extra,
        description,
        created_on,
        booking_extra,
        duration,
        staff_member_id,
        location_id,
        unit_id,
    } = cell.row.original

    const wording = useWording()
    const [emailType, setEmailType] = useState<string>(
        'booking_created_by_customer'
    )
    const coupons = useSelect((select) => select(store).getItems('coupons'), [])
    const staffMembers = useSelect(
        (select) => select(store).getItems('staff_members'),
        []
    )
    const services = useSelect(
        (select) => select(store).getItems('services'),
        []
    )

    const [message, setMessage] = useState<string | null>(null)
    const sendEmail = useCallback(async () => {
        await apiFetch({
            method: 'POST',
            path: 'wbk/v1/resend-email/',
            data: {
                id,
                notification_type: emailType,
            },
        }).then((res: any) => setMessage(res.message))
    }, [emailType])

    const paymentMethods = useSelect(
        (select) =>
            // @ts-ignore
            select(store_name).getFieldOptions(
                'appointments',
                'payment_method'
            ),
        []
    )

    const { setItem } = useDispatch(store_name)
    const { settings, categories, extras } = useSelect(
        // @ts-ignore
        (select) => select(store_name).getPreset(),
        []
    )
    const associatedCategories = mapServiceCategories(service_id, categories)
    const visibleCells = row.getVisibleCells()
    const parsedBookingExtras = useMemo(
        () => parseBookingExtras(booking_extra),
        [booking_extra]
    )
    const extraNameById = useMemo(() => {
        const map = new Map<string, string>()
        if (!Array.isArray(extras)) {
            return map
        }
        extras.forEach((extra: Record<string, unknown>) => {
            const id = String(extra.id ?? extra.value ?? '')
            if (!id) return
            const label = String(extra.label ?? extra.name ?? '')
            map.set(id, label || id)
        })
        return map
    }, [extras])

    const [couponDetail, setCouponDetail] = useState<{
        name: string
        type: string
        amount: number
        couponValue: number
    } | null>(null);

    useEffect(() => {
        // Wait until coupons are loaded (not falsy and is array), then compute couponDetail
        if (!coupon || !Array.isArray(coupons) || coupons.length === 0) {
            setCouponDetail(null);
            return;
        }

        const couponData = coupons.find((item: any) => Number(item.id) === Number(coupon));
        if (!couponData) {
            setCouponDetail(null);
            return;
        }

        let couponType: string | null = null, couponAmount = 0, couponValue = 0;

        if (couponData.amount_fixed && couponData.amount_fixed > 0) {
            couponType = 'fixed';
            couponAmount = couponData.amount_fixed;
            couponValue = couponData.amount_fixed;
        } else if (couponData.amount_percentage && couponData.amount_percentage > 0) {
            couponType = 'percentage';
            couponAmount = couponData.amount_percentage * (Number(moment_price) * Number(quantity)) / 100;
            couponValue = couponData.amount_percentage;
        }

        if (couponType === null) {
            setCouponDetail(null);
            return;
        }

        setCouponDetail({
            name: couponData?.name,
            type: couponType,
            amount: couponAmount,
            couponValue,
        });
    }, [coupon, moment_price, quantity, coupons]);

    const cellCtx = {
        ...cellContext,
        cell,
        row,
    }

    const staffName =
        staffMembers?.find(
            (staffMember: any) =>
                String(staffMember.id) === String(staff_member_id)
        )?.name || ''

    const resolvedDuration = minutesToText(
        duration ||
            services?.find(
                (service: any) => String(service.id) === String(service_id)
            )?.duration
    )

    const freeLabel = wording.free || __('Free', 'webba-booking-lite')
    const priceLabel =
        moment_price && moment_price > 0
            ? formatPrice(
                  moment_price,
                  settings?.price_format,
                  settings?.price_separator,
                  settings?.price_fractional
              )
            : freeLabel
    const amountPaidLabel =
        (amount_paid && amount_paid > 0) || moment_price > 0
            ? formatPrice(
                  amount_paid || 0,
                  settings?.price_format,
                  settings?.price_separator,
                  settings?.price_fractional
              )
            : freeLabel

    let customFields: any[] = []
    try {
        customFields =
            extra && typeof extra === 'string' ? JSON.parse(extra) : []
        if (!Array.isArray(customFields)) {
            customFields = []
        }
    } catch {
        customFields = []
    }

    const renderDetailItem = (label: string, value: ReactNode) => {
        if (value === null || value === undefined || value === '') {
            return null
        }

        return (
            <div className="wbk_bookingDetail__columnItem">
                <span>{label}</span>
                <p>{value}</p>
            </div>
        )
    }

    const notificationControls = (
        <div className="wbk_bookingDetail__emailSelectWrapper">
            <select
                value={emailType}
                onChange={(e) => setEmailType(e.target.value)}
                className="wbk_bookingDetail__emailSelect"
            >
                <option value="booking_created_by_customer">
                    {__('On booking', 'webba-booking-lite')}
                </option>
                <option value="booking_paid">
                    {__('On payment', 'webba-booking-lite')}
                </option>
                <option value="booking_approved">
                    {__('On approval', 'webba-booking-lite')}
                </option>
                <option value="booking_finished">
                    {__('On arrival', 'webba-booking-lite')}
                </option>
            </select>
            <Button
                onClick={sendEmail}
                className="wbk_bookingDetail__emailButton"
            >
                {(message && __('Resend', 'webba-booking-lite')) ||
                    __('Send', 'webba-booking-lite')}
            </Button>
        </div>
    )

    const noteTextarea = (
        <textarea
            className="wbk_bookingDetail__inputNote"
            defaultValue={description || ''}
            onBlur={(e) =>
                setItem('appointments', {
                    ...cell.row.original,
                    description: e.target.value,
                })
            }
        />
    )

    if (compactRow) {
        return (
            <div
                className={classNames(
                    'wbk_bookingDetail__wrapper',
                    'wbk_bookingDetail__wrapper--compact'
                )}
            >
                <div className="wbk_bookingDetail__compactGrid">
                    <section className="wbk_bookingDetail__compactSection">
                        <h3 className="wbk_bookingDetail__compactTitle">
                            {__('Booking details', 'webba-booking-lite')}
                        </h3>
                        <div className="wbk_bookingDetail__compactFields">
                            {renderDetailItem(
                                __('ID', 'webba-booking-lite'),
                                id
                            )}
                            {Number(service_id) > 0 &&
                                renderDetailItem(
                                    __('Service', 'webba-booking-lite'),
                                    <ServiceName
                                        {...cellCtx}
                                        getValue={() => service_id}
                                    />
                                )}
                            {Number(unit_id) > 0 &&
                                renderDetailItem(
                                    __('Unit', 'webba-booking-lite'),
                                    <UnitName
                                        {...cellCtx}
                                        getValue={() => unit_id}
                                    />
                                )}
                            {resolvedDuration &&
                                renderDetailItem(
                                    __('Duration', 'webba-booking-lite'),
                                    resolvedDuration
                                )}
                            {staffName &&
                                renderDetailItem(
                                    __('Staff member', 'webba-booking-lite'),
                                    staffName
                                )}
                            {location_id != null &&
                                location_id !== '' &&
                                location_id !== 0 &&
                                location_id !== '0' &&
                                renderDetailItem(
                                    __('Location', 'webba-booking-lite'),
                                    <LocationNames
                                        {...cellCtx}
                                        getValue={() => location_id}
                                    />
                                )}
                            {associatedCategories.length > 0 &&
                                renderDetailItem(
                                    __('Category', 'webba-booking-lite'),
                                    associatedCategories
                                        .map((category: any) => category.label)
                                        .join(', ')
                                )}
                            {renderDetailItem(
                                __('Places booked', 'webba-booking-lite'),
                                quantity
                            )}
                            {renderDetailItem(
                                __('Email', 'webba-booking-lite'),
                                email
                            )}
                            {renderDetailItem(
                                __('Phone', 'webba-booking-lite'),
                                phone
                            )}
                        </div>
                    </section>

                    <section className="wbk_bookingDetail__compactSection">
                        <h3 className="wbk_bookingDetail__compactTitle">
                            {__('Payment & activity', 'webba-booking-lite')}
                        </h3>
                        <div className="wbk_bookingDetail__compactFields">
                            {renderDetailItem(
                                __('Created by', 'webba-booking-lite'),
                                created_by === 'admin'
                                    ? __('Administrator', 'webba-booking-lite')
                                    : __('Customer', 'webba-booking-lite')
                            )}
                            {renderDetailItem(
                                __('Created at', 'webba-booking-lite'),
                                formatCreatedAt(
                                    created_on,
                                    settings?.date_format,
                                    settings?.timezone
                                ) || '—'
                            )}
                            {payment_method &&
                                renderDetailItem(
                                    __('Payment method', 'webba-booking-lite'),
                                    paymentMethods[payment_method] ||
                                        payment_method
                                )}
                            {renderDetailItem(
                                __('Price', 'webba-booking-lite'),
                                priceLabel
                            )}
                            {couponDetail &&
                                renderDetailItem(
                                    __('Coupon', 'webba-booking-lite'),
                                    `${formatPrice(
                                        couponDetail?.amount || 0,
                                        settings?.price_format,
                                        settings?.price_separator,
                                        settings?.price_fractional
                                    )} | ${couponDetail?.name} | ${String(
                                        couponDetail?.type
                                    ).toUpperCase()}(${
                                        couponDetail?.type === 'fixed'
                                            ? formatPrice(
                                                  couponDetail?.amount,
                                                  settings?.price_format,
                                                  settings?.price_separator,
                                                  settings?.price_fractional
                                              )
                                            : couponDetail?.couponValue
                                    }%)`
                                )}
                            {renderDetailItem(
                                __('Amount paid', 'webba-booking-lite'),
                                amountPaidLabel
                            )}
                        </div>
                    </section>

                    <section className="wbk_bookingDetail__compactSection">
                        <h3 className="wbk_bookingDetail__compactTitle">
                            {__('Notifications', 'webba-booking-lite')}
                        </h3>
                        {message && (
                            <p className="wbk_bookingDetail__emailMessage">
                                {message}
                            </p>
                        )}
                        {notificationControls}
                    </section>

                    <section className="wbk_bookingDetail__compactSection">
                        <h3 className="wbk_bookingDetail__compactTitle">
                            {__('Internal note', 'webba-booking-lite')}
                        </h3>
                        {noteTextarea}
                    </section>

                    {customFields.length > 0 && (
                        <section className="wbk_bookingDetail__compactSection">
                            <h3 className="wbk_bookingDetail__compactTitle">
                                {__('Custom details', 'webba-booking-lite')}
                            </h3>
                            <div className="wbk_bookingDetail__compactFields">
                                {customFields.map(
                                    (field: any, index: number) => (
                                        <div
                                            key={`custom-${index}`}
                                            className="wbk_bookingDetail__columnItem"
                                        >
                                            <span>
                                                {decodeHtmlEntities(field[1])}
                                            </span>
                                            <p>
                                                {decodeHtmlEntities(field[2])}
                                            </p>
                                        </div>
                                    )
                                )}
                            </div>
                        </section>
                    )}

                    {parsedBookingExtras.length > 0 && (
                        <section className="wbk_bookingDetail__compactSection">
                            <h3 className="wbk_bookingDetail__compactTitle">
                                {__('Additional items', 'webba-booking-lite')}
                            </h3>
                            <div className="wbk_bookingDetail__compactFields">
                                {parsedBookingExtras.map(
                                    ({ extraId, quantity: extraQuantity }) =>
                                        renderDetailItem(
                                            decodeHtmlEntities(
                                                extraNameById.get(extraId) ||
                                                    extraId
                                            ),
                                            decodeHtmlEntities(extraQuantity)
                                        )
                                )}
                            </div>
                        </section>
                    )}
                </div>
            </div>
        )
    }

    return (
        <div className="wbk_bookingDetail__wrapper">
            <table className="wbk_bookingDetail__table">
                <tbody>
                    <tr>
                        {window.innerWidth < 768 &&
                            visibleCells
                                .filter(
                                    (detailCell: any) =>
                                        !ignoreMappingCells.includes(
                                            detailCell.column.id
                                        ) &&
                                        !customActionCells.includes(
                                            detailCell.column.id
                                        )
                                )
                                .slice(4, visibleCells.length)
                                .map((detailCell: any) => (
                                    <CellProvider
                                        key={detailCell.id}
                                        cell={detailCell}
                                    >
                                        {flexRender(
                                            detailCell.column.columnDef.cell,
                                            detailCell.getContext()
                                        )}
                                    </CellProvider>
                                ))}
                        <td>
                            <div className="wbk_bookingDetail__column">
                                {associatedCategories.length > 0 && (
                                    <div
                                        className={classNames(
                                            'wbk_bookingDetail__columnItem',
                                            'wbk_bookingDetail__columnItem--wrapMobile'
                                        )}
                                    >
                                        <span>
                                            {__(
                                                'Category',
                                                'webba-booking-lite'
                                            )}
                                        </span>
                                        <p>
                                            {associatedCategories
                                                .map(
                                                    (category: any) =>
                                                        category.label
                                                )
                                                .join(', ')}
                                        </p>
                                    </div>
                                )}
                                <div
                                    className={classNames(
                                        'wbk_bookingDetail__columnItem',
                                        'wbk_bookingDetail__columnItem--wrapMobile'
                                    )}
                                >
                                    <span>
                                        {__(
                                            'Places booked',
                                            'webba-booking-lite'
                                        )}
                                    </span>
                                    <p>{quantity}</p>
                                </div>
                                {phone && (
                                    <div
                                        className={classNames(
                                            'wbk_bookingDetail__columnItem',
                                            'wbk_bookingDetail__columnItem--wrapMobile'
                                        )}
                                    >
                                        <span>
                                            {__('Phone', 'webba-booking-lite')}
                                        </span>
                                        <p>{phone}</p>
                                    </div>
                                )}
                            </div>
                        </td>
                        <td>
                            <div className={'wbk_bookingDetail__column'}>
                                <div
                                    className={classNames(
                                        'wbk_bookingDetail__columnItem',
                                        'wbk_bookingDetail__columnItem--wrapMobile'
                                    )}
                                >
                                    <span>
                                        {__('Created by', 'webba-booking-lite')}
                                    </span>
                                    <p>
                                        {created_by === 'admin'
                                            ? __(
                                                'Administrator',
                                                'webba-booking-lite'
                                            )
                                            : __(
                                                'Customer',
                                                'webba-booking-lite'
                                            )}
                                    </p>
                                </div>
                                <div
                                    className={classNames(
                                        'wbk_bookingDetail__columnItem',
                                        'wbk_bookingDetail__columnItem--wrapMobile'
                                    )}
                                >
                                    <span>
                                        {__('Created at', 'webba-booking-lite')}
                                    </span>
                                    <p>
                                        {formatCreatedAt(
                                            created_on,
                                            settings?.date_format,
                                            settings?.timezone
                                        ) || '—'}
                                    </p>
                                </div>
                                {payment_method && (
                                    <div
                                        className={classNames(
                                            'wbk_bookingDetail__columnItem',
                                            'wbk_bookingDetail__columnItem--wrapMobile'
                                        )}
                                    >
                                        <span>
                                            {__(
                                                'Payment method',
                                                'webba-booking-lite'
                                            )}
                                        </span>
                                        <p>
                                            {paymentMethods[payment_method] ||
                                                payment_method}
                                        </p>
                                    </div>
                                )}
                                <div
                                    className={classNames(
                                        'wbk_bookingDetail__columnItem',
                                        'wbk_bookingDetail__columnItem--wrapMobile'
                                    )}
                                >
                                    <span>
                                        {__('Price', 'webba-booking-lite')}
                                    </span>
                                    <p>
                                        {moment_price && moment_price > 0
                                            ? formatPrice(
                                                moment_price,
                                                settings?.price_format,
                                                settings?.price_separator,
                                                settings?.price_fractional
                                            )
                                            : wording.free ||
                                            __('Free', 'webba-booking-lite')}
                                    </p>
                                </div>
                                {couponDetail && couponDetail !== null && (
                                    <div
                                        className={classNames(
                                            'wbk_bookingDetail__columnItem',
                                            'wbk_bookingDetail__columnItem--wrapMobile'
                                        )}
                                    >
                                        <span>
                                            {__(
                                                'Coupon',
                                                'webba-booking-lite'
                                            )}
                                        </span>
                                        <p>
                                            {formatPrice(
                                                couponDetail?.amount || 0,
                                                settings?.price_format,
                                                settings?.price_separator,
                                                settings?.price_fractional
                                            )
                                                + ' |  ' +
                                                couponDetail?.name
                                                + ' |  ' +
                                                `${String(couponDetail?.type).toUpperCase()}(${couponDetail?.type === 'fixed' ? formatPrice(couponDetail?.amount, settings?.price_format, settings?.price_separator, settings?.price_fractional) : couponDetail?.couponValue
                                                }%) `
                                            }
                                        </p>
                                    </div>
                                )}
                                <div
                                    className={classNames(
                                        'wbk_bookingDetail__columnItem',
                                        'wbk_bookingDetail__columnItem--wrapMobile'
                                    )}
                                >
                                    <span>
                                        {__(
                                            'Amount paid',
                                            'webba-booking-lite'
                                        )}
                                    </span>
                                    <p>
                                        {(amount_paid && amount_paid > 0) ||
                                            moment_price > 0
                                            ? formatPrice(
                                                amount_paid || 0,
                                                settings?.price_format,
                                                settings?.price_separator,
                                                settings?.price_fractional
                                            )
                                            : wording.free ||
                                            __('Free', 'webba-booking-lite')}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div className="wbk_bookingDetail__mobileDivider"></div>
                            <div className="wbk_bookingDetail__emailSender">
                                <div className="wbk_bookingDetail__column">
                                    <div className="wbk_bookingDetail__columnItem">
                                        <span>
                                            {__(
                                                'Notification status',
                                                'webba-booking-lite'
                                            )}
                                        </span>
                                        {message && (
                                            <p className="wbk_bookingDetail__emailMessage">
                                                {message}
                                            </p>
                                        )}
                                    </div>
                                    {notificationControls}
                                </div>
                            </div>
                        </td>
                        {extra && JSON.parse(extra).length > 0 && (
                            <td className="wbk_bookingDetail__customDetailWrapper">
                                <div className="wbk_bookingDetail__column">
                                    <div className="wbk_bookingDetail__columnItem">
                                        <span>
                                            {__(
                                                'Custom details',
                                                'webba-booking-lite'
                                            )}
                                        </span>
                                        {JSON.parse(extra).map(
                                            (field: any, i: number) => (
                                                <p>
                                                    {decodeHtmlEntities(
                                                        field[1]
                                                    )}
                                                    :{' '}
                                                    {decodeHtmlEntities(
                                                        field[2]
                                                    )}
                                                </p>
                                            )
                                        )}
                                    </div>
                                </div>
                            </td>
                        )}
                        {parsedBookingExtras.length > 0 && (
                            <td className="wbk_bookingDetail__customDetailWrapper">
                                <div className="wbk_bookingDetail__column">
                                    <div className="wbk_bookingDetail__columnItem">
                                        <span>
                                            {__(
                                                'Additional items',
                                                'webba-booking-lite'
                                            )}
                                        </span>
                                        {parsedBookingExtras.map(
                                            ({ extraId, quantity }) => (
                                                <p key={`${extraId}-${quantity}`}>
                                                    {decodeHtmlEntities(
                                                        extraNameById.get(extraId) ||
                                                        extraId
                                                    )}
                                                    {': '}
                                                    {decodeHtmlEntities(quantity)}
                                                </p>
                                            )
                                        )}
                                    </div>
                                </div>
                            </td>
                        )}
                        <td>
                            <div className="wbk_bookingDetail__column">
                                <div className="wbk_bookingDetail__columnItem">
                                    <span>
                                        {__(
                                            'Internal note',
                                            'webba-booking-lite'
                                        )}
                                    </span>
                                    {noteTextarea}
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    )
}
