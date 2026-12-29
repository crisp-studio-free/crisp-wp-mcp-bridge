<?php
/**
 * Free edition REST API: read-only content inspection under /wp-json/crisp-mcp/v1/.
 *
 * @package CrispWPMCPBridge
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

final class CWMB_Lite_Rest {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'error_headers' ), 10, 3 );
	}

	/**
	 * Routes.
	 */
	public static function register_routes(): void {
		$ns = CWMB_API_NAMESPACE;

		register_rest_route(
			$ns,
			'/health',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'health' ),
					'permission_callback' => '__return_true',
				),
			)
		);

		register_rest_route(
			$ns,
			'/content',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_content' ),
					'permission_callback' => array( __CLASS__, 'authorize' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/content/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_content' ),
					'permission_callback' => array( __CLASS__, 'authorize' ),
					'args'                => array(
						'id' => array(
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * Bearer token + rate limit check.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function authorize( WP_REST_Request $request ) {
		$header = $request->get_header( 'authorization' );
		$raw    = '';
		if ( is_string( $header ) && preg_match( '/^Bearer\s+(\S+)\s*$/i', trim( $header ), $matches ) ) {
			$raw = (string) $matches[1];
		}
		if ( '' === $raw ) {
			return new WP_Error( 'cwmb_missing_token', __( 'A bearer token is required. Send "Authorization: Bearer cwmb_…" with a token created in WP Admin → Crisp MCP Bridge → Tokens.', 'crisp-wp-mcp-bridge' ), array( 'status' => 401 ) );
		}

		$row = CWMB_Lite_Tokens::authenticate( $raw );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$settings = CWMB_Lite_Install::settings();
		$limit    = max( 5, min( 600, (int) $settings['rate_limit_per_minute'] ) );
		$key      = 'cwmb_lite_rl_' . md5( (int) $row['id'] . '|' . $row['token_hash'] );
		$count    = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return new WP_Error(
				'cwmb_rate_limited',
				sprintf( /* translators: %d: requests per minute. */ __( 'Rate limit reached: this token may make %d requests per minute. Try again in a minute.', 'crisp-wp-mcp-bridge' ), $limit ),
				array(
					'status'      => 429,
					'retry_after' => 60,
				)
			);
		}
		set_transient( $key, $count + 1, 60 );

		CWMB_Lite_Tokens::touch( $row );
		return true;
	}

	/**
	 * Protocol headers on errors.
	 *
	 * @param WP_REST_Response $response Response.
	 * @param WP_REST_Server   $server   Server.
	 * @param WP_REST_Request  $request  Request.
	 * @return WP_REST_Response
	 */
	public static function error_headers( $response, $server, $request ) {
		if ( ! is_object( $response ) || ! method_exists( $response, 'get_status' ) ) {
			return $response;
		}
		if ( 401 === (int) $response->get_status() ) {
			$response->header( 'WWW-Authenticate', 'Bearer realm="crisp-mcp"' );
		}
		if ( 429 === (int) $response->get_status() ) {
			$response->header( 'Retry-After', '60' );
		}
		return $response;
	}

	/**
	 * GET /health.
	 */
	public static function health(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'ok'             => true,
				'name'           => 'Crisp WP MCP Bridge',
				'edition'        => 'free',
				'version'        => CWMB_VERSION,
				'api_version'    => 1,
				'rest_namespace' => CWMB_API_NAMESPACE,
				'mode'           => 'read_only',
			),
			200
		);
	}

	/**
	 * GET /content.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function list_content( WP_REST_Request $request ) {
		$settings = CWMB_Lite_Install::settings();
		$allowed  = (array) $settings['allowed_post_types'];

		$type = sanitize_key( (string) ( $request->get_param( 'type' ) ?? 'post' ) );
		if ( 'any' === $type ) {
			$types = array_values( $allowed );
		} else {
			if ( ! in_array( $type, $allowed, true ) ) {
				return new WP_Error(
					'cwmb_invalid_type',
					sprintf( /* translators: 1: post type, 2: enabled types. */ __( 'Post type "%1$s" is not enabled. Enabled types: %2$s.', 'crisp-wp-mcp-bridge' ), $type, implode( ', ', $allowed ) ),
					array( 'status' => 400 )
				);
			}
			$types = array( $type );
		}

		$status_map = array(
			'publish' => array( 'publish' ),
			'draft'   => array( 'draft' ),
			'pending' => array( 'pending' ),
			'private' => array( 'private' ),
			'future'  => array( 'future' ),
			'any'     => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		);
		$status_key = sanitize_key( (string) ( $request->get_param( 'status' ) ?? 'publish' ) );
		if ( ! isset( $status_map[ $status_key ] ) ) {
			return new WP_Error( 'cwmb_invalid_status', __( 'status must be one of: publish, draft, pending, private, future, any.', 'crisp-wp-mcp-bridge' ), array( 'status' => 400 ) );
		}

		$search   = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?? '' ) );
		$per_page = absint( $request->get_param( 'per_page' ) ?? 20 );
		$per_page = max( 1, min( 50, $per_page ? $per_page : 20 ) );
		$page     = max( 1, absint( $request->get_param( 'page' ) ?? 1 ) );

		$query = new WP_Query(
			array(
				'post_type'              => $types,
				'post_status'            => $status_map[ $status_key ],
				's'                      => $search,
				'posts_per_page'         => $per_page,
				'paged'                  => $page,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$excerpt = $post->post_excerpt !== '' ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			$items[] = array(
				'id'       => (int) $post->ID,
				'type'     => (string) $post->post_type,
				'status'   => (string) $post->post_status,
				'title'    => (string) $post->post_title,
				'slug'     => (string) $post->post_name,
				'url'      => (string) get_permalink( $post ),
				'modified' => gmdate( 'c', strtotime( (string) $post->post_modified_gmt . ' UTC' ) ),
				'excerpt'  => wp_trim_words( $excerpt, 30, '…' ),
			);
		}

		return new WP_REST_Response(
			array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
			),
			200
		);
	}

	/**
	 * GET /content/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_content( WP_REST_Request $request ) {
		$settings = CWMB_Lite_Install::settings();
		$id       = absint( $request['id'] );
		$post     = get_post( $id );
		if ( ! $post || 'auto-draft' === $post->post_status || ! in_array( (string) $post->post_type, (array) $settings['allowed_post_types'], true ) ) {
			return new WP_Error( 'cwmb_not_found', __( 'Content not found (or its post type is not enabled for MCP access).', 'crisp-wp-mcp-bridge' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response(
			array(
				'id'       => $id,
				'type'     => (string) $post->post_type,
				'status'   => (string) $post->post_status,
				'title'    => (string) $post->post_title,
				'slug'     => (string) $post->post_name,
				'url'      => (string) get_permalink( $post ),
				'modified' => gmdate( 'c', strtotime( (string) $post->post_modified_gmt . ' UTC' ) ),
				'content'  => (string) $post->post_content,
				'excerpt'  => (string) $post->post_excerpt,
			),
			200
		);
	}
}
