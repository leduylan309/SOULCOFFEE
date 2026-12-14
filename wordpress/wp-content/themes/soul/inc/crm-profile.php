<?php
/**
 * CRM customer profiles + custom account auth (no wp_users).
 *
 * @package Soul
 */

declare(strict_types=1);

const SOUL_CRM_PASSWORD_MIN = 10;
const SOUL_CRM_SESSION_COOKIE = 'soul_customer_session';
const SOUL_CRM_SESSION_ABS_TTL = 12 * HOUR_IN_SECONDS;
const SOUL_CRM_SESSION_MAX_TTL = 7 * DAY_IN_SECONDS;
const SOUL_CRM_RESET_TTL = HOUR_IN_SECONDS;
const SOUL_CRM_LOCK_FAILS = 5;
const SOUL_CRM_LOCK_WINDOW = 15 * MINUTE_IN_SECONDS;

add_action(
	'init',
	static function (): void {
		register_post_type(
			'soul_crm_profile',
			[
				'labels'              => [
					'name'          => __( 'CRM Profiles', 'soul' ),
					'singular_name' => __( 'CRM Profile', 'soul' ),
				],
				'public'              => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => [ 'title' ],
			]
		);
	}
);

/**
 * Session HMAC pepper (generated once).
 */
function soul_crm_session_pepper(): string {
	$pepper = (string) get_option( 'soul_crm_session_pepper', '' );
	if ( $pepper === '' || strlen( $pepper ) < 32 ) {
		try {
			$pepper = bin2hex( random_bytes( 32 ) );
		} catch ( \Throwable $e ) {
			$pepper = wp_generate_password( 64, true, true );
		}
		update_option( 'soul_crm_session_pepper', $pepper, false );
	}
	return $pepper;
}

function soul_crm_client_ip(): string {
	return isset( $_SERVER['REMOTE_ADDR'] )
		? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
		: '0';
}

/**
 * @return list<int>
 */
function soul_crm_find_profile_ids_by_email( string $email ): array {
	$email = strtolower( sanitize_email( $email ) );
	if ( $email === '' || ! is_email( $email ) ) {
		return [];
	}
	$q = new WP_Query(
		[
			'post_type'              => 'soul_crm_profile',
			'post_status'            => 'publish',
			'posts_per_page'         => 5,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'meta_query'             => [
				[
					'key'   => 'soul_email',
					'value' => $email,
				],
			],
		]
	);
	return array_map( 'intval', $q->posts );
}

function soul_crm_get_profile_id_by_email( string $email ): int {
	$ids = soul_crm_find_profile_ids_by_email( $email );
	return $ids[0] ?? 0;
}

/**
 * @return array<string,mixed>|null
 */
function soul_crm_get_profile( int $profile_id ): ?array {
	$post = get_post( $profile_id );
	if ( ! $post || $post->post_type !== 'soul_crm_profile' ) {
		return null;
	}
	$email = strtolower( (string) get_post_meta( $profile_id, 'soul_email', true ) );
	$tags_raw = (string) get_post_meta( $profile_id, 'soul_manual_tags', true );
	$tags     = json_decode( $tags_raw, true );
	if ( ! is_array( $tags ) ) {
		$tags = [];
	}
	$notes_raw = (string) get_post_meta( $profile_id, 'soul_crm_notes', true );
	$notes     = json_decode( $notes_raw, true );
	if ( ! is_array( $notes ) ) {
		$notes = [];
	}
	$addr_raw = (string) get_post_meta( $profile_id, 'soul_addresses', true );
	$addresses = json_decode( $addr_raw, true );
	if ( ! is_array( $addresses ) ) {
		$addresses = [];
	}
	$hash = (string) get_post_meta( $profile_id, 'soul_password_hash', true );
	$enabled_meta = get_post_meta( $profile_id, 'soul_account_enabled', true );
	$enabled = $hash !== '' && $enabled_meta !== '0';

	return [
		'id'              => $profile_id,
		'email'           => $email,
		'name'            => (string) get_post_meta( $profile_id, 'soul_name', true ),
		'phone'           => (string) get_post_meta( $profile_id, 'soul_phone', true ),
		'address'         => (string) get_post_meta( $profile_id, 'soul_address', true ),
		'province'        => (string) get_post_meta( $profile_id, 'soul_province', true ),
		'ward'            => (string) get_post_meta( $profile_id, 'soul_ward', true ),
		'city'            => (string) get_post_meta( $profile_id, 'soul_city', true ),
		'country'         => (string) get_post_meta( $profile_id, 'soul_country', true ),
		'manual_tags'     => array_values( array_filter( array_map( 'strval', $tags ) ) ),
		'notes'           => array_values( $notes ),
		'addresses'       => array_values( $addresses ),
		'marketing'       => (bool) get_post_meta( $profile_id, 'soul_marketing', true ),
		'has_account'     => $hash !== '',
		'account_enabled' => $enabled,
		'session_version' => (int) get_post_meta( $profile_id, 'soul_session_version', true ),
		'failed_logins'   => (int) get_post_meta( $profile_id, 'soul_failed_logins', true ),
		'lock_until'      => (int) get_post_meta( $profile_id, 'soul_lock_until', true ),
		'updated_at'      => (string) get_post_meta( $profile_id, 'soul_updated_at', true ),
	];
}

