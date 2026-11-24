import { useEffect, useLayoutEffect, useState } from 'react'
import DatePicker from 'react-datepicker'
import { FormFieldProps } from '../../types'
import 'react-datepicker/dist/react-datepicker.css'
import { Label } from '../Label/Label'
import { FormComponentConstructor } from '../../lib/types'
import { useField } from '../../lib/hooks/useField'
import { format, fromUnixTime } from 'date-fns'

import './DateField.scss'
import {
    fetchConnectedOptions,
    isConnectedField,
} from '../GenericSelectField/utils'
import { getFormState } from '../../lib/utils'
import { useForm, useShowValidation } from '../../lib/FormProvider'
import { toZonedTime } from 'date-fns-tz'
import { useSelect } from '@wordpress/data'
import { store_name } from '../../../../../store/backend'
import classNames from 'classnames'
import { convertToJSFormat } from '../../utils/dateTime'

export const createDateField: FormComponentConstructor<any> = ({
    field,
    fieldConfig,
}) => {
    return ({ name, label, misc }: FormFieldProps) => {
        const { settings } = useSelect(
            // @ts-ignore
            (select) => select(store_name).getPreset(),
            []
        )
        const { value, setValue, errors } = useField(field)
        const showValidation = useShowValidation()
        const [touched, setTouched] = useState(false)
        const [date, setDate] = useState<Date | null>(null)
        const [open, setOpen] = useState(false)
        const form = useForm()
        const [initialized, setInitialized] = useState(false)
        const showErrors = errors.length > 0 && (touched || showValidation)

        useLayoutEffect(() => {
            if (initialized || value === undefined || value === null || value === '') {
                return
            }

            const numericValue = Number(value)
            const timezone = settings?.timezone
            if (!Number.isNaN(numericValue) && String(value).trim() !== '' && Math.abs(numericValue) > 86400) {
                const parsed = fromUnixTime(numericValue)
                setDate(timezone ? toZonedTime(parsed, timezone) : parsed)
                setInitialized(true)
                return
            }

            if (typeof value === 'string') {
                const parsed = new Date(value)
                if (!Number.isNaN(parsed.getTime())) {
                    setDate(timezone ? toZonedTime(parsed, timezone) : parsed)
                    setInitialized(true)
                }
            }
        }, [value, initialized, settings?.timezone])

        useEffect(() => {
            if (initialized || value) {
                return
            }

            const timer = window.setTimeout(() => {
                if (fieldConfig.required) {
                    setDate(new Date())
                }
                setInitialized(true)
            }, 0)

            return () => window.clearTimeout(timer)
        }, [initialized, value, fieldConfig.required])

        useLayoutEffect(() => {
            if (!initialized) {
                return
            }

            if (date && typeof date === 'object') {
                const formatted = format(date, 'yyyy-MM-dd')
                if (value !== formatted) {
                    setValue(formatted)
                }
            } else if (date === null && !fieldConfig.required && value) {
                setValue('')
            }

            if (!isConnectedField(fieldConfig?.modelName as string, name)) {
                return
            }

            if (!date && fieldConfig.required) {
                return
            }

            fetchConnectedOptions(fieldConfig?.modelName as string, name, {
                ...getFormState(form).values,
                [name]: date ? format(date, 'yyyy-MM-dd') : '',
                id: form.defaultValue.id,
            })
        }, [date, initialized])

        return (
            <div
                className={classNames('wbk_formDateField__inputWrapper', {
                    'wbk_formDateField__inputWrapper--open': open,
                    'wbk_formDateField__inputWrapper--invalid': showErrors,
                })}
            >
                <Label title={label} id={name} tooltip={misc?.tooltip} />
                <DatePicker
                    className={classNames('wbk_formDateField__dateInput', {
                        'wbk_formDateField__dateInput--focused': open,
                    })}
                    calendarClassName="wbk_formDateField__calendar"
                    dayClassName={() => 'wbk_formDateField__day'}
                    isClearable={true}
                    closeOnScroll={true}
                    dateFormat={
                        (settings?.date_format &&
                            convertToJSFormat(settings?.date_format)) ||
                        'MMM d, yyyy'
                    }
                    selected={date}
                    onChange={(dateParam: any) => {
                        setOpen(false)
                        setTouched(true)
                        setDate(dateParam)
                    }}
                    onBlur={() => setTouched(true)}
                    open={open}
                    onClickOutside={() => setOpen(false)}
                    onInputClick={() => setOpen(true)}
                />
                {showErrors && (
                    <div className="wbk_formDateField__error">{errors[0]}</div>
                )}
            </div>
        )
    }
}
