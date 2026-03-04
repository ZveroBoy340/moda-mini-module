<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_CLI_Seeder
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

        add_action('cli_init', array($this, 'register_command'));
    }

    public function register_command()
    {
        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('moda seed', array($this, 'seed'));
        }
    }

    public function seed($args, $assoc_args)
    {
        $stylists_count = isset($assoc_args['stylists']) ? absint($assoc_args['stylists']) : 200;
        $celebs_count   = isset($assoc_args['celebs']) ? absint($assoc_args['celebs']) : 500;
        $links_count    = isset($assoc_args['links']) ? absint($assoc_args['links']) : 2000;
        $reps_count     = isset($assoc_args['reps']) ? absint($assoc_args['reps']) : min($stylists_count, 300);
        $truncate       = ! empty($assoc_args['truncate']);

        if ($truncate) {
            $this->truncate_tables();
            WP_CLI::success('Existing Moda tables truncated.');
        }

        $this->seed_stylists($stylists_count);
        WP_CLI::success(sprintf('Seeded %d stylists.', $stylists_count));

        $this->seed_celebrities($celebs_count);
        WP_CLI::success(sprintf('Seeded %d celebrities.', $celebs_count));

        $this->seed_links($links_count);
        WP_CLI::success(sprintf('Seeded %d stylist/celebrity links.', $links_count));

        $this->seed_reps($reps_count);
        WP_CLI::success(sprintf('Seeded %d reps.', $reps_count));
    }

    protected function truncate_tables()
    {
        $queries = array(
            "TRUNCATE TABLE {$this->tables['stylist_reps']}",
            "TRUNCATE TABLE {$this->tables['stylist_celebrity']}",
            "TRUNCATE TABLE {$this->tables['celebrities']}",
            "TRUNCATE TABLE {$this->tables['stylists']}",
        );

        foreach ($queries as $query) {
            $this->wpdb->query($query); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        }
    }

    protected function seed_stylists($count)
    {
        $first_names = array('Alex', 'Jordan', 'Taylor', 'Morgan', 'Avery', 'Sage', 'Cameron', 'Casey', 'Rowan', 'Skyler');
        $last_names  = array('Bennett', 'Parker', 'Reed', 'Hayes', 'Perry', 'Sullivan', 'Wilder', 'Monroe', 'Ellis', 'Quinn');
        $now         = $this->database->current_time();

        for ($i = 1; $i <= $count; $i++) {
            $name = $first_names[array_rand($first_names)] . ' ' . $last_names[array_rand($last_names)] . ' ' . $i;

            $this->wpdb->insert(
                $this->tables['stylists'],
                array(
                    'full_name'  => $name,
                    'email'      => 'stylist' . $i . '@example.com',
                    'phone'      => '+1-555-' . str_pad((string) wp_rand(0, 9999), 4, '0', STR_PAD_LEFT),
                    'instagram'  => '@' . sanitize_title_with_dashes($name),
                    'website'    => 'https://example.com/' . sanitize_title_with_dashes($name),
                    'created_at' => $now,
                    'updated_at' => $now,
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );
        }
    }

    protected function seed_celebrities($count)
    {
        $first_names = array('Riley', 'Peyton', 'Logan', 'Harper', 'Dakota', 'Emerson', 'Phoenix', 'Shawn', 'Jamie', 'Blake');
        $last_names  = array('Stone', 'James', 'Cole', 'Brooks', 'Lane', 'Sterling', 'Fox', 'Price', 'Cruz', 'Banks');
        $industries  = array('Music', 'Film/TV', 'Sports', 'Fashion', 'Digital');
        $now         = $this->database->current_time();

        for ($i = 1; $i <= $count; $i++) {
            $name = $first_names[array_rand($first_names)] . ' ' . $last_names[array_rand($last_names)] . ' ' . $i;

            $this->wpdb->insert(
                $this->tables['celebrities'],
                array(
                    'full_name'  => $name,
                    'industry'   => $industries[array_rand($industries)],
                    'created_at' => $now,
                    'updated_at' => $now,
                ),
                array('%s', '%s', '%s', '%s')
            );
        }
    }

    protected function seed_links($count)
    {
        $stylist_ids   = $this->wpdb->get_col("SELECT id FROM {$this->tables['stylists']}"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $celebrity_ids = $this->wpdb->get_col("SELECT id FROM {$this->tables['celebrities']}"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $notes_pool    = array('Met Gala 2023', 'Tour styling', 'Award season', 'Campaign shoot', 'Press junket');
        $seen          = array();
        $inserted      = 0;

        if (empty($stylist_ids) || empty($celebrity_ids)) {
            return;
        }

        while ($inserted < $count) {
            $stylist_id   = (int) $stylist_ids[array_rand($stylist_ids)];
            $celebrity_id = (int) $celebrity_ids[array_rand($celebrity_ids)];
            $key          = $stylist_id . ':' . $celebrity_id;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            $this->wpdb->insert(
                $this->tables['stylist_celebrity'],
                array(
                    'stylist_id'   => $stylist_id,
                    'celebrity_id' => $celebrity_id,
                    'notes'        => $notes_pool[array_rand($notes_pool)],
                ),
                array('%d', '%d', '%s')
            );

            $inserted++;
        }
    }

    protected function seed_reps($count)
    {
        $stylist_ids = $this->wpdb->get_col("SELECT id FROM {$this->tables['stylists']}"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $companies   = array('CAA', 'WME', 'UTA', 'Independent', 'The Lede Company');
        $territories = array('US', 'EU', 'Global');
        $now         = $this->database->current_time();

        if (empty($stylist_ids)) {
            return;
        }

        for ($i = 1; $i <= $count; $i++) {
            $stylist_id = (int) $stylist_ids[array_rand($stylist_ids)];

            $this->wpdb->insert(
                $this->tables['stylist_reps'],
                array(
                    'stylist_id' => $stylist_id,
                    'rep_name'   => 'Rep ' . $i,
                    'company'    => $companies[array_rand($companies)],
                    'rep_email'  => 'rep' . $i . '@example.com',
                    'rep_phone'  => '+1-444-' . str_pad((string) wp_rand(0, 9999), 4, '0', STR_PAD_LEFT),
                    'territory'  => $territories[array_rand($territories)],
                    'created_at' => $now,
                    'updated_at' => $now,
                ),
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );
        }
    }
}
