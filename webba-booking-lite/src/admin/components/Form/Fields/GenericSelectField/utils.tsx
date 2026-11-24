import { dispatch, select, useDispatch, useSelect } from "@wordpress/data";
import { FormFieldMisc, IOption } from "../../types";
import { store_name } from "../../../../../store/backend";
import apiFetch from "@wordpress/api-fetch";

export const getSelectFieldOptions = (fieldName: string): IOption[] => {
  if (fieldName === "payment_method") {
    return [
      {
        label: "Woocommerce",
        value: "woocommerce",
      },
      {
        label: "Credit card",
        value: "credit_card",
      },
    ];
  }

  return [];
};

interface IOptionRequest {
  options: Record<string, string> | string;
  model: string;
  field: string;
  formData: Record<string, unknown>;
  nullValue?: string[];
  misc?: FormFieldMisc;
}

export const useOptions = ({
  options,
  field,
  model,
  formData,
  nullValue = [],
  misc,
}: IOptionRequest) => {
  const nullValues = createNullValues(nullValue);

  if (options && typeof options === "object") {
    return [...nullValues, ...formatOptions(options)];
  } else if (
    options &&
    typeof options === "string" &&
    options !== "backend" &&
    !options.startsWith("source:")
  ) {
    const modelObject = useSelect(
      // @ts-ignore
      (select) => select(store_name).getItems(options),
      []
    );

    const stateOptions = processModelOptions(model, modelObject);

    return [...nullValues, ...formatOptions(stateOptions)];
  } else if (options && typeof options === "string" && options.startsWith("source:")) {
    const source = options.split(":")[1];
    const sourceModel = options.split(":")[2];

    const modelObject = useSelect(
      // @ts-ignore
      (select) => select(store_name).getItems(sourceModel),
      [formData[source]]
    );

    const sourcedOptions = useSelect(
      (select) =>
        // @ts-ignore
        select(store_name).getSourcedOptions(model, field),
      [model, field]
    );

    let formattedSourcedOptions: string[] = [];

    try {
      formattedSourcedOptions = JSON.parse(sourcedOptions);
    } catch (e) {
      formattedSourcedOptions = sourcedOptions;
    }

    if (!Array.isArray(formattedSourcedOptions) && !isNaN(formattedSourcedOptions)) {
      formattedSourcedOptions = [formattedSourcedOptions];
    }

    formattedSourcedOptions = formattedSourcedOptions.map((item) => String(item));

    let selectedSourceEntities = modelObject.filter((item: any) =>
      Object.values(formattedSourcedOptions as any).includes(String(item.id))
    );

    if (misc?.source_filter) {
      selectedSourceEntities = selectedSourceEntities.filter((item: any) => {
        return misc?.source_filter?.every((filter: [string, string, string]) => {
          const [fieldName, operator, value] = filter;
          const itemValue = item[fieldName];

          switch (operator) {
            case "=":
              return String(itemValue) === String(value);
            case "!=":
              return String(itemValue) !== String(value);
          }
        });
      });
    }

    const selectedSourceOptions = selectedSourceEntities.map((item: any) => ({
      value: item.id,
      label: item.name,
    }));

    return [...nullValues, ...selectedSourceOptions];
  } else if (options && typeof options === "string" && options === "backend") {
    const isDependent = isDependentField(model, field);
    const stateOptions = useSelect(
      (select) =>
        // @ts-ignore
        select(store_name).getFieldOptions(model, field, formData, isDependent),
      [isDependent ? formData : null]
    );

    if (Array.isArray(stateOptions)) {
      const normalized = stateOptions.map(
        (o: { value?: string; label?: string; title?: string; is_disabled?: boolean }) => ({
          value: String(o.value ?? ""),
          label: o.label ?? o.title ?? "",
          ...(o.is_disabled !== undefined && { isDisabled: !!o.is_disabled }),
        })
      );
      return [...nullValues, ...normalized];
    }
    return [...nullValues, ...formatOptions(stateOptions || {})];
  }

  return [];
};

type OptionInput =
  | string
  | { label: string; value?: string | number; is_disabled?: boolean };

export const formatOptions = (
  options: Record<string, string> | Record<string, OptionInput> | OptionInput[]
): IOption[] => {
  const formattedOptions: IOption[] = [];

  for (const key in options) {
    if (key === "loading") {
      continue;
    }
    const raw = options[key as keyof typeof options];
    if (typeof raw === "string") {
      formattedOptions.push({ value: key, label: raw });
    } else if (raw && typeof raw === "object" && "label" in raw) {
      const optionValue =
        raw.value !== undefined && raw.value !== null ? String(raw.value) : key;
      formattedOptions.push({
        value: optionValue,
        label: raw.label,
        ...(raw.is_disabled !== undefined && { isDisabled: !!raw.is_disabled }),
      });
    }
  }

  return formattedOptions;
};

