import Skeleton from 'react-loading-skeleton'
import 'react-loading-skeleton/dist/skeleton.css'
import classNames from 'classnames'
import { useSelect } from '@wordpress/data'
import LoginForm from '../components/LoginForm/LoginForm'
import { store_name as frontendStoreName } from '../store/frontend'
import { store_name as backendStoreName } from '../store/backend'
import { ThemeProvider } from '../admin/providers/ThemeProvider/ThemeProvider'
import { SidebarProvider } from '../admin/components/Sidebar/SidebarContext'
import { Sidebar } from '../admin/components/Sidebar/Sidebar'
import { ConfirmationPopupProvider } from '../admin/components/ConfirmationPopup/ConfirmationPopupContext'
import { ConfirmationPopup } from '../admin/components/ConfirmationPopup/ConfirmationPopup'
import { SettingsProvider } from '../admin/providers/SettingsProvider'
import { BookingsScreen } from '../admin/screens/Bookings/BookingsScreen'
import styles from './BookingManagementDashboard.module.scss'

export const BookingManagementDashboard = () => {
    const preset = useSelect(
        (select) => select(frontendStoreName).getPreset(),
        [frontendStoreName]
    )
    const { settings } = useSelect(
        // @ts-ignore
        (select) => select(backendStoreName).getPreset(),
        [backendStoreName]
    )

    const isPresetLoading = Object.keys(preset || {}).length === 0
    const isLoggedIn = Boolean(preset?.user)

    if (isPresetLoading) {
        return (
            <div className={styles.wrapper}>
                <Skeleton />
            </div>
        )
    }

    if (!isLoggedIn) {
        return (
            <div
                className={classNames(
                    styles.wrapper,
                    styles.loginWrapper,
                    'wbk_bookingManagement'
                )}
            >
                <LoginForm onSuccess={() => window.location.reload()} />
            </div>
        )
    }

    return (
        <div
            className={classNames(
                styles.wrapper,
                styles.tableWrapper,
                'wbk_bookingManagement'
            )}
        >
            <ThemeProvider>
                <SidebarProvider>
                    <ConfirmationPopupProvider>
                        <SettingsProvider settings={settings}>
                            <BookingsScreen
                                showDocumentation={false}
                                showSupportFooter={false}
                                filtersInPopup={true}
                                showTabs={false}
                            />
                            <Sidebar />
                            <ConfirmationPopup />
                        </SettingsProvider>
                    </ConfirmationPopupProvider>
                </SidebarProvider>
            </ThemeProvider>
        </div>
    )
}
