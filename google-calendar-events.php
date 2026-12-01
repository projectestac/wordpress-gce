<?php
/**
 * Plugin Name: Simple Calendar
 * Plugin URI:  https://simplecalendar.io
 * Description: Display Google Calendar events on your WordPress site in real-time synchronization. Fully customizable and 100% mobile responsive.
 * Author:      Simple Calendar
 * Author URI:  https://simplecalendar.io
 * Version:    4.3.4
 * Text Domain: google-calendar-events
 * Domain Path: /i18n
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 *
 * @copyright   2013-2023 Xtendify Technologies. All rights reserved.
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit();
}

// Plugin constants.
$this_plugin_path = trailingslashit(dirname(__FILE__));
$this_plugin_dir = plugin_dir_url(__FILE__);
$this_plugin_constants = [
	'SIMPLE_CALENDAR_VERSION' => '4.3.4',
	'SIMPLE_CALENDAR_MAIN_FILE' => __FILE__,
	'SIMPLE_CALENDAR_URL' => $this_plugin_dir,
	'SIMPLE_CALENDAR_ASSETS' => $this_plugin_dir . 'assets/',
	'SIMPLE_CALENDAR_PATH' => $this_plugin_path,
	'SIMPLE_CALENDAR_INC' => $this_plugin_path . 'includes/',
	'SIMPLE_CALENDAR_OAUTH_HELPER_AUTH_DOMAIN' => 'https://auth.simplecalendar.io/',
];
foreach ($this_plugin_constants as $constant => $value) {
	if (!defined($constant)) {
		define($constant, $value);
	}
}

// Plugin requirements

include_once 'includes/wp-requirements.php';

// Check plugin requirements before loading plugin.
$this_plugin_checks = new SimCal_WP_Requirements('Simple Calendar', plugin_basename(__FILE__), [
	'PHP' => '7.3',
	'WordPress' => '5.3',
	'Extensions' => ['curl', 'iconv', 'json', 'mbstring'],
]);
if ($this_plugin_checks->pass() === false) {
	$this_plugin_checks->halt();

	return;
}

include_once 'third-party/vendor/autoload.php';

// XTEC ************ AFEGIT - Use the Google API key of XTECBlocs (WP_GOOGLE_API_KEY) in the blogs that don't have
// their own key. The key is never shown in the forms nor saved in the blog, and it is considered verified
// 2026.12.01 @aginard
function xtec_simcal_network_api_key(): string
{
	return defined('WP_GOOGLE_API_KEY') ? trim((string) WP_GOOGLE_API_KEY) : '';
}

function xtec_simcal_add_network_api_key($feeds)
{
	$network_key = xtec_simcal_network_api_key();
	if ($network_key === '') {
		return $feeds;
	}
	$feeds = is_array($feeds) ? $feeds : [];
	if (trim((string) ($feeds['google']['api_key'] ?? '')) === '') {
		$feeds['google']['api_key'] = $network_key;
	}
	return $feeds;
}

add_filter('option_simple-calendar_settings_feeds', 'xtec_simcal_add_network_api_key');
add_filter('default_option_simple-calendar_settings_feeds', 'xtec_simcal_add_network_api_key');

add_filter('pre_update_option_simple-calendar_settings_feeds', function ($feeds) {
	$network_key = xtec_simcal_network_api_key();
	if ($network_key !== '' && is_array($feeds) && trim((string) ($feeds['google']['api_key'] ?? '')) === $network_key) {
		$feeds['google']['api_key'] = '';
	}
	return $feeds;
});

function xtec_simcal_network_api_key_hash($hash)
{
	$network_key = xtec_simcal_network_api_key();
	if (empty($hash) && $network_key !== '' && defined('SIMCAL_CONNECT_GOOGLE_API_KEY_VERIFY_SCHEME')) {
		return wp_hash($network_key, SIMCAL_CONNECT_GOOGLE_API_KEY_VERIFY_SCHEME);
	}
	return $hash;
}

add_filter('option_simple_calendar_connect_core_api_key_verified_hash', 'xtec_simcal_network_api_key_hash');
add_filter('default_option_simple_calendar_connect_core_api_key_verified_hash', 'xtec_simcal_network_api_key_hash');
// ************ FI

// Load plugin.
include_once 'includes/main.php';
