import './BackupMigration.scss'
import { __ } from '@wordpress/i18n'
import { useCallback, useEffect, useMemo, useRef, useState } from '@wordpress/element'
import { useDispatch } from '@wordpress/data'
import apiFetch from '@wordpress/api-fetch'
import classNames from 'classnames'
import closeIcon from '../../../../public/images/icon-close.svg'
import { useSidebar } from '../Sidebar/SidebarContext'
import { useConfirmationPopup } from '../ConfirmationPopup/ConfirmationPopupContext'
import { Button } from '../Button/Button'
import { ProFeatuerWrapper } from '../ProFeatuerWrapper/ProFeatuerWrapper'
import { Toggle } from '../Toggle/Toggle'
import { SearchField } from '../Filter/Fields/SearchField/SearchField'
import { store } from '../../../store/backend'
import {
    BackupActionResponse,
    BackupItem,
    BackupListResponse,
    BackupSchedule,
    BackupSortDirection,
    BackupSortField,
    BackupSource,
} from './types'

const PAGE_SIZE = 10

const getScheduleOptions = (): { value: Exclude<BackupSchedule, ''>; label: string }[] => [
    { value: 'daily', label: __('Daily', 'webba-booking-lite') },
    { value: 'weekly', label: __('Weekly', 'webba-booking-lite') },
    { value: 'monthly', label: __('Monthly', 'webba-booking-lite') },
    {
        value: 'quarterly',
        label: __('Every 3 months', 'webba-booking-lite'),
    },
]

const getSourceLabel = (source: BackupSource) => {
    const labels: Record<BackupSource, string> = {
        manual: __('Manual', 'webba-booking-lite'),
        auto: __('Automatic', 'webba-booking-lite'),
        upload: __('Uploaded', 'webba-booking-lite'),
    }

    return labels[source] || source
}

const getErrorMessage = (error: unknown, fallback: string) => {
    if (
        typeof error === 'object' &&
        error !== null &&
        'message' in error &&
        typeof error.message === 'string' &&
        error.message !== ''
    ) {
        return error.message
    }

    if (error instanceof Error && error.message !== '') {
        return error.message
    }

    return fallback
}

