<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the core chat processing logic — generating a response and
 * persisting it to the conversation store.
 *
 * Used by both the REST controller (synchronous path, kept for fallback)
 * and the admin-ajax background job handler (async path).
 */
class WP_Plugin_Builder_Chat_Service {

	/**
	 * Process a single chat turn.
	 *
	 * @param int      $user_id         The user who sent the message.
	 * @param string   $message         The current user message.
	 * @param int|null $conversation_id Existing conversation, or null to create one.
	 *
	 * @return array|WP_Error  On success: { conversation_id, parsed }
	 */
	public function process( int $user_id, string $message, ?int $conversation_id ) {
		// Ensure WordPress functions that rely on the current user work correctly
		// when called from a background (admin-ajax) context.
		if ( get_current_user_id() !== $user_id ) {
			wp_set_current_user( $user_id );
		}

		$store = new WP_Plugin_Builder_Conversation_Store();

		if ( ! $conversation_id ) {
			$conversation_id = $store->create( $message );
			if ( is_wp_error( $conversation_id ) ) {
				return $conversation_id;
			}
		}

		$history   = $this->build_history( $store->get_messages( $conversation_id ) );
		$generator = new WP_Plugin_Builder_Code_Generator();
		$result    = $generator->generate( $message, $history );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// Persist both sides of the turn.
		$store->add_message( $conversation_id, [
			'role'      => 'user',
			'content'   => $message,
			'timestamp' => time(),
		] );

		$store->add_message( $conversation_id, [
			'role'      => 'assistant',
			'content'   => $result['message'],  // natural language for history replay
			'parsed'    => $result,
			'timestamp' => time(),
		] );

		if ( ! empty( $result['plugin_name'] ) ) {
			$store->set_current_plugin( $conversation_id, $result );
		}

		return [
			'conversation_id' => $conversation_id,
			'parsed'          => $result,
		];
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Format stored messages for use as conversation history in the prompt.
	 */
	private function build_history( array $messages ): array {
		return array_map( function ( $msg ) {
			if ( $msg['role'] !== 'user' ) {
				$content = $msg['content'] ?? ''; // already the natural-language message text

				// If this turn produced a plugin, append a brief note so the AI
				// retains awareness of what it previously generated.
				if ( ! empty( $msg['parsed']['plugin_name'] ) ) {
					$content .= sprintf(
						"\n\n[Plugin generated: \"%s\" (%s)]",
						$msg['parsed']['plugin_name'],
						$msg['parsed']['plugin_slug']
					);
				}

				return [ 'role' => 'model', 'content' => $content ];
			}

			return [ 'role' => 'user', 'content' => $msg['content'] ];
		}, $messages );
	}
}
