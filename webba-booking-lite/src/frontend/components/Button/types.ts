export type TAllowedButtonTypes =
    | 'primary'
    | 'secondary'
    | 'generic'
    | 'error'
    | 'custom'

export interface IButtonProps {
    title?: string
    type?: TAllowedButtonTypes
    icon?: string
    iconLocation?: 'left' | 'right'
    onClick?: () => void
    showLoading?: boolean
    /**
     * When true, onClick runs synchronously instead of inside startTransition.
     * Use for back/navigation actions that unmount Suspense trees (e.g. Stripe),
     * where a deferred transition can leave the previous step visible and the
     * button stuck in a loading state.
     */
    immediate?: boolean
    disabled?: boolean
    classes?: string
    styles?: Record<string, string>
    href?: string
    target?: string
    tooltip?: string
}
