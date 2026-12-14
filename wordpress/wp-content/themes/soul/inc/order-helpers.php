<?php
/**
 * Order helpers — statuses, labels, money, normalize.
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * Fulfillment statuses (ops). Legacy `processing` maps to `confirmed`.
 *
 * @return array<string,string> slug => label
 */
function soul_order_statuses(): array {
	return [
		'new'       => __( 'Chờ xác nhận', 'soul' ),
		'confirmed' => __( 'Đã xác nhận', 'soul' ),
		'shipping'  => __( 'Đang giao', 'soul' ),
		'done'      => __( 'Hoàn tất', 'soul' ),
		'cancelled' => __( 'Đã huỷ', 'soul' ),
	];
}

/**
 * @return array<string,string>
 */
function soul_order_payment_statuses(): array {
	return [
		'unpaid' => __( 'Chưa thanh toán', 'soul' ),
		'paid'   => __( 'Đã thanh toán', 'soul' ),
	];
}

/**
 * COD collection statuses (non-COD orders use `na`).
 *
 * @return array<string,string>
 */
function soul_order_cod_statuses(): array {
	return [
		'na'        => __( '—', 'soul' ),
		'pending'   => __( 'COD chưa thu', 'soul' ),
		'collected' => __( 'COD đã thu', 'soul' ),
		'failed'    => __( 'COD không thu được', 'soul' ),
	];
}

/**
 * @return array<string,string>
 */
function soul_order_payment_methods(): array {
	return [
		'cod'     => __( 'COD', 'soul' ),
		'bank'    => __( 'Chuyển khoản', 'soul' ),
		'wallet'  => __( 'Ví điện tử', 'soul' ),
		'contact' => __( 'Liên hệ', 'soul' ),
	];
}

/**
 * @return array<string,string>
 */
function soul_order_shipping_methods(): array {
	return [
		'std'     => __( 'Giao tiêu chuẩn', 'soul' ),
		'exp'     => __( 'Giao nhanh', 'soul' ),
		'pickup'  => __( 'Nhận tại cửa hàng', 'soul' ),
		'intl'    => __( 'Quốc tế', 'soul' ),
		'arrange' => __( 'Thoả thuận', 'soul' ),
	];
}

/** Normalize stored status (processing → confirmed). */
function soul_order_normalize_status( string $status ): string {
	$status = strtolower( trim( $status ) );
	if ( $status === 'processing' ) {
		return 'confirmed';
	}
	$allowed = array_keys( soul_order_statuses() );
	return in_array( $status, $allowed, true ) ? $status : 'new';
}

function soul_order_status_label( string $status ): string {
	$status = soul_order_normalize_status( $status );
	$map    = soul_order_statuses();
	return $map[ $status ] ?? $status;
}

function soul_order_payment_status_label( string $status ): string {
	$status = strtolower( trim( $status ) );
	$map    = soul_order_payment_statuses();
	return $map[ $status ] ?? $map['unpaid'];
}

function soul_order_payment_label( string $method ): string {
	$map = soul_order_payment_methods();
	return $map[ $method ] ?? $method;
}

function soul_order_shipping_label( string $method ): string {
	$map = soul_order_shipping_methods();
	return $map[ $method ] ?? $method;
}

function soul_format_money( int $amount ): string {
	return number_format( $amount, 0, ',', '.' ) . '₫';
}

function soul_order_get_status( int $post_id ): string {
	return soul_order_normalize_status( (string) get_post_meta( $post_id, 'soul_status', true ) );
}

function soul_order_get_payment_status( int $post_id ): string {
	$raw = strtolower( trim( (string) get_post_meta( $post_id, 'soul_payment_status', true ) ) );
	return $raw === 'paid' ? 'paid' : 'unpaid';
}

function soul_order_normalize_cod_status( string $status ): string {
	$status = strtolower( trim( $status ) );
	$allowed = array_keys( soul_order_cod_statuses() );
	return in_array( $status, $allowed, true ) ? $status : 'na';
}

function soul_order_cod_status_label( string $status ): string {
	$status = soul_order_normalize_cod_status( $status );
	$map    = soul_order_cod_statuses();
	return $map[ $status ] ?? $status;
}

