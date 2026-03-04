<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_Admin
{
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

    public function __construct(
        Moda_Stylists_Repository $stylists,
        Moda_Celebrities_Repository $celebrities,
        Moda_Reps_Repository $reps
    ) {
        $this->stylists    = $stylists;
        $this->celebrities = $celebrities;
        $this->reps        = $reps;

        add_action('admin_menu', array($this, 'register_menu'));
        add_action('admin_post_moda_add_rep', array($this, 'handle_add_rep'));
        add_action('admin_post_moda_delete_rep', array($this, 'handle_delete_rep'));
        add_action('admin_post_moda_attach_celebrity', array($this, 'handle_attach_celebrity'));
        add_action('admin_post_moda_detach_celebrity', array($this, 'handle_detach_celebrity'));
        add_action('admin_post_moda_update_stylist', array($this, 'handle_update_stylist'));
    }

    public function register_menu()
    {
        add_menu_page(
            __('Moda Database', 'moda-mini-module'),
            __('Moda Database', 'moda-mini-module'),
            'manage_options',
            'moda-database',
            array($this, 'render_page'),
            'dashicons-database-view',
            58
        );
    }

    public function render_page()
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'moda-mini-module'));
        }

        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : 'list';

        if ($action === 'detail') {
            $this->render_detail_page();
            return;
        }

        $this->render_list_page();
    }

    public function render_list_page()
    {
        $query_args = array(
            'page'      => isset($_GET['paged']) ? absint($_GET['paged']) : 1,
            'per_page'  => 20,
            'q'         => isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '',
            'celebrity' => isset($_GET['celebrity']) ? sanitize_text_field(wp_unslash($_GET['celebrity'])) : '',
            'sort'      => isset($_GET['sort']) ? sanitize_text_field(wp_unslash($_GET['sort'])) : 'name',
        );

        $result      = $this->stylists->get_paginated($query_args);
        $items       = $result['items'];
        $current_page= $result['page'];
        $total_pages = max(1, $result['pages']);
        $notice      = $this->get_notice_message();

        require MODA_PLUGIN_DIR . 'admin/views/stylists-list.php';
    }

    public function render_detail_page()
    {
        $stylist_id = isset($_GET['stylist_id']) ? absint($_GET['stylist_id']) : 0;
        $stylist    = $this->stylists->get_by_id($stylist_id);

        if (! $stylist) {
            wp_die(esc_html__('Stylist not found.', 'moda-mini-module'));
        }

        $reps         = $this->reps->get_for_stylist($stylist_id);
        $celebrities  = $this->celebrities->get_for_stylist($stylist_id);
        $notice       = $this->get_notice_message();
        $back_url     = admin_url('admin.php?page=moda-database');

        require MODA_PLUGIN_DIR . 'admin/views/stylist-detail.php';
    }

    public function handle_add_rep()
    {
        $this->assert_manage_permissions();
        check_admin_referer('moda_add_rep');

        $stylist_id = isset($_POST['stylist_id']) ? absint($_POST['stylist_id']) : 0;
        $stylist    = $this->stylists->get_by_id($stylist_id);
        if (! $stylist) {
            wp_die(esc_html__('Stylist not found.', 'moda-mini-module'));
        }

        $rep_name = isset($_POST['rep_name']) ? sanitize_text_field(wp_unslash($_POST['rep_name'])) : '';
        if ($rep_name === '') {
            $this->redirect_to_detail($stylist_id, 'Rep name is required.', 'error');
        }

        $this->reps->create(
            $stylist_id,
            array(
                'rep_name'  => $rep_name,
                'company'   => isset($_POST['company']) ? wp_unslash($_POST['company']) : '',
                'rep_email' => isset($_POST['rep_email']) ? wp_unslash($_POST['rep_email']) : '',
                'rep_phone' => isset($_POST['rep_phone']) ? wp_unslash($_POST['rep_phone']) : '',
                'territory' => isset($_POST['territory']) ? wp_unslash($_POST['territory']) : '',
            )
        );

        $this->redirect_to_detail($stylist_id, 'Rep added successfully.');
    }

    public function handle_delete_rep()
    {
        $this->assert_manage_permissions();
        check_admin_referer('moda_delete_rep');

        $rep_id      = isset($_GET['rep_id']) ? absint($_GET['rep_id']) : 0;
        $stylist_id  = isset($_GET['stylist_id']) ? absint($_GET['stylist_id']) : 0;

        $this->reps->delete($rep_id);
        $this->redirect_to_detail($stylist_id, 'Rep removed successfully.');
    }

    public function handle_attach_celebrity()
    {
        $this->assert_manage_permissions();
        check_admin_referer('moda_attach_celebrity');

        $stylist_id = isset($_POST['stylist_id']) ? absint($_POST['stylist_id']) : 0;
        $stylist    = $this->stylists->get_by_id($stylist_id);
        if (! $stylist) {
            wp_die(esc_html__('Stylist not found.', 'moda-mini-module'));
        }

        $celebrity_id   = isset($_POST['celebrity_id']) ? absint($_POST['celebrity_id']) : 0;
        $celebrity_name = isset($_POST['celebrity_name']) ? sanitize_text_field(wp_unslash($_POST['celebrity_name'])) : '';
        $industry       = isset($_POST['industry']) ? sanitize_text_field(wp_unslash($_POST['industry'])) : '';
        $notes          = isset($_POST['notes']) ? sanitize_text_field(wp_unslash($_POST['notes'])) : '';

        if (! $celebrity_id && $celebrity_name === '') {
            $this->redirect_to_detail($stylist_id, 'Provide a celebrity ID or celebrity name.', 'error');
        }

        if (! $celebrity_id) {
            $celebrity_id = $this->celebrities->get_or_create($celebrity_name, $industry);
        }

        if (! $celebrity_id) {
            $this->redirect_to_detail($stylist_id, 'Unable to resolve celebrity.', 'error');
        }

        $this->stylists->attach_celebrity($stylist_id, $celebrity_id, $notes);
        $this->redirect_to_detail($stylist_id, 'Celebrity attached successfully.');
    }

    public function handle_detach_celebrity()
    {
        $this->assert_manage_permissions();
        check_admin_referer('moda_detach_celebrity');

        $stylist_id   = isset($_GET['stylist_id']) ? absint($_GET['stylist_id']) : 0;
        $celebrity_id = isset($_GET['celebrity_id']) ? absint($_GET['celebrity_id']) : 0;

        $this->stylists->detach_celebrity($stylist_id, $celebrity_id);
        $this->redirect_to_detail($stylist_id, 'Celebrity detached successfully.');
    }

    public function handle_update_stylist()
    {
        $this->assert_manage_permissions();
        check_admin_referer('moda_update_stylist');

        $stylist_id = isset($_POST['stylist_id']) ? absint($_POST['stylist_id']) : 0;
        $stylist    = $this->stylists->get_by_id($stylist_id);
        if (! $stylist) {
            wp_die(esc_html__('Stylist not found.', 'moda-mini-module'));
        }

        $full_name = isset($_POST['full_name']) ? sanitize_text_field(wp_unslash($_POST['full_name'])) : '';
        if ($full_name === '') {
            $this->redirect_to_detail($stylist_id, 'Full name is required.', 'error');
        }

        $this->stylists->update(
            $stylist_id,
            array(
                'full_name' => $full_name,
                'email'     => isset($_POST['email']) ? wp_unslash($_POST['email']) : '',
                'phone'     => isset($_POST['phone']) ? wp_unslash($_POST['phone']) : '',
                'instagram' => isset($_POST['instagram']) ? wp_unslash($_POST['instagram']) : '',
                'website'   => isset($_POST['website']) ? wp_unslash($_POST['website']) : '',
            )
        );

        $this->redirect_to_detail($stylist_id, 'Stylist updated successfully.');
    }

    protected function assert_manage_permissions()
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage Moda data.', 'moda-mini-module'));
        }
    }

    protected function redirect_to_detail($stylist_id, $message, $type = 'success')
    {
        $url = add_query_arg(
            array(
                'page'       => 'moda-database',
                'action'     => 'detail',
                'stylist_id' => (int) $stylist_id,
                'moda_notice'=> $message,
                'moda_type'  => $type,
            ),
            admin_url('admin.php')
        );

        wp_safe_redirect($url);
        exit;
    }

    protected function get_notice_message()
    {
        if (empty($_GET['moda_notice'])) {
            return null;
        }

        return array(
            'message' => sanitize_text_field(wp_unslash($_GET['moda_notice'])),
            'type'    => isset($_GET['moda_type']) ? sanitize_key(wp_unslash($_GET['moda_type'])) : 'success',
        );
    }
}
