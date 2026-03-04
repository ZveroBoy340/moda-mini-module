<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Stylists_Repository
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

    public function get_paginated($args = array())
    {
        $defaults = array(
            'page'      => 1,
            'per_page'  => 20,
            'q'         => '',
            'sort'      => 'name',
            'celebrity' => '',
        );

        $args     = wp_parse_args($args, $defaults);
        $page     = max(1, (int) $args['page']);
        $per_page = max(1, min(100, (int) $args['per_page']));
        $offset   = ($page - 1) * $per_page;
        $order_by = $args['sort'] === 'updated_at' ? 's.updated_at DESC' : 's.full_name ASC';

        $filters = $this->build_filters($args);

        $count_sql = "
            SELECT COUNT(DISTINCT s.id)
            FROM {$this->tables['stylists']} s
            {$filters['join']}
            {$filters['where']}
        ";

        $count_query = $this->prepare_sql($count_sql, $filters['params']);
        $total       = (int) $this->wpdb->get_var($count_query);

        $items_sql = "
            SELECT
                s.id,
                s.full_name,
                s.email,
                s.phone,
                s.instagram,
                s.website,
                s.created_at,
                s.updated_at,
                COUNT(DISTINCT sc_count.celebrity_id) AS celebrity_count
            FROM {$this->tables['stylists']} s
            LEFT JOIN {$this->tables['stylist_celebrity']} sc_count ON sc_count.stylist_id = s.id
            {$filters['join']}
            {$filters['where']}
            GROUP BY s.id
            ORDER BY {$order_by}
            LIMIT %d OFFSET %d
        ";

        $params       = array_merge($filters['params'], array($per_page, $offset));
        $items_query  = $this->prepare_sql($items_sql, $params);
        $items        = $this->wpdb->get_results($items_query, ARRAY_A);

        return array(
            'items'    => $items,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => (int) ceil($total / $per_page),
        );
    }

    public function get_by_id($id)
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tables['stylists']} WHERE id = %d",
            $id
        );

        return $this->wpdb->get_row($query, ARRAY_A);
    }

    public function create($data)
    {
        $timestamp = $this->database->current_time();

        $inserted = $this->wpdb->insert(
            $this->tables['stylists'],
            array(
                'full_name'  => sanitize_text_field($data['full_name']),
                'email'      => $this->sanitize_nullable_email($data['email'] ?? ''),
                'phone'      => $this->sanitize_nullable_text($data['phone'] ?? ''),
                'instagram'  => $this->sanitize_nullable_text($data['instagram'] ?? ''),
                'website'    => $this->sanitize_nullable_url($data['website'] ?? ''),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if (! $inserted) {
            return false;
        }

        return (int) $this->wpdb->insert_id;
    }

    public function update($id, $data)
    {
        $updated = $this->wpdb->update(
            $this->tables['stylists'],
            array(
                'full_name'  => sanitize_text_field($data['full_name']),
                'email'      => $this->sanitize_nullable_email($data['email'] ?? ''),
                'phone'      => $this->sanitize_nullable_text($data['phone'] ?? ''),
                'instagram'  => $this->sanitize_nullable_text($data['instagram'] ?? ''),
                'website'    => $this->sanitize_nullable_url($data['website'] ?? ''),
                'updated_at' => $this->database->current_time(),
            ),
            array('id' => (int) $id),
            array('%s', '%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );

        return $updated !== false;
    }

    public function attach_celebrity($stylist_id, $celebrity_id, $notes = '')
    {
        return $this->wpdb->query(
            $this->wpdb->prepare(
                "INSERT INTO {$this->tables['stylist_celebrity']} (stylist_id, celebrity_id, notes) VALUES (%d, %d, %s)
                 ON DUPLICATE KEY UPDATE notes = VALUES(notes)",
                $stylist_id,
                $celebrity_id,
                $this->sanitize_nullable_text($notes)
            )
        );
    }

    public function detach_celebrity($stylist_id, $celebrity_id)
    {
        return $this->wpdb->delete(
            $this->tables['stylist_celebrity'],
            array(
                'stylist_id'   => (int) $stylist_id,
                'celebrity_id' => (int) $celebrity_id,
            ),
            array('%d', '%d')
        );
    }

    public function build_filters($args = array())
    {
        $join   = '';
        $where  = array();
        $params = array();

        if (! empty($args['q'])) {
            $where[]  = 's.full_name LIKE %s';
            $params[] = '%' . $this->wpdb->esc_like($args['q']) . '%';
        }

        if (! empty($args['celebrity'])) {
            $celebrity = trim((string) $args['celebrity']);

            $join .= " INNER JOIN {$this->tables['stylist_celebrity']} sc_filter ON sc_filter.stylist_id = s.id ";

            if (ctype_digit($celebrity)) {
                $where[]  = 'sc_filter.celebrity_id = %d';
                $params[] = (int) $celebrity;
            } else {
                $join .= " INNER JOIN {$this->tables['celebrities']} c_filter ON c_filter.id = sc_filter.celebrity_id ";
                $where[]  = 'c_filter.full_name LIKE %s';
                $params[] = '%' . $this->wpdb->esc_like($celebrity) . '%';
            }
        }

        return array(
            'join'   => $join,
            'where'  => ! empty($where) ? ' WHERE ' . implode(' AND ', $where) : '',
            'params' => $params,
        );
    }

    protected function build_name_search_clause($column, $table, $term)
    {
        $term = sanitize_text_field($term);

        if ($this->has_fulltext_index($table, 'ft_full_name') && strlen($term) >= 3) {
            return array(
                'sql'    => "MATCH({$column}) AGAINST(%s IN BOOLEAN MODE)",
                'params' => array($term . '*'),
            );
        }

        return array(
            'sql'    => "{$column} LIKE %s",
            'params' => array($this->wpdb->esc_like($term) . '%'),
        );
    }

    protected function has_fulltext_index($table, $key_name)
    {
        static $cache = array();

        $cache_key = $table . ':' . $key_name;
        if (array_key_exists($cache_key, $cache)) {
            return $cache[$cache_key];
        }

        $query = $this->wpdb->prepare(
            "SHOW INDEX FROM {$table} WHERE Key_name = %s",
            $key_name
        );

        $cache[$cache_key] = (bool) $this->wpdb->get_row($query);

        return $cache[$cache_key];
    }

    protected function prepare_sql($sql, $params)
    {
        if (empty($params)) {
            return $sql;
        }

        return $this->wpdb->prepare($sql, $params);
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

    protected function sanitize_nullable_url($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $url = esc_url_raw($value);

        return $url !== '' ? $url : null;
    }
}