function soul_order_get_cod_status( int $post_id ): string {
	$raw = soul_order_normalize_cod_status( (string) get_post_meta( $post_id, 'soul_cod_status', true ) );
	$payment = strtolower( (string) get_post_meta( $post_id, 'soul_payment', true ) );
	if ( $payment !== 'cod' ) {
		return 'na';
	}
	if ( $raw === 'na' ) {
		return soul_order_get_payment_status( $post_id ) === 'paid' ? 'collected' : 'pending';
	}
	return $raw;
}

/**
 * Default COD status when creating / syncing an order.
 */
function soul_order_default_cod_status( string $payment_method ): string {
	return strtolower( $payment_method ) === 'cod' ? 'pending' : 'na';
}

/**
 * Echo a status/payment/COD badge.
 */
function soul_order_badge( string $kind, string $value ): void {
	if ( $kind === 'status' ) {
		$value = soul_order_normalize_status( $value );
		$label = soul_order_status_label( $value );
		printf(
			'<span class="soul-badge soul-badge--status soul-badge--%s">%s</span>',
			esc_attr( $value ),
			esc_html( $label )
		);
		return;
	}
	if ( $kind === 'cod' ) {
		$value = soul_order_normalize_cod_status( $value );
		if ( $value === 'na' ) {
			echo '<span class="description">—</span>';
			return;
		}
		printf(
			'<span class="soul-badge soul-badge--cod soul-badge--cod-%s">%s</span>',
			esc_attr( $value ),
			esc_html( soul_order_cod_status_label( $value ) )
		);
		return;
	}
	$value = $value === 'paid' ? 'paid' : 'unpaid';
	printf(
		'<span class="soul-badge soul-badge--pay soul-badge--%s">%s</span>',
		esc_attr( $value ),
		esc_html( soul_order_payment_status_label( $value ) )
	);
}

/**
 * Append an admin note line (immutable history).
 */
function soul_order_append_admin_note( int $post_id, string $note ): void {
	$note = trim( $note );
	if ( $note === '' ) {
		return;
	}
	$user = wp_get_current_user();
	$who  = $user instanceof WP_User && $user->ID > 0 ? $user->display_name : 'system';
	$line = sprintf( '[%s · %s] %s', wp_date( 'Y-m-d H:i' ), $who, $note );
	$prev = (string) get_post_meta( $post_id, 'soul_admin_notes', true );
	$next = $prev === '' ? $line : $prev . "\n" . $line;
	update_post_meta( $post_id, 'soul_admin_notes', $next );
}

/**
 * Email customer an order confirmation (plain text).
 */
