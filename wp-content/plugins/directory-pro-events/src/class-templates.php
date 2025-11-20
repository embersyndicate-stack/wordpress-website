<?php

declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

class Templates {
    private static ?Templates $instance = null;

    public static function instance(): Templates {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter('single_template', [$this, 'maybe_use_single_template']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_single_assets']);
    }

    public static function locate_template(string $file) {
        $theme_file = get_stylesheet_directory() . '/dpro-events/' . $file;
        if (file_exists($theme_file)) {
            return $theme_file;
        }
        $parent_theme = get_template_directory() . '/dpro-events/' . $file;
        if (file_exists($parent_theme)) {
            return $parent_theme;
        }
        $plugin_file = trailingslashit(DPRO_EVENTS_DIR) . 'templates/' . $file;
        if (file_exists($plugin_file)) {
            return $plugin_file;
        }
        return false;
    }

    public function maybe_use_single_template($template) {
        if (!is_singular('dpro_event')) {
            return $template;
        }
        $custom = self::locate_template('single-event.php');
        return $custom ?: $template;
    }

    public function enqueue_single_assets(): void {
        if (!is_singular('dpro_event')) {
            return;
        }

        if (class_exists(__NAMESPACE__ . '\\Shortcodes')) {
            $shortcodes = Shortcodes::instance();
            if (method_exists($shortcodes, 'register_assets')) {
                $shortcodes->register_assets();
            }
            if (method_exists($shortcodes, 'enqueue_checkout_assets')) {
                $shortcodes->enqueue_checkout_assets();
            }
        }

        if (!wp_style_is('dpro-single-event', 'enqueued')) {
            wp_enqueue_style('dpro-single-event');
        }
        if (!wp_style_is('dpro-events-frontend', 'enqueued')) {
            wp_enqueue_style('dpro-events-frontend');
        }
        if (!wp_script_is('dpro-checkout', 'enqueued')) {
            wp_enqueue_script('dpro-checkout');
        }
    }
}
