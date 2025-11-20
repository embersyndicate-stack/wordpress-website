<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Job_Portal_REST_Controller {
    private $job_post_type;
    private $application_post_type;
    private $category_taxonomy;
    private $default_form_id;

    public function __construct( $job_post_type, $application_post_type, $category_taxonomy, $default_form_id ) {
        $this->job_post_type         = $job_post_type;
        $this->application_post_type = $application_post_type;
        $this->category_taxonomy     = $category_taxonomy;
        $this->default_form_id       = $default_form_id;

        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    public function register_routes() {
        register_rest_route(
            'job-portal/v1',
            '/jobs',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_jobs' ),
                    'permission_callback' => '__return_true',
                    'args'                => $this->get_jobs_query_args(),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_job' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                    'args'                => $this->get_job_args(),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/jobs/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_job' ),
                    'permission_callback' => '__return_true',
                ),
                array(
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => array( $this, 'update_job' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                    'args'                => $this->get_job_args(),
                ),
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_job' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/applications',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_application' ),
                    'permission_callback' => array( $this, 'require_login' ),
                ),
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_applications' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                    'args'                => array(
                        'page'     => array(
                            'sanitize_callback' => 'absint',
                        ),
                        'per_page' => array(
                            'sanitize_callback' => 'absint',
                        ),
                        'job_id'   => array(
                            'sanitize_callback' => 'absint',
                        ),
                    ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/applications/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_application' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/forms',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_forms' ),
                    'permission_callback' => array( $this, 'require_login' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_form' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/forms/(?P<id>[a-zA-Z0-9_-]+)',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_form' ),
                    'permission_callback' => array( $this, 'require_login' ),
                ),
                array(
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => array( $this, 'update_form' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_form' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/categories',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_categories' ),
                    'permission_callback' => '__return_true',
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_category' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/categories/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_category' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/jobs/events',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'record_job_events' ),
                    'permission_callback' => '__return_true',
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/jobs/(?P<id>\d+)/events',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'record_job_events' ),
                    'permission_callback' => '__return_true',
                ),
            )
        );

        register_rest_route(
            'job-portal/v1',
            '/jobs/analytics',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_job_analytics' ),
                    'permission_callback' => array( $this, 'can_manage_jobs' ),
                ),
            )
        );
    }

    public function get_jobs( WP_REST_Request $request ) {
        $per_page = (int) $request->get_param( 'per_page' );
        if ( $per_page < 1 ) {
            $per_page = 10;
        }
        $per_page = min( 50, $per_page );

        $page = (int) $request->get_param( 'page' );
        if ( $page < 1 ) {
            $page = 1;
        }

        $args = array(
            'post_type'      => $this->job_post_type,
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'post_status'    => array( 'publish' ),
            's'              => $request->get_param( 'search' ) ? sanitize_text_field( $request->get_param( 'search' ) ) : '',
        );

        if ( empty( $args['s'] ) ) {
            unset( $args['s'] );
        }

        $meta_query = array();
        $tax_query  = array();

        if ( $request->get_param( 'form_id' ) ) {
            $meta_query[] = array(
                'key'   => '_job_portal_form_id',
                'value' => sanitize_text_field( $request->get_param( 'form_id' ) ),
            );
        }

        if ( $request->get_param( 'employment' ) ) {
            $meta_query[] = array(
                'key'     => '_job_portal_employment_type',
                'value'   => sanitize_text_field( $request->get_param( 'employment' ) ),
                'compare' => 'LIKE',
            );
        }

        $category_param = $request->get_param( 'category' );
        if ( ! $category_param ) {
            $category_param = $request->get_param( 'categories' );
        }

        $category_ids = $this->parse_categories_param( $category_param );

        if ( ! empty( $category_ids ) ) {
            $tax_query[] = array(
                'taxonomy' => $this->category_taxonomy,
                'field'    => 'term_id',
                'terms'    => $category_ids,
            );
        }

        if ( ! empty( $meta_query ) ) {
            $args['meta_query'] = $meta_query;
        }

        if ( ! empty( $tax_query ) ) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query( $args );

        $jobs = array();
        foreach ( $query->posts as $post ) {
            $jobs[] = $this->format_job( $post );
        }

        return rest_ensure_response(
            array(
                'items'       => $jobs,
                'total'       => (int) $query->found_posts,
                'total_pages' => (int) $query->max_num_pages,
            )
        );
    }

    public function get_job( WP_REST_Request $request ) {
        $job_id = (int) $request['id'];
        $post   = get_post( $job_id );

        if ( ! $post || $post->post_type !== $this->job_post_type ) {
            return new WP_Error( 'not_found', __( 'Job not found.', 'job-portal' ), array( 'status' => 404 ) );
        }

        return rest_ensure_response( $this->format_job( $post ) );
    }

    public function create_job( WP_REST_Request $request ) {
        $prepared = $this->prepare_job_data( $request );

        $job_id = wp_insert_post(
            array(
                'post_type'    => $this->job_post_type,
                'post_title'   => $prepared['title'],
                'post_content' => $prepared['content'],
                'post_status'  => 'publish',
                'post_author'  => get_current_user_id(),
            ),
            true
        );

        if ( is_wp_error( $job_id ) ) {
            return $job_id;
        }

        $this->save_job_meta( $job_id, $request, $prepared );
        $this->save_job_terms( $job_id, $prepared['categories'] );

        return rest_ensure_response( $this->format_job( get_post( $job_id ) ) );
    }

    public function update_job( WP_REST_Request $request ) {
        $job_id = (int) $request['id'];

        $post = get_post( $job_id );
        if ( ! $post || $post->post_type !== $this->job_post_type ) {
            return new WP_Error( 'not_found', __( 'Job not found.', 'job-portal' ), array( 'status' => 404 ) );
        }

        $prepared = $this->prepare_job_data( $request );

        $data = array(
            'ID'           => $job_id,
            'post_title'   => $prepared['title'],
            'post_content' => $prepared['content'],
        );

        $updated = wp_update_post( $data, true );

        if ( is_wp_error( $updated ) ) {
            return $updated;
        }

        $this->save_job_meta( $job_id, $request, $prepared );
        $this->save_job_terms( $job_id, $prepared['categories'] );

        return rest_ensure_response( $this->format_job( get_post( $job_id ) ) );
    }

    public function delete_job( WP_REST_Request $request ) {
        $job_id = (int) $request['id'];
        $deleted = wp_delete_post( $job_id, true );

        if ( ! $deleted ) {
            return new WP_Error( 'delete_failed', __( 'Unable to delete job.', 'job-portal' ), array( 'status' => 400 ) );
        }

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    private function save_job_meta( $job_id, WP_REST_Request $request, $prepared ) {
        update_post_meta( $job_id, '_job_portal_form_id', $prepared['form_id'] );
        update_post_meta( $job_id, '_job_portal_location', $prepared['location'] );
        update_post_meta( $job_id, '_job_portal_company_name', $prepared['company_name'] );
        update_post_meta( $job_id, '_job_portal_salary', $prepared['salary'] );
        update_post_meta( $job_id, '_job_portal_employment_type', $prepared['employment_type'] );

        if ( ! empty( $prepared['meta'] ) ) {
            foreach ( $prepared['meta'] as $key => $value ) {
                update_post_meta( $job_id, sanitize_key( $key ), sanitize_text_field( $value ) );
            }
        }

        $files = $request->get_file_params();
        if ( isset( $files['company_logo'] ) && ! empty( $files['company_logo']['size'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            $logo_id = media_handle_upload( 'company_logo', $job_id );
            if ( ! is_wp_error( $logo_id ) ) {
                update_post_meta( $job_id, '_job_portal_company_logo_id', (int) $logo_id );
            }
        } elseif ( ! empty( $prepared['remove_logo'] ) ) {
            delete_post_meta( $job_id, '_job_portal_company_logo_id' );
        }
    }

    private function save_job_terms( $job_id, $categories ) {
        if ( empty( $categories ) ) {
            wp_set_object_terms( $job_id, array(), $this->category_taxonomy );
            return;
        }

        wp_set_object_terms( $job_id, array_map( 'intval', $categories ), $this->category_taxonomy );
    }

    private function format_job( WP_Post $post ) {
        $form_id    = get_post_meta( $post->ID, '_job_portal_form_id', true );
        $location   = get_post_meta( $post->ID, '_job_portal_location', true );
        $company    = get_post_meta( $post->ID, '_job_portal_company_name', true );
        $salary     = get_post_meta( $post->ID, '_job_portal_salary', true );
        $employment = get_post_meta( $post->ID, '_job_portal_employment_type', true );
        $logo_id    = (int) get_post_meta( $post->ID, '_job_portal_company_logo_id', true );
        $forms      = get_option( 'job_portal_forms', array() );
        $form       = null;

        if ( empty( $form_id ) && ! empty( $this->default_form_id ) && isset( $forms[ $this->default_form_id ] ) ) {
            $form_id = $this->default_form_id;
        }

        if ( $form_id && isset( $forms[ $form_id ] ) ) {
            $form = $forms[ $form_id ];
        }

        $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : null;

        $categories = get_the_terms( $post, $this->category_taxonomy );
        $category_data = array();
        if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) {
            foreach ( $categories as $category ) {
                $category_data[] = array(
                    'id'   => $category->term_id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                );
            }
        }

        return array(
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'content'     => apply_filters( 'the_content', $post->post_content ),
            'rawContent'  => $post->post_content,
            'excerpt'     => wp_trim_words( $post->post_content, 35 ),
            'summary'     => wp_trim_words( wp_strip_all_tags( $post->post_content ), 40 ),
            'form_id'     => $form_id,
            'form'        => $form,
            'location'    => $location,
            'company_name'=> $company,
            'salary'      => $salary,
            'employment'  => $employment,
            'company_logo'=> $logo_url ? array(
                'id'  => $logo_id,
                'url' => $logo_url,
            ) : null,
            'categories'  => $category_data,
            'permalink'   => get_permalink( $post ),
            'date'        => get_the_date( '', $post ),
        );
    }

    public function create_application( WP_REST_Request $request ) {
        $job_id = (int) $request->get_param( 'job_id' );

        $job = get_post( $job_id );
        if ( ! $job || $job->post_type !== $this->job_post_type ) {
            return new WP_Error( 'invalid_job', __( 'Invalid job selected.', 'job-portal' ), array( 'status' => 400 ) );
        }

        $fields = $request->get_param( 'fields' );
        if ( is_string( $fields ) ) {
            $decoded = json_decode( wp_unslash( $fields ), true );
            if ( json_last_error() === JSON_ERROR_NONE ) {
                $fields = $decoded;
            }
        }
        if ( ! is_array( $fields ) ) {
            return new WP_Error( 'invalid_fields', __( 'Invalid form submission.', 'job-portal' ), array( 'status' => 400 ) );
        }

        $title = sprintf( __( 'Application for %s', 'job-portal' ), $job->post_title );

        $application_id = wp_insert_post(
            array(
                'post_type'    => $this->application_post_type,
                'post_title'   => $title,
                'post_content' => '',
                'post_status'  => 'private',
                'post_author'  => get_current_user_id(),
            ),
            true
        );

        if ( is_wp_error( $application_id ) ) {
            return $application_id;
        }

        $sanitized_fields = array();
        foreach ( $fields as $field ) {
            $sanitized_fields[] = array(
                'label' => isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '',
                'value' => isset( $field['value'] ) ? wp_kses_post( $field['value'] ) : '',
            );
        }

        update_post_meta( $application_id, '_job_portal_job_id', $job_id );
        update_post_meta( $application_id, '_job_portal_fields', wp_json_encode( $sanitized_fields ) );

        $files = $request->get_file_params();
        if ( isset( $files['resume'] ) && ! empty( $files['resume']['size'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            $resume_id = media_handle_sideload( $files['resume'], 0 );
            if ( ! is_wp_error( $resume_id ) ) {
                update_post_meta( $application_id, '_job_portal_resume_id', (int) $resume_id );
            }
        }

        return rest_ensure_response( array( 'success' => true ) );
    }

    public function get_applications( WP_REST_Request $request ) {
        $job_id   = $request->get_param( 'job_id' );
        $page     = max( 1, (int) $request->get_param( 'page' ) );
        $per_page = (int) $request->get_param( 'per_page' );

        if ( $per_page < 1 ) {
            $per_page = 5;
        }

        $per_page = min( 100, $per_page );

        $query_args = array(
            'post_type'      => $this->application_post_type,
            'posts_per_page' => $per_page,
            'post_status'    => array( 'private' ),
            'paged'          => $page,
            'no_found_rows'  => false,
        );

        if ( $job_id ) {
            $query_args['meta_query'] = array(
                array(
                    'key'   => '_job_portal_job_id',
                    'value' => (int) $job_id,
                ),
            );
        }

        $query = new WP_Query( $query_args );

        $applications = array();
        foreach ( $query->posts as $post ) {
            $applications[] = $this->format_application( $post );
        }

        return rest_ensure_response(
            array(
                'items'       => $applications,
                'total'       => (int) $query->found_posts,
                'total_pages' => (int) $query->max_num_pages,
                'page'        => $page,
                'per_page'    => $per_page,
            )
        );
    }

    public function delete_application( WP_REST_Request $request ) {
        $application_id = (int) $request['id'];
        $deleted        = wp_delete_post( $application_id, true );

        if ( ! $deleted ) {
            return new WP_Error( 'delete_failed', __( 'Unable to delete application.', 'job-portal' ), array( 'status' => 400 ) );
        }

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    private function format_application( WP_Post $post ) {
        $fields     = get_post_meta( $post->ID, '_job_portal_fields', true );
        $resume_id  = (int) get_post_meta( $post->ID, '_job_portal_resume_id', true );
        $resume_url = $resume_id ? wp_get_attachment_url( $resume_id ) : null;

        return array(
            'id'        => $post->ID,
            'title'     => $post->post_title,
            'job_id'    => (int) get_post_meta( $post->ID, '_job_portal_job_id', true ),
            'applicant' => get_the_author_meta( 'display_name', $post->post_author ),
            'fields'    => $fields ? json_decode( $fields, true ) : array(),
            'resume'    => $resume_url,
            'job_title' => get_the_title( get_post_meta( $post->ID, '_job_portal_job_id', true ) ),
            'date'      => get_the_date( '', $post ),
        );
    }

    public function record_job_events( WP_REST_Request $request ) {
        $event = sanitize_key( $request->get_param( 'event' ) );
        if ( empty( $event ) ) {
            return new WP_Error( 'invalid_event', __( 'Event type is required.', 'job-portal' ), array( 'status' => 400 ) );
        }

        $valid_events = array( 'impression', 'detail', 'apply' );
        if ( ! in_array( $event, $valid_events, true ) ) {
            return new WP_Error( 'invalid_event', __( 'Unsupported event type.', 'job-portal' ), array( 'status' => 400 ) );
        }

        $job_ids = $request->get_param( 'job_ids' );

        if ( empty( $job_ids ) && isset( $request['id'] ) ) {
            $job_ids = array( absint( $request['id'] ) );
        }

        if ( ! is_array( $job_ids ) ) {
            $job_ids = array( (int) $job_ids );
        }

        $recorded = 0;

        foreach ( $job_ids as $job_id ) {
            $job_id = (int) $job_id;
            if ( $job_id <= 0 ) {
                continue;
            }

            $job = get_post( $job_id );
            if ( ! $job || $job->post_type !== $this->job_post_type ) {
                continue;
            }

            $this->increment_job_event( $job_id, $event );
            $recorded++;
        }

        return rest_ensure_response( array( 'recorded' => $recorded ) );
    }

    public function get_job_analytics( WP_REST_Request $request ) {
        $job_id = (int) $request->get_param( 'job_id' );
        $search = $request->get_param( 'search' );

        $args = array(
            'post_type'      => $this->job_post_type,
            'posts_per_page' => 100,
            'post_status'    => array( 'publish' ),
        );

        if ( $job_id ) {
            $args['p'] = $job_id;
        } elseif ( $search ) {
            $args['s'] = sanitize_text_field( $search );
        }

        $query = new WP_Query( $args );

        $items   = array();
        $summary = array(
            'impressions'  => 0,
            'detail_views' => 0,
            'apply_clicks' => 0,
            'applications' => 0,
        );

        foreach ( $query->posts as $post ) {
            $job_id           = $post->ID;
            $impressions      = $this->get_job_event_total( $job_id, 'impression' );
            $detail_views     = $this->get_job_event_total( $job_id, 'detail' );
            $apply_clicks     = $this->get_job_event_total( $job_id, 'apply' );
            $applications     = $this->count_applications_for_job( $job_id );
            $last_application = $this->get_last_application_date( $job_id );

            $items[] = array(
                'id'               => $job_id,
                'title'            => get_the_title( $post ),
                'impressions'      => $impressions,
                'detail_views'     => $detail_views,
                'apply_clicks'     => $apply_clicks,
                'applications'     => $applications,
                'conversion_rate'  => $detail_views > 0 ? round( ( $applications / $detail_views ) * 100, 2 ) : 0,
                'interest_rate'    => $impressions > 0 ? round( ( max( $apply_clicks, $applications ) / max( 1, $impressions ) ) * 100, 2 ) : 0,
                'last_application' => $last_application,
            );

            $summary['impressions']  += $impressions;
            $summary['detail_views'] += $detail_views;
            $summary['apply_clicks'] += $apply_clicks;
            $summary['applications'] += $applications;
        }

        return rest_ensure_response(
            array(
                'items'   => $items,
                'summary' => $summary,
            )
        );
    }

    private function increment_job_event( $job_id, $event ) {
        $key     = '_job_portal_event_' . $event;
        $current = (int) get_post_meta( $job_id, $key, true );
        update_post_meta( $job_id, $key, $current + 1 );
    }

    private function get_job_event_total( $job_id, $event ) {
        $key = '_job_portal_event_' . $event;
        return (int) get_post_meta( $job_id, $key, true );
    }

    private function count_applications_for_job( $job_id ) {
        $query = new WP_Query(
            array(
                'post_type'      => $this->application_post_type,
                'post_status'    => array( 'private' ),
                'posts_per_page' => 1,
                'paged'          => 1,
                'meta_query'     => array(
                    array(
                        'key'   => '_job_portal_job_id',
                        'value' => (int) $job_id,
                    ),
                ),
                'fields'         => 'ids',
                'no_found_rows'  => false,
            )
        );

        return (int) $query->found_posts;
    }

    private function get_last_application_date( $job_id ) {
        $latest = new WP_Query(
            array(
                'post_type'      => $this->application_post_type,
                'post_status'    => array( 'private' ),
                'posts_per_page' => 1,
                'meta_query'     => array(
                    array(
                        'key'   => '_job_portal_job_id',
                        'value' => (int) $job_id,
                    ),
                ),
                'orderby'        => 'date',
                'order'          => 'DESC',
            )
        );

        if ( empty( $latest->posts ) ) {
            return null;
        }

        return get_the_date( '', $latest->posts[0] );
    }

    public function get_forms() {
        $forms = get_option( 'job_portal_forms', array() );
        return rest_ensure_response( array_values( $forms ) );
    }

    public function get_form( WP_REST_Request $request ) {
        $form_id = sanitize_text_field( $request['id'] );
        $forms   = get_option( 'job_portal_forms', array() );

        if ( isset( $forms[ $form_id ] ) ) {
            return rest_ensure_response( $forms[ $form_id ] );
        }

        return new WP_Error( 'not_found', __( 'Form not found.', 'job-portal' ), array( 'status' => 404 ) );
    }

    public function create_form( WP_REST_Request $request ) {
        $forms = get_option( 'job_portal_forms', array() );

        $form = $this->sanitize_form( $request );
        $form['id'] = $this->generate_form_id();

        $forms[ $form['id'] ] = $form;

        update_option( 'job_portal_forms', $forms );

        return rest_ensure_response( $form );
    }

    public function update_form( WP_REST_Request $request ) {
        $form_id = sanitize_text_field( $request['id'] );
        $forms   = get_option( 'job_portal_forms', array() );

        if ( ! isset( $forms[ $form_id ] ) ) {
            return new WP_Error( 'not_found', __( 'Form not found.', 'job-portal' ), array( 'status' => 404 ) );
        }

        $form          = $this->sanitize_form( $request );
        $form['id']    = $form_id;
        $forms[ $form_id ] = $form;

        update_option( 'job_portal_forms', $forms );

        return rest_ensure_response( $form );
    }

    public function delete_form( WP_REST_Request $request ) {
        $form_id = sanitize_text_field( $request['id'] );
        $forms   = get_option( 'job_portal_forms', array() );

        if ( isset( $forms[ $form_id ] ) ) {
            unset( $forms[ $form_id ] );
            update_option( 'job_portal_forms', $forms );
        }

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    private function sanitize_form( WP_REST_Request $request ) {
        $name   = sanitize_text_field( $request->get_param( 'name' ) );
        $fields = $request->get_param( 'fields' );

        $sanitized_fields = array();
        if ( is_array( $fields ) ) {
            foreach ( $fields as $field ) {
                $sanitized_fields[] = array(
                    'label'   => isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '',
                    'type'    => isset( $field['type'] ) ? sanitize_text_field( $field['type'] ) : 'text',
                    'options' => isset( $field['options'] ) ? array_map( 'sanitize_text_field', (array) $field['options'] ) : array(),
                    'required'=> ! empty( $field['required'] ),
                );
            }
        }

        return array(
            'name'   => $name,
            'fields' => $sanitized_fields,
        );
    }

    private function generate_form_id() {
        return strtolower( uniqid( 'form_' ) );
    }

    public function can_manage_jobs() {
        return current_user_can( 'publish_' . $this->job_post_type . 's' );
    }

    public function require_login() {
        return is_user_logged_in();
    }

    private function get_job_args() {
        return array(
            'title'   => array(
                'required' => true,
                'type'     => 'string',
            ),
            'content' => array(
                'required' => true,
                'type'     => 'string',
            ),
            'form_id' => array(
                'required' => false,
                'type'     => 'string',
            ),
            'location' => array(
                'required' => false,
                'type'     => 'string',
            ),
            'company_name' => array(
                'required' => false,
                'type'     => 'string',
            ),
            'salary' => array(
                'required' => false,
                'type'     => 'string',
            ),
            'employment_type' => array(
                'required' => false,
                'type'     => 'string',
            ),
            'categories' => array(
                'required' => false,
            ),
        );
    }

    private function get_jobs_query_args() {
        return array(
            'search'   => array(
                'required' => false,
                'type'     => 'string',
            ),
            'location' => array(
                'required' => false,
                'type'     => 'string',
            ),
            'form_id'  => array(
                'required' => false,
                'type'     => 'string',
            ),
            'page'     => array(
                'required' => false,
                'type'     => 'integer',
                'minimum'  => 1,
            ),
            'per_page' => array(
                'required' => false,
                'type'     => 'integer',
                'minimum'  => 1,
                'maximum'  => 50,
            ),
            'category' => array(
                'required' => false,
            ),
        );
    }

    private function prepare_job_data( WP_REST_Request $request ) {
        $title   = sanitize_text_field( $request->get_param( 'title' ) );
        $content = wp_kses_post( $request->get_param( 'content' ) );
        $location = sanitize_text_field( $request->get_param( 'location' ) );
        $form_id = sanitize_text_field( $request->get_param( 'form_id' ) );

        if ( empty( $form_id ) && ! empty( $this->default_form_id ) ) {
            $form_id = $this->default_form_id;
        }

        $company_name    = sanitize_text_field( $request->get_param( 'company_name' ) );
        $salary          = sanitize_text_field( $request->get_param( 'salary' ) );
        $employment_type = sanitize_text_field( $request->get_param( 'employment_type' ) );

        $meta = $request->get_param( 'meta' );
        if ( ! is_array( $meta ) ) {
            $meta = array();
        }

        $categories = $this->parse_categories_param( $request->get_param( 'categories' ) );
        $remove_logo = filter_var( $request->get_param( 'remove_logo' ), FILTER_VALIDATE_BOOLEAN );

        return array(
            'title'           => $title,
            'content'         => $content,
            'location'        => $location,
            'form_id'         => $form_id,
            'company_name'    => $company_name,
            'salary'          => $salary,
            'employment_type' => $employment_type,
            'categories'      => $categories,
            'meta'            => $meta,
            'remove_logo'     => $remove_logo,
        );
    }

    private function parse_categories_param( $raw ) {
        if ( empty( $raw ) ) {
            return array();
        }

        if ( is_string( $raw ) ) {
            $decoded = json_decode( wp_unslash( $raw ), true );
            if ( json_last_error() === JSON_ERROR_NONE ) {
                $raw = $decoded;
            } elseif ( is_numeric( $raw ) ) {
                $raw = array( (int) $raw );
            } else {
                $term = get_term_by( 'slug', sanitize_title( $raw ), $this->category_taxonomy );
                if ( $term ) {
                    $raw = array( (int) $term->term_id );
                } else {
                    return array();
                }
            }
        }

        if ( ! is_array( $raw ) ) {
            return array();
        }

        $ids = array();
        foreach ( $raw as $value ) {
            if ( is_numeric( $value ) ) {
                $ids[] = (int) $value;
            }
        }

        return array_values( array_unique( $ids ) );
    }

    public function get_categories() {
        $terms = get_terms(
            array(
                'taxonomy'   => $this->category_taxonomy,
                'hide_empty' => false,
            )
        );

        if ( is_wp_error( $terms ) ) {
            return rest_ensure_response( array() );
        }

        $data = array();
        foreach ( $terms as $term ) {
            $data[] = $this->format_category( $term );
        }

        return rest_ensure_response( $data );
    }

    public function create_category( WP_REST_Request $request ) {
        $name = sanitize_text_field( $request->get_param( 'name' ) );
        if ( empty( $name ) ) {
            return new WP_Error( 'invalid_category', __( 'Category name is required.', 'job-portal' ), array( 'status' => 400 ) );
        }

        $slug  = sanitize_title( $request->get_param( 'slug' ) );
        $parent = (int) $request->get_param( 'parent' );

        $args = array();
        if ( ! empty( $slug ) ) {
            $args['slug'] = $slug;
        }
        if ( $parent > 0 ) {
            $args['parent'] = $parent;
        }

        $result = wp_insert_term( $name, $this->category_taxonomy, $args );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $term = get_term( $result['term_id'], $this->category_taxonomy );

        if ( is_wp_error( $term ) || ! $term ) {
            return new WP_Error( 'not_found', __( 'Unable to load category.', 'job-portal' ), array( 'status' => 500 ) );
        }

        return rest_ensure_response( $this->format_category( $term ) );
    }

    public function delete_category( WP_REST_Request $request ) {
        $term_id = (int) $request['id'];

        $deleted = wp_delete_term( $term_id, $this->category_taxonomy );

        if ( is_wp_error( $deleted ) ) {
            return $deleted;
        }

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    private function format_category( WP_Term $term ) {
        return array(
            'id'   => $term->term_id,
            'name' => $term->name,
            'slug' => $term->slug,
        );
    }
}
