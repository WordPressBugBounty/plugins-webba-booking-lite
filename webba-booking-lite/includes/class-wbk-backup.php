<?php

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Creates, stores, and restores Webba Booking zip backups.
 */
class WBK_Backup
{
    const FORMAT_VERSION = 1;
    const PLUGIN_KEY = "webba-booking";
    const OPTION_SCHEDULE = "wbk_backup_schedule";
    const CRON_HOOK = "wbk_backup_cron";
    const BATCH_SIZE = 500;
    const MAX_ROW_BYTES = 8388608;

    /**
     * Table suffixes created by WBK_Model, without the database prefix.
     *
     * @var string[]
     */
    const TABLES = [
        "wbk_days_on_off",
        "wbk_locked_time_slots",
        "wbk_services",
        "wbk_service_categories",
        "wbk_email_templates",
        "wbk_appointments",
        "wbk_connected_calendars",
        "wbk_coupons",
        "wbk_gift_cards",
        "wbk_package_products",
        "wbk_customer_packages",
        "wbk_pricing_rules",
        "wbk_locations",
        "wbk_extras",
        "wbk_units",
        "wbk_staff_members",
        "wbk_ai_tasks",
        "wbk_push_subscriptions",
        "wbk_zapier_deliveries",
        "wbk_slot_wait_list",
    ];

    /**
     * Attachment columns stored with each backup.
     *
     * @var array<string, string[]>
     */
    const IMAGE_COLUMNS = [
        "wbk_services" => ["image"],
        "wbk_extras" => ["image"],
        "wbk_units" => ["image"],
        "wbk_staff_members" => ["photo"],
    ];

    /**
     * Saved automatic backup intervals.
     *
     * @var string[]
     */
    const SCHEDULES = ["daily", "weekly", "monthly", "quarterly"];

    /**
     * Register cron, REST routes, and the saved schedule.
     */
    public static function init(): void
    {
        add_filter("cron_schedules", [self::class, "register_cron_schedules"]);
        add_action(self::CRON_HOOK, [self::class, "run_scheduled_backup"]);
        add_action("init", [self::class, "ensure_schedule"]);
        add_action("rest_api_init", [self::class, "register_routes"]);
    }

    /**
     * Add 30-day and 90-day cron intervals.
     *
     * @param array<string, array<string, mixed>> $schedules
     * @return array<string, array<string, mixed>>
     */
    public static function register_cron_schedules($schedules)
    {
        $schedules["wbk_backup_monthly"] = [
            "interval" => 30 * DAY_IN_SECONDS,
            "display" => __("Every 30 days", "webba-booking-lite"),
        ];
        $schedules["wbk_backup_quarterly"] = [
            "interval" => 90 * DAY_IN_SECONDS,
            "display" => __("Every 3 months", "webba-booking-lite"),
        ];

        return $schedules;
    }

    /**
     * Keep the cron hook aligned with the saved schedule.
     */
    public static function ensure_schedule(): void
    {
        self::apply_schedule(self::get_schedule());
    }

    /**
     * Create an automatic backup when the cron hook runs.
     */
    public static function run_scheduled_backup(): void
    {
        if (self::get_schedule() === "") {
            return;
        }

        try {
            self::create_backup("auto");
        } catch (Exception $exception) {
            error_log("Webba backup cron failed: " . $exception->getMessage());
        }
    }

    /**
     * Register backup management routes.
     */
    public static function register_routes(): void
    {
        $file_pattern =
            'webba-backup-\\d{8}-\\d{6}-(?:manual|auto|upload)(?:-\\d+)?\\.zip';

        register_rest_route("wbk/v2", "/backups/", [
            [
                "methods" => "GET",
                "callback" => [self::class, "handle_list"],
                "permission_callback" => [self::class, "rest_permission"],
            ],
            [
                "methods" => "POST",
                "callback" => [self::class, "handle_create"],
                "permission_callback" => [self::class, "rest_permission"],
            ],
        ]);

        register_rest_route("wbk/v2", "/backups/schedule", [
            "methods" => "POST",
            "callback" => [self::class, "handle_schedule"],
            "permission_callback" => [self::class, "rest_permission"],
        ]);

        register_rest_route("wbk/v2", "/backups/upload", [
            "methods" => "POST",
            "callback" => [self::class, "handle_upload"],
            "permission_callback" => [self::class, "rest_permission"],
        ]);

        register_rest_route("wbk/v2", "/backups/(?P<file>" . $file_pattern . ")", [
            "methods" => "DELETE",
            "callback" => [self::class, "handle_delete"],
            "permission_callback" => [self::class, "rest_permission"],
        ]);

        register_rest_route("wbk/v2", "/backups/(?P<file>" . $file_pattern . ")/download", [
            "methods" => "GET",
            "callback" => [self::class, "handle_download"],
            "permission_callback" => [self::class, "rest_permission"],
        ]);

        register_rest_route("wbk/v2", "/backups/(?P<file>" . $file_pattern . ")/restore", [
            "methods" => "POST",
            "callback" => [self::class, "handle_restore"],
            "permission_callback" => [self::class, "rest_permission"],
        ]);
    }

    /**
     * Allow only administrators to manage backups.
     *
     * @return bool
     */
    public static function rest_permission(): bool
    {
        return current_user_can("manage_options");
    }

    /**
     * List stored backups and the current schedule.
     *
     * @return WP_REST_Response
     */
    public static function handle_list()
    {
        return new WP_REST_Response(self::get_state(), 200);
    }

    /**
     * Create a manual backup.
     *
     * @return WP_REST_Response
     */
    public static function handle_create($request)
    {
        $params = $request->get_json_params();
        $tag = "";

        if (is_array($params) && isset($params["tag"])) {
            $tag = (string) $params["tag"];
        }

        try {
            $backup = self::create_backup("manual", $tag);
        } catch (Exception $exception) {
            return self::error_response($exception->getMessage(), 500);
        }

        return new WP_REST_Response(
            [
                "success" => true,
                "message" => __("Backup created.", "webba-booking-lite"),
                "backup" => $backup,
            ],
            200,
        );
    }

