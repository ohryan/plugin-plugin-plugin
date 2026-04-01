<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_REST_Controller {

	public function init() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes() {
		$namespace = 'wp-plugin-builder/v1';

		// Start or continue a conversation — returns a job ID immediately.
		register_rest_route( $namespace, '/chat', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'chat' ],
			'permission_callback' => [ $this, 'manage_options_check' ],
			'args'                => [
				'message'         => [
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
					'validate_callback' => fn( $v ) => ! empty( trim( $v ) ),
				],
				'conversation_id' => [
					'required'          => false,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				],
			],
		] );

		// List conversations.
		register_rest_route( $namespace, '/conversations', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'list_conversations' ],
			'permission_callback' => [ $this, 'manage_options_check' ],
		] );

		// Get a single conversation.
		register_rest_route( $namespace, '/conversations/(?P<id>\d+)', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'get_conversation' ],
			'permission_callback' => [ $this, 'manage_options_check' ],
			'args'                => [
				'id' => [ 'type' => 'integer', 'sanitize_callback' => 'absint' ],
			],
		] );

		// Delete a conversation.
		register_rest_route( $namespace, '/conversations/(?P<id>\d+)', [
			'methods'             => WP_REST_Server::DELETABLE,
			'callback'            => [ $this, 'delete_conversation' ],
			'permission_callback' => [ $this, 'manage_options_check' ],
			'args'                => [
				'id' => [ 'type' => 'integer', 'sanitize_callback' => 'absint' ],
			],
		] );

		// Install and activate a generated plugin.
		register_rest_route( $namespace, '/install', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'install' ],
			'permission_callback' => [ $this, 'install_plugins_check' ],
			'args'                => [
				'plugin_name' => [ 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ],
				'plugin_slug' => [ 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_title' ],
				'php_code'    => [ 'required' => true, 'type' => 'string' ],
			],
		] );
	}

	// -------------------------------------------------------------------------
	// Permission callbacks
	// -------------------------------------------------------------------------

	public function manage_options_check() {
		return current_user_can( 'manage_options' );
	}

	public function install_plugins_check() {
		return current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' );
	}

	// -------------------------------------------------------------------------
	// Route handlers
	// -------------------------------------------------------------------------

	public function chat( WP_REST_Request $request ) {
		$service = new WP_Plugin_Builder_Chat_Service();
		$result  = $service->process(
			get_current_user_id(),
			$request->get_param( 'message' ),
			$request->get_param( 'conversation_id' ) ?: null
		);
		return rest_ensure_response( $result );
	}

	public function list_conversations() {
		$store = new WP_Plugin_Builder_Conversation_Store();
		return rest_ensure_response( $store->list() );
	}

	public function get_conversation( WP_REST_Request $request ) {
		$store  = new WP_Plugin_Builder_Conversation_Store();
		$result = $store->get( $request->get_param( 'id' ) );
		return rest_ensure_response( $result );
	}

	public function delete_conversation( WP_REST_Request $request ) {
		$store  = new WP_Plugin_Builder_Conversation_Store();
		$result = $store->delete( $request->get_param( 'id' ) );

		if ( is_wp_error( $result ) ) {
			return rest_ensure_response( $result );
		}

		return rest_ensure_response( [ 'deleted' => true ] );
	}

	public function install( WP_REST_Request $request ) {
		$installer = new WP_Plugin_Builder_Plugin_Installer();
		$result    = $installer->install_and_activate(
			$request->get_param( 'plugin_name' ),
			$request->get_param( 'plugin_slug' ),
			$request->get_param( 'php_code' )
		);
		return rest_ensure_response( $result );
	}
}