function soul_order_email_customer_confirmation( int $order_id ): bool {
	$settings = function_exists( 'soul_checkout_settings' ) ? soul_checkout_settings() : [];
	if ( empty( $settings['email_customer_on_order'] ) ) {
		return false;
	}

	$customer = get_post_meta( $order_id, 'soul_customer', true );
	if ( ! is_array( $customer ) ) {
		return false;
	}
	$email = sanitize_email( (string) ( $customer['email'] ?? '' ) );
	if ( $email === '' || ! is_email( $email ) ) {
		return false;
	}

	$code     = (string) get_post_meta( $order_id, 'soul_order_code', true );
	$name     = (string) ( $customer['name'] ?? '' );
	$payment  = (string) get_post_meta( $order_id, 'soul_payment', true );
	$shipping = get_post_meta( $order_id, 'soul_shipping', true );
	$items    = get_post_meta( $order_id, 'soul_items', true );
	$total    = (int) get_post_meta( $order_id, 'soul_total', true );
	$ship_method = is_array( $shipping ) ? (string) ( $shipping['method'] ?? '' ) : '';
	$ship_fee    = is_array( $shipping ) ? (int) ( $shipping['fee'] ?? 0 ) : 0;

	$lines = [];
	$lines[] = $name !== ''
		? sprintf( /* translators: %s customer name */ __( 'Xin chào %s,', 'soul' ), $name )
		: __( 'Xin chào,', 'soul' );
	$lines[] = '';
	$lines[] = sprintf(
		/* translators: %s order code */
		__( 'Soul đã nhận đơn %s. Cảm ơn bạn đã đặt hàng.', 'soul' ),
		$code !== '' ? $code : ( 'SOUL-' . $order_id )
	);
	$lines[] = '';
	$lines[] = __( 'Chi tiết đơn:', 'soul' );
	if ( is_array( $items ) ) {
		foreach ( $items as $line ) {
			if ( ! is_array( $line ) ) {
				continue;
			}
			$qty  = max( 1, (int) ( $line['qty'] ?? 1 ) );
			$unit = (int) ( $line['price'] ?? 0 );
			$lines[] = sprintf(
				'· %dx %s%s — %s',
				$qty,
				(string) ( $line['name'] ?? '' ),
				! empty( $line['variant'] ) ? ' (' . $line['variant'] . ')' : '',
				soul_format_money( $unit * $qty )
			);
		}
	}
	$lines[] = '';
	$lines[] = __( 'Thanh toán', 'soul' ) . ': ' . soul_order_payment_label( $payment );
	$lines[] = __( 'Giao hàng', 'soul' ) . ': ' . soul_order_shipping_label( $ship_method );
	if ( in_array( $ship_method, [ 'intl', 'arrange' ], true ) ) {
		$lines[] = __( 'Phí giao hàng: Soul sẽ báo phí và thời gian giao để bạn xác nhận trước khi thanh toán / giao.', 'soul' );
	} elseif ( $ship_fee > 0 ) {
		$lines[] = __( 'Phí giao hàng', 'soul' ) . ': ' . soul_format_money( $ship_fee );
	}
	$lines[] = __( 'Tổng cộng', 'soul' ) . ': ' . soul_format_money( $total );
	$lines[] = '';
	$lines[] = __( 'Soul sẽ liên hệ xác nhận trong giờ làm việc. Nếu cần hỗ trợ, hãy trả lời email này hoặc gọi hotline trên website.', 'soul' );
	$lines[] = '';
	$lines[] = '— Soul Fine Robusta';

	$subj = sprintf(
		/* translators: %s order code */
		__( '[SOUL] Xác nhận đơn %s', 'soul' ),
		$code !== '' ? $code : ( 'SOUL-' . $order_id )
	);

	return (bool) wp_mail( $email, $subj, implode( "\n", $lines ) );
}

/**
 * Optionally email admin when status changes.
 */
function soul_order_maybe_email_status_change( int $post_id, string $old, string $new ): void {
	if ( $old === $new ) {
		return;
	}
	$settings = function_exists( 'soul_checkout_settings' ) ? soul_checkout_settings() : [];
	if ( empty( $settings['email_on_status_change'] ) ) {
		return;
	}
	$code = (string) get_post_meta( $post_id, 'soul_order_code', true );
	$to   = get_option( 'admin_email' );
	$subj = sprintf( '[SOUL] %s → %s', $code, soul_order_status_label( $new ) );
	$body = sprintf(
		"%s\n%s → %s\n%s",
		$code,
		soul_order_status_label( $old ),
		soul_order_status_label( $new ),
		admin_url( 'post.php?post=' . $post_id . '&action=edit' )
	);
	wp_mail( (string) $to, $subj, $body );
}

/**
 * Admin paperwork attachments for an order.
 *
 * @return list<array{id:int,title:string,url:string,mime:string,added_at:string,added_by:int}>
 */
function soul_order_get_paperwork( int $post_id ): array {
	$raw = get_post_meta( $post_id, 'soul_paperwork', true );
	if ( ! is_array( $raw ) ) {
		return [];
	}
	$out = [];
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = (int) ( $row['id'] ?? 0 );
		if ( $id <= 0 || get_post_type( $id ) !== 'attachment' ) {
			continue;
		}
		$url = wp_get_attachment_url( $id );
		if ( ! is_string( $url ) || $url === '' ) {
			continue;
		}
		$out[] = [
			'id'       => $id,
			'title'    => (string) ( $row['title'] ?? get_the_title( $id ) ),
			'url'      => $url,
			'mime'     => (string) ( get_post_mime_type( $id ) ?: ( $row['mime'] ?? '' ) ),
			'added_at' => (string) ( $row['added_at'] ?? '' ),
			'added_by' => (int) ( $row['added_by'] ?? 0 ),
		];
	}
	return $out;
}

