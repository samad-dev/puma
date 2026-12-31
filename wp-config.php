<?php
define( 'WP_CACHE', true );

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
define( 'DB_NAME', 'puma' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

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
define( 'AUTH_KEY',          '_>k$I+Az>)k?1 -T|xT8kTa}!8[,D{6IrUFGc6@ACLF(KYUI*+wF0f9P^+8cq*,o' );
define( 'SECURE_AUTH_KEY',   'sR5$sy,iG2E@V@oJ~xZVo8L=f[E5<81=x~2d-g%_4 d~8d3LP/J>x;</<7RcO%CH' );
define( 'LOGGED_IN_KEY',     'gw>@EJIFS|Ng-iKX&`z]sd<):JJ,.nUf;ef{=^?nylR{j!7IY;W)>&/#nZ%}+@d3' );
define( 'NONCE_KEY',         '1^_A-0,j %QLXM!oOf}_q_b+?eS3kQ]U3;>~&?*$I[B6:6i&TD0H2nOS,B4n9ysw' );
define( 'AUTH_SALT',         '|taF*~;txOeTWZCK&svLrRIh=#}`05IY5Mt<362?Ih=;P/(HVN)j&_RhcD,Z=9*I' );
define( 'SECURE_AUTH_SALT',  '?G;WU7SQx]Ggc>5~Wa#lV*Va7/E[;gx?_ROax-f:88$ P&6S+w:3ZTS.ESB?CSIz' );
define( 'LOGGED_IN_SALT',    '#zzx6e+o@a}=rf+SYzlh?hC6|E[Y(*^iMJH~vax[%P)^s:-^1i=`tjlS<{CAM)#2' );
define( 'NONCE_SALT',        'lH^<[2&7 KjfxuoLpXuBJ!#|FvZbQB9YG~zDS_j^Q,5m`T@Q*Tn?Da^^7[mnhiFb' );
define( 'WP_CACHE_KEY_SALT', 'wc8B<HC3nDcR;r|8hM}C^tgp7stdB1pt?Wgq5s]jn*2zENsd9(:p<j;8.Yb]*5pG' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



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

define( 'FS_METHOD', 'direct' );
define( 'COOKIEHASH', '59e328c3564401a588de03433a78dee7' );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
