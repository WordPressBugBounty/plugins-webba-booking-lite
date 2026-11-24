import { useCallback, useEffect, useState } from 'react'
import { __ } from '@wordpress/i18n'
import { useSelect } from '@wordpress/data'
import apiFetch from '@wordpress/api-fetch'
import { store_name } from '../../../../../store/frontend'
import { PackagePurchaseForm } from '../../../Packages/PackagePurchaseForm'
import { Button } from '../../../../components/Button/Button'
import styles from './Packages.module.scss'
import { BookingFormProvider } from '../../../../providers/BookingFormProvider/BookingFormProvider'
import { useWording } from '../../../../hooks/useWording'
const { render } = wp.element

const formatDate = (timestamp) => {
    if (!timestamp) {
        return __('No expiry', 'webba-booking-lite')
    }
    return new Date(timestamp * 1000).toLocaleDateString()
}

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

    if (!presetReady || loading) {
        return <p>{__('Loading…', 'webba-booking-lite')}</p>
    }

    return (
        <div className={styles.wrapper}>
            {message && <p className={styles.message}>{message}</p>}

            <section className={styles.section}>
                <div className={styles.sectionHeader}>
                    <h3>{wording?.packages_title || __('My Packages', 'webba-booking-lite')}</h3>
                    <Button onClick={renderPackagePurchaseForm}>
                        {wording?.packages_button_text || __('Buy a package', 'webba-booking-lite')}
                    </Button>
                </div>
                {packages.length === 0 && (
                    <p>
                        {wording?.packages_no_packages_message || __('You do not have any visit packages yet.', 'webba-booking-lite')}
                    </p>
                )}
                <ul className={styles.list}>
                    {packages.map((pkg) => (
                        <li key={pkg.id} className={styles.card}>
                            <strong>{pkg.name}</strong>
                            <div>
                                {wording?.packages_remaining_visits_label || __('Remaining visits:', 'webba-booking-lite')}{' '}
                                {pkg.remaining_credits}/{pkg.total_credits}
                            </div>
                            <div>
                                {wording?.packages_status_label || __('Status:', 'webba-booking-lite')}{' '}
                                {pkg.status}
                            </div>
                            <div>
                                {wording?.packages_expires_label || __('Expires:', 'webba-booking-lite')}{' '}
                                {formatDate(pkg.expires_at)}
                            </div>
                            {(pkg.rules?.min_interval_days > 0 ||
                                pkg.rules?.max_visits_per_week > 0 ||
                                pkg.rules?.max_visits_per_month > 0) && (
                                    <div className={styles.rules}>
                                        {pkg.rules.min_interval_days > 0 && (
                                            <span>
                                                {wording?.packages_min_interval_days_label || __(
                                                    'Min days between visits:',
                                                    'webba-booking-lite'
                                                )}{' '}
                                                {pkg.rules.min_interval_days}
                                            </span>
                                        )}
                                        {pkg.rules.max_visits_per_week > 0 && (
                                            <span>
                                                {wording?.packages_max_visits_per_week_label || __(
                                                    'Max / week:',
                                                    'webba-booking-lite'
                                                )}{' '}
                                                {pkg.rules.max_visits_per_week}
                                            </span>
                                        )}
                                        {pkg.rules.max_visits_per_month > 0 && (
                                            <span>
                                                {wording?.packages_max_visits_per_month_label || __(
                                                    'Max / month:',
                                                    'webba-booking-lite'
                                                )}{' '}
                                                {pkg.rules.max_visits_per_month}
                                            </span>
                                        )}
                                    </div>
                                )}
                        </li>
                    ))}
                </ul>
            </section>
        </div>
    )
}