/**
 * Save paperwork list from attachment IDs (admin only).
 *
 * @param list<int|string> $ids
 */
function soul_order_save_paperwork( int $post_id, array $ids ): void {
	$prev_map = [];
	foreach ( soul_order_get_paperwork( $post_id ) as $row ) {
		$prev_map[ $row['id'] ] = $row;
	}
	$user_id = get_current_user_id();
	$now     = wp_date( 'Y-m-d H:i' );
	$out     = [];
	$seen    = [];
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 || isset( $seen[ $id ] ) || get_post_type( $id ) !== 'attachment' ) {
			continue;
		}
		$seen[ $id ] = true;
		if ( isset( $prev_map[ $id ] ) ) {
			$out[] = $prev_map[ $id ];
		} else {
			$out[] = [
				'id'       => $id,
				'title'    => (string) get_the_title( $id ),
				'mime'     => (string) ( get_post_mime_type( $id ) ?: '' ),
				'added_at' => $now,
				'added_by' => $user_id,
			];
			// Organize under the order in Media Library.
			wp_update_post(
				[
					'ID'          => $id,
					'post_parent' => $post_id,
				]
			);
		}
	}
	update_post_meta( $post_id, 'soul_paperwork', $out );
}

/**
 * Human label for mime / extension.
 */
function soul_order_paperwork_type_label( string $mime, string $url = '' ): string {
	if ( str_contains( $mime, 'pdf' ) ) {
		return 'PDF';
	}
	if ( str_starts_with( $mime, 'image/' ) ) {
		return 'Ảnh';
	}
	if ( str_contains( $mime, 'word' ) || str_contains( $mime, 'document' ) ) {
		return 'DOC';
	}
	if ( str_contains( $mime, 'sheet' ) || str_contains( $mime, 'excel' ) ) {
		return 'XLS';
	}
	$ext = strtoupper( pathinfo( wp_parse_url( $url, PHP_URL_PATH ) ?: '', PATHINFO_EXTENSION ) );
	return $ext !== '' ? $ext : 'FILE';
}

/**
 * Unix cutoff for “overdue” = Chờ xác nhận older than 24 hours.
 */
function soul_order_overdue_cutoff_ts(): int {
	return time() - DAY_IN_SECONDS;
}

/**
 * Ops queue counts for “Cần xử lý” tiles / dashboard.
 *
 * @return array{unpaid:int,undelivered:int,shipping:int,cod_pending:int,cancelled:int,new_today:int,awaiting:int,overdue:int}
 */
function soul_order_ops_counts(): array {
	$out = [
		'unpaid'      => 0,
		'undelivered' => 0,
		'shipping'    => 0,
		'cod_pending' => 0,
		'cancelled'   => 0,
		'new_today'   => 0,
		'awaiting'    => 0,
		'overdue'     => 0,
	];
	$today   = wp_date( 'Y-m-d' );
	$cutoff  = soul_order_overdue_cutoff_ts();
	$q       = new WP_Query(
		[
			'post_type'      => 'soul_order',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]
	);
	foreach ( $q->posts as $pid ) {
		$pid    = (int) $pid;
		$status = soul_order_get_status( $pid );
		$day    = get_the_date( 'Y-m-d', $pid );
		if ( $day === $today && $status !== 'cancelled' ) {
			$out['new_today']++;
		}
		if ( $status === 'cancelled' ) {
			$out['cancelled']++;
			continue;
		}
		if ( $status === 'new' ) {
			$out['awaiting']++;
			$ts = (int) get_post_timestamp( $pid );
			if ( $ts > 0 && $ts < $cutoff ) {
				$out['overdue']++;
			}
		}
		if ( soul_order_get_payment_status( $pid ) === 'unpaid' ) {
			$out['unpaid']++;
		}
		if ( in_array( $status, [ 'new', 'confirmed' ], true ) ) {
			$out['undelivered']++;
		}
		if ( $status === 'shipping' ) {
			$out['shipping']++;
		}
		if ( soul_order_get_cod_status( $pid ) === 'pending' ) {
			$out['cod_pending']++;
		}
	}
	return $out;
}

