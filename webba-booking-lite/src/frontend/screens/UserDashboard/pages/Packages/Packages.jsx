import { useCallback, useEffect, useState } from 'react'
import { __ } from '@wordpress/i18n'
import { useSelect } from '@wordpress/data'
import apiFetch from '@wordpress/api-fetch'
import { CustomScroll } from 'react-custom-scroll'
import { store_name } from '../../../../../store/frontend'
import { BookingForm } from '../../../BookingForm/BookingForm'
import { BookingFormProvider } from '../../../../providers/BookingFormProvider/BookingFormProvider'
import { PackageBookingBootstrap } from './PackageBookingBootstrap'
import styles from './Packages.module.scss'
import { Button } from '../../../../components/Button/Button'
import { PackagePurchaseForm } from '../../../Packages/PackagePurchaseForm'
import { useWording } from '../../../../hooks/useWording'

const { render } = wp.element

const formatDate = (timestamp) => {
    if (!timestamp) {
        return __('No expiry', 'webba-booking-lite')
    }
    return new Date(timestamp * 1000).toLocaleDateString()
}

const isApplicableForAllServices = (pkg) => {
    const flag = pkg?.rules?.applicable_for_all_services
    if (flag === true || flag === 'yes' || flag === 1 || flag === '1') {
        return true
    }
    // Match backend: an empty service list means the package covers all services.
    const services = pkg?.rules?.services
    return !Array.isArray(services) || services.length === 0
}

const getEligibleServiceIds = (pkg, allServices = []) => {
    const availableIds = (allServices || []).map((service) => Number(service.id))
    if (isApplicableForAllServices(pkg)) {
        return availableIds
    }
    const allowed = new Set(
        (pkg?.rules?.services || []).map(Number).filter((id) => id > 0)
    )
    return availableIds.filter((id) => allowed.has(id))
}

const isPackageBookable = (pkg) =>
    pkg?.status === 'active' && Number(pkg?.available_credits) > 0

