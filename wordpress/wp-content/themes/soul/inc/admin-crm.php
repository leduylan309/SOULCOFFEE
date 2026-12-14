<?php
/**
 * Simple CRM — aggregate customers from soul_order meta by email.
 * Auto tier / lifecycle / tags from existing order data only.
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * CRM LTV / lifecycle thresholds from Commerce settings.
 *
 * @return array{ltv_silver:int,ltv_gold:int,days_at_risk:int,days_dormant:int}
 */
function soul_crm_thresholds(): array {
	$s = function_exists( 'soul_checkout_settings' ) ? soul_checkout_settings() : [];
	$silver  = max( 0, (int) ( $s['crm_ltv_silver'] ?? 1000000 ) );
	$gold    = max( $silver + 1, (int) ( $s['crm_ltv_gold'] ?? 5000000 ) );
	$at_risk = max( 1, (int) ( $s['crm_days_at_risk'] ?? 90 ) );
	$dormant = max( $at_risk + 1, (int) ( $s['crm_days_dormant'] ?? 180 ) );
	return [
		'ltv_silver'   => $silver,
		'ltv_gold'     => $gold,
		'days_at_risk' => $at_risk,
		'days_dormant' => $dormant,
	];
}

/**
 * @return array<string,string>
 */
function soul_crm_tier_labels(): array {
	return [
		'bronze' => __( 'Bronze', 'soul' ),
		'silver' => __( 'Silver', 'soul' ),
		'gold'   => __( 'Gold', 'soul' ),
	];
}

/**
 * @return array<string,string>
 */
function soul_crm_lifecycle_labels(): array {
	return [
		'new'       => __( 'Khách mới', 'soul' ),
		'returning' => __( 'Quay lại', 'soul' ),
		'at_risk'   => __( 'Có nguy cơ', 'soul' ),
		'dormant'   => __( 'Ngủ đông', 'soul' ),
	];
}

/**
 * @return array<string,string>
 */
function soul_crm_tag_labels(): array {
	return [
		'debt'         => __( 'Đang nợ', 'soul' ),
		'cod'          => __( 'COD', 'soul' ),
		'bank'         => __( 'Chuyển khoản', 'soul' ),
		'pickup'       => __( 'Nhận tại CH', 'soul' ),
		'intl'         => __( 'Quốc tế', 'soul' ),
		'cancel_heavy' => __( 'Hủy nhiều', 'soul' ),
	];
}

function soul_crm_tier_for_revenue( int $revenue ): string {
	$t = soul_crm_thresholds();
	if ( $revenue >= $t['ltv_gold'] ) {
		return 'gold';
	}
	if ( $revenue >= $t['ltv_silver'] ) {
		return 'silver';
	}
	return 'bronze';
}

/**
 * @param array<string,mixed> $c
 */
function soul_crm_lifecycle_for_customer( array $c ): string {
	$count = (int) ( $c['order_count'] ?? 0 );
	if ( $count <= 1 ) {
		return 'new';
	}
	$last = (string) ( $c['last_order_at'] ?? '' );
	$ts   = $last !== '' ? strtotime( $last ) : false;
	if ( $ts === false ) {
		return 'returning';
	}
	$days = (int) floor( ( time() - $ts ) / DAY_IN_SECONDS );
	$t    = soul_crm_thresholds();
	if ( $days > $t['days_dormant'] ) {
		return 'dormant';
	}
	if ( $days > $t['days_at_risk'] ) {
		return 'at_risk';
	}
	return 'returning';
}

/**
 * @param array<string,mixed> $c
 * @return list<string>
 */
function soul_crm_tags_for_customer( array $c ): array {
	$tags = [];
	if ( (int) ( $c['debt_count'] ?? 0 ) > 0 ) {
		$tags[] = 'debt';
	}
	$pays = is_array( $c['payments'] ?? null ) ? $c['payments'] : [];
	$ships = is_array( $c['shippings'] ?? null ) ? $c['shippings'] : [];
	if ( ! empty( $pays['cod'] ) ) {
		$tags[] = 'cod';
	}
	if ( ! empty( $pays['bank'] ) ) {
		$tags[] = 'bank';
	}
	if ( ! empty( $ships['pickup'] ) ) {
		$tags[] = 'pickup';
	}
	if ( ! empty( $ships['intl'] ) ) {
		$tags[] = 'intl';
	}
	$total = (int) ( $c['order_count'] ?? 0 );
	$canc  = (int) ( $c['cancelled_count'] ?? 0 );
	if ( $total >= 2 && $canc * 2 >= $total ) {
		$tags[] = 'cancel_heavy';
	}
	return $tags;
}

/**
 * Preferred key = highest count in map.
 *
 * @param array<string,int> $map
 */
function soul_crm_preferred_key( array $map ): string {
	if ( $map === [] ) {
		return '';
	}
	arsort( $map );
	return (string) array_key_first( $map );
}

/**
 * Attach derived classification fields onto a customer row.
 *
 * @param array<string,mixed> $c
 * @return array<string,mixed>
 */
function soul_crm_classify_customer( array $c ): array {
	$active = max( 0, (int) ( $c['order_count'] ?? 0 ) - (int) ( $c['cancelled_count'] ?? 0 ) );
	$revenue = (int) ( $c['revenue'] ?? 0 );
	$c['aov']               = $active > 0 ? (int) round( $revenue / $active ) : 0;
	$c['tier']              = soul_crm_tier_for_revenue( $revenue );
	$c['lifecycle']         = soul_crm_lifecycle_for_customer( $c );
	$c['tags']              = soul_crm_tags_for_customer( $c );
	$c['preferred_payment'] = soul_crm_preferred_key( is_array( $c['payments'] ?? null ) ? $c['payments'] : [] );
	$c['preferred_shipping'] = soul_crm_preferred_key( is_array( $c['shippings'] ?? null ) ? $c['shippings'] : [] );
	return $c;
}

/**
 * Aggregate customers from published orders (+ classification).
 *
 * @return array<string,array<string,mixed>>
 */
