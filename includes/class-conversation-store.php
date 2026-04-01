<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_Conversation_Store {

	const POST_TYPE = 'wpb_conversation';

	/**
	 * Register the custom post type used to persist conversations.
	 * Hook this to 'init'.
	 */
	public function register_post_type() {
		register_post_type( self::POST_TYPE, [
			'public'   => false,
			'show_ui'  => false,
			'supports' => [ 'title', 'author' ],
		] );
	}

	// -------------------------------------------------------------------------
	// Conversation lifecycle
	// -------------------------------------------------------------------------

	/**
	 * Create a new conversation. Returns the post ID or WP_Error.
	 */
	public function create( string $first_message ) {
		$id = wp_insert_post( [
			'post_type'   => self::POST_TYPE,
			'post_title'  => wp_trim_words( $first_message, 8, '…' ),
			'post_status' => 'private',
			'post_author' => get_current_user_id(),
		], true );

		if ( ! is_wp_error( $id ) ) {
			// Initialise the messages meta so get_messages() always returns an array.
			add_post_meta( $id, '_wpb_messages', [], true );
		}

		return $id;
	}

	/**
	 * Return a single conversation as an array, or WP_Error if not found / not owned.
	 */
	public function get( int $id ) {
		$post = get_post( $id );

		if ( ! $post || $post->post_type !== self::POST_TYPE ) {
			return new WP_Error( 'not_found', __( 'Conversation not found.', 'wp-plugin-builder' ), [ 'status' => 404 ] );
		}

		if ( ! $this->current_user_can_access( $post ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to access this conversation.', 'wp-plugin-builder' ), [ 'status' => 403 ] );
		}

		return [
			'id'             => $post->ID,
			'title'          => $post->post_title,
			'date'           => $post->post_date,
			'messages'       => $this->get_messages( $id ),
			'current_plugin' => $this->get_current_plugin( $id ),
		];
	}

	/**
	 * List conversations for the current user, newest first.
	 */
	public function list( int $limit = 50 ): array {
		$posts = get_posts( [
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'private',
			'author'         => get_current_user_id(),
			'posts_per_page' => $limit,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		] );

		return array_map( function ( $post ) {
			$plugin = get_post_meta( $post->ID, '_wpb_current_plugin', true );
			return [
				'id'          => $post->ID,
				'title'       => $post->post_title,
				'modified'    => $post->post_modified,
				'plugin_name' => ! empty( $plugin['plugin_name'] ) ? $plugin['plugin_name'] : null,
				'plugin_slug' => ! empty( $plugin['plugin_slug'] ) ? $plugin['plugin_slug'] : null,
			];
		}, $posts );
	}

	/**
	 * Permanently delete a conversation. Returns true or WP_Error.
	 */
	public function delete( int $id ) {
		$post = get_post( $id );

		if ( ! $post || $post->post_type !== self::POST_TYPE ) {
			return new WP_Error( 'not_found', __( 'Conversation not found.', 'wp-plugin-builder' ), [ 'status' => 404 ] );
		}

		if ( ! $this->current_user_can_access( $post ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to delete this conversation.', 'wp-plugin-builder' ), [ 'status' => 403 ] );
		}

		return (bool) wp_delete_post( $id, true );
	}

	// -------------------------------------------------------------------------
	// Messages
	// -------------------------------------------------------------------------

	public function get_messages( int $id ): array {
		// Stored in post meta to avoid wp_update_post content filters
		// (wpautop, kses, etc.) corrupting the JSON.
		$messages = get_post_meta( $id, '_wpb_messages', true );
		return is_array( $messages ) ? $messages : [];
	}

	/**
	 * Append a message to the conversation.
	 *
	 * Each message is an array with at minimum:
	 *   'role'      => 'user' | 'assistant'
	 *   'content'   => string  (raw text; for assistant, the natural-language summary)
	 *   'timestamp' => int
	 *
	 * Assistant messages also carry:
	 *   'parsed'    => array   (the decoded AI response, including php_code)
	 */
	public function add_message( int $id, array $message ): bool {
		$messages   = $this->get_messages( $id );
		$messages[] = $message;
		return (bool) update_post_meta( $id, '_wpb_messages', $messages );
	}

	// -------------------------------------------------------------------------
	// Current plugin state
	// -------------------------------------------------------------------------

	public function set_current_plugin( int $id, array $plugin_data ): void {
		update_post_meta( $id, '_wpb_current_plugin', $plugin_data );
	}

	public function get_current_plugin( int $id ): ?array {
		$data = get_post_meta( $id, '_wpb_current_plugin', true );
		return is_array( $data ) ? $data : null;
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	private function current_user_can_access( WP_Post $post ): bool {
		return (int) $post->post_author === get_current_user_id()
			|| current_user_can( 'manage_options' );
	}
}
