<?php

if (! defined('ABSPATH')) {
    exit;
}

class Moda_REST_API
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

        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        register_rest_route(
            'moda/v1',
            '/stylists',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array($this, 'list_stylists'),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'page'      => array('sanitize_callback' => 'absint'),
                        'per_page'  => array('sanitize_callback' => 'absint'),
                        'q'         => array('sanitize_callback' => 'sanitize_text_field'),
                        'sort'      => array('sanitize_callback' => 'sanitize_text_field'),
                        'celebrity' => array('sanitize_callback' => 'sanitize_text_field'),
                    ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array($this, 'create_stylist'),
                    'permission_callback' => array($this, 'can_manage_data'),
                ),
            )
        );

        register_rest_route(
            'moda/v1',
            '/stylists/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array($this, 'get_stylist'),
                    'permission_callback' => '__return_true',
                ),
                array(
                    'methods'             => 'PATCH',
                    'callback'            => array($this, 'update_stylist'),
                    'permission_callback' => array($this, 'can_manage_data'),
                ),
            )
        );

        register_rest_route(
            'moda/v1',
            '/stylists/(?P<id>\d+)/celebrities',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array($this, 'attach_celebrity'),
                    'permission_callback' => array($this, 'can_manage_data'),
                ),
            )
        );

        register_rest_route(
            'moda/v1',
            '/stylists/(?P<id>\d+)/celebrities/(?P<celebrity_id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array($this, 'detach_celebrity'),
                    'permission_callback' => array($this, 'can_manage_data'),
                ),
            )
        );

        register_rest_route(
            'moda/v1',
            '/stylists/(?P<id>\d+)/reps',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array($this, 'add_rep'),
                    'permission_callback' => array($this, 'can_manage_data'),
                ),
            )
        );

        register_rest_route(
            'moda/v1',
            '/reps/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array($this, 'delete_rep'),
                    'permission_callback' => array($this, 'can_manage_data'),
                ),
            )
        );
    }

    public function list_stylists(WP_REST_Request $request)
    {
        $sort = $request->get_param('sort');
        if ($sort && ! in_array($sort, array('name', 'updated_at'), true)) {
            return $this->error('invalid_sort', 'The sort parameter must be name or updated_at.', 400);
        }

        $result = $this->stylists->get_paginated(
            array(
                'page'      => $request->get_param('page') ?: 1,
                'per_page'  => $request->get_param('per_page') ?: 20,
                'q'         => $request->get_param('q') ?: '',
                'sort'      => $sort ?: 'name',
                'celebrity' => $request->get_param('celebrity') ?: '',
            )
        );

        return rest_ensure_response($result);
    }

    public function get_stylist(WP_REST_Request $request)
    {
        $stylist_id = (int) $request['id'];
        $stylist    = $this->stylists->get_by_id($stylist_id);

        if (! $stylist) {
            return $this->error('stylist_not_found', 'Stylist not found.', 404);
        }

        $stylist['reps']        = $this->reps->get_for_stylist($stylist_id);
        $stylist['celebrities'] = $this->celebrities->get_for_stylist($stylist_id);

        return rest_ensure_response($stylist);
    }

    public function create_stylist(WP_REST_Request $request)
    {
        $payload = $this->validate_stylist_payload($request->get_json_params(), true);
        if (is_wp_error($payload)) {
            return $payload;
        }

        $stylist_id = $this->stylists->create($payload);
        if (! $stylist_id) {
            return $this->error('create_failed', 'Failed to create stylist.', 500);
        }

        return new WP_REST_Response($this->build_stylist_response($stylist_id), 201);
    }

    public function update_stylist(WP_REST_Request $request)
    {
        $stylist_id = (int) $request['id'];
        $existing   = $this->stylists->get_by_id($stylist_id);

        if (! $existing) {
            return $this->error('stylist_not_found', 'Stylist not found.', 404);
        }

        $payload = $this->validate_stylist_payload($request->get_json_params(), false, $existing);
        if (is_wp_error($payload)) {
            return $payload;
        }

        $updated = $this->stylists->update($stylist_id, $payload);
        if (! $updated) {
            return $this->error('update_failed', 'Failed to update stylist.', 500);
        }

        return rest_ensure_response($this->build_stylist_response($stylist_id));
    }

    public function attach_celebrity(WP_REST_Request $request)
    {
        $stylist_id = (int) $request['id'];
        $stylist    = $this->stylists->get_by_id($stylist_id);

        if (! $stylist) {
            return $this->error('stylist_not_found', 'Stylist not found.', 404);
        }

        $payload = (array) $request->get_json_params();
        $notes   = sanitize_text_field($payload['notes'] ?? '');

        $celebrity_id = 0;

        if (! empty($payload['celebrity_id'])) {
            $celebrity_id = absint($payload['celebrity_id']);
            if (! $this->celebrities->get_by_id($celebrity_id)) {
                return $this->error('celebrity_not_found', 'Celebrity not found.', 404);
            }
        } elseif (! empty($payload['celebrity_name'])) {
            $celebrity_id = $this->celebrities->get_or_create(
                $payload['celebrity_name'],
                $payload['industry'] ?? ''
            );

            if (! $celebrity_id) {
                return $this->error('celebrity_invalid', 'A valid celebrity_name is required.', 400);
            }
        } else {
            return $this->error('celebrity_required', 'Provide celebrity_id or celebrity_name.', 400);
        }

        $this->stylists->attach_celebrity($stylist_id, $celebrity_id, $notes);

        return rest_ensure_response(
            array(
                'message'     => 'Celebrity attached successfully.',
                'stylist_id'  => $stylist_id,
                'celebrity_id'=> $celebrity_id,
            )
        );
    }

    public function detach_celebrity(WP_REST_Request $request)
    {
        $stylist_id   = (int) $request['id'];
        $celebrity_id = (int) $request['celebrity_id'];

        if (! $this->stylists->get_by_id($stylist_id)) {
            return $this->error('stylist_not_found', 'Stylist not found.', 404);
        }

        $deleted = $this->stylists->detach_celebrity($stylist_id, $celebrity_id);
        if (! $deleted) {
            return $this->error('link_not_found', 'Stylist/celebrity link not found.', 404);
        }

        return rest_ensure_response(array('message' => 'Celebrity detached successfully.'));
    }

    public function add_rep(WP_REST_Request $request)
    {
        $stylist_id = (int) $request['id'];
        if (! $this->stylists->get_by_id($stylist_id)) {
            return $this->error('stylist_not_found', 'Stylist not found.', 404);
        }

        $payload = $this->validate_rep_payload($request->get_json_params());
        if (is_wp_error($payload)) {
            return $payload;
        }

        $rep_id = $this->reps->create($stylist_id, $payload);
        if (! $rep_id) {
            return $this->error('create_failed', 'Failed to create rep.', 500);
        }

        return new WP_REST_Response($this->reps->get_by_id($rep_id), 201);
    }

    public function delete_rep(WP_REST_Request $request)
    {
        $rep_id = (int) $request['id'];
        if (! $this->reps->get_by_id($rep_id)) {
            return $this->error('rep_not_found', 'Rep not found.', 404);
        }

        $deleted = $this->reps->delete($rep_id);
        if (! $deleted) {
            return $this->error('delete_failed', 'Failed to delete rep.', 500);
        }

        return rest_ensure_response(array('message' => 'Rep deleted successfully.'));
    }

    public function can_manage_data()
    {
        if (! is_user_logged_in()) {
            return $this->error('rest_not_logged_in', 'Authentication is required.', 401);
        }

        if (! current_user_can('manage_options')) {
            return $this->error('rest_forbidden', 'You do not have permission to manage Moda data.', 403);
        }

        return true;
    }

    protected function build_stylist_response($stylist_id)
    {
        $stylist = $this->stylists->get_by_id($stylist_id);

        if (! $stylist) {
            return array();
        }

        $stylist['reps']        = $this->reps->get_for_stylist($stylist_id);
        $stylist['celebrities'] = $this->celebrities->get_for_stylist($stylist_id);

        return $stylist;
    }

    protected function validate_stylist_payload($payload, $is_create = true, $existing = array())
    {
        $payload = is_array($payload) ? $payload : array();

        $full_name = $payload['full_name'] ?? ($existing['full_name'] ?? '');
        $full_name = sanitize_text_field($full_name);

        if ($full_name === '') {
            return $this->error('invalid_full_name', 'The full_name field is required.', 400);
        }

        if (! empty($payload['email'])) {
            $email = sanitize_email($payload['email']);
            if (! is_email($email)) {
                return $this->error('invalid_email', 'The email field must contain a valid email address.', 400);
            }
        }

        if (! empty($payload['website'])) {
            $website = esc_url_raw($payload['website']);
            if ($website === '') {
                return $this->error('invalid_website', 'The website field must contain a valid URL.', 400);
            }
        }

        return array(
            'full_name' => $full_name,
            'email'     => $payload['email'] ?? ($existing['email'] ?? ''),
            'phone'     => $payload['phone'] ?? ($existing['phone'] ?? ''),
            'instagram' => $payload['instagram'] ?? ($existing['instagram'] ?? ''),
            'website'   => $payload['website'] ?? ($existing['website'] ?? ''),
        );
    }

    protected function validate_rep_payload($payload)
    {
        $payload = is_array($payload) ? $payload : array();
        $rep_name = sanitize_text_field($payload['rep_name'] ?? '');

        if ($rep_name === '') {
            return $this->error('invalid_rep_name', 'The rep_name field is required.', 400);
        }

        if (! empty($payload['rep_email'])) {
            $email = sanitize_email($payload['rep_email']);
            if (! is_email($email)) {
                return $this->error('invalid_rep_email', 'The rep_email field must contain a valid email address.', 400);
            }
        }

        return array(
            'rep_name'  => $rep_name,
            'company'   => $payload['company'] ?? '',
            'rep_email' => $payload['rep_email'] ?? '',
            'rep_phone' => $payload['rep_phone'] ?? '',
            'territory' => $payload['territory'] ?? '',
        );
    }

    protected function error($code, $message, $status)
    {
        return new WP_Error(
            $code,
            $message,
            array(
                'status' => (int) $status,
            )
        );
    }
}
