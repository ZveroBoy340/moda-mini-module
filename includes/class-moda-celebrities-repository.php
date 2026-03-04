<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Celebrities_Repository
{
    /**
     * @var Moda_Database
     */
    protected $database;

    /**
     * @var wpdb
     */
    protected $wpdb;

    /**
     * @var array
     */
    protected $tables;

    public function __construct(Moda_Database $database)
    {
        $this->database = $database;
        $this->wpdb     = $database->get_wpdb();
        $this->tables   = $database->get_tables();
    }

    public function get_by_id($id)
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tables['celebrities']} WHERE id = %d",
            $id
        );

        return $this->wpdb->get_row($query, ARRAY_A);
    }

    public function get_for_stylist($stylist_id)
    {
        $query = $this->wpdb->prepare(
            "SELECT c.id, c.full_name, c.industry, sc.notes
            FROM {$this->tables['celebrities']} c
            INNER JOIN {$this->tables['stylist_celebrity']} sc ON sc.celebrity_id = c.id
            WHERE sc.stylist_id = %d
            ORDER BY c.full_name ASC",
            $stylist_id
        );

        return $this->wpdb->get_results($query, ARRAY_A);
    }

    public function find_by_name($name)
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tables['celebrities']} WHERE full_name = %s LIMIT 1",
            sanitize_text_field($name)
        );

        return $this->wpdb->get_row($query, ARRAY_A);
    }

    public function get_or_create($name, $industry = '')
    {
        $name = sanitize_text_field($name);
        if ($name === '') {
            return false;
        }

        $existing = $this->find_by_name($name);
        if ($existing) {
            return (int) $existing['id'];
        }

        $timestamp = $this->database->current_time();

        $inserted = $this->wpdb->insert(
            $this->tables['celebrities'],
            array(
                'full_name'  => $name,
                'industry'   => $this->sanitize_nullable_text($industry),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ),
            array('%s', '%s', '%s', '%s')
        );

        if (! $inserted) {
            return false;
        }

        return (int) $this->wpdb->insert_id;
    }

    protected function sanitize_nullable_text($value)
    {
        $value = trim((string) $value);

        return $value === '' ? null : sanitize_text_field($value);
    }
}
