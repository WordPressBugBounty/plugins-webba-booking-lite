import { Editor } from "@tinymce/tinymce-react";
import { InitOptions } from "@tinymce/tinymce-react/lib/cjs/main/ts/components/Editor";
import { FormFieldProps } from "../../types";
import { __ } from "@wordpress/i18n";
import { Label } from "../Label/Label";
import { useMemo, useRef, useState } from "react";
import "./../GenericFormField/GenericFormField.scss";
import { FormComponentConstructor } from "../../lib/types";
import { useField } from "../../lib/hooks/useField";
import { useShowValidation } from "../../lib/FormProvider";
import classNames from "classnames";
import { useTheme } from "../../../../providers/ThemeProvider/ThemeProvider";

const placeHolders: Record<"name" | "text" | "content", string | ((editor: any) => string)>[] = [
  {
    name: "wbk_service_name_button",
    text: __("Service Name", "webba-booking-lite"),
    content: "#service_name",
  },
  {
    name: "wbk_category_names_button",
    text: __("Category names", "webba-booking-lite"),
    content: "#category_names",
  },
  {
    name: "wbk_customer_name_button",
    text: __("Customer Name", "webba-booking-lite"),
    content: "#customer_name",
  },
  {
    name: "wbk_booking_order_button",
    text: __("Booking order", "webba-booking-lite"),
    content: "#booking_order",
  },
  {
    name: "wbk_appointment_day_button",
    text: __("Booking date", "webba-booking-lite"),
    content: "#appointment_day",
  },
  {
    name: "wbk_appointment_time_button",
    text: __("Booking time", "webba-booking-lite"),
    content: "#appointment_time",
  },
  {
    name: "wbk_appointment_local_day_button",
    text: __("Booking local date", "webba-booking-lite"),
    content: "#appointment_local_date",
  },
  {
    name: "wbk_appointment_local_time_button",
    text: __("Booking local time", "webba-booking-lite"),
    content: "#appointment_local_time",
  },
  {
    name: "wbk_appointment_id_button",
    text: __("Appointment ID", "webba-booking-lite"),
    content: "#appointment_id",
  },
  {
    name: "wbk_booking_id_qr_button",
    text: __("Booking ID QR code", "webba-booking-lite"),
    content: "#booking_id_qr",
  },
  {
    name: "wbk_token_qr_button",
    text: __("Token QR code", "webba-booking-lite"),
    content: "#token_qr",
  },
  {
    name: "wbk_customer_phone_button",
    text: __("Customer phone", "webba-booking-lite"),
    content: "#customer_phone",
  },
  {
    name: "wbk_customer_email_button",
    text: __("Customer email", "webba-booking-lite"),
    content: "#customer_email",
  },
  {
    name: "wbk_customer_comment_button",
    text: __("Customer comment", "webba-booking-lite"),
    content: "#customer_comment",
  },
  {
    name: "wbk_customer_custom_button",
    text: __("Custom data", "webba-booking-lite"),
    content: "#customer_custom",
  },
  {
    name: 'wbk_staff_member',
    text: __("Staff member", "webba-booking-lite"),
    content: "#staff_member",
  },
  {
    name: "wbk_items_count",
    text: __("Items count", "webba-booking-lite"),
    content: "#items_count",
  },
  {
    name: "wbk_booking_extras",
    text: __("Booking extras", "webba-booking-lite"),
    content: "#extras",
  },
  {
    name: "wbk_total_amount",
    text: __("Total amount", "webba-booking-lite"),
    content: "#total_amount",
  },
  {
    name: "wbk_deposit_amount",
    text: __("Deposit amount", "webba-booking-lite"),
    content: "#deposit_amount",
  },
  {
    name: "wbk_remaining_amount",
    text: __("Remaining amount", "webba-booking-lite"),
    content: "#remaining_amount",
  },
  {
    name: "wbk_service_fees",
    text: __("Service fees", "webba-booking-lite"),
    content: "#service_fees",
  },
  {
    name: "wbk_payment_method",
    text: __("Payment method", "webba-booking-lite"),
    content: "#payment_method",
  },
  {
    name: "wbk_payment_link",
    text: __("Payment link", "webba-booking-lite"),
    content: "#payment_link",
  },
  {
    name: "wbk_cancel_link",
    text: __("Cancel link", "webba-booking-lite"),
    content: "#cancel_link",
  },
  {
    name: "wbk_tomorrow_agenda",
    text: __("Agenda for tomorrow", "webba-booking-lite"),
    content: "#tomorrow_agenda",
  },
  {
    name: "wbk_group_customer",
    text: __("Group customer name", "webba-booking-lite"),
    content: "#group_customer_name",
  },
  {
    name: "wbk_admin_cancel_link",
    text: __("Administrator cancel link", "webba-booking-lite"),
    content: "#admin_cancel_link",
  },
  {
    name: "wbk_admin_approve_link",
    text: __("Administrator approval link", "webba-booking-lite"),
    content: "#admin_approve_link",
  },
  {
    name: "wbk_customer_ggcl_link",
    text: __("Customer Google Calendar link", "webba-booking-lite"),
    content: "#add_event_link",
  },
  {
    name: "wbk_time_range",
    text: __("Booking time range", "webba-booking-lite"),
    content: "#time_range",
  },
  {
    name: "wbk_daily_date_range",
    text: __("Daily date range", "webba-booking-lite"),
    content: "#daily_date_range",
  },
  {
    name: "wbk_user_email_button",
    text: __("User email (account)", "webba-booking-lite"),
    content: "#user_email",
  },
  {
    name: "wbk_user_pass_button",
    text: __("User password (account)", "webba-booking-lite"),
    content: "#user_pass",
  },
  {
    name: "wbk_google_meet_link",
    text: __("Google Meet link", "webba-booking-lite"),
    content: "#google_meet_link",
  },
  {
    name: "wbk_site_url",
    text: __("Site URL", "webba-booking-lite"),
    content: "#site_url",
  },
  {
    name: "wbk_site_name",
    text: __("Site name", "webba-booking-lite"),
    content: "#site_name",
  },
  {
    name: "wbk_site_logo",
    text: __("Site logo", "webba-booking-lite"),
    content: "#site_logo",
  },
  {
    name: "wbk_gift_card_code",
    text: __("Gift card code", "webba-booking-lite"),
    content: "#gift_card_code",
  },
  {
    name: "wbk_qr_gift_code",
    text: __("Gift card QR code", "webba-booking-lite"),
    content: "#qr_gift_code",
  },
  {
    name: "wbk_gift_card_buyer_name",
    text: __("Gift card buyer name", "webba-booking-lite"),
    content: "#gift_card_buyer_name",
  },
  {
    name: "wbk_gift_card_buyer_email",
    text: __("Gift card buyer email", "webba-booking-lite"),
    content: "#gift_card_buyer_email",
  },
  {
    name: "wbk_gift_card_recipient_name",
    text: __("Gift card recipient name", "webba-booking-lite"),
    content: "#gift_card_recipient_name",
  },
  {
    name: "wbk_gift_card_recipient_email",
    text: __("Gift card recipient email", "webba-booking-lite"),
    content: "#gift_card_recipient_email",
  },
  {
    name: "wbk_gift_card_amount",
    text: __("Gift card amount", "webba-booking-lite"),
    content: "#gift_card_amount",
  },
  {
    name: "wbk_gift_card_expiration_date",
    text: __("Gift card expiration date", "webba-booking-lite"),
    content: "#gift_card_expiration_date",
  },
  {
    name: "wbk_gift_card_message",
    text: __("Gift card message", "webba-booking-lite"),
    content: "#gift_card_message",
  },
  {
    name: "wbk_gift_card_policy",
    text: __("Gift card policy", "webba-booking-lite"),
    content: "#gift_card_policy",
  },
  {
    name: "wbk_unsubscribe_link",
    text: __("Wait list unsubscribe link", "webba-booking-lite"),
    content: "#unsubscribe_link",
  },
  {
    name: "wbk_multiple_loop",
    text: __("Create loop", "webba-booking-lite"),
    content: (editor) => {
      var selected = editor.selection.getContent({
        format: "html",
      });
      selected = "[appointment_loop_start]" + selected + "[appointment_loop_end]";

      return selected;
    },
  },
];