    /**
     * Save the automatic backup interval and reschedule cron.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function handle_schedule($request)
    {
        $params = $request->get_json_params();
        $schedule = "";

        if (is_array($params) && isset($params["schedule"])) {
            $schedule = (string) $params["schedule"];
        }

        if ($schedule !== "" && !in_array($schedule, self::SCHEDULES, true)) {
            return self::error_response(
                __("Choose a valid backup schedule.", "webba-booking-lite"),
                400,
            );
        }

        update_option(self::OPTION_SCHEDULE, $schedule);
        self::apply_schedule($schedule);

        $next_run = wp_next_scheduled(self::CRON_HOOK);

        return new WP_REST_Response(
            [
                "success" => true,
                "message" => __("Backup schedule saved.", "webba-booking-lite"),
                "schedule" => $schedule,
                "next_run" => $next_run ? (int) $next_run : null,
            ],
            200,
        );
    }

    /**
     * Store an uploaded Webba backup zip.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function handle_upload($request)
    {
        $files = $request->get_file_params();

        if (!isset($files["file"]) || !is_array($files["file"])) {
            return self::error_response(
                __("Choose a zip file to upload.", "webba-booking-lite"),
                400,
            );
        }

        $file = $files["file"];
        $upload_error = isset($file["error"]) ? (int) $file["error"] : UPLOAD_ERR_NO_FILE;

        if ($upload_error !== UPLOAD_ERR_OK) {
            return self::error_response(
                __("The backup could not be uploaded.", "webba-booking-lite"),
                400,
            );
        }

        $original_name = isset($file["name"]) ? (string) $file["name"] : "";
        $temporary_path = isset($file["tmp_name"]) ? (string) $file["tmp_name"] : "";

        if (!preg_match("/\\.zip$/i", $original_name) || !is_uploaded_file($temporary_path)) {
            return self::error_response(
                __("Upload a .zip backup file.", "webba-booking-lite"),
                400,
            );
        }

        try {
            $backup = self::with_lock(function () use ($temporary_path) {
                self::assert_backup_archive($temporary_path);
                $directory = self::ensure_directory();
                $filename = self::build_filename("upload");
                $destination = $directory . "/" . $filename;

                if (!copy($temporary_path, $destination)) {
                    throw new Exception(
                        __("Could not store the uploaded backup.", "webba-booking-lite"),
                    );
                }

                return self::describe_file($destination);
            });
        } catch (Exception $exception) {
            return self::error_response($exception->getMessage(), 400);
        }

        return new WP_REST_Response(
            [
                "success" => true,
                "message" => __("Backup uploaded.", "webba-booking-lite"),
                "backup" => $backup,
            ],
            200,
        );
    }

    /**
     * Delete one backup file.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function handle_delete($request)
    {
        $path = self::resolve_backup_path((string) $request["file"]);

        if ($path === null) {
            return self::error_response(__("Backup not found.", "webba-booking-lite"), 404);
        }

        if (!unlink($path)) {
            return self::error_response(
                __("Could not delete the backup.", "webba-booking-lite"),
                500,
            );
        }

        return new WP_REST_Response(
            [
                "success" => true,
                "message" => __("Backup deleted.", "webba-booking-lite"),
            ],
            200,
        );
    }

    /**
     * Stream a backup zip to the browser.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|void
     */
    public static function handle_download($request)
    {
        $path = self::resolve_backup_path((string) $request["file"]);

        if ($path === null) {
            return self::error_response(__("Backup not found.", "webba-booking-lite"), 404);
        }

        nocache_headers();
        header("Content-Type: application/zip");
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header("Content-Length: " . (string) filesize($path));
        header("X-Content-Type-Options: nosniff");

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        readfile($path);
        exit();
    }

    /**
     * Restore a backup for Pro sites.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function handle_restore($request)
    {
        if (!self::is_pro_user()) {
            return self::error_response(
                __("Restoring a backup is available in the Pro version.", "webba-booking-lite"),
                403,
            );
        }

        try {
            $result = self::restore_backup((string) $request["file"]);
        } catch (Exception $exception) {
            return self::error_response($exception->getMessage(), 500);
        }

        return new WP_REST_Response($result, 200);
    }

    /**
     * Create a backup zip and return its list item.
     *
     * @param string $source manual, auto, or upload.
     * @param string $tag Optional title shown in the backup list.
     * @return array<string, mixed>
     * @throws Exception
     */
    public static function create_backup(string $source, string $tag = ""): array
    {
        $tag = self::sanitize_tag($tag);

        return self::with_lock(function () use ($source, $tag) {
            return self::write_backup($source, $tag);
        });
    }

    /**
     * Replace plugin data with a stored backup.
     *
     * A safety backup is written first. If the import fails, that copy is applied again.
     *
     * @param string $filename
     * @return array<string, mixed>
     * @throws Exception
     */
    public static function restore_backup(string $filename): array
    {
        if (!self::is_pro_user()) {
            throw new Exception(
                __("Restoring a backup is available in the Pro version.", "webba-booking-lite"),
            );
        }

        return self::with_lock(function () use ($filename) {
            $warnings = [];
            $safety_file = "";
            $staging = self::prepare_import($filename);

            try {
                $safety = self::write_backup("manual");
                $safety_file = (string) $safety["file"];
                $warnings = self::import_staging($staging);
            } catch (Exception $exception) {
                if ($safety_file !== "") {
                    self::recover_from_safety_backup($safety_file, $exception);
                }

                throw $exception;
            } finally {
                self::remove_directory($staging);
            }

            return [
                "success" => true,
                "message" => self::restore_message($warnings),
                "safety_backup" => $safety_file,
                "warnings" => $warnings,
            ];
        });
    }

    /**
     * Current schedule, next run, plan flag, and backup list.
     *
     * @return array<string, mixed>
     */
    public static function get_state(): array
    {
        $next_run = wp_next_scheduled(self::CRON_HOOK);

        return [
            "backups" => self::list_backups(),
            "schedule" => self::get_schedule(),
            "next_run" => $next_run ? (int) $next_run : null,
            "is_pro" => self::is_pro_user(),
        ];
    }

    /**
     * Saved schedule, or an empty string when automatic backups are off.
     *
     * @return string
     */
    public static function get_schedule(): string
    {
        $schedule = get_option(self::OPTION_SCHEDULE, "");

        if (!is_string($schedule) || !in_array($schedule, self::SCHEDULES, true)) {
            return "";
        }

        return $schedule;
    }

    /**
     * Backup directory under wp-content/webba-exports/backup.
     *
     * @return string
     * @throws Exception
     */
    public static function ensure_directory(): string
    {
        $directory = WP_CONTENT_DIR . "/webba-exports/backup";

        if (!wp_mkdir_p($directory)) {
            throw new Exception(
                __("Could not create the backup folder.", "webba-booking-lite"),
            );
        }

        $index_file = $directory . "/index.php";
        if (!file_exists($index_file)) {
            file_put_contents($index_file, "<?php\n// Silence is golden.\n");
        }

        $htaccess_file = $directory . "/.htaccess";
        if (!file_exists($htaccess_file)) {
            $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n";
            $rules .= "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n";
            file_put_contents($htaccess_file, $rules);
        }

        return $directory;
    }

    /**
     * Replace cron with the given schedule. An empty schedule clears the hook.
     *
     * @param string $schedule
     */
    private static function apply_schedule(string $schedule): void
    {
        $interval = self::interval_for_schedule($schedule);
        $event = function_exists("wp_get_scheduled_event")
            ? wp_get_scheduled_event(self::CRON_HOOK)
            : false;

        if ($interval === "") {
            if (wp_next_scheduled(self::CRON_HOOK)) {
                wp_clear_scheduled_hook(self::CRON_HOOK);
            }
            return;
        }

        if (is_object($event) && isset($event->schedule) && $event->schedule === $interval) {
            return;
        }

        wp_clear_scheduled_hook(self::CRON_HOOK);
        wp_schedule_event(time() + MINUTE_IN_SECONDS, $interval, self::CRON_HOOK);
    }