/**
 * Priority order IDs for dashboard: overdue → awaiting → new today.
 *
 * @return list<array{id:int,priority:string,age_hours:int}>
 */
function soul_order_dash_priority_rows( int $limit = 8 ): array {
	$limit  = max( 1, $limit );
	$cutoff = soul_order_overdue_cutoff_ts();
	$today  = wp_date( 'Y-m-d' );
	$overdue = [];
	$awaiting = [];
	$today_rows = [];

	$q = new WP_Query(
		[
			'post_type'      => 'soul_order',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'ASC',
		]
	);

	foreach ( $q->posts as $pid ) {
		$pid    = (int) $pid;
		$status = soul_order_get_status( $pid );
		$ts     = (int) get_post_timestamp( $pid );
		$age_h  = $ts > 0 ? (int) floor( ( time() - $ts ) / HOUR_IN_SECONDS ) : 0;
		$day    = get_the_date( 'Y-m-d', $pid );

		if ( $status === 'new' && $ts > 0 && $ts < $cutoff ) {
			$overdue[] = [ 'id' => $pid, 'priority' => 'overdue', 'age_hours' => $age_h, 'ts' => $ts ];
			continue;
		}
		if ( $status === 'new' ) {
			$awaiting[] = [ 'id' => $pid, 'priority' => 'awaiting', 'age_hours' => $age_h, 'ts' => $ts ];
			continue;
		}
		if ( $day === $today && $status !== 'cancelled' ) {
			$today_rows[] = [ 'id' => $pid, 'priority' => 'today', 'age_hours' => $age_h, 'ts' => $ts ];
		}
	}

	usort( $overdue, static fn( $a, $b ) => $a['ts'] <=> $b['ts'] );
	usort( $awaiting, static fn( $a, $b ) => $a['ts'] <=> $b['ts'] );
	usort( $today_rows, static fn( $a, $b ) => $b['ts'] <=> $a['ts'] );

	$seen = [];
	$out  = [];
	foreach ( array_merge( $overdue, $awaiting, $today_rows ) as $row ) {
		if ( isset( $seen[ $row['id'] ] ) ) {
			continue;
		}
		$seen[ $row['id'] ] = true;
		$out[]              = [
			'id'        => $row['id'],
			'priority'  => $row['priority'],
			'age_hours' => $row['age_hours'],
		];
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Assignable WP users for order ops (admin / editor / shop_manager).
 *
 * @return array<int,string> user_id => display_name
 */
function soul_order_assignable_users(): array {
	$roles = [ 'administrator', 'editor' ];
	if ( get_role( 'shop_manager' ) ) {
		$roles[] = 'shop_manager';
	}
	$users = get_users(
		[
			'role__in' => $roles,
			'orderby'  => 'display_name',
			'order'    => 'ASC',
			'fields'   => [ 'ID', 'display_name' ],
		]
	);
	$out = [];
	foreach ( $users as $u ) {
		$out[ (int) $u->ID ] = (string) $u->display_name;
	}
	if ( $out === [] ) {
		foreach ( get_users( [ 'orderby' => 'display_name', 'number' => 50 ] ) as $u ) {
			$out[ (int) $u->ID ] = (string) $u->display_name;
		}
	}
	return $out;
}

/**
 * Pickup store label map.
 *
 * @return array<string,string> id => name
 */
function soul_order_store_options(): array {
	if ( ! function_exists( 'soul_checkout_settings' ) ) {
		return [];
	}
	$stores = soul_checkout_settings()['pickup_stores'] ?? [];
	$out    = [];
	if ( ! is_array( $stores ) ) {
		return $out;
	}
	foreach ( $stores as $id => $row ) {
		$name = is_array( $row ) ? (string) ( $row['name'] ?? $id ) : (string) $row;
		$out[ (string) $id ] = $name;
	}
	return $out;
}

/**
 * Revenue stats for KPI / chart (day 30d + month 12m series).
 *
 * @return array{
 *   today:array{count:int,revenue:int,paid:int},
 *   d7:array{count:int,revenue:int,paid:int},
 *   d30:array{count:int,revenue:int,paid:int},
 *   chart:array{labels:list<string>,revenue:list<int>,paid:list<int>},
 *   chart_day:array{labels:list<string>,revenue:list<int>,paid:list<int>},
 *   chart_month:array{labels:list<string>,revenue:list<int>,paid:list<int>}
 * }
 */
function soul_order_revenue_stats(): array {
	$empty = [ 'count' => 0, 'revenue' => 0, 'paid' => 0 ];
	$series_empty = [
		'labels'  => [],
		'revenue' => [],
		'paid'    => [],
	];
	$out = [
		'today'       => $empty,
		'd7'          => $empty,
		'd30'         => $empty,
		'chart'       => $series_empty,
		'chart_day'   => $series_empty,
		'chart_month' => $series_empty,
	];

	$after_month = wp_date( 'Y-m-01', strtotime( '-11 months' ) );
	$q           = new WP_Query(
		[
			'post_type'      => 'soul_order',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'date_query'     => [
				[
					'after'     => $after_month,
					'inclusive' => true,
				],
			],
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]
	);

	$by_day = [];
	for ( $i = 29; $i >= 0; $i-- ) {
		$key            = wp_date( 'Y-m-d', strtotime( '-' . $i . ' days' ) );
		$by_day[ $key ] = [ 'revenue' => 0, 'paid' => 0 ];
		$out['chart_day']['labels'][] = wp_date( 'd/m', strtotime( $key ) );
	}

	$by_month = [];
	for ( $i = 11; $i >= 0; $i-- ) {
		$key              = wp_date( 'Y-m', strtotime( 'first day of -' . $i . ' month' ) );
		$by_month[ $key ] = [ 'revenue' => 0, 'paid' => 0 ];
		$out['chart_month']['labels'][] = wp_date( 'm/Y', strtotime( $key . '-01' ) );
	}

	$today     = wp_date( 'Y-m-d' );
	$d7        = wp_date( 'Y-m-d', strtotime( '-6 days' ) );
	$d30_start = wp_date( 'Y-m-d', strtotime( '-29 days' ) );

	foreach ( $q->posts as $pid ) {
		$pid    = (int) $pid;
		$status = soul_order_get_status( $pid );
		if ( $status === 'cancelled' ) {
			continue;
		}
		$total = (int) get_post_meta( $pid, 'soul_total', true );
		$paid  = soul_order_get_payment_status( $pid ) === 'paid';
		$day   = get_the_date( 'Y-m-d', $pid );
		$ym    = get_the_date( 'Y-m', $pid );

		if ( isset( $by_day[ $day ] ) ) {
			$by_day[ $day ]['revenue'] += $total;
			if ( $paid ) {
				$by_day[ $day ]['paid'] += $total;
			}
		}
		if ( isset( $by_month[ $ym ] ) ) {
			$by_month[ $ym ]['revenue'] += $total;
			if ( $paid ) {
				$by_month[ $ym ]['paid'] += $total;
			}
		}

		if ( $day === $today ) {
			$out['today']['count']++;
			$out['today']['revenue'] += $total;
			if ( $paid ) {
				$out['today']['paid'] += $total;
			}
		}
		if ( $day >= $d7 ) {
			$out['d7']['count']++;
			$out['d7']['revenue'] += $total;
			if ( $paid ) {
				$out['d7']['paid'] += $total;
			}
		}
		if ( $day >= $d30_start ) {
			$out['d30']['count']++;
			$out['d30']['revenue'] += $total;
			if ( $paid ) {
				$out['d30']['paid'] += $total;
			}
		}
	}

	foreach ( $by_day as $row ) {
		$out['chart_day']['revenue'][] = $row['revenue'];
		$out['chart_day']['paid'][]    = $row['paid'];
	}
	foreach ( $by_month as $row ) {
		$out['chart_month']['revenue'][] = $row['revenue'];
		$out['chart_month']['paid'][]    = $row['paid'];
	}

	// Back-compat for order list chart (30 ngày).
	$out['chart'] = $out['chart_day'];

	return $out;
}