const editorConfigs: InitOptions = {
  height: 150,
  width: "100%",
  wpautop: true,
  language: "en",
  valid_elements: "*[*]",
  formats: {
    alignleft: [
      {
        selector: "p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li",
        styles: { textAlign: "left" },
      },
      {
        selector: "img,table,dl.wp-caption",
        classes: "alignleft",
      },
    ],
    aligncenter: [
      {
        selector: "p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li",
        styles: { textAlign: "center" },
      },
      {
        selector: "img,table,dl.wp-caption",
        classes: "aligncenter",
      },
    ],
    alignright: [
      {
        selector: "p,h1,h2,h3,h4,h5,h6,td,th,div,ul,ol,li",
        styles: { textAlign: "right" },
      },
      {
        selector: "img,table,dl.wp-caption",
        classes: "alignright",
      },
    ],
    strikethrough: { inline: "del" },
  },
  relative_urls: false,
  remove_script_host: false,
  convert_urls: false,
  browser_spellcheck: true,
  fix_list_elements: true,
  entities: "38,amp,60,lt,62,gt",
  entity_encoding: "raw",
  keep_styles: true,
  paste_webkit_styles: "font-weight font-style color",
  preview_styles: "font-family font-size font-weight font-style text-decoration text-transform",
  tabfocus_elements: ":prev,:next",
  plugins: [
    "charmap hr media paste tabfocus textcolor wordpress wpeditimage wpgallery wplink wpdialogs wpview",
  ],
  external_plugins: {
    wordpress: "/wp-includes/js/tinymce/plugins/wordpress/plugin.min.js",
    wpeditimage: "/wp-includes/js/tinymce/plugins/wpeditimage/plugin.min.js",
    wpgallery: "/wp-includes/js/tinymce/plugins/wpgallery/plugin.min.js",
    wplink: "/wp-includes/js/tinymce/plugins/wplink/plugin.min.js",
    wpdialogs: "/wp-includes/js/tinymce/plugins/wpdialogs/plugin.min.js",
    wpview: "/wp-includes/js/tinymce/plugins/wpview/plugin.min.js",
  },
  resize: true,
  menubar: false,
  toolbar: [
    "formatselect forecolor underline bold italic | bullist numlist | alignleft aligncenter alignright alignjustify | spellchecker fullscreen wp_adv outdent indent blockquote hr strikethrough wp_more pastetext removeformat charmap link unlink undo redo wbk_placeholders",
  ],
  body_class: "id post-type-post post-status-publish post-format-standard",
  wpeditimage_disable_captions: false,
  wpeditimage_html5_captions: true,
  setup(editor: any) {
    let placeholderItems: Record<string, any>[] = [];
    placeHolders.map((placeholder) => {
      placeholderItems.push({
        text: placeholder.text,
        onclick: () => {
          editor.insertContent(
            typeof placeholder.content === "function"
              ? placeholder.content(editor)
              : placeholder.content
          );
        },
      });
    });

    editor.addButton("wbk_placeholders", {
      type: "menubutton",
      text: __("Webba Placeholders", "webba-booking-lite"),
      menu: placeholderItems,
    });

    editor?.addMenuItem("wbk_placeholders", {
      text: __("Webba Placeholders", "webba-booking-lite"),
      menu: placeholderItems,
      prependToContext: true,
    });
  },
  toolbar_mode: "wrap",
};

