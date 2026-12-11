export type BackupSource = 'manual' | 'auto' | 'upload'

export type BackupSchedule = '' | 'daily' | 'weekly' | 'monthly' | 'quarterly'

export type BackupSortField = 'date' | 'time' | 'title' | 'version'

export type BackupSortDirection = 'asc' | 'desc'

export interface BackupItem {
    file: string
    created_at: string
    source: BackupSource
    plugin_version: string
    size: number
    tag: string
}

export interface BackupListResponse {
    backups: BackupItem[]
    schedule: BackupSchedule
    next_run: number | null
    is_pro: boolean
}

export interface BackupActionResponse {
    success?: boolean
    message?: string
    backup?: BackupItem
    schedule?: BackupSchedule
    next_run?: number | null
    warnings?: string[]
}