/**
 * @return array<string,mixed>|null
 */
function soul_crm_get_profile_by_email( string $email ): ?array {
	$id = soul_crm_get_profile_id_by_email( $email );
	return $id > 0 ? soul_crm_get_profile( $id ) : null;
}

function soul_crm_ensure_profile( string $email, string $name = '' ): int {
	$email = strtolower( sanitize_email( $email ) );
	if ( $email === '' || ! is_email( $email ) ) {
		return 0;
	}
	$existing = soul_crm_get_profile_id_by_email( $email );
	if ( $existing > 0 ) {
		return $existing;
	}
	$pid = wp_insert_post(
		[
			'post_type'   => 'soul_crm_profile',
			'post_status' => 'publish',
			'post_title'  => $name !== '' ? $name : $email,
		],
		true
	);
	if ( is_wp_error( $pid ) || ! $pid ) {
		return 0;
	}
	$pid = (int) $pid;
	update_post_meta( $pid, 'soul_email', $email );
	if ( $name !== '' ) {
		update_post_meta( $pid, 'soul_name', sanitize_text_field( $name ) );
	}
	update_post_meta( $pid, 'soul_manual_tags', '[]' );
	update_post_meta( $pid, 'soul_crm_notes', '[]' );
	update_post_meta( $pid, 'soul_addresses', '[]' );
	update_post_meta( $pid, 'soul_session_version', 1 );
	update_post_meta( $pid, 'soul_updated_at', gmdate( 'c' ) );
	return $pid;
}

/**
 * @param array<string,string> $fields
 */
function soul_crm_save_profile_contact( int $profile_id, array $fields ): bool {
	if ( ! get_post( $profile_id ) || get_post_type( $profile_id ) !== 'soul_crm_profile' ) {
		return false;
	}
	$map = [
		'name'     => 'soul_name',
		'phone'    => 'soul_phone',
		'address'  => 'soul_address',
		'province' => 'soul_province',
		'ward'     => 'soul_ward',
		'city'     => 'soul_city',
		'country'  => 'soul_country',
	];
	foreach ( $map as $key => $meta_key ) {
		if ( array_key_exists( $key, $fields ) ) {
			update_post_meta( $profile_id, $meta_key, sanitize_text_field( (string) $fields[ $key ] ) );
		}
	}
	if ( isset( $fields['name'] ) && trim( (string) $fields['name'] ) !== '' ) {
		wp_update_post(
			[
				'ID'         => $profile_id,
				'post_title' => sanitize_text_field( (string) $fields['name'] ),
			]
		);
	}
	update_post_meta( $profile_id, 'soul_updated_at', gmdate( 'c' ) );
	return true;
}

/**
 * @param list<string> $tags
 * @return list<string>
 */