export const processModelOptions = (modelName: string, model: []) => {
  let options = {};

  model.forEach((item) => {
    options = {
      ...options,
      [item["id"] as string]: item["name"],
    };
  });

  return options;
};

const createNullValues = (nullValues: string[]) =>
  nullValues.map((nullValue, index) => ({
    value: index.toString(),
    label: nullValue,
  }));

const formHasId = (formData: Record<string, unknown>, keys: string[]) =>
  keys.some((key) => {
    const fieldValue = formData[key];
    return (
      fieldValue !== undefined &&
      fieldValue !== null &&
      fieldValue !== "" &&
      String(fieldValue) !== "0" &&
      fieldValue !== "wbk_null"
    );
  });

// static records — include appointment_* form keys so change handlers match
export const fieldConnection: Record<string, Record<string, string[]>> = {
  appointments: {
    time: ["service_id", "appointment_service_id", "day"],
    quantity: ["service_id", "appointment_service_id", "day", "time"],
    duration_virtual: ["unit_id", "appointment_unit_id", "day"],
    available_offer_virtual: [
      "unit_id",
      "appointment_unit_id",
      "day",
      "duration_virtual",
      "number_of_people",
      "appointment_number_of_people",
    ],
    location_id: [
      "staff_member_id",
      "appointment_staff_member_id",
      "service_id",
      "appointment_service_id",
      "unit_id",
      "appointment_unit_id",
    ],
    appointment_location_id: [
      "staff_member_id",
      "appointment_staff_member_id",
      "service_id",
      "appointment_service_id",
      "unit_id",
      "appointment_unit_id",
    ],
    staff_member_id: ["service_id", "appointment_service_id"],
    appointment_staff_member_id: ["service_id", "appointment_service_id"],
  },
  services: {
    google_meet_calendar: ["connected_calendars"],
  },
  connected_calendars: {
    in_provider_id: ["provider"],
  },
  settings: {
    wbk_whatsapp_phone_number_id: ["wbk_whatsapp_business_account_id"],
  },
};

export const sourcedFields: Record<string, Record<string, string[]>> = {
  services: {
    google_meet_calendar: ["connected_calendars"],
  },
};

export const isSourcedField = (model: string, field: string) => {
  if (sourcedFields[model] && sourcedFields[model][field]) {
    return true;
  }

  return false;
};

export const isFieldBelongsSource = (model: string, field: string) => {
  for (let sourceModel in sourcedFields[model]) {
    for (let sourceField in sourcedFields[model][sourceModel]) {
      if (sourcedFields[model][sourceModel][sourceField].includes(field)) {
        return true;
      }
    }
  }

  return false;
};

export const getSourceField = (model: string, field: string) => {
  for (let sourceField in sourcedFields[model]) {
    if (sourcedFields[model][sourceField].includes(field)) {
      return sourceField;
    }
  }

  return null;
};

export const getSourceModel = (model: string, field: string) => {
  for (let sourceModel in sourcedFields[model]) {
    for (let sourceField in sourcedFields[model][sourceModel]) {
      if (sourcedFields[model][sourceModel][sourceField].includes(field)) {
        return sourceModel;
      }
    }
  }

  return null;
};

export const isConnectedField = (model: string, field: string) => {
  for (let dependentField in fieldConnection[model]) {
    if (fieldConnection[model][dependentField].includes(field)) {
      return true;
    }
  }

  return false;
};

export const isDependentField = (model: string, field: string) => {
  return fieldConnection[model] && fieldConnection[model][field];
};

const formatTimestampDay = (dayValue: string) => {
  if (!/^\d{9,}$/.test(dayValue)) {
    return dayValue;
  }

  const timestamp = Number(dayValue);
  if (!Number.isFinite(timestamp)) {
    return dayValue;
  }

  // @ts-ignore
  const timezone = select(store_name).getPreset()?.settings?.timezone;
  try {
    return new Intl.DateTimeFormat("en-CA", {
      timeZone: timezone || undefined,
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    }).format(new Date(timestamp * 1000));
  } catch (error) {
    return dayValue;
  }
};

const normalizeFormDataForRequest = (formData: Record<string, string>) => {
  const normalizedFormData: Record<string, string> = { ...formData };
  if (normalizedFormData.day) {
    normalizedFormData.day = formatTimestampDay(String(normalizedFormData.day));
  }
  if (!normalizedFormData.service_id && normalizedFormData.appointment_service_id) {
    normalizedFormData.service_id = String(normalizedFormData.appointment_service_id);
  }
  if (!normalizedFormData.staff_member_id && normalizedFormData.appointment_staff_member_id) {
    normalizedFormData.staff_member_id = String(normalizedFormData.appointment_staff_member_id);
  }
  if (!normalizedFormData.unit_id && normalizedFormData.appointment_unit_id) {
    normalizedFormData.unit_id = String(normalizedFormData.appointment_unit_id);
  }
  if (!normalizedFormData.location_id && normalizedFormData.appointment_location_id) {
    normalizedFormData.location_id = String(normalizedFormData.appointment_location_id);
  }
  return normalizedFormData;
};