export const Packages = () => {
    const preset = useSelect((select) => select(store_name).getPreset(), [])
    const presetReady = !!preset && Object.keys(preset).length > 0
    const isLoggedIn = !!preset?.user

    const [packages, setPackages] = useState([])
    const [loading, setLoading] = useState(true)
    const [message, setMessage] = useState('')
    const wording = useWording();

    const load = async () => {
        setLoading(true)
        setMessage('')
        try {
            const pkgRes = await apiFetch({
                path: '/wbk/v2/get-user-packages/',
            })
            setPackages(pkgRes?.packages || [])
        } catch (e) {
            setMessage(
                e?.message ||
                __('Could not load packages.', 'webba-booking-lite')
            )
        } finally {
            setLoading(false)
        }
    }

    const renderPackagePurchaseForm = useCallback(() => {
        render(
            <BookingFormProvider attrService={'0'} attrCategory={'0'}>
                <PackagePurchaseForm />
            </BookingFormProvider>,
            document.getElementById('wbk_user_dashboard')
        )
    }, [render])


    useEffect(() => {
        if (!presetReady || !isLoggedIn) {
            setLoading(false)
            return
        }
        load()
    }, [presetReady, isLoggedIn])

    const openPackageBooking = useCallback(
        (pkg) => {
            const allServices = preset?.services || []
            const eligibleIds = getEligibleServiceIds(pkg, allServices)
            const eligibleIdSet = new Set(eligibleIds.map(Number))

            // Only package-eligible services are available in this flow.
            const servicesForFlow = (allServices || [])
                .filter((service) => eligibleIdSet.has(Number(service.id)))
                .map((service) => ({
                    ...service,
                    // Always allow multi-slot selection in package booking flow.
                    limited_timeslot: false,
                    min_slots: 0,
                    max_slots: 0,
                }))

            const eligibleIdStrings = new Set(
                servicesForFlow.map((service) => String(service.id))
            )
            const categoriesForFlow = (preset?.categories || [])
                .map((category) => ({
                    ...category,
                    services: (category.services || []).filter((serviceId) =>
                        eligibleIdStrings.has(String(serviceId))
                    ),
                }))
                .filter((category) => (category.services || []).length > 0)

            const patchedPreset = {
                ...preset,
                services: servicesForFlow,
                categories: categoriesForFlow,
                user_data: {
                    first_name: pkg.first_name || '',
                    last_name: pkg.last_name || '',
                    email: pkg.email || '',
                    phone: pkg.phone || '',
                },
                settings: {
                    ...(preset?.settings || {}),
                    // Always allow multi-service selection when multiple package services exist.
                    allowed_multiple_service_selection: true,
                },
            }

            // Skip service selection only for a true single-service package.
            // Packages that cover all services must keep the service step.
            const attrService =
                !isApplicableForAllServices(pkg) && eligibleIds.length === 1
                    ? String(eligibleIds[0])
                    : '0'

            render(
                <BookingFormProvider
                    attrService={attrService}
                    attrCategory={'0'}
                    preset={patchedPreset}
                    forcePackageRedemption
                    openedFromDashboard
                >
                    <PackageBookingBootstrap packageId={pkg.id} />
                    <BookingForm />
                </BookingFormProvider>,
                document.getElementById('wbk_user_dashboard')
            )
        },
        [preset]
    )

    if (!presetReady || loading) {
        return <p>{__('Loading…', 'webba-booking-lite')}</p>
    }

    return (
        <div className={styles.wrapper}>
            {message && <p className={styles.message}>{message}</p>}

            <div className={styles.header}>
                <div className={styles.headerLeft}>
                    <h2>
                        {wording?.label_packages_title ||
                            __('My Packages', 'webba-booking-lite')}
                    </h2>
                    <p>
                        {__(
                            'View and manage your visit packages',
                            'webba-booking-lite'
                        )}
                    </p>
                </div>
                <Button onClick={renderPackagePurchaseForm}>
                    {wording?.label_packages_button_text ||
                        __('Buy a package', 'webba-booking-lite')}
                </Button>
            </div>

            <div className={styles.listBody}>
                <CustomScroll heightRelativeToParent={'510px'}>
                    {packages.length === 0 && (
                        <p className={styles.empty}>
                            {wording?.label_packages_no_packages_message ||
                                __(
                                    'You do not have any visit packages yet.',
                                    'webba-booking-lite'
                                )}
                        </p>
                    )}
                    <ul className={styles.list}>
                        {packages.map((pkg) => {
                            const eligibleIds = getEligibleServiceIds(
                                pkg,
                                preset?.services || []
                            )
                            const showBookButton =
                                isPackageBookable(pkg) &&
                                eligibleIds.length > 0
                            const isMultiService =
                                isApplicableForAllServices(pkg) ||
                                eligibleIds.length > 1

                            return (
                                <li key={pkg.id} className={styles.card}>
                                    <strong className={styles.cardTitle}>
                                        {pkg.name}
                                    </strong>
                                    <div className={styles.cardMeta}>
                                        {wording?.label_packages_remaining_visits_label ||
                                            __(
                                                'Remaining visits:',
                                                'webba-booking-lite'
                                            )}{' '}
                                        {pkg.remaining_credits}/
                                        {pkg.total_credits}
                                    </div>
                                    <div className={styles.cardMeta}>
                                        {wording?.label_packages_status_label ||
                                            __(
                                                'Status:',
                                                'webba-booking-lite'
                                            )}{' '}
                                        {pkg.status}
                                    </div>
                                    <div className={styles.cardMeta}>
                                        {wording?.label_packages_expires_label ||
                                            __(
                                                'Expires:',
                                                'webba-booking-lite'
                                            )}{' '}
                                        {formatDate(pkg.expires_at)}
                                    </div>
                                    {(pkg.rules?.min_interval_days > 0 ||
                                        pkg.rules?.max_visits_per_week > 0 ||
                                        pkg.rules?.max_visits_per_month >
                                            0) && (
                                        <div className={styles.rules}>
                                            {pkg.rules.min_interval_days >
                                                0 && (
                                                <span>
                                                    {wording?.label_packages_min_interval_days_label ||
                                                        __(
                                                            'Min days between visits:',
                                                            'webba-booking-lite'
                                                        )}{' '}
                                                    {
                                                        pkg.rules
                                                            .min_interval_days
                                                    }
                                                </span>
                                            )}
                                            {pkg.rules.max_visits_per_week >
                                                0 && (
                                                <span>
                                                    {wording?.label_packages_max_visits_per_week_label ||
                                                        __(
                                                            'Max / week:',
                                                            'webba-booking-lite'
                                                        )}{' '}
                                                    {
                                                        pkg.rules
                                                            .max_visits_per_week
                                                    }
                                                </span>
                                            )}
                                            {pkg.rules.max_visits_per_month >
                                                0 && (
                                                <span>
                                                    {wording?.label_packages_max_visits_per_month_label ||
                                                        __(
                                                            'Max / month:',
                                                            'webba-booking-lite'
                                                        )}{' '}
                                                    {
                                                        pkg.rules
                                                            .max_visits_per_month
                                                    }
                                                </span>
                                            )}
                                        </div>
                                    )}
                                    {showBookButton && (
                                        <div className={styles.actions}>
                                            <button
                                                type="button"
                                                className={styles.bookButton}
                                                onClick={() =>
                                                    openPackageBooking(pkg)
                                                }
                                            >
                                                {isMultiService
                                                    ? __(
                                                          'Book a service',
                                                          'webba-booking-lite'
                                                      )
                                                    : __(
                                                          'Book a visit',
                                                          'webba-booking-lite'
                                                      )}
                                            </button>
                                        </div>
                                    )}
                                </li>
                            )
                        })}
                    </ul>
                </CustomScroll>
            </div>
        </div>
    )
}