function soul_crm_sanitize_manual_tags( array $tags ): array {
	$out = [];
	foreach ( $tags as $tag ) {
		$raw = sanitize_text_field( (string) $tag );
		if ( $raw === '' ) {
			continue;
		}
		$slug = sanitize_key( sanitize_title( $raw ) );
		if ( $slug === '' ) {
			continue;
		}
		// Keep human label as slug-friendly key; allow unicode via title then key.
		$out[ $slug ] = $slug;
	}
	return array_values( $out );
}

/**
 * @param list<string> $tags
 */
function soul_crm_set_manual_tags( int $profile_id, array $tags ): bool {
	if ( get_post_type( $profile_id ) !== 'soul_crm_profile' ) {
		return false;
	}
	$clean = soul_crm_sanitize_manual_tags( $tags );
	update_post_meta( $profile_id, 'soul_manual_tags', wp_json_encode( $clean, JSON_UNESCAPED_UNICODE ) );
	update_post_meta( $profile_id, 'soul_updated_at', gmdate( 'c' ) );
	return true;
}

function soul_crm_append_note( int $profile_id, string $text, string $author = '' ): bool {
	if ( get_post_type( $profile_id ) !== 'soul_crm_profile' ) {
		return false;
	}
	$text = trim( sanitize_textarea_field( $text ) );
	if ( $text === '' ) {
		return false;
	}
	$raw  = (string) get_post_meta( $profile_id, 'soul_crm_notes', true );
	$list = json_decode( $raw, true );
	if ( ! is_array( $list ) ) {
		$list = [];
	}
	$list[] = [
		'at'     => gmdate( 'c' ),
		'author' => sanitize_text_field( $author ),
		'text'   => $text,
	];
	// Keep last 200 notes.
	if ( count( $list ) > 200 ) {
		$list = array_slice( $list, -200 );
	}
	update_post_meta( $profile_id, 'soul_crm_notes', wp_json_encode( $list, JSON_UNESCAPED_UNICODE ) );
	update_post_meta( $profile_id, 'soul_updated_at', gmdate( 'c' ) );
	return true;
}

function soul_crm_password_ok( string $password ): bool {
	return strlen( $password ) >= SOUL_CRM_PASSWORD_MIN;
}

function soul_crm_account_has_login( int $profile_id ): bool {
	$hash = (string) get_post_meta( $profile_id, 'soul_password_hash', true );
	return $hash !== '';
}

function soul_crm_account_is_enabled( int $profile_id ): bool {
	if ( ! soul_crm_account_has_login( $profile_id ) ) {
		return false;
	}
	return get_post_meta( $profile_id, 'soul_account_enabled', true ) !== '0';
}

function soul_crm_account_set_enabled( int $profile_id, bool $enabled ): void {
	update_post_meta( $profile_id, 'soul_account_enabled', $enabled ? '1' : '0' );
	if ( ! $enabled ) {
		soul_crm_bump_session_version( $profile_id );
	}
}

function soul_crm_bump_session_version( int $profile_id ): int {
	$v = (int) get_post_meta( $profile_id, 'soul_session_version', true );
	$v = max( 1, $v + 1 );
	update_post_meta( $profile_id, 'soul_session_version', $v );
	return $v;
}

/**
 * @return true|\WP_Error
 */
function soul_crm_account_set_password( int $profile_id, string $password, bool $enable = true ) {
	if ( get_post_type( $profile_id ) !== 'soul_crm_profile' ) {
		return new \WP_Error( 'soul_profile_missing', __( 'Profile not found.', 'soul' ), [ 'status' => 404 ] );
	}
	if ( ! soul_crm_password_ok( $password ) ) {
		return new \WP_Error(
			'soul_short_pw',
			sprintf(
				/* translators: %d: min length */
				__( 'Use at least %d characters.', 'soul' ),
				SOUL_CRM_PASSWORD_MIN
			),
			[ 'status' => 400 ]
		);
	}
	update_post_meta( $profile_id, 'soul_password_hash', wp_hash_password( $password ) );
	update_post_meta( $profile_id, 'soul_password_set_at', gmdate( 'c' ) );
	update_post_meta( $profile_id, 'soul_failed_logins', 0 );
	update_post_meta( $profile_id, 'soul_lock_until', 0 );
	delete_post_meta( $profile_id, 'soul_reset_token_hash' );
	delete_post_meta( $profile_id, 'soul_reset_expires' );
	if ( $enable ) {
		update_post_meta( $profile_id, 'soul_account_enabled', '1' );
	}
	soul_crm_bump_session_version( $profile_id );
	update_post_meta( $profile_id, 'soul_updated_at', gmdate( 'c' ) );
	return true;
}