    /**
     * WordPress cron interval name for a saved schedule.
     *
     * @param string $schedule
     * @return string
     */
    private static function interval_for_schedule(string $schedule): string
    {
        switch ($schedule) {
            case "daily":
                return "daily";
            case "weekly":
                return "weekly";
            case "monthly":
                return "wbk_backup_monthly";
            case "quarterly":
                return "wbk_backup_quarterly";
            default:
                return "";
        }
    }

    /**
     * Run a callback while holding the backup lock.
     *
     * @param callable $callback
     * @return mixed
     * @throws Exception
     */
    private static function with_lock(callable $callback)
    {
        $directory = self::ensure_directory();
        $handle = fopen($directory . "/.lock", "c");

        if ($handle === false) {
            throw new Exception(
                __("Could not lock the backup folder.", "webba-booking-lite"),
            );
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            throw new Exception(
                __("Another backup is already running.", "webba-booking-lite"),
            );
        }

        try {
            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Write a new zip from the current database.
     *
     * @param string $source
     * @param string $tag
     * @return array<string, mixed>
     * @throws Exception
     */
    private static function write_backup(string $source, string $tag = ""): array
    {
        if (!in_array($source, ["manual", "auto", "upload"], true)) {
            throw new Exception(__("Unknown backup type.", "webba-booking-lite"));
        }

        self::extend_time_limit();

        $directory = self::ensure_directory();
        $staging = self::make_temp_directory();
        $temporary_zip = "";

        try {
            wp_mkdir_p($staging . "/tables");
            wp_mkdir_p($staging . "/images");

            $images = [];
            $tables = [];

            foreach (self::TABLES as $table_suffix) {
                if (!WBK_Model_Utils::table_exists($table_suffix)) {
                    continue;
                }

                self::export_table($table_suffix, $staging, $images);
                $tables[] = $table_suffix;
            }

            $created_at = gmdate("c");
            $schedule = self::get_schedule();

            self::write_json($staging . "/options.json", self::export_options());
            self::write_json($staging . "/manifest.json", [
                "format" => self::FORMAT_VERSION,
                "plugin" => self::PLUGIN_KEY,
                "plugin_version" => WP_WEBBA_BOOKING__VERSION,
                "created_at" => $created_at,
                "source" => $source,
                "tag" => $tag,
                "site_url" => get_site_url(),
                "schedule" => $schedule,
                "tables" => $tables,
                "images" => $images,
            ]);

            $filename = self::build_filename($source);
            $temporary_zip = $directory . "/." . wp_generate_password(12, false) . ".zip";
            self::zip_directory($staging, $temporary_zip);

            $final_path = $directory . "/" . $filename;
            if (!rename($temporary_zip, $final_path)) {
                throw new Exception(
                    __("Could not save the backup archive.", "webba-booking-lite"),
                );
            }

            $temporary_zip = "";

            if (self::read_zip_text($final_path, "manifest.json") === null) {
                unlink($final_path);
                throw new Exception(
                    __("The backup archive could not be read back.", "webba-booking-lite"),
                );
            }

            return [
                "file" => $filename,
                "created_at" => $created_at,
                "source" => $source,
                "tag" => $tag,
                "plugin_version" => WP_WEBBA_BOOKING__VERSION,
                "size" => (int) filesize($final_path),
            ];
        } finally {
            if ($temporary_zip !== "" && file_exists($temporary_zip)) {
                unlink($temporary_zip);
            }
            self::remove_directory($staging);
        }
    }

    /**
     * Export one table to JSONL and copy its attachment files.
     *
     * @param string $table_suffix
     * @param string $staging
     * @param array<int, array<string, mixed>> $images
     * @throws Exception
     */
    private static function export_table(string $table_suffix, string $staging, array &$images): void
    {
        global $wpdb;

        $table = self::prefixed_table($table_suffix);
        $columns = self::get_table_columns($table);
        $image_columns = [];

        if (isset(self::IMAGE_COLUMNS[$table_suffix])) {
            foreach (self::IMAGE_COLUMNS[$table_suffix] as $column) {
                if (in_array($column, $columns, true)) {
                    $image_columns[] = $column;
                }
            }
        }

        $handle = fopen($staging . "/tables/" . $table_suffix . ".jsonl", "w");
        if ($handle === false) {
            throw new Exception(__("Could not write the backup file.", "webba-booking-lite"));
        }

        $copied_files = [];
        $offset = 0;

        try {
            do {
                $rows = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM `{$table}` LIMIT %d OFFSET %d",
                        self::BATCH_SIZE,
                        $offset,
                    ),
                    ARRAY_A,
                );

                if (!is_array($rows)) {
                    throw new Exception(
                        sprintf(
                            /* translators: %s: table name */
                            __("Could not read %s.", "webba-booking-lite"),
                            $table_suffix,
                        ),
                    );
                }

                foreach ($rows as $row) {
                    $encoded = wp_json_encode(
                        $row,
                        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
                    );

                    if (!is_string($encoded)) {
                        throw new Exception(
                            __("Could not encode a database row.", "webba-booking-lite"),
                        );
                    }

                    fwrite($handle, $encoded . "\n");
                    self::collect_row_images(
                        $table_suffix,
                        $row,
                        $image_columns,
                        $staging,
                        $images,
                        $copied_files,
                    );
                }

                $row_count = count($rows);
                $offset += self::BATCH_SIZE;
            } while ($row_count === self::BATCH_SIZE);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Copy attachment files referenced by one row.
     *
     * @param string $table_suffix
     * @param array<string, mixed> $row
     * @param string[] $image_columns
     * @param string $staging
     * @param array<int, array<string, mixed>> $images
     * @param array<int, string> $copied_files
     */
    private static function collect_row_images(
        string $table_suffix,
        array $row,
        array $image_columns,
        string $staging,
        array &$images,
        array &$copied_files
    ): void {
        $row_id = isset($row["id"]) ? (int) $row["id"] : 0;

        foreach ($image_columns as $column) {
            if (!isset($row[$column]) || $row[$column] === null) {
                continue;
            }

            $raw_value = trim((string) $row[$column]);
            if ($raw_value === "" || !ctype_digit($raw_value)) {
                continue;
            }

            $attachment_id = (int) $raw_value;
            if ($attachment_id <= 0) {
                continue;
            }

            if (!isset($copied_files[$attachment_id])) {
                $relative_file = self::copy_attachment_into_staging(
                    $attachment_id,
                    $staging,
                );
                if ($relative_file === null) {
                    continue;
                }
                $copied_files[$attachment_id] = $relative_file;
            }

            $images[] = [
                "table" => $table_suffix,
                "column" => $column,
                "row_id" => $row_id,
                "attachment_id" => $attachment_id,
                "file" => $copied_files[$attachment_id],
                "mime" => (string) get_post_mime_type($attachment_id),
                "filename" => basename($copied_files[$attachment_id]),
            ];
        }
    }

    /**
     * Copy one media file into the staging images folder.
     *
     * @param int $attachment_id
     * @param string $staging
     * @return string|null Relative path inside the archive.
     */
    private static function copy_attachment_into_staging(int $attachment_id, string $staging): ?string
    {
        $attachment = get_post($attachment_id);
        if (!$attachment instanceof WP_Post || $attachment->post_type !== "attachment") {
            return null;
        }

        $source_path = get_attached_file($attachment_id);
        if (!is_string($source_path) || $source_path === "" || !is_readable($source_path)) {
            return null;
        }

        $filename = self::safe_image_filename(basename($source_path));
        $relative_file = "images/" . $attachment_id . "-" . $filename;

        if (!copy($source_path, $staging . "/" . $relative_file)) {
            return null;
        }

        return $relative_file;
    }

    /**
     * Snapshot every option registered on the Webba settings screen.
     *
     * @return array<string, array{exists: bool, value: mixed}>
     * @throws Exception
     */
    private static function export_options(): array
    {
        global $wpdb;

        $options = [];

        foreach (self::registered_option_slugs() as $slug) {
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
                    $slug,
                ),
            );

            if ($row === null) {
                $options[$slug] = [
                    "exists" => false,
                    "value" => null,
                ];
                continue;
            }

            $options[$slug] = [
                "exists" => true,
                "value" => maybe_unserialize($row->option_value),
            ];
        }

        return $options;
    }