export const createEditorField: FormComponentConstructor<any> = ({ field }) => {
  return ({ name, label, misc }) => {
    const { value, setValue, errors } = useField(field);
    const [touched, setTouched] = useState(false);
    const showValidation = useShowValidation();
    const { isDarkMode } = useTheme();
    const editorId = useRef(
      `wbk-editor-${String(name).replace(/[^a-zA-Z0-9_-]/g, "_")}-${Math.random()
        .toString(36)
        .slice(2, 9)}`
    ).current;

    const isValid = !errors.length;
    const showErrors = !isValid && (touched || showValidation);
    const [firstError] = errors;
    const [isVisual, setIsVisual] = useState(true);

    const themedEditorConfigs = useMemo<InitOptions>(
      () => ({
        ...editorConfigs,
        content_style: isDarkMode
          ? "body { background-color: #32343a; color: #e5e7eb; } body a { color: #4eb0a9; }"
          : "body { background-color: #ffffff; color: #212121; }",
      }),
      [isDarkMode]
    );

    return (
      <div
        className={classNames("wbk_genericFormField__field", {
          "wbk_genericFormField__field--invalid": showErrors,
        })}
      >
        <div>
          <Label id={editorId} title={label} tooltip={misc?.tooltip} />
        </div>
        <div className="wbk_genericFormField__editorToggle">
          <div
            className={classNames("wbk_genericFormField__editorToggleButton", {
              "wbk_genericFormField__editorToggleButton--active": isVisual,
            })}
            onClick={() => setIsVisual(true)}
          >
            {__("Visual", "webba-booking-lite")}
          </div>
          <div
            className={classNames("wbk_genericFormField__editorToggleButton", {
              "wbk_genericFormField__editorToggleButton--active": !isVisual,
            })}
            onClick={() => setIsVisual(false)}
          >
            {__("Text", "webba-booking-lite")}
          </div>
        </div>
        <div
          className={classNames("wbk_genericFormField__editorShell", {
            "wbk_genericFormField__editorShell--invalid": showErrors,
          })}
        >
          {isVisual && (
            <Editor
              key={`${editorId}-${isDarkMode ? "dark" : "light"}`}
              id={editorId}
              onEditorChange={(content: string): void => setValue(content)}
              value={value}
              init={themedEditorConfigs}
              onClick={() => setTouched(true)}
            />
          )}
          {!isVisual && (
            <textarea
              className={classNames(
                "wbk_genericFormField__rawEditor",
                "wbk_genericFormField__input"
              )}
              name={name}
              id={editorId}
              onChange={(e) => setValue(e.target.value)}
              onBlur={() => setTouched(true)}
              value={value}
            />
          )}
        </div>
        {showErrors && (
          <div className="wbk_genericFormField__errorContainer">{firstError}</div>
        )}
      </div>
    );
  };
};