const formatSize = (bytes: number) => {
    if (bytes < 1024) {
        return `${bytes} B`
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

const formatDate = (value: string) => {
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) {
        return value
    }

    return date.toLocaleString()
}

const getSortFieldOptions = (): { value: BackupSortField; label: string }[] => [
    { value: 'date', label: __('Date', 'webba-booking-lite') },
    { value: 'time', label: __('Time', 'webba-booking-lite') },
    { value: 'title', label: __('Title', 'webba-booking-lite') },
    { value: 'version', label: __('Version', 'webba-booking-lite') },
]

const getSortDirectionOptions = (
    field: BackupSortField
): { value: BackupSortDirection; label: string }[] => {
    if (field === 'date') {
        return [
            { value: 'desc', label: __('Newest first', 'webba-booking-lite') },
            { value: 'asc', label: __('Oldest first', 'webba-booking-lite') },
        ]
    }

    if (field === 'time') {
        return [
            { value: 'desc', label: __('Latest first', 'webba-booking-lite') },
            { value: 'asc', label: __('Earliest first', 'webba-booking-lite') },
        ]
    }

    if (field === 'title') {
        return [
            { value: 'asc', label: __('A to Z', 'webba-booking-lite') },
            { value: 'desc', label: __('Z to A', 'webba-booking-lite') },
        ]
    }

    return [
        { value: 'asc', label: __('Lowest first', 'webba-booking-lite') },
        { value: 'desc', label: __('Highest first', 'webba-booking-lite') },
    ]
}

const getBackupDate = (backup: BackupItem) => {
    const date = new Date(backup.created_at)
    return Number.isNaN(date.getTime()) ? null : date
}

const getBackupTitle = (backup: BackupItem) => {
    const title = backup.tag.trim()
    return title !== '' ? title : formatDate(backup.created_at)
}

const getDateSortValue = (backup: BackupItem) => {
    const date = getBackupDate(backup)
    if (!date) {
        return 0
    }

    return date.getFullYear() * 10000 + (date.getMonth() + 1) * 100 + date.getDate()
}

const getTimeSortValue = (backup: BackupItem) => {
    const date = getBackupDate(backup)
    if (!date) {
        return 0
    }

    return date.getHours() * 3600 + date.getMinutes() * 60 + date.getSeconds()
}

const padTimePart = (value: number) => String(value).padStart(2, '0')

const getBackupSearchText = (backup: BackupItem) => {
    const date = getBackupDate(backup)
    const parts = [backup.tag, getBackupTitle(backup), formatDate(backup.created_at)]

    if (date) {
        const month = date.getMonth() + 1
        const day = date.getDate()
        const hours = date.getHours()
        const hour12 = hours % 12 || 12
        parts.push(
            date.toLocaleDateString(),
            date.toLocaleTimeString(),
            `${month}/${day}/${date.getFullYear()}`,
            `${date.getFullYear()}-${padTimePart(month)}-${padTimePart(day)}`,
            `${hour12}:${padTimePart(date.getMinutes())}`,
            `${padTimePart(hours)}:${padTimePart(date.getMinutes())}`
        )
    }

    return parts.join(' ').toLowerCase()
}

const compareBackups = (
    left: BackupItem,
    right: BackupItem,
    field: BackupSortField
) => {
    if (field === 'date') {
        const byDate = getDateSortValue(left) - getDateSortValue(right)
        return byDate !== 0 ? byDate : getTimeSortValue(left) - getTimeSortValue(right)
    }

    if (field === 'time') {
        const byTime = getTimeSortValue(left) - getTimeSortValue(right)
        return byTime !== 0 ? byTime : getDateSortValue(left) - getDateSortValue(right)
    }

    if (field === 'title') {
        return getBackupTitle(left).localeCompare(getBackupTitle(right), undefined, {
            sensitivity: 'base',
            numeric: true,
        })
    }

    return (left.plugin_version || '').localeCompare(right.plugin_version || '', undefined, {
        numeric: true,
        sensitivity: 'base',
    })
}

export const BackupMigrationPopup = () => {
    const sidebar = useSidebar()
    const { show: showConfirmation } = useConfirmationPopup()
    const { setToastNotification } = useDispatch(store)
    const fileInputRef = useRef<HTMLInputElement | null>(null)
    const [backups, setBackups] = useState<BackupItem[]>([])
    const [schedule, setSchedule] = useState<Exclude<BackupSchedule, ''>>('daily')
    const [savedSchedule, setSavedSchedule] = useState<BackupSchedule>('')
    const [automaticOn, setAutomaticOn] = useState(false)
    const [nextRun, setNextRun] = useState<number | null>(null)
    const [isPro, setIsPro] = useState(false)
    const [loading, setLoading] = useState(true)
    const [loadError, setLoadError] = useState('')
    const [busyAction, setBusyAction] = useState('')
    const [page, setPage] = useState(1)
    const [createFormOpen, setCreateFormOpen] = useState(false)
    const [backupTag, setBackupTag] = useState('')
    const [restoreDropOpen, setRestoreDropOpen] = useState(false)
    const [dragOver, setDragOver] = useState(false)
    const [searchQuery, setSearchQuery] = useState('')
    const [sortField, setSortField] = useState<BackupSortField>('date')
    const [sortDirection, setSortDirection] = useState<BackupSortDirection>('desc')

    const notify = useCallback(
        (type: 'success' | 'error', message: string) => {
            setToastNotification({ type, message })
        },
        [setToastNotification]
    )

    const loadBackups = useCallback(async () => {
        setLoading(true)
        setLoadError('')

        try {
            const response = await apiFetch<BackupListResponse>({
                path: '/wbk/v2/backups/',
                method: 'GET',
            })

            setBackups(Array.isArray(response?.backups) ? response.backups : [])
            const nextSchedule = response?.schedule || ''
            setSavedSchedule(nextSchedule)
            setAutomaticOn(nextSchedule !== '')
            if (
                nextSchedule === 'daily' ||
                nextSchedule === 'weekly' ||
                nextSchedule === 'monthly' ||
                nextSchedule === 'quarterly'
            ) {
                setSchedule(nextSchedule)
            }
            setNextRun(response?.next_run ?? null)
            setIsPro(Boolean(response?.is_pro))
        } catch (error) {
            setLoadError(
                getErrorMessage(
                    error,
                    __('Could not load backups.', 'webba-booking-lite')
                )
            )
        } finally {
            setLoading(false)
        }
    }, [])

    useEffect(() => {
        loadBackups()
    }, [loadBackups])

    const createBackup = useCallback(async () => {
        setBusyAction('create')

        try {
            const response = await apiFetch<BackupActionResponse>({
                path: '/wbk/v2/backups/',
                method: 'POST',
                data: { tag: backupTag.trim() },
            })

            notify(
                'success',
                response?.message || __('Backup created.', 'webba-booking-lite')
            )
            setBackupTag('')
            setCreateFormOpen(false)
            setPage(1)
            await loadBackups()
        } catch (error) {
            notify(
                'error',
                getErrorMessage(error, __('Could not create the backup.', 'webba-booking-lite'))
            )
        } finally {
            setBusyAction('')
        }
    }, [backupTag, loadBackups, notify])

    const saveSchedule = useCallback(async (nextSchedule: BackupSchedule) => {
        setBusyAction('schedule')

        try {
            const response = await apiFetch<BackupActionResponse>({
                path: '/wbk/v2/backups/schedule',
                method: 'POST',
                data: { schedule: nextSchedule },
            })
            const saved = response?.schedule || nextSchedule
            setSavedSchedule(saved)
            setAutomaticOn(saved !== '')
            setNextRun(response?.next_run ?? null)
            notify(
                'success',
                response?.message ||
                    __('Backup schedule saved.', 'webba-booking-lite')
            )
        } catch (error) {
            notify(
                'error',
                getErrorMessage(
                    error,
                    __('Could not save the backup schedule.', 'webba-booking-lite')
                )
            )
        } finally {
            setBusyAction('')
        }
    }, [notify])

    const handleAutomaticToggle = useCallback(
        (enabled: boolean) => {
            if (!enabled) {
                setAutomaticOn(false)
                if (savedSchedule) {
                    saveSchedule('')
                }
                return
            }

            setAutomaticOn(true)
            if (savedSchedule) {
                setSchedule(savedSchedule)
            }
        },
        [saveSchedule, savedSchedule]
    )

    const uploadBackup = useCallback(
        async (file: File) => {
            const formData = new FormData()
            formData.append('file', file)
            setBusyAction('upload')

            try {
                const response = await apiFetch<BackupActionResponse>({
                    path: '/wbk/v2/backups/upload',
                    method: 'POST',
                    body: formData,
                })

                notify(
                    'success',
                    response?.message || __('Backup uploaded.', 'webba-booking-lite')
                )
                setPage(1)
                setRestoreDropOpen(false)
                await loadBackups()
            } catch (error) {
                notify(
                    'error',
                    getErrorMessage(
                        error,
                        __('Could not upload the backup.', 'webba-booking-lite')
                    )
                )
            } finally {
                setBusyAction('')
                if (fileInputRef.current) {
                    fileInputRef.current.value = ''
                }
            }
        },
        [loadBackups, notify]
    )

    const downloadBackup = useCallback(
        async (file: string) => {
            setBusyAction(`download:${file}`)

            try {
                const response = await apiFetch({
                    path: `/wbk/v2/backups/${encodeURIComponent(file)}/download`,
                    method: 'GET',
                    parse: false,
                })

                if (!(response instanceof Response) || !response.ok) {
                    throw new Error(__('Could not download the backup.', 'webba-booking-lite'))
                }

                const blob = await response.blob()
                const url = window.URL.createObjectURL(blob)
                const link = document.createElement('a')
                link.href = url
                link.download = file
                document.body.appendChild(link)
                link.click()
                link.remove()
                window.URL.revokeObjectURL(url)
            } catch (error) {
                notify(
                    'error',
                    getErrorMessage(
                        error,
                        __('Could not download the backup.', 'webba-booking-lite')
                    )
                )
            } finally {
                setBusyAction('')
            }
        },
        [notify]
    )

    const deleteBackup = useCallback(
        (file: string) => {
            showConfirmation({
                title: __('Delete this backup?', 'webba-booking-lite'),
                message: __(
                    'The zip file will be removed from this site. This cannot be undone.',
                    'webba-booking-lite'
                ),
                buttonText: __('Delete backup', 'webba-booking-lite'),
                onConfirm: async () => {
                    setBusyAction(`delete:${file}`)

                    try {
                        const response = await apiFetch<BackupActionResponse>({
                            path: `/wbk/v2/backups/${encodeURIComponent(file)}`,
                            method: 'DELETE',
                        })

                        notify(
                            'success',
                            response?.message ||
                                __('Backup deleted.', 'webba-booking-lite')
                        )
                        await loadBackups()
                    } catch (error) {
                        notify(
                            'error',
                            getErrorMessage(
                                error,
                                __('Could not delete the backup.', 'webba-booking-lite')
                            )
                        )
                    } finally {
                        setBusyAction('')
                    }
                },
            })
        },
        [loadBackups, notify, showConfirmation]
    )

    const restoreBackup = useCallback(
        (file: string) => {
            showConfirmation({
                title: __('Restore this backup?', 'webba-booking-lite'),
                message: __(
                    'This replaces your current Webba booking data and settings. A safety backup of the current data is saved first.',
                    'webba-booking-lite'
                ),
                buttonText: __('Restore backup', 'webba-booking-lite'),
                onConfirm: async () => {
                    setBusyAction(`restore:${file}`)

                    try {
                        const response = await apiFetch<BackupActionResponse>({
                            path: `/wbk/v2/backups/${encodeURIComponent(file)}/restore`,
                            method: 'POST',
                        })

                        notify(
                            'success',
                            response?.message ||
                                __('Backup restored.', 'webba-booking-lite')
                        )
                        window.setTimeout(() => {
                            window.location.reload()
                        }, 800)
                    } catch (error) {
                        notify(
                            'error',
                            getErrorMessage(
                                error,
                                __('Could not restore the backup.', 'webba-booking-lite')
                            )
                        )
                        setBusyAction('')
                    }
                },
            })
        },
        [notify, showConfirmation]
    )

    const filteredBackups = useMemo(() => {
        const query = searchQuery.trim().toLowerCase()
        const matching = query
            ? backups.filter((backup) => getBackupSearchText(backup).includes(query))
            : backups.slice()

        matching.sort((left, right) => {
            const result = compareBackups(left, right, sortField)
            return sortDirection === 'asc' ? result : -result
        })

        return matching
    }, [backups, searchQuery, sortDirection, sortField])

    const pageCount = Math.max(1, Math.ceil(filteredBackups.length / PAGE_SIZE))
    const currentPage = Math.min(page, pageCount)
    const visibleBackups = useMemo(
        () =>
            filteredBackups.slice(
                (currentPage - 1) * PAGE_SIZE,
                currentPage * PAGE_SIZE
            ),
        [currentPage, filteredBackups]
    )

    const handleSearchChange = (value: string) => {
        setSearchQuery(value)
        setPage(1)
    }

    const handleSortFieldChange = (field: BackupSortField) => {
        setSortField(field)
        setSortDirection(field === 'title' || field === 'version' ? 'asc' : 'desc')
        setPage(1)
    }

    const handleSortDirectionChange = (direction: BackupSortDirection) => {
        setSortDirection(direction)
        setPage(1)
    }

    useEffect(() => {
        if (page > pageCount) {
            setPage(pageCount)
        }
    }, [page, pageCount])
    const nextRunLabel =
        savedSchedule && nextRun
            ? new Date(nextRun * 1000).toLocaleString()
            : ''

    const acceptZip = (file: File | undefined) => {
        if (!file) {
            return
        }

        const isZip =
            file.name.toLowerCase().endsWith('.zip') ||
            file.type === 'application/zip' ||
            file.type === 'application/x-zip-compressed'

        if (!isZip) {
            notify('error', __('Upload a .zip backup file.', 'webba-booking-lite'))
            return
        }

        uploadBackup(file)
    }

    return (
        <div className="wbk_backupMigration">
            <div className="wbk_backupMigration__header">
                <h2 className="wbk_backupMigration__title">
                    {__('Backup & Migration', 'webba-booking-lite')}
                </h2>
                <button
                    type="button"
                    className="wbk_backupMigration__close"
                    onClick={() => sidebar.close()}
                    aria-label={__('Close', 'webba-booking-lite')}
                >
                    <img src={closeIcon} alt="" />
                </button>
            </div>
            <div className="wbk_backupMigration__content">
                <p className="wbk_backupMigration__description">
                    {__(
                        'Each backup is one zip file with your Webba tables, settings, and service images. Creating and downloading are free. Restoring a backup requires Pro.',
                        'webba-booking-lite'
                    )}
                </p>

                <div className="wbk_backupMigration__actions">
                    <Button
                        type="secondary"
                        onClick={() => {
                            setCreateFormOpen(false)
                            setRestoreDropOpen((open) => !open)
                        }}
                        isLoading={busyAction === 'upload'}
                        disabled={busyAction !== '' && busyAction !== 'upload'}
                    >
                        {__('Restore a backup', 'webba-booking-lite')}
                    </Button>
                    <Button
                        type="primary"
                        onClick={() => {
                            setRestoreDropOpen(false)
                            setCreateFormOpen((open) => !open)
                        }}
                        disabled={busyAction !== '' && busyAction !== 'create'}
                    >
                        {__('Create backup', 'webba-booking-lite')}
                    </Button>
                    <input
                        ref={fileInputRef}
                        className="wbk_backupMigration__fileInput"
                        type="file"
                        accept=".zip,application/zip"
                        onChange={(event) => {
                            acceptZip(event.target.files?.[0])
                        }}
                    />
                </div>

                {createFormOpen && (
                    <form
                        className="wbk_backupMigration__createForm"
                        onSubmit={(event) => {
                            event.preventDefault()
                            createBackup()
                        }}
                    >
                        <label className="wbk_backupMigration__field">
                            <span className="wbk_backupMigration__label">
                                {__('Title', 'webba-booking-lite')}
                            </span>
                            <input
                                className="wbk_backupMigration__input"
                                type="text"
                                maxLength={80}
                                value={backupTag}
                                placeholder={__(
                                    'Optional title for this backup',
                                    'webba-booking-lite'
                                )}
                                onChange={(event) => setBackupTag(event.target.value)}
                            />
                        </label>
                        <div className="wbk_backupMigration__formActions">
                            <Button
                                actionType="submit"
                                type="primary"
                                isLoading={busyAction === 'create'}
                                disabled={busyAction !== '' && busyAction !== 'create'}
                            >
                                {__('Create backup', 'webba-booking-lite')}
                            </Button>
                            <Button
                                type="secondary"
                                onClick={() => {
                                    setBackupTag('')
                                    setCreateFormOpen(false)
                                }}
                                disabled={busyAction === 'create'}
                            >
                                {__('Cancel', 'webba-booking-lite')}
                            </Button>
                        </div>
                    </form>
                )}

                {restoreDropOpen && (
                    <div
                        className={classNames('wbk_backupMigration__dropzone', {
                            'wbk_backupMigration__dropzone--active': dragOver,
                        })}
                        onDragOver={(event) => {
                            event.preventDefault()
                            setDragOver(true)
                        }}
                        onDragLeave={(event) => {
                            const nextTarget = event.relatedTarget
                            if (
                                nextTarget instanceof Node &&
                                event.currentTarget.contains(nextTarget)
                            ) {
                                return
                            }
                            setDragOver(false)
                        }}
                        onDrop={(event) => {
                            event.preventDefault()
                            setDragOver(false)
                            acceptZip(event.dataTransfer.files?.[0])
                        }}
                        onClick={() => fileInputRef.current?.click()}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' || event.key === ' ') {
                                event.preventDefault()
                                fileInputRef.current?.click()
                            }
                        }}
                        role="button"
                        tabIndex={0}
                    >
                        <p className="wbk_backupMigration__dropTitle">
                            {__('Drop a zip file here', 'webba-booking-lite')}
                        </p>
                        <p className="wbk_backupMigration__hint">
                            {__(
                                'or click to browse. The file is added to the list, where it can be restored.',
                                'webba-booking-lite'
                            )}
                        </p>
                    </div>
                )}

                {loading && (
                    <p className="wbk_backupMigration__status">
                        {__('Loading backups…', 'webba-booking-lite')}
                    </p>
                )}

                {!loading && loadError && (
                    <div>
                        <p className="wbk_backupMigration__status">{loadError}</p>
                        <Button type="secondary" onClick={loadBackups}>
                            {__('Try again', 'webba-booking-lite')}
                        </Button>
                    </div>
                )}

                {!loading && !loadError && backups.length === 0 && (
                    <p className="wbk_backupMigration__empty">
                        {__(
                            'No backups yet. Create one or restore a zip from another site.',
                            'webba-booking-lite'
                        )}
                    </p>
                )}

                {!loading && !loadError && backups.length > 0 && (
                    <div className="wbk_backupMigration__toolbar">
                        <div className="wbk_backupMigration__search">
                            <SearchField
                                name="wbk_backup_search"
                                label={__(
                                    'Search by title, date, or time',
                                    'webba-booking-lite'
                                )}
                                onChange={handleSearchChange}
                            />
                        </div>
                        <label className="wbk_backupMigration__field wbk_backupMigration__sort">
                            <span className="wbk_backupMigration__label">
                                {__('Sort by', 'webba-booking-lite')}
                            </span>
                            <select
                                className="wbk_backupMigration__select"
                                value={sortField}
                                onChange={(event) =>
                                    handleSortFieldChange(event.target.value as BackupSortField)
                                }
                            >
                                {getSortFieldOptions().map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="wbk_backupMigration__field wbk_backupMigration__sort">
                            <span className="wbk_backupMigration__label">
                                {__('Order', 'webba-booking-lite')}
                            </span>
                            <select
                                className="wbk_backupMigration__select"
                                value={sortDirection}
                                onChange={(event) =>
                                    handleSortDirectionChange(
                                        event.target.value as BackupSortDirection
                                    )
                                }
                            >
                                {getSortDirectionOptions(sortField).map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>
                )}

                {!loading && !loadError && backups.length > 0 && filteredBackups.length === 0 && (
                    <p className="wbk_backupMigration__empty">
                        {__('No backups match your search.', 'webba-booking-lite')}
                    </p>
                )}

                {!loading && !loadError && filteredBackups.length > 0 && (
                    <div className="wbk_backupMigration__list">
                        {visibleBackups.map((backup) => {
                            const isBusy = busyAction !== ''
                            const source = getSourceLabel(backup.source)

                            return (
                                <div
                                    className="wbk_backupMigration__item"
                                    key={backup.file}
                                >
                                    <div className="wbk_backupMigration__meta">
                                        <p className="wbk_backupMigration__file">
                                            {backup.tag || formatDate(backup.created_at)}
                                        </p>
                                        <p className="wbk_backupMigration__details">
                                            {backup.tag && (
                                                <span>{formatDate(backup.created_at)}</span>
                                            )}
                                            <span>{source}</span>
                                            <span>{formatSize(backup.size)}</span>
                                            {backup.plugin_version && (
                                                <span>
                                                    {__('Version', 'webba-booking-lite')}{' '}
                                                    {backup.plugin_version}
                                                </span>
                                            )}
                                        </p>
                                    </div>
                                    <div className="wbk_backupMigration__itemActions">
                                        <button
                                            type="button"
                                            className="wbk_backupMigration__textButton"
                                            disabled={isBusy}
                                            onClick={() => downloadBackup(backup.file)}
                                        >
                                            {busyAction === `download:${backup.file}`
                                                ? __('Downloading…', 'webba-booking-lite')
                                                : __('Download', 'webba-booking-lite')}
                                        </button>
                                        {isPro ? (
                                            <button
                                                type="button"
                                                className="wbk_backupMigration__textButton"
                                                disabled={isBusy}
                                                onClick={() => restoreBackup(backup.file)}
                                            >
                                                {busyAction === `restore:${backup.file}`
                                                    ? __('Restoring…', 'webba-booking-lite')
                                                    : __('Restore', 'webba-booking-lite')}
                                            </button>
                                        ) : (
                                            <ProFeatuerWrapper
                                                requiredPlans={['start']}
                                                variant="badge"
                                            />
                                        )}
                                        <button
                                            type="button"
                                            className="wbk_backupMigration__textButton wbk_backupMigration__textButton--danger"
                                            disabled={isBusy}
                                            onClick={() => deleteBackup(backup.file)}
                                        >
                                            {busyAction === `delete:${backup.file}`
                                                ? __('Deleting…', 'webba-booking-lite')
                                                : __('Delete', 'webba-booking-lite')}
                                        </button>
                                    </div>
                                </div>
                            )
                        })}
                        {filteredBackups.length > PAGE_SIZE && (
                            <div className="wbk_backupMigration__pagination">
                                <button
                                    type="button"
                                    className="wbk_backupMigration__textButton"
                                    disabled={currentPage <= 1}
                                    onClick={() => setPage(currentPage - 1)}
                                >
                                    {__('Previous', 'webba-booking-lite')}
                                </button>
                                <span className="wbk_backupMigration__pageStatus">
                                    {currentPage} / {pageCount}
                                </span>
                                <button
                                    type="button"
                                    className="wbk_backupMigration__textButton"
                                    disabled={currentPage >= pageCount}
                                    onClick={() => setPage(currentPage + 1)}
                                >
                                    {__('Next', 'webba-booking-lite')}
                                </button>
                            </div>
                        )}
                    </div>
                )}

                <div className="wbk_backupMigration__panel">
                    <div className="wbk_backupMigration__toggleRow">
                        <Toggle
                            name="wbk_backup_automatic"
                            label={__('Automatic backups', 'webba-booking-lite')}
                            value={automaticOn}
                            disabled={busyAction === 'schedule'}
                            onChange={handleAutomaticToggle}
                        />
                    </div>
                    {automaticOn && (
                        <>
                            <div className="wbk_backupMigration__scheduleRow">
                                <label className="wbk_backupMigration__field">
                                    <span className="wbk_backupMigration__label">
                                        {__('Schedule', 'webba-booking-lite')}
                                    </span>
                                    <select
                                        className="wbk_backupMigration__select"
                                        value={schedule}
                                        onChange={(event) =>
                                            setSchedule(
                                                event.target.value as Exclude<
                                                    BackupSchedule,
                                                    ''
                                                >
                                            )
                                        }
                                    >
                                        {getScheduleOptions().map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <Button
                                    type="secondary"
                                    onClick={() => saveSchedule(schedule)}
                                    isLoading={busyAction === 'schedule'}
                                    disabled={busyAction !== '' && busyAction !== 'schedule'}
                                >
                                    {__('Save schedule', 'webba-booking-lite')}
                                </Button>
                            </div>
                            <p className="wbk_backupMigration__hint">
                                {nextRunLabel
                                    ? `${__('Next automatic backup:', 'webba-booking-lite')} ${nextRunLabel}`
                                    : __(
                                          'Save the schedule to start automatic backups.',
                                          'webba-booking-lite'
                                      )}
                            </p>
                        </>
                    )}
                </div>
            </div>
        </div>
    )
}