const mapRequestField = (formField: string) => {
  if (formField === "appointment_service_id") {
    return "service_id";
  }
  if (formField === "appointment_staff_member_id") {
    return "staff_member_id";
  }
  if (formField === "appointment_unit_id") {
    return "unit_id";
  }
  if (formField === "appointment_location_id") {
    return "location_id";
  }
  return formField;
};

const resolveRequestField = (changedField: string, dependentField: string) => {
  const mappedField = mapRequestField(changedField);

  // Backend returns unit offers from the duration_virtual branch.
  // When attendee counts change, refresh offers through that branch.
  if (
    dependentField === "available_offer_virtual" &&
    (mappedField === "number_of_people" || mappedField === "appointment_number_of_people")
  ) {
    return "duration_virtual";
  }

  return mappedField;
};

const resolveDependencyMet = (model: string, dependentField: string, formData: Record<string, string>) => {
  if (
    model === "appointments" &&
    (dependentField === "location_id" || dependentField === "appointment_location_id")
  ) {
    return (
      formHasId(formData, ["service_id", "appointment_service_id"]) ||
      formHasId(formData, ["unit_id", "appointment_unit_id"])
    );
  }
  const required = fieldConnection[model][dependentField] || [];
  for (const connectedField of required) {
    if (connectedField === "service_id" || connectedField === "appointment_service_id") {
      if (!formHasId(formData, ["service_id", "appointment_service_id"])) {
        return false;
      }
      continue;
    }
    if (connectedField === "unit_id" || connectedField === "appointment_unit_id") {
      if (!formHasId(formData, ["unit_id", "appointment_unit_id"])) {
        return false;
      }
      continue;
    }
    if (connectedField === "staff_member_id" || connectedField === "appointment_staff_member_id") {
      if (!formHasId(formData, ["staff_member_id", "appointment_staff_member_id"])) {
        return false;
      }
      continue;
    }
    if (
      connectedField === "number_of_people" ||
      connectedField === "appointment_number_of_people"
    ) {
      if (!formHasId(formData, ["number_of_people", "appointment_number_of_people"])) {
        return false;
      }
      continue;
    }
    if (!formData[connectedField]) {
      return false;
    }
  }
  return true;
};

const connectedOptionRequestVersions = new Map<string, number>();

export const fetchConnectedOptions = async (
  model: string,
  field: string,
  formData: Record<string, string>
) => {
  const dependentFields = Object.keys(fieldConnection[model] || {}).filter((dependentField) =>
    fieldConnection[model][dependentField].includes(field)
  );

  const fieldsByRequest = new Map<string, string[]>();
  for (const dependentField of dependentFields) {
    if (!resolveDependencyMet(model, dependentField, formData)) {
      continue;
    }

    const requestField =
      model === "settings"
        ? mapRequestField(dependentField)
        : resolveRequestField(field, dependentField);
    const groupedFields = fieldsByRequest.get(requestField) || [];
    groupedFields.push(dependentField);
    fieldsByRequest.set(requestField, groupedFields);
  }

  const formPayload = normalizeFormDataForRequest(formData);

  await Promise.all(
    Array.from(fieldsByRequest.entries()).map(async ([requestField, fieldsToLoad]) => {
      const versionKey = `${model}:${requestField}`;
      const version = (connectedOptionRequestVersions.get(versionKey) || 0) + 1;
      connectedOptionRequestVersions.set(versionKey, version);

      fieldsToLoad.forEach((dependentField) => {
        // @ts-ignore
        dispatch(store_name).setFieldLoading(model, dependentField, true);
      });

      try {
        const options = await apiFetch({
          path: `/wbk/v2/get-field-options/`,
          method: "POST",
          data: {
            model,
            field: requestField,
            form: formPayload,
          },
        });

        if (connectedOptionRequestVersions.get(versionKey) !== version) {
          return;
        }

        // @ts-ignore
        dispatch(store_name).setFieldOptions(model, requestField, options);
      } finally {
        if (connectedOptionRequestVersions.get(versionKey) === version) {
          fieldsToLoad.forEach((dependentField) => {
            // @ts-ignore
            dispatch(store_name).setFieldLoading(model, dependentField, false);
          });
        }
      }
    })
  );
};

export const isModelOptions = (options: string | Record<string, string>) =>
  typeof options === "string" && options !== "backend";
