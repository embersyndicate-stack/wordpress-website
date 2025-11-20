<?php
/**
 * Handles resort manager permissions and user flags.
 *
 * @package StayHereResorts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Resort_Booking_Permissions {

    /**
     * Instance.
     *
     * @var Resort_Booking_Permissions|null
     */
    protected static $instance = null;

    /**
     * Get singleton instance.
     *
     * @return Resort_Booking_Permissions
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action( 'init', array( $this, 'bootstrap_capabilities' ) );
        add_action( 'show_user_profile', array( $this, 'render_user_field' ) );
        add_action( 'edit_user_profile', array( $this, 'render_user_field' ) );
        add_action( 'personal_options_update', array( $this, 'save_user_field' ) );
        add_action( 'edit_user_profile_update', array( $this, 'save_user_field' ) );
    }

    /**
     * Ensure administrators have dashboard capability by default.
     */
    public function bootstrap_capabilities() {
        $role = get_role( 'administrator' );
        if ( $role && ! $role->has_cap( 'manage_resort_dashboard' ) ) {
            $role->add_cap( 'manage_resort_dashboard' );
        }
    }

    /**
     * Render opt-in checkbox on user profile.
     *
     * @param WP_User $user User object.
     */
    public function render_user_field( $user ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $enabled = (bool) get_user_meta( $user->ID, 'resort_manager_enabled', true );
        ?>
        <h2><?php esc_html_e( 'StayHere Resort Access', 'stayhere-resorts' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Enable Resort Dashboard', 'stayhere-resorts' ); ?></th>
                <td>
                    <label for="resort_manager_enabled">
                        <input type="checkbox" name="resort_manager_enabled" id="resort_manager_enabled" value="1" <?php checked( $enabled ); ?> />
                        <?php esc_html_e( 'Allow this user to manage a resort and receive bookings.', 'stayhere-resorts' ); ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Save the opt-in checkbox.
     *
     * @param int $user_id User ID.
     */
    public function save_user_field( $user_id ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $value = isset( $_POST['resort_manager_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
        update_user_meta( $user_id, 'resort_manager_enabled', $value );
    }

    /**
     * Determine whether a user can manage their resort dashboard.
     *
     * @param int $user_id User ID.
     *
     * @return bool
     */
    public static function user_can_manage( $user_id ) {
        if ( user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'manage_resort_dashboard' ) ) {
            return true;
        }

        return (bool) get_user_meta( $user_id, 'resort_manager_enabled', true );
    }
}