    /**
     * Option slugs registered by the backend options screen.
     *
     * @return string[]
     * @throws Exception
     */
    private static function registered_option_slugs(): array
    {
        global $wp_settings_fields;

        if (!self::ensure_settings_fields()) {
            throw new Exception(
                __("Plugin settings could not be loaded for the backup.", "webba-booking-lite"),
            );
        }

        $slugs = [];

        foreach ($wp_settings_fields["wbk-options"] as $section_fields) {
            if (!is_array($section_fields)) {
                continue;
            }

            foreach ($section_fields as $field) {
                if (!isset($field["id"]) || !is_string($field["id"])) {
                    continue;
                }

                $slug = $field["id"];
                if (!preg_match("/^[A-Za-z0-9_]+$/", $slug) || $slug === "wbk_db_prefix") {
                    continue;
                }

                if (
                    class_exists("WBK_Options_Processor") &&
                    WBK_Options_Processor::is_non_persistent_field($field)
                ) {
                    continue;
                }

                $slugs[$slug] = $slug;
            }
        }

        return array_values($slugs);
    }

    /**
     * Load the settings registry when this request has not opened the options screen.
     *
     * @return bool
     */
    private static function ensure_settings_fields(): bool
    {
        global $wp_settings_fields;

        if (
            isset($wp_settings_fields["wbk-options"]) &&
            is_array($wp_settings_fields["wbk-options"])
        ) {
            return true;
        }

        try {
            if (!function_exists("add_settings_section")) {
                require_once ABSPATH . "wp-admin/includes/template.php";
            }

            if (!class_exists("WBK_Backend_Options")) {
                return false;
            }

            $backend_options = new WBK_Backend_Options();
            $backend_options->initSettings();
        } catch (Throwable $throwable) {
            return false;
        }

        return isset($wp_settings_fields["wbk-options"]) &&
            is_array($wp_settings_fields["wbk-options"]);
    }

    /**
     * Extract and validate a backup before any data is changed.
     *
     * @param string $filename
     * @return string Staging directory.
     * @throws Exception
     */
    private static function prepare_import(string $filename): string
    {
        $path = self::resolve_backup_path($filename);
        if ($path === null) {
            throw new Exception(__("Backup not found.", "webba-booking-lite"));
        }

        self::assert_backup_archive($path);
        $staging = self::make_temp_directory();

        try {
            self::extract_zip($path, $staging);
            self::assert_manifest(self::read_manifest_file($staging . "/manifest.json"));

            if (!is_file($staging . "/options.json")) {
                throw new Exception(
                    __("The backup is missing its settings file.", "webba-booking-lite"),
                );
            }
        } catch (Exception $exception) {
            self::remove_directory($staging);
            throw $exception;
        }

        return $staging;
    }

    /**
     * Import an extracted backup.
     *
     * @param string $staging
     * @return string[] Warnings that did not stop the restore.
     * @throws Exception
     */
    private static function import_staging(string $staging): array
    {
        self::extend_time_limit();

        $manifest = self::read_manifest_file($staging . "/manifest.json");
        self::assert_manifest($manifest);

        $warnings = [];
        $tables = isset($manifest["tables"]) && is_array($manifest["tables"])
            ? $manifest["tables"]
            : [];

        foreach ($tables as $table_suffix) {
            if (!is_string($table_suffix) || !in_array($table_suffix, self::TABLES, true)) {
                throw new Exception(
                    __("The backup contains an unknown table.", "webba-booking-lite"),
                );
            }

            if (!WBK_Model_Utils::table_exists($table_suffix)) {
                $warnings[] = sprintf(
                    /* translators: %s: table name */
                    __("Skipped %s because that table does not exist on this site.", "webba-booking-lite"),
                    $table_suffix,
                );
                continue;
            }

            $table_file = $staging . "/tables/" . $table_suffix . ".jsonl";
            if (!is_file($table_file)) {
                throw new Exception(
                    sprintf(
                        /* translators: %s: table name */
                        __("The backup is missing data for %s.", "webba-booking-lite"),
                        $table_suffix,
                    ),
                );
            }

            self::replace_table($table_suffix, $table_file);
        }

        self::import_options($staging . "/options.json");
        self::reschedule_daily_event();
        self::import_schedule($manifest);

        $images = isset($manifest["images"]) && is_array($manifest["images"])
            ? $manifest["images"]
            : [];
        $warnings = array_merge($warnings, self::restore_images($images, $staging));

        return $warnings;
    }

