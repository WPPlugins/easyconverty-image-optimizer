<?php
/**
 * Plugin Name:       EasyConverty Image Optimizer
 * Plugin URI:        https://github.com/nmahd/easyconverty-image-optimizer
 * Description:       Convert JPG and PNG images to WebP or AVIF, resize oversized photos, and strip EXIF/XMP/C2PA metadata locally in your browser with zero external API calls.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            EasyConverty
 * Author URI:        https://easyconverty.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       easyconverty-image-optimizer
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ECIO_VERSION', '1.0.0' );
define( 'ECIO_PLUGIN_FILE', __FILE__ );
define( 'ECIO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ECIO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ECIO_OPTION_KEY', 'ecio_settings' );

require_once ECIO_PLUGIN_DIR . 'includes/class-ecio-settings.php';
require_once ECIO_PLUGIN_DIR . 'includes/class-ecio-media.php';
require_once ECIO_PLUGIN_DIR . 'includes/class-ecio-rest.php';
require_once ECIO_PLUGIN_DIR . 'admin/class-ecio-admin.php';
require_once ECIO_PLUGIN_DIR . 'includes/class-ecio-plugin.php';

register_activation_hook( ECIO_PLUGIN_FILE, array( 'ECIO_Plugin', 'activate' ) );
register_deactivation_hook( ECIO_PLUGIN_FILE, array( 'ECIO_Plugin', 'deactivate' ) );

/**
 * Bootstrap the EasyConverty Image Optimizer plugin.
 *
 * @since 1.0.0
 * @return ECIO_Plugin
 */
function ecio_bootstrap() {
	return ECIO_Plugin::get_instance();
}
add_action( 'plugins_loaded', 'ecio_bootstrap' );