function soul_crm_aggregate_customers(): array {
	$q = new WP_Query(
		[
			'post_type'      => 'soul_order',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]
	);

	$out = [];
	foreach ( $q->posts as $pid ) {
		$pid      = (int) $pid;
		$customer = get_post_meta( $pid, 'soul_customer', true );
		if ( ! is_array( $customer ) ) {
			continue;
		}
		$email = strtolower( sanitize_email( (string) ( $customer['email'] ?? '' ) ) );
		if ( $email === '' || ! is_email( $email ) ) {
			continue;
		}

		if ( ! isset( $out[ $email ] ) ) {
			$out[ $email ] = [
				'email'            => $email,
				'name'             => (string) ( $customer['name'] ?? '' ),
				'phone'            => (string) ( $customer['phone'] ?? '' ),
				'order_count'      => 0,
				'cancelled_count'  => 0,
				'revenue'          => 0,
				'debt_count'       => 0,
				'last_order_at'    => '',
				'last_order_id'    => 0,
				'first_order_at'   => '',
				'first_order_id'   => 0,
				'order_ids'        => [],
				'payments'         => [],
				'shippings'        => [],
				'province'         => '',
				'city'             => '',
				'country'          => '',
				'address'          => '',
			];
		}

		$status = soul_order_get_status( $pid );
		$total  = (int) get_post_meta( $pid, 'soul_total', true );
		$date   = (string) get_the_date( 'Y-m-d H:i', $pid );
		$out[ $email ]['order_count']++;
		$out[ $email ]['order_ids'][] = $pid;

		if ( $out[ $email ]['name'] === '' && ! empty( $customer['name'] ) ) {
			$out[ $email ]['name'] = (string) $customer['name'];
		}
		if ( $out[ $email ]['phone'] === '' && ! empty( $customer['phone'] ) ) {
			$out[ $email ]['phone'] = (string) $customer['phone'];
		}

		// Newest first from query — first seen = last order; keep updating first_* as we go (oldest).
		if ( $out[ $email ]['last_order_id'] === 0 ) {
			$out[ $email ]['last_order_id'] = $pid;
			$out[ $email ]['last_order_at'] = $date;
			$out[ $email ]['province']     = (string) ( $customer['province'] ?? '' );
			$out[ $email ]['city']         = (string) ( $customer['city'] ?? '' );
			$out[ $email ]['country']      = (string) ( $customer['country'] ?? '' );
			$out[ $email ]['address']      = (string) ( $customer['address'] ?? '' );
		}
		$out[ $email ]['first_order_id'] = $pid;
		$out[ $email ]['first_order_at'] = $date;

		if ( $status === 'cancelled' ) {
			$out[ $email ]['cancelled_count']++;
			continue;
		}

		$out[ $email ]['revenue'] += $total;
		$pay = (string) get_post_meta( $pid, 'soul_payment', true );
		if ( $pay !== '' ) {
			$out[ $email ]['payments'][ $pay ] = (int) ( $out[ $email ]['payments'][ $pay ] ?? 0 ) + 1;
		}
		$ship = get_post_meta( $pid, 'soul_shipping', true );
		$method = is_array( $ship ) ? (string) ( $ship['method'] ?? '' ) : '';
		if ( $method !== '' ) {
			$out[ $email ]['shippings'][ $method ] = (int) ( $out[ $email ]['shippings'][ $method ] ?? 0 ) + 1;
		}

		$unpaid      = soul_order_get_payment_status( $pid ) === 'unpaid';
		$cod_pending = soul_order_get_cod_status( $pid ) === 'pending';
		if ( $unpaid || $cod_pending ) {
			$out[ $email ]['debt_count']++;
		}
	}

	foreach ( $out as $email => $row ) {
		$out[ $email ] = soul_crm_overlay_profile( soul_crm_classify_customer( $row ) );
	}

	return $out;
}

/**
 * Overlay durable CRM profile (contact, manual tags, account flags) onto aggregate row.
 *
 * @param array<string,mixed> $c
 * @return array<string,mixed>
 */
function soul_crm_overlay_profile( array $c ): array {
	$email = strtolower( (string) ( $c['email'] ?? '' ) );
	$c['manual_tags'] = [];
	$c['has_account'] = false;
	$c['account_enabled'] = false;
	$c['profile_id'] = 0;
	if ( $email === '' || ! function_exists( 'soul_crm_get_profile_by_email' ) ) {
		return $c;
	}
	$prof = soul_crm_get_profile_by_email( $email );
	if ( ! $prof ) {
		return $c;
	}
	$c['profile_id'] = (int) ( $prof['id'] ?? 0 );
	foreach ( [ 'name', 'phone', 'address', 'province', 'ward', 'city', 'country' ] as $key ) {
		$val = trim( (string) ( $prof[ $key ] ?? '' ) );
		if ( $val !== '' ) {
			$c[ $key ] = $val;
		}
	}
	$manual = is_array( $prof['manual_tags'] ?? null ) ? $prof['manual_tags'] : [];
	$c['manual_tags'] = array_values( array_map( 'strval', $manual ) );
	$c['has_account'] = ! empty( $prof['has_account'] );
	$c['account_enabled'] = ! empty( $prof['account_enabled'] );
	// Merge display tags: auto + manual (manual prefixed visually via echo).
	$c['tags'] = array_values( array_unique( array_merge( (array) ( $c['tags'] ?? [] ), $c['manual_tags'] ) ) );
	return $c;
}

/**
 * @return array<string,mixed>|null
 */
function soul_crm_get_customer( string $email ): ?array {
	$email = strtolower( sanitize_email( $email ) );
	if ( $email === '' ) {
		return null;
	}
	$all = soul_crm_aggregate_customers();
	return $all[ $email ] ?? null;
}

/**
 * Summary counts for filter strip.
 *
 * @param list<array<string,mixed>> $customers
 * @return array{total:int,tiers:array<string,int>,lifecycle:array<string,int>,debt:int,tags:array<string,int>}
 */
function soul_crm_summary_counts( array $customers ): array {
	$out = [
		'total'     => count( $customers ),
		'tiers'     => [ 'bronze' => 0, 'silver' => 0, 'gold' => 0 ],
		'lifecycle' => [ 'new' => 0, 'returning' => 0, 'at_risk' => 0, 'dormant' => 0 ],
		'debt'      => 0,
		'tags'      => [],
	];
	foreach ( array_keys( soul_crm_tag_labels() ) as $tag ) {
		$out['tags'][ $tag ] = 0;
	}
	foreach ( $customers as $c ) {
		$tier = (string) ( $c['tier'] ?? 'bronze' );
		$life = (string) ( $c['lifecycle'] ?? 'new' );
		if ( isset( $out['tiers'][ $tier ] ) ) {
			$out['tiers'][ $tier ]++;
		}
		if ( isset( $out['lifecycle'][ $life ] ) ) {
			$out['lifecycle'][ $life ]++;
		}
		if ( (int) ( $c['debt_count'] ?? 0 ) > 0 ) {
			$out['debt']++;
		}
		foreach ( (array) ( $c['tags'] ?? [] ) as $tag ) {
			if ( isset( $out['tags'][ $tag ] ) ) {
				$out['tags'][ $tag ]++;
			}
		}
	}
	return $out;
}

