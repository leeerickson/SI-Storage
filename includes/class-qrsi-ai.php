<?php
/**
 * Optional AI help: look at a photo of an open box and suggest the items in it.
 *
 * Uses the Claude API over plain HTTP (wp_remote_post) so the plugin has no Composer
 * dependency. It's off until an API key is saved in SI Storage → Settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_AI {

	const OPTION_KEY   = 'qrsi_ai_key';
	const OPTION_MODEL = 'qrsi_ai_model';
	const DEFAULT_MODEL = 'claude-opus-5-5';
	const ENDPOINT      = 'https://api.anthropic.com/v1/messages';

	public static function enabled() {
		return '' !== self::key();
	}

	private static function key() {
		$key = defined( 'QRSI_ANTHROPIC_API_KEY' ) ? QRSI_ANTHROPIC_API_KEY : get_option( self::OPTION_KEY, '' );
		return trim( (string) $key );
	}

	public static function model() {
		$m = trim( (string) get_option( self::OPTION_MODEL, '' ) );
		return '' === $m ? self::DEFAULT_MODEL : $m;
	}

	/**
	 * Suggest items visible in an image from the media library.
	 *
	 * @return array|WP_Error List of { name, qty, notes }.
	 */
	public static function suggest_items( $attachment_id, $context = '' ) {
		if ( ! self::enabled() ) {
			return new WP_Error( 'qrsi_ai_off', __( 'AI suggestions are turned off. Add an API key in SI Storage → Settings.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		$path = self::image_path( $attachment_id );
		if ( ! $path ) {
			return new WP_Error( 'qrsi_ai_image', __( 'That photo could not be read.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		$mime = wp_check_filetype( $path );
		$mime = in_array( $mime['type'], array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true ) ? $mime['type'] : 'image/jpeg';

		$schema = array(
			'type'                 => 'object',
			'properties'           => array(
				'items' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'name'  => array( 'type' => 'string' ),
							'qty'   => array( 'type' => 'integer' ),
							'notes' => array( 'type' => 'string' ),
						),
						'required'             => array( 'name', 'qty', 'notes' ),
						'additionalProperties' => false,
					),
				),
			),
			'required'             => array( 'items' ),
			'additionalProperties' => false,
		);

		$prompt = "This photo shows the inside of a household storage container. List the distinct items you can see so they can be added to a home inventory.\n"
			. "- Use short, plain names a person would search for (e.g. \"Extension cord\", \"Wool mittens\").\n"
			. "- Group identical items and give a count in qty; use 1 when unsure.\n"
			. "- Put useful visible details (colour, size, brand) in notes, otherwise an empty string.\n"
			. "- Only list things you can actually see. Skip the container itself and packing material.";
		if ( '' !== trim( $context ) ) {
			$prompt .= "\nThe container is called: " . sanitize_text_field( $context );
		}

		$body = array(
			'model'         => self::model(),
			'max_tokens'    => 16000,
			// A simple visual listing task: low effort keeps it quick and inexpensive.
			'output_config' => array(
				'effort' => 'low',
				'format' => array( 'type' => 'json_schema', 'schema' => $schema ),
			),
			// If the model declines, the API retries on a suitable fallback model in the same call.
			'fallbacks'     => 'default',
			'messages'      => array(
				array(
					'role'    => 'user',
					'content' => array(
						array(
							'type'   => 'image',
							'source' => array(
								'type'       => 'base64',
								'media_type' => $mime,
								'data'       => base64_encode( file_get_contents( $path ) ), // phpcs:ignore WordPress.WP.AlternativeFunctions
							),
						),
						array( 'type' => 'text', 'text' => $prompt ),
					),
				),
			),
		);

		$res = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 90,
				'headers' => array(
					'Content-Type'      => 'application/json',
					'x-api-key'         => self::key(),
					'anthropic-version' => '2026-10-21',
					'anthropic-beta'    => 'server-side-fallback-2026-07-01',
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'qrsi_ai_network', __( 'Couldn’t reach the AI service. Try again in a moment.', 'qr-storage-inventory' ), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : '';
			if ( 401 === $code ) {
				$msg = __( 'The AI API key was rejected. Check it in SI Storage → Settings.', 'qr-storage-inventory' );
			} elseif ( 429 === $code || 529 === $code ) {
				$msg = __( 'The AI service is busy. Try again in a minute.', 'qr-storage-inventory' );
			}
			return new WP_Error( 'qrsi_ai_api', $msg ? $msg : __( 'The AI request failed.', 'qr-storage-inventory' ), array( 'status' => 502 ) );
		}
		if ( isset( $data['stop_reason'] ) && 'refusal' === $data['stop_reason'] ) {
			return new WP_Error( 'qrsi_ai_refusal', __( 'The AI couldn’t describe this photo. Try another one, or add items by hand.', 'qr-storage-inventory' ), array( 'status' => 422 ) );
		}

		$text = '';
		foreach ( isset( $data['content'] ) ? (array) $data['content'] : array() as $block ) {
			if ( isset( $block['type'] ) && 'text' === $block['type'] ) {
				$text .= $block['text'];
			}
		}
		$parsed = json_decode( $text, true );
		if ( ! is_array( $parsed ) || ! isset( $parsed['items'] ) || ! is_array( $parsed['items'] ) ) {
			return new WP_Error( 'qrsi_ai_parse', __( 'The AI reply couldn’t be read. Try again.', 'qr-storage-inventory' ), array( 'status' => 502 ) );
		}

		$out = array();
		foreach ( array_slice( $parsed['items'], 0, 60 ) as $item ) {
			$name = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$qty   = isset( $item['qty'] ) ? max( 1, (int) $item['qty'] ) : 1;
			$out[] = array(
				'name'  => $name,
				'qty'   => (string) $qty,
				'notes' => isset( $item['notes'] ) ? sanitize_text_field( $item['notes'] ) : '',
			);
		}
		return $out;
	}

	/** Prefer the "large" size (smaller upload, plenty of detail), falling back to the original. */
	private static function image_path( $attachment_id ) {
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return '';
		}
		$file = get_attached_file( $attachment_id );
		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( $file && ! empty( $meta['sizes']['large']['file'] ) ) {
			$large = path_join( dirname( $file ), $meta['sizes']['large']['file'] );
			if ( file_exists( $large ) ) {
				return $large;
			}
		}
		return ( $file && file_exists( $file ) ) ? $file : '';
	}
}