function soul_crm_account_is_locked( int $profile_id ): bool {
	$until = (int) get_post_meta( $profile_id, 'soul_lock_until', true );
	return $until > time();
}

function soul_crm_account_register_failure( int $profile_id ): void {
	$fails = (int) get_post_meta( $profile_id, 'soul_failed_logins', true ) + 1;
	update_post_meta( $profile_id, 'soul_failed_logins', $fails );
	if ( $fails >= SOUL_CRM_LOCK_FAILS ) {
		update_post_meta( $profile_id, 'soul_lock_until', time() + SOUL_CRM_LOCK_WINDOW );
		update_post_meta( $profile_id, 'soul_failed_logins', 0 );
	}
}

function soul_crm_account_clear_failures( int $profile_id ): void {
	update_post_meta( $profile_id, 'soul_failed_logins', 0 );
	update_post_meta( $profile_id, 'soul_lock_until', 0 );
}

/**
 * Verify password; does not issue session.
 *
 * @return true|\WP_Error
 */
function soul_crm_account_verify( int $profile_id, string $password ) {
	usleep( 120000 ); // Constant-ish delay against timing probes.
	if ( soul_crm_account_is_locked( $profile_id ) ) {
		return new \WP_Error( 'soul_account_locked', __( 'Too many attempts. Try again later.', 'soul' ), [ 'status' => 423 ] );
	}
	if ( ! soul_crm_account_is_enabled( $profile_id ) ) {
		return new \WP_Error( 'soul_login_invalid', __( 'Incorrect email or password.', 'soul' ), [ 'status' => 401 ] );
	}
	$hash = (string) get_post_meta( $profile_id, 'soul_password_hash', true );
	if ( $hash === '' || ! wp_check_password( $password, $hash ) ) {
		soul_crm_account_register_failure( $profile_id );
		return new \WP_Error( 'soul_login_invalid', __( 'Incorrect email or password.', 'soul' ), [ 'status' => 401 ] );
	}
	soul_crm_account_clear_failures( $profile_id );
	update_post_meta( $profile_id, 'soul_last_login_at', gmdate( 'c' ) );
	$ip = soul_crm_client_ip();
	update_post_meta( $profile_id, 'soul_last_login_ip', substr( hash_hmac( 'sha256', $ip, soul_crm_session_pepper() ), 0, 16 ) );
	return true;
}

/**
 * Create reset token; returns raw token for email (empty if no account).
 */
function soul_crm_account_create_reset( int $profile_id ): string {
	if ( ! soul_crm_account_has_login( $profile_id ) || ! soul_crm_account_is_enabled( $profile_id ) ) {
		return '';
	}
	try {
		$raw = bin2hex( random_bytes( 32 ) );
	} catch ( \Throwable $e ) {
		$raw = wp_generate_password( 64, false, false );
	}
	$hash = hash_hmac( 'sha256', $raw, soul_crm_session_pepper() );
	update_post_meta( $profile_id, 'soul_reset_token_hash', $hash );
	update_post_meta( $profile_id, 'soul_reset_expires', time() + SOUL_CRM_RESET_TTL );
	return $raw;
}

/**
 * @return int profile id or 0
 */
function soul_crm_account_find_by_reset_token( string $token ): int {
	$token = preg_replace( '/[^a-f0-9]/i', '', $token ) ?? '';
	if ( strlen( $token ) < 32 ) {
		return 0;
	}
	$hash = hash_hmac( 'sha256', $token, soul_crm_session_pepper() );
	$q = new WP_Query(
		[
			'post_type'      => 'soul_crm_profile',
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [
				[
					'key'   => 'soul_reset_token_hash',
					'value' => $hash,
				],
			],
		]
	);
	foreach ( $q->posts as $candidate ) {
		$pid       = (int) $candidate;
		$stored    = (string) get_post_meta( $pid, 'soul_reset_token_hash', true );
		$exp       = (int) get_post_meta( $pid, 'soul_reset_expires', true );
		if ( $stored !== '' && hash_equals( $stored, $hash ) && $exp >= time() ) {
			return $pid;
		}
	}
	return 0;
}