function soul_crm_echo_tier_badge( string $tier ): void {
	$tier  = isset( soul_crm_tier_labels()[ $tier ] ) ? $tier : 'bronze';
	$label = soul_crm_tier_labels()[ $tier ];
	printf(
		'<span class="soul-badge soul-badge--tier soul-badge--tier-%s">%s</span>',
		esc_attr( $tier ),
		esc_html( $label )
	);
}

function soul_crm_echo_lifecycle_badge( string $life ): void {
	$life  = isset( soul_crm_lifecycle_labels()[ $life ] ) ? $life : 'new';
	$label = soul_crm_lifecycle_labels()[ $life ];
	printf(
		'<span class="soul-badge soul-badge--life soul-badge--life-%s">%s</span>',
		esc_attr( $life ),
		esc_html( $label )
	);
}

/**
 * @param list<string> $tags Auto + optional manual mixed.
 * @param list<string> $manual_tags
 */
function soul_crm_echo_tags( array $tags, array $manual_tags = [] ): void {
	$map    = soul_crm_tag_labels();
	$manual = array_fill_keys( array_map( 'strval', $manual_tags ), true );
	$shown  = false;
	foreach ( $tags as $tag ) {
		$tag = (string) $tag;
		if ( $tag === '' ) {
			continue;
		}
		$is_manual = isset( $manual[ $tag ] ) || ! isset( $map[ $tag ] );
		$label     = $map[ $tag ] ?? $tag;
		$class     = $is_manual ? 'soul-badge soul-badge--tag soul-badge--tag-manual' : 'soul-badge soul-badge--tag soul-badge--tag-' . sanitize_html_class( $tag );
		printf(
			'<span class="%s">%s</span> ',
			esc_attr( $class ),
			esc_html( $label )
		);
		$shown = true;
	}
	if ( ! $shown ) {
		echo '<span class="description">—</span>';
	}
}

add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page(
			'edit.php?post_type=soul_order',
			__( 'Khách hàng', 'soul' ),
			__( 'Khách hàng', 'soul' ),
			'edit_posts',
			'soul-customers',
			'soul_crm_render_page'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( $hook !== 'soul_order_page_soul-customers' ) {
			return;
		}
		wp_enqueue_style(
			'soul-admin-orders',
			SOUL_URI . '/assets/css/admin-orders.css',
			[],
			SOUL_VERSION
		);
	}
);

add_action(
	'admin_init',
	static function (): void {
		if ( ! isset( $_GET['soul_crm_csv'] ) || (string) $_GET['soul_crm_csv'] !== '1' ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		// Only on CRM page context.
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page !== 'soul-customers' ) {
			return;
		}
		check_admin_referer( 'soul_crm_csv' );
		soul_crm_export_csv();
	}
);

/**
 * @param list<array<string,mixed>> $customers
 * @return list<array<string,mixed>>
 */