    /**
     * Delete current rows and insert the backed up rows.
     *
     * @param string $table_suffix
     * @param string $table_file
     * @throws Exception
     */
    private static function replace_table(string $table_suffix, string $table_file): void
    {
        global $wpdb;

        $table = self::prefixed_table($table_suffix);
        $allowed_columns = array_fill_keys(self::get_table_columns($table), true);
        $handle = fopen($table_file, "r");

        if ($handle === false) {
            throw new Exception(
                sprintf(
                    /* translators: %s: table name */
                    __("Could not read data for %s.", "webba-booking-lite"),
                    $table_suffix,
                ),
            );
        }

        $wpdb->query("START TRANSACTION");

        if ($wpdb->query("DELETE FROM `{$table}`") === false) {
            $wpdb->query("ROLLBACK");
            fclose($handle);
            throw new Exception(
                sprintf(
                    /* translators: %s: table name */
                    __("Could not clear %s.", "webba-booking-lite"),
                    $table_suffix,
                ),
            );
        }

        try {
            while (!feof($handle)) {
                $line = stream_get_line($handle, self::MAX_ROW_BYTES, "\n");
                if ($line === false) {
                    break;
                }

                if (strlen($line) === self::MAX_ROW_BYTES) {
                    throw new Exception(
                        __("A backup row is too large to restore.", "webba-booking-lite"),
                    );
                }

                $line = trim($line);
                if ($line === "") {
                    continue;
                }

                $row = json_decode($line, true);
                if (!is_array($row)) {
                    throw new Exception(
                        sprintf(
                            /* translators: %s: table name */
                            __("A row in %s could not be read.", "webba-booking-lite"),
                            $table_suffix,
                        ),
                    );
                }

                $data = self::row_for_insert($row, $allowed_columns);
                if ($data === []) {
                    continue;
                }

                if ($wpdb->insert($table, $data) === false) {
                    throw new Exception(
                        sprintf(
                            /* translators: 1: table name, 2: database error */
                            __("Could not restore a row in %1\$s. %2\$s", "webba-booking-lite"),
                            $table_suffix,
                            (string) $wpdb->last_error,
                        ),
                    );
                }
            }
        } catch (Exception $exception) {
            $wpdb->query("ROLLBACK");
            fclose($handle);
            throw $exception;
        }

        fclose($handle);
        $wpdb->query("COMMIT");

        if (isset($allowed_columns["id"])) {
            $max_id = (int) $wpdb->get_var("SELECT MAX(id) FROM `{$table}`");
            $next_id = max(1, $max_id + 1);
            $wpdb->query("ALTER TABLE `{$table}` AUTO_INCREMENT = {$next_id}");
        }
    }

    /**
     * Keep only columns that exist on the current table.
     *
     * @param array<string, mixed> $row
     * @param array<string, bool> $allowed_columns
     * @return array<string, mixed>
     */
    private static function row_for_insert(array $row, array $allowed_columns): array
    {
        $data = [];

        foreach ($row as $column => $value) {
            if (!is_string($column) || !isset($allowed_columns[$column])) {
                continue;
            }

            if (!preg_match("/^[A-Za-z0-9_]+$/", $column)) {
                continue;
            }

            if (is_array($value) || is_object($value)) {
                $encoded = wp_json_encode($value);
                $value = is_string($encoded) ? $encoded : "";
            }

            $data[$column] = $value;
        }

        return $data;
    }

    /**
     * Restore registered plugin options from options.json.
     *
     * @param string $options_file
     * @throws Exception
     */
    private static function import_options(string $options_file): void
    {
        $raw = file_get_contents($options_file);
        $options = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($options)) {
            throw new Exception(
                __("The backup settings file could not be read.", "webba-booking-lite"),
            );
        }

        $allowed = array_fill_keys(self::registered_option_slugs(), true);