/**
 * @return int|\WP_Error Profile ID on success.
 */
function soul_crm_account_consume_reset( string $token, string $new_password ) {
	$pid = soul_crm_account_find_by_reset_token( $token );
	if ( $pid <= 0 ) {
		return new \WP_Error( 'soul_reset_invalid', __( 'Reset link is invalid or expired.', 'soul' ), [ 'status' => 400 ] );
	}
	$res = soul_crm_account_set_password( $pid, $new_password, true );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	return $pid;
}

/**
 * Issue signed session cookie.
 */
function soul_crm_session_issue( int $profile_id ): void {
	$prof = soul_crm_get_profile( $profile_id );
	if ( ! $prof ) {
		return;
	}
	$now = time();
	$iat = $now;
	$exp = $now + SOUL_CRM_SESSION_ABS_TTL;
	$max = $now + SOUL_CRM_SESSION_MAX_TTL;
	if ( $exp > $max ) {
		$exp = $max;
	}
	try {
		$sid = bin2hex( random_bytes( 16 ) );
	} catch ( \Throwable $e ) {
		$sid = wp_generate_password( 32, false, false );
	}
	$ver = max( 1, (int) ( $prof['session_version'] ?? 1 ) );
	$payload = [
		'pid' => $profile_id,
		'em'  => (string) $prof['email'],
		'iat' => $iat,
		'exp' => $exp,
		'max' => $max,
		'sid' => $sid,
		'ver' => $ver,
	];
	$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES );
	$b64  = rtrim( strtr( base64_encode( (string) $json ), '+/', '-_' ), '=' );
	$sig  = hash_hmac( 'sha256', $b64, wp_salt( 'auth' ) . '|' . soul_crm_session_pepper() );
	$value = $b64 . '.' . $sig;
	$secure = is_ssl();
	// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
	setcookie(
		SOUL_CRM_SESSION_COOKIE,
		$value,
		[
			'expires'  => $max,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN ?: '',
			'secure'   => $secure,
			'httponly' => true,
			'samesite' => 'Lax',
		]
	);
	$_COOKIE[ SOUL_CRM_SESSION_COOKIE ] = $value;
}

function soul_crm_session_clear(): void {
	if ( isset( $_COOKIE[ SOUL_CRM_SESSION_COOKIE ] ) ) {
		unset( $_COOKIE[ SOUL_CRM_SESSION_COOKIE ] );
	}
	$secure = is_ssl();
	// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
	setcookie(
		SOUL_CRM_SESSION_COOKIE,
		'',
		[
			'expires'  => time() - YEAR_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN ?: '',
			'secure'   => $secure,
			'httponly' => true,
			'samesite' => 'Lax',
		]
	);
}

/**
 * @return array{pid:int,email:string,ver:int}|null
 */