function soul_crm_apply_filters( array $customers ): array {
	$q         = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
	$tier      = isset( $_GET['soul_crm_tier'] ) ? sanitize_key( wp_unslash( (string) $_GET['soul_crm_tier'] ) ) : '';
	$life      = isset( $_GET['soul_crm_life'] ) ? sanitize_key( wp_unslash( (string) $_GET['soul_crm_life'] ) ) : '';
	$tag       = isset( $_GET['soul_crm_tag'] ) ? sanitize_key( wp_unslash( (string) $_GET['soul_crm_tag'] ) ) : '';
	$province  = isset( $_GET['soul_crm_province'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_crm_province'] ) ) : '';
	$debt_only = isset( $_GET['soul_crm_debt'] ) && (string) $_GET['soul_crm_debt'] === '1';

	if ( $q !== '' ) {
		$needle = mb_strtolower( $q );
		$customers = array_values(
			array_filter(
				$customers,
				static function ( array $c ) use ( $needle ): bool {
					$hay = mb_strtolower(
						( $c['email'] ?? '' ) . ' ' . ( $c['name'] ?? '' ) . ' ' . ( $c['phone'] ?? '' ) . ' ' . ( $c['province'] ?? '' )
					);
					return str_contains( $hay, $needle );
				}
			)
		);
	}
	if ( $tier !== '' && isset( soul_crm_tier_labels()[ $tier ] ) ) {
		$customers = array_values(
			array_filter( $customers, static fn( array $c ): bool => ( $c['tier'] ?? '' ) === $tier )
		);
	}
	if ( $life !== '' && isset( soul_crm_lifecycle_labels()[ $life ] ) ) {
		$customers = array_values(
			array_filter( $customers, static fn( array $c ): bool => ( $c['lifecycle'] ?? '' ) === $life )
		);
	}
	if ( $tag !== '' ) {
		$customers = array_values(
			array_filter(
				$customers,
				static fn( array $c ): bool => in_array( $tag, (array) ( $c['tags'] ?? [] ), true )
					|| in_array( $tag, (array) ( $c['manual_tags'] ?? [] ), true )
			)
		);
	}
	if ( $province !== '' ) {
		$customers = array_values(
			array_filter(
				$customers,
				static fn( array $c ): bool => strcasecmp( (string) ( $c['province'] ?? '' ), $province ) === 0
			)
		);
	}
	if ( $debt_only ) {
		$customers = array_values(
			array_filter( $customers, static fn( array $c ): bool => (int) ( $c['debt_count'] ?? 0 ) > 0 )
		);
	}
	return $customers;
}

/**
 * @param list<array<string,mixed>> $customers
 * @return list<array<string,mixed>>
 */
function soul_crm_sort_customers( array $customers, string $sort ): array {
	usort(
		$customers,
		static function ( array $a, array $b ) use ( $sort ): int {
			if ( $sort === 'ltv' ) {
				return (int) $b['revenue'] <=> (int) $a['revenue'];
			}
			if ( $sort === 'orders' ) {
				return (int) $b['order_count'] <=> (int) $a['order_count'];
			}
			if ( $sort === 'aov' ) {
				return (int) ( $b['aov'] ?? 0 ) <=> (int) ( $a['aov'] ?? 0 );
			}
			return strcmp( (string) $b['last_order_at'], (string) $a['last_order_at'] );
		}
	);
	return $customers;
}

function soul_crm_export_csv(): void {
	$customers = array_values( soul_crm_aggregate_customers() );
	$customers = soul_crm_apply_filters( $customers );
	$sort      = isset( $_GET['soul_crm_sort'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_crm_sort'] ) ) : 'last';
	$customers = soul_crm_sort_customers( $customers, $sort );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=soul-customers-' . wp_date( 'Ymd-His' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	if ( $out === false ) {
		exit;
	}
	// UTF-8 BOM for Excel.
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv(
		$out,
		[
			'email',
			'name',
			'phone',
			'province',
			'city',
			'country',
			'order_count',
			'cancelled_count',
			'revenue',
			'aov',
			'debt_count',
			'tier',
			'lifecycle',
			'tags',
			'manual_tags',
			'has_account',
			'preferred_payment',
			'preferred_shipping',
			'first_order_at',
			'last_order_at',
		]
	);
	foreach ( $customers as $c ) {
		fputcsv(
			$out,
			[
				$c['email'] ?? '',
				$c['name'] ?? '',
				$c['phone'] ?? '',
				$c['province'] ?? '',
				$c['city'] ?? '',
				$c['country'] ?? '',
				(int) ( $c['order_count'] ?? 0 ),
				(int) ( $c['cancelled_count'] ?? 0 ),
				(int) ( $c['revenue'] ?? 0 ),
				(int) ( $c['aov'] ?? 0 ),
				(int) ( $c['debt_count'] ?? 0 ),
				$c['tier'] ?? '',
				$c['lifecycle'] ?? '',
				implode( '|', (array) ( $c['tags'] ?? [] ) ),
				implode( '|', (array) ( $c['manual_tags'] ?? [] ) ),
				! empty( $c['has_account'] ) ? '1' : '0',
				$c['preferred_payment'] ?? '',
				$c['preferred_shipping'] ?? '',
				$c['first_order_at'] ?? '',
				$c['last_order_at'] ?? '',
			]
		);
	}
	fclose( $out );
	exit;
}

function soul_crm_render_page(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$email = isset( $_GET['email'] ) ? strtolower( sanitize_email( wp_unslash( (string) $_GET['email'] ) ) ) : '';
	if ( $email !== '' && is_email( $email ) ) {
		soul_crm_render_detail( $email );
		return;
	}

	$all       = array_values( soul_crm_aggregate_customers() );
	$summary   = soul_crm_summary_counts( $all );
	$customers = soul_crm_apply_filters( $all );
	$sort      = isset( $_GET['soul_crm_sort'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_crm_sort'] ) ) : 'last';
	$customers = soul_crm_sort_customers( $customers, $sort );

	$q        = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
	$tier     = isset( $_GET['soul_crm_tier'] ) ? sanitize_key( wp_unslash( (string) $_GET['soul_crm_tier'] ) ) : '';
	$life     = isset( $_GET['soul_crm_life'] ) ? sanitize_key( wp_unslash( (string) $_GET['soul_crm_life'] ) ) : '';
	$tag      = isset( $_GET['soul_crm_tag'] ) ? sanitize_key( wp_unslash( (string) $_GET['soul_crm_tag'] ) ) : '';
	$province = isset( $_GET['soul_crm_province'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_crm_province'] ) ) : '';
	$debt     = isset( $_GET['soul_crm_debt'] ) && (string) $_GET['soul_crm_debt'] === '1';

	$provinces = [];
	foreach ( $all as $c ) {
		$p = trim( (string) ( $c['province'] ?? '' ) );
		if ( $p !== '' ) {
			$provinces[ $p ] = $p;
		}
	}
	ksort( $provinces );

	$base = admin_url( 'edit.php?post_type=soul_order&page=soul-customers' );
	$csv_args = array_filter(
		[
			'soul_crm_csv'      => '1',
			's'                 => $q,
			'soul_crm_sort'     => $sort,
			'soul_crm_tier'     => $tier,
			'soul_crm_life'     => $life,
			'soul_crm_tag'      => $tag,
			'soul_crm_province' => $province,
			'soul_crm_debt'     => $debt ? '1' : '',
		],
		static fn( $v ) => $v !== '' && $v !== null
	);
	$csv_url = wp_nonce_url( add_query_arg( $csv_args, $base ), 'soul_crm_csv' );
	?>
	<div class="wrap soul-crm-wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Khách hàng', 'soul' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( $csv_url ); ?>"><?php esc_html_e( 'Xuất CSV', 'soul' ); ?></a>
		<hr class="wp-header-end">
		<p class="description"><?php esc_html_e( 'LTV / vòng đời / signals tự động từ đơn. Hồ sơ CRM: sửa liên hệ, tags thủ công, ghi chú, tài khoản khách (tách khỏi Users WP).', 'soul' ); ?></p>

		<div class="soul-crm-summary">
			<a class="soul-crm-summary__tile<?php echo ( $tier === '' && $life === '' && $tag === '' && ! $debt ) ? ' is-current' : ''; ?>" href="<?php echo esc_url( $base ); ?>">
				<span class="soul-crm-summary__n"><?php echo esc_html( (string) $summary['total'] ); ?></span>
				<span class="soul-crm-summary__l"><?php esc_html_e( 'Tất cả', 'soul' ); ?></span>
			</a>
			<?php foreach ( soul_crm_tier_labels() as $slug => $label ) : ?>
				<a class="soul-crm-summary__tile<?php echo $tier === $slug ? ' is-current' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'soul_crm_tier', $slug, $base ) ); ?>">
					<span class="soul-crm-summary__n"><?php echo esc_html( (string) ( $summary['tiers'][ $slug ] ?? 0 ) ); ?></span>
					<span class="soul-crm-summary__l"><?php echo esc_html( $label ); ?></span>
				</a>
			<?php endforeach; ?>
			<?php foreach ( soul_crm_lifecycle_labels() as $slug => $label ) : ?>
				<a class="soul-crm-summary__tile<?php echo $life === $slug ? ' is-current' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'soul_crm_life', $slug, $base ) ); ?>">
					<span class="soul-crm-summary__n"><?php echo esc_html( (string) ( $summary['lifecycle'][ $slug ] ?? 0 ) ); ?></span>
					<span class="soul-crm-summary__l"><?php echo esc_html( $label ); ?></span>
				</a>
			<?php endforeach; ?>
			<a class="soul-crm-summary__tile<?php echo $debt ? ' is-current' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'soul_crm_debt', '1', $base ) ); ?>">
				<span class="soul-crm-summary__n"><?php echo esc_html( (string) $summary['debt'] ); ?></span>
				<span class="soul-crm-summary__l"><?php esc_html_e( 'Đang nợ', 'soul' ); ?></span>
			</a>
		</div>

		<form method="get" class="soul-crm-search">
			<input type="hidden" name="post_type" value="soul_order">
			<input type="hidden" name="page" value="soul-customers">
			<input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Tìm tên / email / SĐT / tỉnh…', 'soul' ); ?>" class="regular-text">
			<select name="soul_crm_tier">
				<option value=""><?php esc_html_e( 'Mọi hạng LTV', 'soul' ); ?></option>
				<?php foreach ( soul_crm_tier_labels() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $tier, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="soul_crm_life">
				<option value=""><?php esc_html_e( 'Mọi vòng đời', 'soul' ); ?></option>
				<?php foreach ( soul_crm_lifecycle_labels() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $life, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="soul_crm_tag">
				<option value=""><?php esc_html_e( 'Mọi tag', 'soul' ); ?></option>
				<?php foreach ( soul_crm_tag_labels() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $tag, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
				<?php
				$manual_opts = function_exists( 'soul_crm_all_manual_tags' ) ? soul_crm_all_manual_tags() : [];
				foreach ( $manual_opts as $mtag ) :
					if ( isset( soul_crm_tag_labels()[ $mtag ] ) ) {
						continue;
					}
					?>
					<option value="<?php echo esc_attr( $mtag ); ?>" <?php selected( $tag, $mtag ); ?>><?php echo esc_html( $mtag ); ?> (<?php esc_html_e( 'thủ công', 'soul' ); ?>)</option>
				<?php endforeach; ?>
			</select>
			<select name="soul_crm_province">
				<option value=""><?php esc_html_e( 'Mọi tỉnh/TP', 'soul' ); ?></option>
				<?php foreach ( $provinces as $p ) : ?>
					<option value="<?php echo esc_attr( $p ); ?>" <?php selected( $province, $p ); ?>><?php echo esc_html( $p ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="soul-crm-debt-check">
				<input type="checkbox" name="soul_crm_debt" value="1" <?php checked( $debt ); ?>>
				<?php esc_html_e( 'Chỉ đang nợ', 'soul' ); ?>
			</label>
			<select name="soul_crm_sort">
				<option value="last" <?php selected( $sort, 'last' ); ?>><?php esc_html_e( 'Đơn gần nhất', 'soul' ); ?></option>
				<option value="ltv" <?php selected( $sort, 'ltv' ); ?>><?php esc_html_e( 'LTV cao nhất', 'soul' ); ?></option>
				<option value="orders" <?php selected( $sort, 'orders' ); ?>><?php esc_html_e( 'Nhiều đơn nhất', 'soul' ); ?></option>
				<option value="aov" <?php selected( $sort, 'aov' ); ?>><?php esc_html_e( 'AOV cao nhất', 'soul' ); ?></option>
			</select>
			<?php submit_button( __( 'Lọc', 'soul' ), 'secondary', '', false ); ?>
		</form>

		<p class="description"><?php
		printf(
			/* translators: %d filtered customer count */
			esc_html__( 'Hiển thị %d khách', 'soul' ),
			count( $customers )
		);
		?></p>

		<table class="widefat striped soul-crm-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Khách', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Liên hệ', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Hạng', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Vòng đời', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Tags', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Đơn', 'soul' ); ?></th>
					<th><?php esc_html_e( 'LTV', 'soul' ); ?></th>
					<th><?php esc_html_e( 'AOV', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Địa bàn', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Nợ', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Đơn gần nhất', 'soul' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( $customers === [] ) : ?>
				<tr><td colspan="11"><?php esc_html_e( 'Không có khách phù hợp bộ lọc.', 'soul' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $customers as $c ) : ?>
					<?php $url = add_query_arg( 'email', $c['email'], $base ); ?>
					<tr>
						<td>
							<strong><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $c['name'] !== '' ? $c['name'] : $c['email'] ); ?></a></strong>
							<?php if ( ! empty( $c['has_account'] ) ) : ?>
								<br><span class="soul-badge soul-badge--acct"><?php esc_html_e( 'Có TK', 'soul' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a>
							<?php if ( $c['phone'] !== '' ) : ?>
								<br><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $c['phone'] ) ?? '' ); ?>"><?php echo esc_html( $c['phone'] ); ?></a>
							<?php endif; ?>
						</td>
						<td><?php soul_crm_echo_tier_badge( (string) ( $c['tier'] ?? 'bronze' ) ); ?></td>
						<td><?php soul_crm_echo_lifecycle_badge( (string) ( $c['lifecycle'] ?? 'new' ) ); ?></td>
						<td class="soul-crm-tags-cell"><?php soul_crm_echo_tags( (array) ( $c['tags'] ?? [] ), (array) ( $c['manual_tags'] ?? [] ) ); ?></td>
						<td><?php echo esc_html( (string) (int) $c['order_count'] ); ?></td>
						<td><?php echo esc_html( soul_format_money( (int) $c['revenue'] ) ); ?></td>
						<td><?php echo esc_html( soul_format_money( (int) ( $c['aov'] ?? 0 ) ) ); ?></td>
						<td><?php
						$geo = array_filter( [ (string) ( $c['province'] ?? '' ), (string) ( $c['city'] ?? '' ), (string) ( $c['country'] ?? '' ) ] );
						echo $geo !== [] ? esc_html( implode( ' · ', $geo ) ) : '—';
						?></td>
						<td><?php echo (int) $c['debt_count'] > 0 ? esc_html( (string) $c['debt_count'] ) : '—'; ?></td>
						<td>
							<?php echo esc_html( (string) $c['last_order_at'] ); ?>
							<?php if ( $c['last_order_id'] > 0 ) : ?>
								<br><a href="<?php echo esc_url( (string) get_edit_post_link( $c['last_order_id'], 'raw' ) ); ?>">
									<?php echo esc_html( (string) get_post_meta( $c['last_order_id'], 'soul_order_code', true ) ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Handle CRM detail POST (contact / tags / notes / account).
 */
add_action(
	'admin_init',
	static function (): void {
		if ( empty( $_POST['soul_crm_action'] ) || empty( $_POST['soul_crm_email'] ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		check_admin_referer( 'soul_crm_profile', 'soul_crm_profile_nonce' );

		$email  = strtolower( sanitize_email( wp_unslash( (string) $_POST['soul_crm_email'] ) ) );
		$action = sanitize_key( wp_unslash( (string) $_POST['soul_crm_action'] ) );
		if ( ! is_email( $email ) || ! function_exists( 'soul_crm_ensure_profile' ) ) {
			return;
		}
		$pid = soul_crm_ensure_profile( $email, sanitize_text_field( wp_unslash( (string) ( $_POST['soul_name'] ?? '' ) ) ) );
		if ( $pid <= 0 ) {
			add_settings_error( 'soul_crm', 'soul_crm_fail', __( 'Không tạo được hồ sơ CRM.', 'soul' ), 'error' );
			return;
		}

		$redirect = add_query_arg(
			[
				'post_type' => 'soul_order',
				'page'      => 'soul-customers',
				'email'     => $email,
			],
			admin_url( 'edit.php' )
		);

		if ( $action === 'save_contact' ) {
			soul_crm_save_profile_contact(
				$pid,
				[
					'name'     => (string) ( $_POST['soul_name'] ?? '' ),
					'phone'    => (string) ( $_POST['soul_phone'] ?? '' ),
					'address'  => (string) ( $_POST['soul_address'] ?? '' ),
					'province' => (string) ( $_POST['soul_province'] ?? '' ),
					'ward'     => (string) ( $_POST['soul_ward'] ?? '' ),
					'city'     => (string) ( $_POST['soul_city'] ?? '' ),
					'country'  => (string) ( $_POST['soul_country'] ?? '' ),
				]
			);
			add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã lưu liên hệ.', 'soul' ), 'success' );
		} elseif ( $action === 'save_tags' ) {
			$raw = isset( $_POST['soul_manual_tags'] ) ? wp_unslash( (string) $_POST['soul_manual_tags'] ) : '';
			$parts = preg_split( '/[\s,]+/', $raw ) ?: [];
			$existing = isset( $_POST['soul_manual_tag'] ) && is_array( $_POST['soul_manual_tag'] )
				? array_map( 'strval', wp_unslash( $_POST['soul_manual_tag'] ) )
				: [];
			$merged = array_merge( $existing, $parts );
			soul_crm_set_manual_tags( $pid, $merged );
			add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã cập nhật tags thủ công.', 'soul' ), 'success' );
		} elseif ( $action === 'add_note' ) {
			$user = wp_get_current_user();
			soul_crm_append_note( $pid, (string) ( $_POST['soul_note'] ?? '' ), $user->user_login ?: $user->display_name );
			add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã thêm ghi chú.', 'soul' ), 'success' );
		} elseif ( $action === 'account_create' || $action === 'account_set_password' ) {
			$pw  = (string) ( $_POST['soul_account_password'] ?? '' );
			$pw2 = (string) ( $_POST['soul_account_password2'] ?? '' );
			if ( $pw !== $pw2 ) {
				add_settings_error( 'soul_crm', 'soul_crm_pw', __( 'Mật khẩu nhập lại không khớp.', 'soul' ), 'error' );
			} else {
				$res = soul_crm_account_set_password( $pid, $pw, true );
				if ( is_wp_error( $res ) ) {
					add_settings_error( 'soul_crm', 'soul_crm_pw', $res->get_error_message(), 'error' );
				} else {
					$user = wp_get_current_user();
					soul_crm_append_note(
						$pid,
						sprintf(
							/* translators: 1: admin login 2: datetime */
							__( 'Admin đặt lại mật khẩu — %1$s — %2$s', 'soul' ),
							$user->user_login ?: 'admin',
							wp_date( 'Y-m-d H:i' )
						),
						$user->user_login ?: 'admin'
					);
					add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã lưu mật khẩu tài khoản khách (CRM).', 'soul' ), 'success' );
				}
			}
		} elseif ( $action === 'account_send_reset' ) {
			$token = soul_crm_account_create_reset( $pid );
			if ( $token === '' ) {
				add_settings_error( 'soul_crm', 'soul_crm_reset', __( 'Chưa có tài khoản hoặc đang bị vô hiệu.', 'soul' ), 'error' );
			} else {
				soul_crm_send_reset_email( $email, $token );
				add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã gửi email đặt lại mật khẩu (nếu mail server OK).', 'soul' ), 'success' );
			}
		} elseif ( $action === 'account_enable' ) {
			soul_crm_account_set_enabled( $pid, true );
			add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã bật đăng nhập.', 'soul' ), 'success' );
		} elseif ( $action === 'account_disable' ) {
			soul_crm_account_set_enabled( $pid, false );
			add_settings_error( 'soul_crm', 'soul_crm_ok', __( 'Đã vô hiệu đăng nhập.', 'soul' ), 'success' );
		}

		set_transient( 'settings_errors', get_settings_errors( 'soul_crm' ), 30 );
		wp_safe_redirect( $redirect );
		exit;
	},
	5
);

function soul_crm_render_detail( string $email ): void {
	$c    = soul_crm_get_customer( $email );
	$base = admin_url( 'edit.php?post_type=soul_order&page=soul-customers' );
	$prof = function_exists( 'soul_crm_get_profile_by_email' ) ? soul_crm_get_profile_by_email( $email ) : null;
	settings_errors( 'soul_crm' );
	?>
	<div class="wrap soul-crm-wrap">
		<p><a href="<?php echo esc_url( $base ); ?>">&larr; <?php esc_html_e( 'Tất cả khách hàng', 'soul' ); ?></a></p>
		<?php if ( ! is_array( $c ) ) : ?>
			<h1><?php esc_html_e( 'Không tìm thấy khách', 'soul' ); ?></h1>
			</div>
			<?php
			return;
		endif;
		$manual = (array) ( $c['manual_tags'] ?? [] );
		?>
		<h1>
			<?php echo esc_html( $c['name'] !== '' ? $c['name'] : $c['email'] ); ?>
			<?php soul_crm_echo_tier_badge( (string) ( $c['tier'] ?? 'bronze' ) ); ?>
			<?php soul_crm_echo_lifecycle_badge( (string) ( $c['lifecycle'] ?? 'new' ) ); ?>
			<?php if ( ! empty( $c['has_account'] ) ) : ?>
				<span class="soul-badge soul-badge--acct"><?php esc_html_e( 'Có TK', 'soul' ); ?></span>
			<?php endif; ?>
		</h1>
		<div class="soul-crm-tags-cell" style="margin:8px 0 16px;"><?php soul_crm_echo_tags( (array) ( $c['tags'] ?? [] ), $manual ); ?></div>

		<div class="soul-crm-detail-kpis">
			<div class="soul-order-kpi">
				<div class="soul-order-kpi__label"><?php esc_html_e( 'Số đơn', 'soul' ); ?></div>
				<div class="soul-order-kpi__rev"><?php echo esc_html( (string) $c['order_count'] ); ?></div>
				<div class="soul-order-kpi__paid"><?php esc_html_e( 'Huỷ', 'soul' ); ?>: <?php echo esc_html( (string) (int) ( $c['cancelled_count'] ?? 0 ) ); ?></div>
			</div>
			<div class="soul-order-kpi">
				<div class="soul-order-kpi__label"><?php esc_html_e( 'LTV', 'soul' ); ?></div>
				<div class="soul-order-kpi__rev"><?php echo esc_html( soul_format_money( (int) $c['revenue'] ) ); ?></div>
			</div>
			<div class="soul-order-kpi">
				<div class="soul-order-kpi__label"><?php esc_html_e( 'AOV', 'soul' ); ?></div>
				<div class="soul-order-kpi__rev"><?php echo esc_html( soul_format_money( (int) ( $c['aov'] ?? 0 ) ) ); ?></div>
			</div>
			<div class="soul-order-kpi">
				<div class="soul-order-kpi__label"><?php esc_html_e( 'Nợ / COD chưa thu', 'soul' ); ?></div>
				<div class="soul-order-kpi__rev"><?php echo esc_html( (string) (int) $c['debt_count'] ); ?></div>
			</div>
		</div>

		<div class="soul-crm-detail-grid soul-crm-detail-grid--forms">
			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Liên hệ', 'soul' ); ?></h3>
				<form method="post" class="soul-crm-form">
					<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
					<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
					<input type="hidden" name="soul_crm_action" value="save_contact">
					<p><label><?php esc_html_e( 'Email', 'soul' ); ?><br>
						<input type="email" class="regular-text" value="<?php echo esc_attr( $email ); ?>" readonly></label></p>
					<p><label><?php esc_html_e( 'Họ tên', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_name" value="<?php echo esc_attr( (string) ( $c['name'] ?? '' ) ); ?>"></label></p>
					<p><label><?php esc_html_e( 'SĐT', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_phone" value="<?php echo esc_attr( (string) ( $c['phone'] ?? '' ) ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Địa chỉ', 'soul' ); ?><br>
						<input type="text" class="large-text" name="soul_address" value="<?php echo esc_attr( (string) ( $c['address'] ?? '' ) ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Phường/xã', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_ward" value="<?php echo esc_attr( (string) ( $c['ward'] ?? '' ) ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Tỉnh/TP', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_province" value="<?php echo esc_attr( (string) ( $c['province'] ?? '' ) ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Thành phố', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_city" value="<?php echo esc_attr( (string) ( $c['city'] ?? '' ) ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Quốc gia', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_country" value="<?php echo esc_attr( (string) ( $c['country'] ?? '' ) ); ?>"></label></p>
					<?php submit_button( __( 'Lưu liên hệ', 'soul' ), 'primary', 'submit', false ); ?>
				</form>
			</section>

			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Phân loại (tự động)', 'soul' ); ?></h3>
				<p><?php esc_html_e( 'Hạng LTV', 'soul' ); ?>: <?php soul_crm_echo_tier_badge( (string) ( $c['tier'] ?? 'bronze' ) ); ?></p>
				<p><?php esc_html_e( 'Vòng đời', 'soul' ); ?>: <?php soul_crm_echo_lifecycle_badge( (string) ( $c['lifecycle'] ?? 'new' ) ); ?></p>
				<p><?php esc_html_e( 'Signals', 'soul' ); ?>:
					<?php
					$auto_only = array_values(
						array_filter(
							(array) ( $c['tags'] ?? [] ),
							static fn( $t ) => isset( soul_crm_tag_labels()[ (string) $t ] )
						)
					);
					soul_crm_echo_tags( $auto_only, [] );
					?>
				</p>
				<p><?php esc_html_e( 'PTTT ưa dùng', 'soul' ); ?>:
					<?php
					$pp = (string) ( $c['preferred_payment'] ?? '' );
					echo $pp !== '' ? esc_html( soul_order_payment_label( $pp ) ) : '—';
					?>
				</p>
				<p><?php esc_html_e( 'Giao hàng ưa dùng', 'soul' ); ?>:
					<?php
					$ps = (string) ( $c['preferred_shipping'] ?? '' );
					echo $ps !== '' ? esc_html( soul_order_shipping_label( $ps ) ) : '—';
					?>
				</p>
				<p class="description">
					<?php esc_html_e( 'Đơn đầu', 'soul' ); ?>: <?php echo esc_html( (string) ( $c['first_order_at'] ?? '—' ) ); ?>
					· <?php esc_html_e( 'Gần nhất', 'soul' ); ?>: <?php echo esc_html( (string) ( $c['last_order_at'] ?? '—' ) ); ?>
				</p>

				<hr>
				<h3><?php esc_html_e( 'Tags thủ công', 'soul' ); ?></h3>
				<form method="post" class="soul-crm-form">
					<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
					<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
					<input type="hidden" name="soul_crm_action" value="save_tags">
					<div class="soul-crm-manual-tags">
						<?php foreach ( $manual as $mt ) : ?>
							<label class="soul-crm-manual-tag">
								<input type="checkbox" name="soul_manual_tag[]" value="<?php echo esc_attr( $mt ); ?>" checked>
								<?php echo esc_html( $mt ); ?>
							</label>
						<?php endforeach; ?>
					</div>
					<p><label><?php esc_html_e( 'Thêm tag (cách nhau bởi dấu phẩy hoặc khoảng trắng)', 'soul' ); ?><br>
						<input type="text" class="regular-text" name="soul_manual_tags" placeholder="vip, wholesale"></label></p>
					<p class="description"><?php esc_html_e( 'Bỏ tick để xoá tag khi lưu.', 'soul' ); ?></p>
					<?php submit_button( __( 'Lưu tags', 'soul' ), 'secondary', 'submit', false ); ?>
				</form>
			</section>

			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Ghi chú nội bộ', 'soul' ); ?></h3>
				<ul class="soul-crm-notes">
					<?php
					$notes = is_array( $prof['notes'] ?? null ) ? $prof['notes'] : [];
					if ( $notes === [] ) :
						?>
						<li class="description"><?php esc_html_e( 'Chưa có ghi chú.', 'soul' ); ?></li>
					<?php else : ?>
						<?php foreach ( array_reverse( $notes ) as $note ) : ?>
							<?php if ( ! is_array( $note ) ) { continue; } ?>
							<li>
								<strong><?php echo esc_html( (string) ( $note['author'] ?? '' ) ); ?></strong>
								<span class="description"><?php echo esc_html( (string) ( $note['at'] ?? '' ) ); ?></span>
								<div><?php echo esc_html( (string) ( $note['text'] ?? '' ) ); ?></div>
							</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
				<form method="post" class="soul-crm-form">
					<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
					<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
					<input type="hidden" name="soul_crm_action" value="add_note">
					<p><textarea name="soul_note" class="large-text" rows="3" required></textarea></p>
					<?php submit_button( __( 'Thêm ghi chú', 'soul' ), 'secondary', 'submit', false ); ?>
				</form>
			</section>

			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Tài khoản khách (CRM)', 'soul' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Tách khỏi Users WordPress. Mật khẩu tối thiểu 10 ký tự.', 'soul' ); ?></p>
				<?php if ( empty( $c['has_account'] ) ) : ?>
					<p><em><?php esc_html_e( 'Chưa có tài khoản đăng nhập.', 'soul' ); ?></em></p>
					<form method="post" class="soul-crm-form">
						<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
						<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
						<input type="hidden" name="soul_crm_action" value="account_create">
						<p><label><?php esc_html_e( 'Mật khẩu tạm', 'soul' ); ?><br>
							<input type="password" name="soul_account_password" class="regular-text" autocomplete="new-password" minlength="10" required></label></p>
						<p><label><?php esc_html_e( 'Nhập lại', 'soul' ); ?><br>
							<input type="password" name="soul_account_password2" class="regular-text" autocomplete="new-password" minlength="10" required></label></p>
						<?php submit_button( __( 'Tạo tài khoản', 'soul' ), 'primary', 'submit', false ); ?>
					</form>
				<?php else : ?>
					<p>
						<?php esc_html_e( 'Trạng thái', 'soul' ); ?>:
						<?php echo ! empty( $c['account_enabled'] ) ? esc_html__( 'Đang bật', 'soul' ) : esc_html__( 'Đã vô hiệu', 'soul' ); ?>
					</p>
					<form method="post" class="soul-crm-form" style="margin-bottom:12px;">
						<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
						<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
						<input type="hidden" name="soul_crm_action" value="account_set_password">
						<p><label><?php esc_html_e( 'Đặt mật khẩu mới', 'soul' ); ?><br>
							<input type="password" name="soul_account_password" class="regular-text" autocomplete="new-password" minlength="10" required></label></p>
						<p><label><?php esc_html_e( 'Nhập lại', 'soul' ); ?><br>
							<input type="password" name="soul_account_password2" class="regular-text" autocomplete="new-password" minlength="10" required></label></p>
						<?php submit_button( __( 'Lưu mật khẩu', 'soul' ), 'secondary', 'submit', false ); ?>
					</form>
					<form method="post" style="display:inline-block;margin-right:8px;">
						<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
						<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
						<input type="hidden" name="soul_crm_action" value="account_send_reset">
						<?php submit_button( __( 'Gửi link recover', 'soul' ), 'secondary', 'submit', false ); ?>
					</form>
					<?php if ( ! empty( $c['account_enabled'] ) ) : ?>
						<form method="post" style="display:inline-block;">
							<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
							<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
							<input type="hidden" name="soul_crm_action" value="account_disable">
							<?php submit_button( __( 'Vô hiệu hoá', 'soul' ), 'delete', 'submit', false ); ?>
						</form>
					<?php else : ?>
						<form method="post" style="display:inline-block;">
							<?php wp_nonce_field( 'soul_crm_profile', 'soul_crm_profile_nonce' ); ?>
							<input type="hidden" name="soul_crm_email" value="<?php echo esc_attr( $email ); ?>">
							<input type="hidden" name="soul_crm_action" value="account_enable">
							<?php submit_button( __( 'Bật lại', 'soul' ), 'primary', 'submit', false ); ?>
						</form>
					<?php endif; ?>
				<?php endif; ?>
			</section>
		</div>

		<h2><?php esc_html_e( 'Lịch sử mua hàng', 'soul' ); ?></h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Mã đơn', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Ngày', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Trạng thái', 'soul' ); ?></th>
					<th><?php esc_html_e( 'PTTT', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Giao', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Thu tiền', 'soul' ); ?></th>
					<th><?php esc_html_e( 'COD', 'soul' ); ?></th>
					<th><?php esc_html_e( 'Tổng', 'soul' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $c['order_ids'] as $oid ) : ?>
				<?php
				$oid  = (int) $oid;
				$code = (string) get_post_meta( $oid, 'soul_order_code', true );
				$ship = get_post_meta( $oid, 'soul_shipping', true );
				$sm   = is_array( $ship ) ? (string) ( $ship['method'] ?? '' ) : '';
				?>
				<tr>
					<td><a href="<?php echo esc_url( (string) get_edit_post_link( $oid, 'raw' ) ); ?>"><?php echo esc_html( $code !== '' ? $code : ( 'SOUL-' . $oid ) ); ?></a></td>
					<td><?php echo esc_html( (string) get_the_date( 'Y-m-d H:i', $oid ) ); ?></td>
					<td><?php soul_order_badge( 'status', soul_order_get_status( $oid ) ); ?></td>
					<td><?php echo esc_html( soul_order_payment_label( (string) get_post_meta( $oid, 'soul_payment', true ) ) ); ?></td>
					<td><?php echo esc_html( soul_order_shipping_label( $sm ) ); ?></td>
					<td><?php soul_order_badge( 'pay', soul_order_get_payment_status( $oid ) ); ?></td>
					<td><?php soul_order_badge( 'cod', soul_order_get_cod_status( $oid ) ); ?></td>
					<td><?php echo esc_html( soul_format_money( (int) get_post_meta( $oid, 'soul_total', true ) ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
