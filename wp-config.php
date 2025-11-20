<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'admin_wp_a2h1j' );

/** Database username */
define( 'DB_USER', 'wp_hz72x' );

/** Database password */
define( 'DB_PASSWORD', 'kEX65CZvxf3%BC~s' );

/** Database hostname */
define( 'DB_HOST', 'localhost:3306' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY', 'X~2hE/x2ik5i+Z/oNl43oj;9-0DYnzu|f##BhVjvxmT5#1y@#OAW&2;9MNMHj9jL');
define('SECURE_AUTH_KEY', '08B~o2-;BcQ;TS3N2*3wM37[AFYC6d#5U-7aQ)t4~Jo21ZR4!+/%2g&EC!Y6:0ya');
define('LOGGED_IN_KEY', '*U5yg5&joPl)yel~7!@kl675Tp3#u2y4ryOy5pY)i5zXTo!8g205q*qM(rgPFili');
define('NONCE_KEY', 'yXwFMEj08Mu87Ub2Q]5D6eu9:ie@&Ql-[%fV85Q0~lJh_S6)WHs5*P47-a)nJ99k');
define('AUTH_SALT', '#:4ez4ST8d!~E3iq&YEaqbl3nrtZm8j-MS%-]j&_/a_CJqvIZh#5P&83)l3V1#/w');
define('SECURE_AUTH_SALT', '0@fuf59:1N~qocy|V+wyE16l3Goa0gMt6KZcZ5n53T6:Mx8%66oKzD&1HDx!3467');
define('LOGGED_IN_SALT', ')FK;HN-3KJu8B480&w!]Z[V_-LxdG1I8*xT*27(@Iuo87&yLJw&tUBxxxE)Fp(Zs');
define('NONCE_SALT', 'L_I1hA6b+/Z;z*89KM@XQ8WT*6_*q-wab-q&s/25xr&6G[2+JfL+v0uo9r~92GAZ');


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'LqXIEeEP_';


/* Add any custom values between this line and the "stop editing" line. */

define('WP_ALLOW_MULTISITE', true);
define('WP_AUTO_UPDATE_CORE', false);

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', false );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
