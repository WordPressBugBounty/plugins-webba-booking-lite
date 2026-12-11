import './BackupMigration.scss'
import { __ } from '@wordpress/i18n'
import { useCallback } from '@wordpress/element'
import { usePreset } from '../../hooks/usePreset'
import { useSidebar } from '../Sidebar/SidebarContext'
import { BackupMigrationPopup } from './BackupMigrationPopup'
import openSettingsIcon from '../../../../public/images/icon-arrow-open.svg'

export const BackupMigrationCard = () => {
    const sidebar = useSidebar()
    const { plugin_url } = usePreset()

    const openPopup = useCallback(() => {
        sidebar.open(<BackupMigrationPopup />, {
            view: 'modal',
            width: 'large',
            height: 'medium',
        })
    }, [sidebar])

    return (
        <div className="wbk_settings__section" onClick={openPopup}>
            {plugin_url && (
                <div className="wbk_settings__icon">
                    <img
                        src={
                            String(plugin_url) +
                            '/public/images/settings/backup.svg'
                        }
                        alt={__('Backup & Migration', 'webba-booking-lite')}
                    />
                </div>
            )}
            <h2 className="wbk_settings__title">
                {__('Backup & Migration', 'webba-booking-lite')}
            </h2>
            <p className="wbk_settings__description">
                {__(
                    'Create, download, and restore backups of your booking data.',
                    'webba-booking-lite'
                )}
            </p>
            <div className="wbk_settings__actions">
                <button type="button">
                    {__('Manage backups', 'webba-booking-lite')}
                    <img
                        src={openSettingsIcon}
                        alt={__('Manage backups', 'webba-booking-lite')}
                    />
                </button>
            </div>
        </div>
    )
}
