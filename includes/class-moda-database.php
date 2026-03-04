<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Database
{
    /**
     * @var wpdb
     */
    protected $wpdb;

    /**
     * @var array
     */
    protected $tables = array();

    public function __construct()
    {
        global $wpdb;

        $this->wpdb = $wpdb;
        $prefix     = $wpdb->prefix;

        $this->tables = array(
            'stylists'          => $prefix . 'moda_stylists',
            'celebrities'       => $prefix . 'moda_celebrities',
            'stylist_celebrity' => $prefix . 'moda_stylist_celebrity',
            'stylist_reps'      => $prefix . 'moda_stylist_reps',
        );
    }

    public function get_wpdb()
    {
        return $this->wpdb;
    }

    public function get_tables()
    {
        return $this->tables;
    }

    public function current_time()
    {
        return current_time('mysql');
    }

    public function create_tables()
    {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $this->wpdb->get_charset_collate();

        $stylists_sql = "CREATE TABLE {$this->tables['stylists']} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            full_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NULL,
            phone VARCHAR(100) NULL,
            instagram VARCHAR(255) NULL,
            website VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_full_name (full_name(191)),
            KEY idx_updated_at (updated_at)
        ) {$charset_collate};";

        $celebrities_sql = "CREATE TABLE {$this->tables['celebrities']} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            full_name VARCHAR(255) NOT NULL,
            industry VARCHAR(191) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_full_name (full_name(191)),
            KEY idx_industry (industry)
        ) {$charset_collate};";

        $links_sql = "CREATE TABLE {$this->tables['stylist_celebrity']} (
            stylist_id BIGINT(20) UNSIGNED NOT NULL,
            celebrity_id BIGINT(20) UNSIGNED NOT NULL,
            notes VARCHAR(255) NULL,
            UNIQUE KEY uniq_stylist_celebrity (stylist_id, celebrity_id),
            KEY idx_celebrity_stylist (celebrity_id, stylist_id)
        ) {$charset_collate};";

        $reps_sql = "CREATE TABLE {$this->tables['stylist_reps']} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            stylist_id BIGINT(20) UNSIGNED NOT NULL,
            rep_name VARCHAR(255) NOT NULL,
            company VARCHAR(255) NULL,
            rep_email VARCHAR(255) NULL,
            rep_phone VARCHAR(100) NULL,
            territory VARCHAR(100) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_stylist_id (stylist_id),
            KEY idx_rep_name (rep_name(191))
        ) {$charset_collate};";

        dbDelta($stylists_sql);
        dbDelta($celebrities_sql);
        dbDelta($links_sql);
        dbDelta($reps_sql);

        $this->maybe_add_fulltext_index($this->tables['stylists'], 'ft_full_name', 'full_name');
        $this->maybe_add_fulltext_index($this->tables['celebrities'], 'ft_full_name', 'full_name');
    }

    protected function maybe_add_fulltext_index($table, $index_name, $column)
    {
        $has_index = $this->wpdb->get_var(
            $this->wpdb->prepare(
                'SHOW INDEX FROM `' . $table . '` WHERE Key_name = %s',
                $index_name
            )
        );

        if ($has_index) {
            return;
        }

        $this->wpdb->query(
            "ALTER TABLE `{$table}` ADD FULLTEXT {$index_name} (`{$column}`)"
        ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }
}