        foreach ($options as $slug => $entry) {
            if (!is_string($slug) || !isset($allowed[$slug]) || !is_array($entry)) {
                continue;
            }

            if (!empty($entry["exists"])) {
                if (!array_key_exists("value", $entry)) {
                    continue;
                }

                update_option($slug, $entry["value"]);
                continue;
            }

            delete_option($slug);
        }
    }

    /**
     * Reapply the schedule stored in the backup manifest.
     *
     * @param array<string, mixed> $manifest
     */
    private static function import_schedule(array $manifest): void
    {
        if (!isset($manifest["schedule"]) || !is_string($manifest["schedule"])) {
            return;
        }

        $schedule = in_array($manifest["schedule"], self::SCHEDULES, true)
            ? $manifest["schedule"]
            : "";

        update_option(self::OPTION_SCHEDULE, $schedule);
        self::apply_schedule($schedule);
    }

    /**
     * Rebuild the daily email cron from the restored option values.
     */
    private static function reschedule_daily_event(): void
    {
        $timezone = get_option("wbk_timezone", "UTC");
        if (!is_string($timezone) || $timezone === "") {
            $timezone = "UTC";
        }

        date_default_timezone_set($timezone);
        $time_correction = intval(get_option("wbk_email_admin_daily_time", "68400"));
        $timestamp = strtotime("today midnight") + $time_correction;

        if ($timestamp < time()) {
            $timestamp += 86400;
        }

        wp_clear_scheduled_hook("wbk_daily_event");
        wp_schedule_event($timestamp, "daily", "wbk_daily_event");
        date_default_timezone_set("UTC");
    }

    /**
     * Restore attachment files that are no longer in the media library.
     *
     * @param array<int, mixed> $images
     * @param string $staging
     * @return string[]
     */
    private static function restore_images(array $images, string $staging): array
    {
        $warnings = [];
        $resolved_ids = [];

        foreach ($images as $image) {
            if (!is_array($image)) {
                continue;
            }

            $old_id = isset($image["attachment_id"]) ? (int) $image["attachment_id"] : 0;
            if ($old_id <= 0) {
                continue;
            }

            if (!isset($resolved_ids[$old_id])) {
                $resolved_ids[$old_id] = self::resolve_restored_attachment(
                    $image,
                    $staging,
                    $warnings,
                );
            }

            $new_id = $resolved_ids[$old_id];
            if ($new_id > 0 && $new_id !== $old_id) {
                self::update_image_column($image, $new_id, $warnings);
            }
        }

        return $warnings;
    }

    /**
     * Keep, repair, or recreate one attachment.
     *
     * @param array<string, mixed> $image
     * @param string $staging
     * @param string[] $warnings
     * @return int Attachment id to store, or 0 when the file could not be restored.
     */
    private static function resolve_restored_attachment(
        array $image,
        string $staging,
        array &$warnings
    ): int {
        $old_id = (int) $image["attachment_id"];
        $attachment = get_post($old_id);
        $attachment_exists =
            $attachment instanceof WP_Post && $attachment->post_type === "attachment";
        $attached_path = $attachment_exists ? (string) get_attached_file($old_id) : "";
        $file_exists = $attached_path !== "" && file_exists($attached_path);

        if ($attachment_exists && $file_exists) {
            return $old_id;
        }

        $source_path = self::extracted_image_file(
            $staging,
            isset($image["file"]) ? (string) $image["file"] : "",
        );

        if ($source_path === null) {
            $warnings[] = sprintf(
                /* translators: %d: attachment id */
                __("Image %d was missing from the backup.", "webba-booking-lite"),
                $old_id,
            );
            return $attachment_exists ? $old_id : 0;
        }

        if ($attachment_exists) {
            self::replace_attachment_file($old_id, $attached_path, $source_path, $image);
            return $old_id;
        }

        return self::create_attachment_from_file($source_path, $image, $warnings);
    }

    /**
     * Put a backed up file back on an attachment whose file is gone.
     *
     * @param int $attachment_id
     * @param string $attached_path
     * @param string $source_path
     * @param array<string, mixed> $image
     */
    private static function replace_attachment_file(
        int $attachment_id,
        string $attached_path,
        string $source_path,
        array $image
    ): void {
        self::load_media_libraries();

        if ($attached_path === "") {
            $uploads = wp_upload_dir();
            $filename = self::image_filename($image, $source_path);
            $attached_path =
                trailingslashit($uploads["path"]) .
                wp_unique_filename($uploads["path"], $filename);
        }

        wp_mkdir_p(dirname($attached_path));
        copy($source_path, $attached_path);
        update_attached_file($attachment_id, $attached_path);

        $metadata = wp_generate_attachment_metadata($attachment_id, $attached_path);
        if (!is_wp_error($metadata)) {
            wp_update_attachment_metadata($attachment_id, $metadata);
        }
    }

    /**
     * Create a new media attachment from a backed up image.
     *
     * @param string $source_path
     * @param array<string, mixed> $image
     * @param string[] $warnings
     * @return int
     */
    private static function create_attachment_from_file(
        string $source_path,
        array $image,
        array &$warnings
    ): int {
        self::load_media_libraries();

        $filename = self::image_filename($image, $source_path);
        $temporary_path = wp_tempnam($filename);

        if (!is_string($temporary_path) || !copy($source_path, $temporary_path)) {
            $warnings[] = sprintf(
                /* translators: %s: file name */
                __("Could not restore the image %s.", "webba-booking-lite"),
                $filename,
            );
            return 0;
        }

        $attachment_id = media_handle_sideload(
            [
                "name" => $filename,
                "tmp_name" => $temporary_path,
            ],
            0,
            null,
            [
                "post_title" => sanitize_text_field(pathinfo($filename, PATHINFO_FILENAME)),
            ],
        );

        if (is_wp_error($attachment_id)) {
            if (file_exists($temporary_path)) {
                unlink($temporary_path);
            }

            $warnings[] = $attachment_id->get_error_message();
            return 0;
        }

        return (int) $attachment_id;
    }

    /**
     * Point a restored row at a newly created attachment.
     *
     * @param array<string, mixed> $image
     * @param int $attachment_id
     * @param string[] $warnings
     */
    private static function update_image_column(
        array $image,
        int $attachment_id,
        array &$warnings
    ): void {
        global $wpdb;

        $table_suffix = isset($image["table"]) ? (string) $image["table"] : "";
        $column = isset($image["column"]) ? (string) $image["column"] : "";
        $row_id = isset($image["row_id"]) ? (int) $image["row_id"] : 0;

        if (
            $row_id <= 0 ||
            !isset(self::IMAGE_COLUMNS[$table_suffix]) ||
            !in_array($column, self::IMAGE_COLUMNS[$table_suffix], true) ||
            !WBK_Model_Utils::table_exists($table_suffix)
        ) {
            return;
        }

        $updated = $wpdb->update(
            self::prefixed_table($table_suffix),
            [$column => (string) $attachment_id],
            ["id" => $row_id],
            ["%s"],
            ["%d"],
        );

        if ($updated === false) {
            $warnings[] = sprintf(
                /* translators: 1: table name, 2: row id */
                __("Could not update the image on %1\$s row %2\$d.", "webba-booking-lite"),
                $table_suffix,
                $row_id,
            );
        }
    }

    /**
     * Put the pre-restore snapshot back after a failed import.
     *
     * @param string $filename
     * @param Exception $original_exception
     * @throws Exception
     */
    private static function recover_from_safety_backup(
        string $filename,
        Exception $original_exception
    ): void {
        $staging = null;

        try {
            $staging = self::prepare_import($filename);
            self::import_staging($staging);
        } catch (Exception $rollback_exception) {
            throw new Exception(
                sprintf(
                    /* translators: 1: backup file name, 2: original error */
                    __(
                        "Restore failed, and the recovery backup %1\$s could not be applied. %2\$s",
                        "webba-booking-lite",
                    ),
                    $filename,
                    $original_exception->getMessage(),
                ),
            );
        } finally {
            if (is_string($staging)) {
                self::remove_directory($staging);
            }
        }

        throw new Exception(
            sprintf(
                /* translators: %s: original error */
                __(
                    "Restore failed. Your previous data was put back. %s",
                    "webba-booking-lite",
                ),
                $original_exception->getMessage(),
            ),
        );
    }

    /**
     * User-facing restore result.
     *
     * @param string[] $warnings
     * @return string
     */
    private static function restore_message(array $warnings): string
    {
        $message = __(
            "Backup restored. A safety copy of the previous data was saved.",
            "webba-booking-lite",
        );

        if ($warnings === []) {
            return $message;
        }

        return $message .
            " " .
            __("Some images or tables could not be fully restored.", "webba-booking-lite");
    }

    /**
     * Reject archives that are not Webba backups or contain unsafe paths.
     *
     * @param string $zip_path
     * @throws Exception
     */
    private static function assert_backup_archive(string $zip_path): void
    {
        $entries = self::list_zip_entries($zip_path);

        foreach ($entries as $entry) {
            if (!self::is_allowed_zip_entry($entry)) {
                throw new Exception(
                    __("The backup archive contains an unsupported file.", "webba-booking-lite"),
                );
            }
        }

        $manifest_raw = self::read_zip_text($zip_path, "manifest.json");
        if ($manifest_raw === null) {
            throw new Exception(
                __("This zip is not a Webba Booking backup.", "webba-booking-lite"),
            );
        }

        $manifest = json_decode($manifest_raw, true);
        if (!is_array($manifest)) {
            throw new Exception(
                __("This zip is not a Webba Booking backup.", "webba-booking-lite"),
            );
        }

        self::assert_manifest($manifest);
    }

    /**
     * Require the manifest shape written by this plugin.
     *
     * @param mixed $manifest
     * @throws Exception
     */
    private static function assert_manifest($manifest): void
    {
        if (
            !is_array($manifest) ||
            (int) ($manifest["format"] ?? 0) !== self::FORMAT_VERSION ||
            ($manifest["plugin"] ?? "") !== self::PLUGIN_KEY ||
            !isset($manifest["tables"]) ||
            !is_array($manifest["tables"])
        ) {
            throw new Exception(
                __("This zip is not a Webba Booking backup.", "webba-booking-lite"),
            );
        }
    }

    /**
     * Read manifest.json from an extracted folder.
     *
     * @param string $path
     * @return array<string, mixed>
     * @throws Exception
     */
    private static function read_manifest_file(string $path): array
    {
        $raw = is_file($path) ? file_get_contents($path) : false;
        $manifest = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($manifest)) {
            throw new Exception(
                __("This zip is not a Webba Booking backup.", "webba-booking-lite"),
            );
        }

        return $manifest;
    }

    /**
     * Zip entry names this plugin is allowed to extract.
     *
     * @param string $entry
     * @return bool
     */
    private static function is_allowed_zip_entry(string $entry): bool
    {
        $entry = str_replace("\\", "/", $entry);

        if (strpos($entry, "./") === 0) {
            $entry = substr($entry, 2);
        }

        if (
            $entry === "" ||
            strpos($entry, "../") !== false ||
            strpos($entry, "/..") !== false ||
            $entry === ".."
        ) {
            return false;
        }

        if ($entry[0] === "/" || preg_match("/^[A-Za-z]:/", $entry)) {
            return false;
        }

        if ($entry === "tables" || $entry === "images" || $entry === "tables/" || $entry === "images/") {
            return true;
        }

        return (bool) preg_match(
            "#^(manifest\\.json|options\\.json|tables/[a-z0-9_]+\\.jsonl|images/[A-Za-z0-9._-]+)$#",
            $entry,
        );
    }

    /**
     * Names of every entry in a zip.
     *
     * @param string $zip_path
     * @return string[]
     * @throws Exception
     */
    private static function list_zip_entries(string $zip_path): array
    {
        if (class_exists("ZipArchive")) {
            $zip = new ZipArchive();
            if ($zip->open($zip_path) !== true) {
                throw new Exception(
                    __("The file is not a valid zip archive.", "webba-booking-lite"),
                );
            }

            $entries = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                if (is_string($name)) {
                    $entries[] = $name;
                }
            }

            $zip->close();
            return $entries;
        }

        $archive = self::open_pclzip($zip_path);
        $listed = $archive->listContent();

        if (!is_array($listed)) {
            throw new Exception(
                __("The file is not a valid zip archive.", "webba-booking-lite"),
            );
        }

        $entries = [];
        foreach ($listed as $item) {
            if (isset($item["filename"]) && is_string($item["filename"])) {
                $entries[] = $item["filename"];
            }
        }

        return $entries;
    }

    /**
     * Read one text entry from a zip.
     *
     * @param string $zip_path
     * @param string $entry
     * @return string|null
     */
    private static function read_zip_text(string $zip_path, string $entry): ?string
    {
        if (class_exists("ZipArchive")) {
            $zip = new ZipArchive();
            if ($zip->open($zip_path) !== true) {
                return null;
            }

            $contents = $zip->getFromName($entry);
            $zip->close();

            return is_string($contents) ? $contents : null;
        }

        $archive = self::open_pclzip($zip_path);
        $extracted = $archive->extract(
            PCLZIP_OPT_BY_NAME,
            $entry,
            PCLZIP_OPT_EXTRACT_AS_STRING,
        );

        if (!is_array($extracted) || !isset($extracted[0]["content"])) {
            return null;
        }

        return is_string($extracted[0]["content"]) ? $extracted[0]["content"] : null;
    }

    /**
     * Extract a validated zip into a directory.
     *
     * @param string $zip_path
     * @param string $destination
     * @throws Exception
     */
    private static function extract_zip(string $zip_path, string $destination): void
    {
        self::assert_backup_archive($zip_path);

        if (class_exists("ZipArchive")) {
            $zip = new ZipArchive();
            $opened = $zip->open($zip_path) === true;
            $extracted = $opened && $zip->extractTo($destination);

            if ($opened) {
                $zip->close();
            }

            if (!$extracted) {
                throw new Exception(
                    __("Could not extract the backup.", "webba-booking-lite"),
                );
            }

            return;
        }

        $archive = self::open_pclzip($zip_path);
        $result = $archive->extract(PCLZIP_OPT_PATH, $destination);

        if ($result === 0) {
            throw new Exception(__("Could not extract the backup.", "webba-booking-lite"));
        }
    }

    /**
     * Create a zip from a staging directory.
     *
     * @param string $source_dir
     * @param string $zip_path
     * @throws Exception
     */
    private static function zip_directory(string $source_dir, string $zip_path): void
    {
        $source_dir = rtrim($source_dir, "/\\");

        if (class_exists("ZipArchive")) {
            $zip = new ZipArchive();
            if ($zip->open($zip_path, ZipArchive::CREATE) !== true) {
                throw new Exception(
                    __("Could not create the backup archive.", "webba-booking-lite"),
                );
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source_dir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST,
            );

            foreach ($iterator as $file) {
                $file_path = $file->getPathname();
                $relative = substr($file_path, strlen($source_dir) + 1);
                $relative = str_replace("\\", "/", $relative);

                if ($file->isDir()) {
                    $zip->addEmptyDir($relative);
                    continue;
                }

                if (!$zip->addFile($file_path, $relative)) {
                    $zip->close();
                    throw new Exception(
                        __("Could not create the backup archive.", "webba-booking-lite"),
                    );
                }
            }

            if (!$zip->close()) {
                throw new Exception(
                    __("Could not create the backup archive.", "webba-booking-lite"),
                );
            }

            return;
        }

        $archive = self::open_pclzip($zip_path);
        $result = $archive->create($source_dir, PCLZIP_OPT_REMOVE_PATH, $source_dir);

        if ($result === 0) {
            throw new Exception(
                __("Could not create the backup archive.", "webba-booking-lite"),
            );
        }
    }

    /**
     * Open a PclZip archive.
     *
     * @param string $zip_path
     * @return PclZip
     */
    private static function open_pclzip(string $zip_path)
    {
        require_once ABSPATH . "wp-admin/includes/class-pclzip.php";

        return new PclZip($zip_path);
    }

    /**
     * Load WordPress media helpers used while restoring images.
     */
    private static function load_media_libraries(): void
    {
        require_once ABSPATH . "wp-admin/includes/file.php";
        require_once ABSPATH . "wp-admin/includes/media.php";
        require_once ABSPATH . "wp-admin/includes/image.php";
    }

    /**
     * Resolved path of an image entry inside an extracted backup.
     *
     * @param string $staging
     * @param string $relative_file
     * @return string|null
     */
    private static function extracted_image_file(string $staging, string $relative_file): ?string
    {
        $relative_file = str_replace("\\", "/", $relative_file);

        if (!preg_match("#^images/[A-Za-z0-9._-]+$#", $relative_file)) {
            return null;
        }

        $images_dir = realpath($staging . "/images");
        $file_path = realpath($staging . "/" . $relative_file);

        if ($images_dir === false || $file_path === false || !is_file($file_path)) {
            return null;
        }

        if (strpos($file_path, $images_dir . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        return $file_path;
    }

    /**
     * Backup files stored in the backup folder, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function list_backups(): array
    {
        $directory = self::ensure_directory();
        $paths = glob($directory . "/webba-backup-*.zip");

        if (!is_array($paths)) {
            return [];
        }

        usort(
            $paths,
            static function ($left, $right) {
                return filemtime($right) <=> filemtime($left);
            },
        );

        $backups = [];

        foreach ($paths as $path) {
            if (!self::is_backup_filename(basename($path))) {
                continue;
            }

            $item = self::describe_file($path);
            if ($item !== null) {
                $backups[] = $item;
            }
        }

        return $backups;
    }

    /**
     * List metadata for one stored zip.
     *
     * @param string $path
     * @return array<string, mixed>|null
     */
    private static function describe_file(string $path): ?array
    {
        $filename = basename($path);
        if (!self::is_backup_filename($filename) || !is_file($path)) {
            return null;
        }

        $source = self::source_from_filename($filename);
        $created_at = gmdate("c", (int) filemtime($path));
        $plugin_version = "";
        $tag = "";
        $manifest_raw = self::read_zip_text($path, "manifest.json");
        $manifest = is_string($manifest_raw) ? json_decode($manifest_raw, true) : null;

        if (is_array($manifest)) {
            if (isset($manifest["created_at"]) && is_string($manifest["created_at"])) {
                $created_at = $manifest["created_at"];
            }
            if (isset($manifest["plugin_version"]) && is_string($manifest["plugin_version"])) {
                $plugin_version = $manifest["plugin_version"];
            }
            if (isset($manifest["tag"]) && is_string($manifest["tag"])) {
                $tag = self::sanitize_tag($manifest["tag"]);
            }
        }

        return [
            "file" => $filename,
            "created_at" => $created_at,
            "source" => $source,
            "tag" => $tag,
            "plugin_version" => $plugin_version,
            "size" => (int) filesize($path),
        ];
    }

    /**
     * Absolute path for a backup filename inside the backup folder.
     *
     * @param string $filename
     * @return string|null
     */
    private static function resolve_backup_path(string $filename): ?string
    {
        $filename = basename($filename);
        if (!self::is_backup_filename($filename)) {
            return null;
        }

        try {
            $directory = self::ensure_directory();
        } catch (Exception $exception) {
            return null;
        }

        $path = $directory . "/" . $filename;
        $real_directory = realpath($directory);
        $real_path = realpath($path);

        if ($real_directory === false || $real_path === false || !is_file($real_path)) {
            return null;
        }

        if (strpos($real_path, $real_directory . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        return $real_path;
    }

    /**
     * Whether a filename matches the backup naming pattern.
     *
     * @param string $filename
     * @return bool
     */
    private static function is_backup_filename(string $filename): bool
    {
        return (bool) preg_match(
            "/^webba-backup-\\d{8}-\\d{6}-(manual|auto|upload)(?:-\\d+)?\\.zip$/",
            $filename,
        );
    }

    /**
     * Source token stored in the file name.
     *
     * @param string $filename
     * @return string
     */
    private static function source_from_filename(string $filename): string
    {
        if (preg_match("/-(manual|auto|upload)(?:-\\d+)?\\.zip$/", $filename, $matches)) {
            return $matches[1];
        }

        return "manual";
    }

    /**
     * Next unused backup filename for a source.
     *
     * @param string $source
     * @return string
     * @throws Exception
     */
    private static function build_filename(string $source): string
    {
        $directory = self::ensure_directory();
        $stamp = gmdate("Ymd-His");
        $filename = "webba-backup-{$stamp}-{$source}.zip";
        $index = 2;

        while (file_exists($directory . "/" . $filename)) {
            $filename = "webba-backup-{$stamp}-{$source}-{$index}.zip";
            $index++;
        }

        return $filename;
    }

    /**
     * Prefixed table name after checking both parts are safe identifiers.
     *
     * @param string $table_suffix
     * @return string
     * @throws Exception
     */
    private static function prefixed_table(string $table_suffix): string
    {
        if (!in_array($table_suffix, self::TABLES, true)) {
            throw new Exception(__("Unknown Webba table.", "webba-booking-lite"));
        }

        $prefix = WBK_Model_Utils::get_db_prefix();
        if (!is_string($prefix) || !preg_match("/^[A-Za-z0-9_]+$/", $prefix)) {
            throw new Exception(
                __("The database prefix is not valid for backup.", "webba-booking-lite"),
            );
        }

        return $prefix . $table_suffix;
    }

    /**
     * Column names for a known Webba table.
     *
     * @param string $table
     * @return string[]
     */
    private static function get_table_columns(string $table): array
    {
        global $wpdb;

        $rows = $wpdb->get_results("SHOW COLUMNS FROM `{$table}`", ARRAY_A);
        $columns = [];

        if (!is_array($rows)) {
            return $columns;
        }

        foreach ($rows as $row) {
            if (!isset($row["Field"]) || !is_string($row["Field"])) {
                continue;
            }

            if (preg_match("/^[A-Za-z0-9_]+$/", $row["Field"])) {
                $columns[] = $row["Field"];
            }
        }

        return $columns;
    }

    /**
     * Write a JSON document to disk.
     *
     * @param string $path
     * @param mixed $data
     * @throws Exception
     */
    private static function write_json(string $path, $data): void
    {
        $encoded = wp_json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT,
        );

        if (!is_string($encoded) || file_put_contents($path, $encoded) === false) {
            throw new Exception(__("Could not write the backup file.", "webba-booking-lite"));
        }
    }

    /**
     * Create a private temporary directory.
     *
     * @return string
     * @throws Exception
     */
    private static function make_temp_directory(): string
    {
        $directory =
            trailingslashit(get_temp_dir()) . "wbk-backup-" . wp_generate_password(12, false);

        if (!wp_mkdir_p($directory)) {
            throw new Exception(
                __("Could not create a temporary folder for the backup.", "webba-booking-lite"),
            );
        }

        return $directory;
    }

    /**
     * Delete a directory and its contents.
     *
     * @param string $directory
     */
    private static function remove_directory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === "." || $item === "..") {
                continue;
            }

            $path = $directory . "/" . $item;
            if (is_dir($path)) {
                self::remove_directory($path);
                continue;
            }

            unlink($path);
        }

        rmdir($directory);
    }

    /**
     * Keep a backup title short and plain.
     *
     * @param string $tag
     * @return string
     */
    private static function sanitize_tag(string $tag): string
    {
        $tag = sanitize_text_field($tag);
        $collapsed = preg_replace("/\s+/", " ", $tag);
        $tag = trim(is_string($collapsed) ? $collapsed : $tag);

        if (function_exists("mb_substr")) {
            return mb_substr($tag, 0, 80);
        }

        return substr($tag, 0, 80);
    }

    /**
     * File name safe to store inside the archive images folder.
     *
     * @param string $filename
     * @return string
     */
    private static function safe_image_filename(string $filename): string
    {
        $safe = sanitize_file_name($filename);
        $safe = preg_replace("/[^A-Za-z0-9._-]/", "", $safe);

        if (!is_string($safe) || $safe === "" || $safe === "." || $safe === "..") {
            return "file";
        }

        return $safe;
    }

    /**
     * Preferred file name for an image being restored.
     *
     * @param array<string, mixed> $image
     * @param string $source_path
     * @return string
     */
    private static function image_filename(array $image, string $source_path): string
    {
        if (isset($image["filename"]) && is_string($image["filename"]) && $image["filename"] !== "") {
            return self::safe_image_filename($image["filename"]);
        }

        return self::safe_image_filename(basename($source_path));
    }

    /**
     * Whether the site can restore backups.
     *
     * @return bool
     */
    private static function is_pro_user(): bool
    {
        if (!function_exists("wbk_fs")) {
            return false;
        }

        $freemius = wbk_fs();
        if (!is_object($freemius) || !method_exists($freemius, "is_free_plan")) {
            return false;
        }

        return !$freemius->is_free_plan();
    }

    /**
     * Allow a long backup or restore to finish.
     */
    private static function extend_time_limit(): void
    {
        if (function_exists("set_time_limit")) {
            set_time_limit(0);
        }
    }

    /**
     * JSON error response.
     *
     * @param string $message
     * @param int $status
     * @return WP_REST_Response
     */
    private static function error_response(string $message, int $status)
    {
        return new WP_REST_Response(
            [
                "success" => false,
                "message" => $message,
            ],
            $status,
        );
    }
}