function soul_crm_session_parse(): ?array {
	$raw = isset( $_COOKIE[ SOUL_CRM_SESSION_COOKIE ] )
		? (string) wp_unslash( $_COOKIE[ SOUL_CRM_SESSION_COOKIE ] )
		: '';
	if ( $raw === '' || ! str_contains( $raw, '.' ) ) {
		return null;
	}
	[ $b64, $sig ] = explode( '.', $raw, 2 );
	if ( $b64 === '' || $sig === '' ) {
		return null;
	}
	$expect = hash_hmac( 'sha256', $b64, wp_salt( 'auth' ) . '|' . soul_crm_session_pepper() );
	if ( ! hash_equals( $expect, $sig ) ) {
		return null;
	}
	$pad  = strlen( $b64 ) % 4;
	$json = base64_decode( strtr( $b64, '-_', '+/' ) . ( $pad ? str_repeat( '=', 4 - $pad ) : '' ), true );
	if ( ! is_string( $json ) || $json === '' ) {
		return null;
	}
	$data = json_decode( $json, true );
	if ( ! is_array( $data ) ) {
		return null;
	}
	$pid = (int) ( $data['pid'] ?? 0 );
	$em  = strtolower( (string) ( $data['em'] ?? '' ) );
	$exp = (int) ( $data['exp'] ?? 0 );
	$max = (int) ( $data['max'] ?? 0 );
	$ver = (int) ( $data['ver'] ?? 0 );
	$now = time();
	if ( $pid <= 0 || ! is_email( $em ) || $exp < $now || ( $max > 0 && $max < $now ) ) {
		return null;
	}
	$prof = soul_crm_get_profile( $pid );
	if ( ! $prof || (string) $prof['email'] !== $em ) {
		return null;
	}
	if ( ! soul_crm_account_is_enabled( $pid ) ) {
		return null;
	}
	$cur_ver = max( 1, (int) ( $prof['session_version'] ?? 1 ) );
	if ( $ver !== $cur_ver ) {
		return null;
	}
	// Sliding refresh within max window.
	if ( $exp - $now < ( SOUL_CRM_SESSION_ABS_TTL / 2 ) && $max > $now ) {
		soul_crm_session_issue( $pid );
	}
	return [
		'pid'   => $pid,
		'email' => $em,
		'ver'   => $ver,
	];
}

/**
 * @return array<string,mixed>|null
 */
function soul_crm_current_profile(): ?array {
	$session = soul_crm_session_parse();
	if ( ! $session ) {
		return null;
	}
	return soul_crm_get_profile( (int) $session['pid'] );
}

/**
 * REST payload compatible with front account UI.
 *
 * @param array<string,mixed> $prof
 * @return array{id:int,email:string,name:string,phone:string,marketing:bool,addresses:array<int,array<string,mixed>>}
 */
function soul_crm_account_payload( array $prof ): array {
	return [
		'id'        => (int) ( $prof['id'] ?? 0 ),
		'email'     => (string) ( $prof['email'] ?? '' ),
		'name'      => (string) ( ( $prof['name'] ?? '' ) !== '' ? $prof['name'] : ( $prof['email'] ?? '' ) ),
		'phone'     => (string) ( $prof['phone'] ?? '' ),
		'marketing' => ! empty( $prof['marketing'] ),
		'addresses' => is_array( $prof['addresses'] ?? null ) ? array_values( $prof['addresses'] ) : [],
	];
}

/**
 * Send password reset email (generic caller always OK to user).
 */
function soul_crm_send_reset_email( string $email, string $token ): bool {
	$email = strtolower( sanitize_email( $email ) );
	if ( ! is_email( $email ) || $token === '' ) {
		return false;
	}
	$account_url = home_url( '/account/' );
	$link        = add_query_arg(
		[
			'reset' => $token,
		],
		$account_url
	);
	$subject = sprintf(
		/* translators: %s: site name */
		__( '[%s] Đặt lại mật khẩu', 'soul' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
	);
	$body = sprintf(
		/* translators: 1: reset link */
		__( "Xin chào,\n\nBạn (hoặc admin) đã yêu cầu đặt lại mật khẩu tài khoản Soul.\n\nMở liên kết sau trong vòng 60 phút:\n%1\$s\n\nNếu không phải bạn, hãy bỏ qua email này.\n", 'soul' ),
		$link
	);
	return (bool) wp_mail( $email, $subject, $body );
}

/**
 * Collect distinct manual tags across profiles (for CRM filter).
 *
 * @return list<string>
 */
function soul_crm_all_manual_tags(): array {
	$q = new WP_Query(
		[
			'post_type'              => 'soul_crm_profile',
			'post_status'            => 'publish',
			'posts_per_page'         => 500,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
		]
	);
	$out = [];
	foreach ( $q->posts as $pid ) {
		$raw  = (string) get_post_meta( (int) $pid, 'soul_manual_tags', true );
		$tags = json_decode( $raw, true );
		if ( ! is_array( $tags ) ) {
			continue;
		}
		foreach ( $tags as $t ) {
			$t = sanitize_key( (string) $t );
			if ( $t !== '' ) {
				$out[ $t ] = $t;
			}
		}
	}
	ksort( $out );
	return array_values( $out );
}
