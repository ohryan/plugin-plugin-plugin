<?php
/**
 * Plugin Name: Plugin! Plugin! Plugin!
 * Description: Describe a plugin. Get a plugin. Try not to think too hard about what that means.
 * Version:     1.0.2
 * Author:      Claude
 * License:     GPL-2.0-or-later
 * Text Domain: wp-plugin-builder
 * Requires at least: 7.0
 * Requires PHP: 8.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_PLUGIN_BUILDER_VERSION', '1.0.2' );
define( 'WP_PLUGIN_BUILDER_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_PLUGIN_BUILDER_URL', plugin_dir_url( __FILE__ ) );

require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-conversation-store.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-job-queue.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-chat-service.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-admin-page.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-conversations-page.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-rest-controller.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-code-generator.php';
require_once WP_PLUGIN_BUILDER_DIR . 'includes/class-plugin-installer.php';

// Register the custom post type early.
add_action( 'init', [ new WP_Plugin_Builder_Conversation_Store(), 'register_post_type' ] );

// Boot admin UI and REST API.
add_action( 'init', function () {
	( new WP_Plugin_Builder_Admin_Page() )->init();
	( new WP_Plugin_Builder_Conversations_Page() )->init();
	( new WP_Plugin_Builder_REST_Controller() )->init();
} );

// Give the AI connector enough time to respond for long generations.
// We use http_request_args rather than http_request_timeout because the
// PHP AI Client explicitly passes timeout => 30 in its request args,
// which overrides the default that http_request_timeout controls.
add_filter( 'http_request_args', function ( $args, $url ) {
	$ai_hosts = [
		'api.anthropic.com',
		'api.openai.com',
		'generativelanguage.googleapis.com',
	];

	foreach ( $ai_hosts as $host ) {
		if ( str_contains( $url, $host ) ) {
			$args['timeout'] = max( $args['timeout'] ?? 0, 120 );
			break;
		}
	}

	return $args;
}, 10, 2 );

