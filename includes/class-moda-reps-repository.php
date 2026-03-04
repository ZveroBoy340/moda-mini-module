<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Reps_Repository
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
            "SELECT * FROM {$this->tables['stylist_reps']} WHERE id = %d",
            $id
        );

        return $this->wpdb->get_row($query, ARRAY_A);
    }

    public function get_for_stylist($stylist_id)
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tables['stylist_reps']} WHERE stylist_id = %d ORDER BY rep_name ASC",
            $stylist_id
        );

        return $this->wpdb->get_results($query, ARRAY_A);
    }

    public function create($stylist_id, $data)
    {
        $timestamp = $this->database->current_time();

        $inserted = $this->wpdb->insert(
            $this->tables['stylist_reps'],
            array(
                'stylist_id' => (int) $stylist_id,
                'rep_name'   => sanitize_text_field($data['rep_name']),
                'company'    => $this->sanitize_nullable_text($data['company'] ?? ''),
                'rep_email'  => $this->sanitize_nullable_email($data['rep_email'] ?? ''),
                'rep_phone'  => $this->sanitize_nullable_text($data['rep_phone'] ?? ''),
                'territory'  => $this->sanitize_nullable_text($data['territory'] ?? ''),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if (! $inserted) {
            return false;
        }

        return (int) $this->wpdb->insert_id;
    }

    public function delete($id)
    {
        return $this->wpdb->delete(
            $this->tables['stylist_reps'],
            array('id' => (int) $id),
            array('%d')
        );
    }

    protected function sanitize_nullable_text($value)
    {
        $value = trim((string) $value);

        return $value === '' ? null : sanitize_text_field($value);
    }

    protected function sanitize_nullable_email($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $email = sanitize_email($value);

        return is_email($email) ? $email : null;
    }
}
