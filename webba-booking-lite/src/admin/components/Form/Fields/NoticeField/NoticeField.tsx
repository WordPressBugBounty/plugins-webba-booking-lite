import classNames from 'classnames'
import { proxy, useSnapshot } from 'valtio'
import { FormComponentConstructor } from '../../lib/types'
import { FormFieldMisc } from '../../types'
import { usePreset } from '../../../../hooks/usePreset'
import { useForm } from '../../lib/FormProvider'
import { minutesToText } from '../../../WebbaDataTable/utils'
import infoIcon from '../../../../../../public/images/info-blue.svg'
import './NoticeField.scss'

const emptyDurationProxy = proxy({ value: '' as string | number })

export const createNoticeField: FormComponentConstructor<any> = () => {
    return ({ misc }) => {
        const form = useForm()
        const { settings } = usePreset() as {
            settings?: { show_booked_slots?: boolean }
        }
        const isWarning =
            misc?.sub_type === 'warning' ||
            readNoticeVariant(misc?.options) === 'warning'

        const durationSource =
            form.fields?.duration?.value ?? emptyDurationProxy
        const durationSnap = useSnapshot(durationSource)
        const durationMinutes = Number(
            durationSnap?.value ?? form.defaultValue?.duration ?? 0
        )

        if (
            misc?.requires_show_booked_slots &&
            settings?.show_booked_slots !== false
        ) {
            return null
        }

        let content = String(misc?.tooltip || '')
        if (misc?.interpolate_duration) {
            const durationLabel =
                Number.isFinite(durationMinutes) && durationMinutes > 0
                    ? minutesToText(durationMinutes, {
                          h: 'h',
                          min: 'min',
                          d: 'd',
                      })
                    : '—'
            content = content.replace(/#duration/g, durationLabel)
        }

        return (
            <div
                className={classNames('wbk_noticeField', {
                    'wbk_noticeField--warning': isWarning,
                })}
            >
                <img src={infoIcon} className="wbk_noticeField__icon" alt="" />
                <div className="wbk_noticeField__content">
                    <div
                        dangerouslySetInnerHTML={{
                            __html: content,
                        }}
                    />
                </div>
            </div>
        )
    }
}

function readNoticeVariant(options: FormFieldMisc['options']): string | undefined {
    if (!options || typeof options !== 'object' || Array.isArray(options)) {
        return undefined
    }

    if (!('variant' in options)) {
        return undefined
    }

    const variant = options.variant
    return typeof variant === 'string' ? variant : undefined
}
