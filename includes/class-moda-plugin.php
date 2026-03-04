<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Plugin
{
    /**
     * @var string
     */
    protected $plugin_file;

    /**
     * @var Moda_Database
     */
    protected $database;

    /**
     * @var Moda_Activator
     */
    protected $activator;

    /**
     * @var Moda_Stylists_Repository
     */
    protected $stylists;

    /**
     * @var Moda_Celebrities_Repository
     */
    protected $celebrities;

    /**
     * @var Moda_Reps_Repository
     */
    protected $reps;

    /**
     * @var Moda_REST_API
     */
    protected $rest_api;

    /**
     * @var Moda_Admin
     */
    protected $admin;

    /**
     * @var Moda_CLI_Seeder
     */
    protected $cli_seeder;

    public function __construct($plugin_file)
    {
        $this->plugin_file = $plugin_file;
        $this->database    = new Moda_Database();
        $this->activator   = new Moda_Activator($this->plugin_file, $this->database);
        $this->stylists    = new Moda_Stylists_Repository($this->database);
        $this->celebrities = new Moda_Celebrities_Repository($this->database);
        $this->reps        = new Moda_Reps_Repository($this->database);
        $this->rest_api    = new Moda_REST_API($this->stylists, $this->celebrities, $this->reps);
        $this->admin       = new Moda_Admin($this->stylists, $this->celebrities, $this->reps);
        $this->cli_seeder  = new Moda_CLI_Seeder($this->database);

        add_action('plugins_loaded', array($this, 'maybe_upgrade'));
    }

    public function run()
    {
        return;
    }

    public function maybe_upgrade()
    {
        $installed_version = get_option('moda_plugin_version');

        if ($installed_version !== MODA_PLUGIN_VERSION) {
            $this->database->create_tables();
            update_option('moda_plugin_version', MODA_PLUGIN_VERSION);
        }
    }
}
