<?php

declare(strict_types=1);

/**
 * Minimal Gravity Forms stubs for unit tests and static analysis.
 */
if (! class_exists('GFForms')) {
    class GFForms
    {
        public static bool $addonFrameworkIncluded = false;

        public static function include_addon_framework(): void
        {
            self::$addonFrameworkIncluded = true;
        }
    }
}

if (! class_exists('GFAddOn')) {
    abstract class GFAddOn
    {
        /** @var list<string> */
        public static array $registered = [];

        /** @var array<string, mixed> */
        public static array $settings = [];

        protected $_slug;
        protected $_version;
        protected $_min_gravityforms_version;
        protected $_path;
        protected $_full_path;
        protected $_title;
        protected $_short_title;
        protected $_capabilities_settings_page;

        public static function register($class, $overrides = null): void
        {
            self::$registered[] = $class;
        }

        /**
         * @return array<string, mixed>|false
         */
        public function get_plugin_settings()
        {
            return self::$settings;
        }

        /**
         * @return mixed
         */
        public function get_plugin_setting($setting_name)
        {
            return self::$settings[$setting_name] ?? null;
        }
    }
}
