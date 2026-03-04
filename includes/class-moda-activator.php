<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Activator
{
    /**
     * @var string
     */
    protected $plugin_file;

    /**
     * @var Moda_Database
     */
    protected $database;

    public function __construct($plugin_file, Moda_Database $database)
    {
        $this->plugin_file = $plugin_file;
        $this->database    = $database;

        register_activation_hook($this->plugin_file, array($this, 'activate'));
    }

    public function activate()
    {
        $this->database->create_tables();
        update_option('moda_plugin_version', MODA_PLUGIN_VERSION);
    }
}
