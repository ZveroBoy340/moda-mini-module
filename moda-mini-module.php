<?php
/**
 * Plugin Name: Moda Mini Module
 * Description: Custom tables, REST API, admin UI, and seed tooling for Moda.
 * Version: 1.0.0
 * Author: Vsevolod Rozhman
 * Text Domain: moda-mini-module
 */

if (! defined('ABSPATH')) {
    exit;
}

define('MODA_PLUGIN_FILE', __FILE__);
define('MODA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MODA_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MODA_PLUGIN_VERSION', '1.0.0');

require_once MODA_PLUGIN_DIR . 'includes/class-moda-database.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-activator.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-stylists-repository.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-celebrities-repository.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-reps-repository.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-rest-api.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-admin.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-cli-seeder.php';
require_once MODA_PLUGIN_DIR . 'includes/class-moda-plugin.php';

function moda_run_plugin()
{
    $plugin = new Moda_Plugin(MODA_PLUGIN_FILE);
    $plugin->run();
}

moda_run_plugin();
