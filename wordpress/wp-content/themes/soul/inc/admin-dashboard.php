<?php
/**
 * WP Admin Dashboard — ops-first (SOUL widgets only).
 *
 * @package Soul
 */

declare(strict_types=1);

add_action(
	'wp_dashboard_setup',
	static function (): void {
		// Strip default WP / plugin noise — ops dashboard only.
		$remove = [
			'dashboard_right_now',
			'dashboard_activity',
			'dashboard_quick_press',
			'dashboard_primary',
			'dashboard_secondary',
			'dashboard_site_health',
			'dashboard_incoming_links',
			'dashboard_plugins',
			'dashboard_recent_drafts',
			'dashboard_recent_comments',
		];
		foreach ( $remove as $id ) {
			remove_meta_box( $id, 'dashboard', 'normal' );
			remove_meta_box( $id, 'dashboard', 'side' );
			remove_meta_box( $id, 'dashboard', 'column3' );
			remove_meta_box( $id, 'dashboard', 'column4' );
		}
		remove_action( 'welcome_panel', 'wp_welcome_panel' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'soul_dash_ops',
			__( 'SOUL — Hôm nay & cần xử lý', 'soul' ),
			'soul_dash_render_ops'
		);
		wp_add_dashboard_widget(
			'soul_dash_revenue',
			__( 'SOUL — Doanh thu', 'soul' ),
			'soul_dash_render_revenue'
		);
	},
	20
);

/** Prefer 2 columns: ops (wide) + revenue. */
add_filter(
	'screen_layout_columns',
	static function ( array $columns ): array {
		$columns['dashboard'] = 2;
		return $columns;
	}
);

add_filter(
	'get_user_option_screen_layout_dashboard',
	static function () {
		return 2;
	}
);

/** Pin widget order: ops left (wide), revenue right. */
add_filter(
	'get_user_option_meta-box-order_dashboard',
	static function () {
		return [
			'normal'  => 'soul_dash_ops',
			'side'    => 'soul_dash_revenue',
			'column3' => '',
			'column4' => '',
		];
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( $hook !== 'index.php' ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_style(
			'soul-admin-orders',
			SOUL_URI . '/assets/css/admin-orders.css',
			[],
			SOUL_VERSION
		);
		if ( ! function_exists( 'soul_order_revenue_stats' ) ) {
			return;
		}
		wp_enqueue_script(
			'chartjs',
			'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
			[],
			'4.4.1',
			true
		);
		$stats = soul_order_revenue_stats();
		wp_enqueue_script(
			'soul-admin-dashboard-chart',
			SOUL_URI . '/assets/js/admin-dashboard-chart.js',
			[ 'chartjs' ],
			SOUL_VERSION,
			true
		);
		wp_localize_script(
			'soul-admin-dashboard-chart',
			'soulDashChart',
			[
				'day'   => $stats['chart_day'] ?? $stats['chart'],
				'month' => $stats['chart_month'] ?? [
					'labels'  => [],
					'revenue' => [],
					'paid'    => [],
				],
				'i18n'  => [
					'revenue' => __( 'Doanh thu', 'soul' ),
					'paid'    => __( 'Đã thu', 'soul' ),
				],
			]
		);
	}
);

/**
 * Main ops widget: KPI tiles + priority queue.
 */
function soul_dash_render_ops(): void {
	if ( ! function_exists( 'soul_order_ops_counts' ) ) {
		echo '<p>' . esc_html__( 'Chưa sẵn sàng.', 'soul' ) . '</p>';
		return;
	}

	$ops  = soul_order_ops_counts();
	$base = admin_url( 'edit.php?post_type=soul_order' );
	$kpis = [
		'new_today'   => [ __( 'Mới hôm nay', 'soul' ), (int) ( $ops['new_today'] ?? 0 ), 'soul-dash-kpi--today' ],
		'awaiting'    => [ __( 'Chờ xác nhận', 'soul' ), (int) ( $ops['awaiting'] ?? 0 ), 'soul-dash-kpi--await' ],
		'overdue'     => [ __( 'Quá hạn >24h', 'soul' ), (int) ( $ops['overdue'] ?? 0 ), 'soul-dash-kpi--overdue' ],
		'cod_pending' => [ __( 'COD chưa thu', 'soul' ), (int) ( $ops['cod_pending'] ?? 0 ), 'soul-dash-kpi--cod' ],
		'unpaid'      => [ __( 'Chưa thanh toán', 'soul' ), (int) ( $ops['unpaid'] ?? 0 ), 'soul-dash-kpi--unpaid' ],
	];

	echo '<div class="soul-dash-kpis">';
	foreach ( $kpis as $slug => [ $label, $count, $mod ] ) {
		$url = add_query_arg( 'soul_ops_view', $slug, $base );
		printf(
			'<a class="soul-dash-kpi %s%s" href="%s"><span class="soul-dash-kpi__n">%s</span><span class="soul-dash-kpi__l">%s</span></a>',
			esc_attr( $mod ),
			$count > 0 && in_array( $slug, [ 'overdue', 'awaiting' ], true ) ? ' has-alert' : '',
			esc_url( $url ),
			esc_html( (string) $count ),
			esc_html( $label )
		);
	}
	echo '</div>';

	$rows = function_exists( 'soul_order_dash_priority_rows' )
		? soul_order_dash_priority_rows( 8 )
		: [];

	if ( $rows === [] ) {
		echo '<p class="soul-dash-empty">' . esc_html__( 'Không có đơn ưu tiên — hàng đợi trống.', 'soul' ) . '</p>';
	} else {
		$prio_labels = [
			'overdue'  => __( 'Quá hạn', 'soul' ),
			'awaiting' => __( 'Chờ xác nhận', 'soul' ),
			'today'    => __( 'Hôm nay', 'soul' ),
		];
		echo '<div class="soul-dash-table-wrap"><table class="soul-dash-recent"><thead><tr>';
		echo '<th>' . esc_html__( 'Ưu tiên', 'soul' ) . '</th>';
		echo '<th>' . esc_html__( 'Mã', 'soul' ) . '</th>';
		echo '<th>' . esc_html__( 'Khách', 'soul' ) . '</th>';
		echo '<th>' . esc_html__( 'TT', 'soul' ) . '</th>';
		echo '<th>' . esc_html__( 'Tuổi', 'soul' ) . '</th>';
		echo '<th>' . esc_html__( 'Tổng', 'soul' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$pid      = (int) $row['id'];
			$code     = (string) get_post_meta( $pid, 'soul_order_code', true );
			$customer = get_post_meta( $pid, 'soul_customer', true );
			$name     = is_array( $customer ) ? (string) ( $customer['name'] ?? '' ) : '';
			$email    = is_array( $customer ) ? strtolower( sanitize_email( (string) ( $customer['email'] ?? '' ) ) ) : '';
			$total    = (int) get_post_meta( $pid, 'soul_total', true );
			$edit     = get_edit_post_link( $pid, 'raw' );
			$prio     = (string) $row['priority'];
			$age_h    = (int) $row['age_hours'];
			$age_txt  = $age_h < 24
				? sprintf(
					/* translators: %d hours */
					__( '%d giờ', 'soul' ),
					$age_h
				)
				: sprintf(
					/* translators: %d days */
					__( '%d ngày', 'soul' ),
					(int) max( 1, floor( $age_h / 24 ) )
				);

			echo '<tr class="soul-dash-row soul-dash-row--' . esc_attr( $prio ) . '">';
			echo '<td><span class="soul-dash-prio soul-dash-prio--' . esc_attr( $prio ) . '">' . esc_html( $prio_labels[ $prio ] ?? $prio ) . '</span></td>';
			echo '<td><a href="' . esc_url( (string) $edit ) . '">' . esc_html( $code !== '' ? $code : ( 'SOUL-' . $pid ) ) . '</a></td>';
			echo '<td>';
			if ( $email !== '' && $name !== '' ) {
				$crm = admin_url( 'edit.php?post_type=soul_order&page=soul-customers&email=' . rawurlencode( $email ) );
				echo '<a class="soul-order-cust__crm" href="' . esc_url( $crm ) . '">' . esc_html( $name ) . '</a>';
			} else {
				echo esc_html( $name !== '' ? $name : '—' );
			}
			echo '</td><td>';
			soul_order_badge( 'status', soul_order_get_status( $pid ) );
			echo '</td>';
			echo '<td>' . esc_html( $age_txt ) . '</td>';
			echo '<td>' . esc_html( soul_format_money( $total ) ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	printf(
		'<p class="soul-dash-footer"><a href="%s">%s</a> · <a href="%s">%s</a></p>',
		esc_url( $base ),
		esc_html__( 'Tất cả đơn hàng →', 'soul' ),
		esc_url( admin_url( 'edit.php?post_type=soul_order&page=soul-customers' ) ),
		esc_html__( 'CRM khách hàng', 'soul' )
	);
}

function soul_dash_render_revenue(): void {
	if ( ! function_exists( 'soul_order_revenue_stats' ) ) {
		echo '<p>' . esc_html__( 'Chưa sẵn sàng.', 'soul' ) . '</p>';
		return;
	}
	$stats = soul_order_revenue_stats();
	$cards = [
		[ __( 'Hôm nay', 'soul' ), $stats['today'] ],
		[ __( '7 ngày', 'soul' ), $stats['d7'] ],
		[ __( '30 ngày', 'soul' ), $stats['d30'] ],
	];
	echo '<div class="soul-dash-rev">';
	foreach ( $cards as [ $label, $row ] ) {
		echo '<div class="soul-dash-rev__row">';
		echo '<div class="soul-dash-rev__label">' . esc_html( $label ) . '</div>';
		echo '<div>';
		echo '<div class="soul-dash-rev__money">' . esc_html( soul_format_money( (int) $row['revenue'] ) ) . '</div>';
		echo '<div class="soul-dash-rev__meta">';
		echo esc_html( (string) $row['count'] ) . ' ' . esc_html__( 'đơn', 'soul' );
		echo ' · ' . esc_html__( 'Đã thu', 'soul' ) . ': ' . esc_html( soul_format_money( (int) $row['paid'] ) );
		echo '</div></div></div>';
	}
	echo '</div>';

	echo '<div class="soul-dash-chart-head">';
	echo '<span class="soul-dash-chart-head__title">' . esc_html__( 'Biểu đồ', 'soul' ) . '</span>';
	echo '<div class="soul-dash-chart-toggle" role="group" aria-label="' . esc_attr__( 'Chế độ biểu đồ', 'soul' ) . '">';
	echo '<button type="button" class="button button-small is-active" data-soul-chart-mode="day" aria-pressed="true">' . esc_html__( 'Theo ngày', 'soul' ) . '</button>';
	echo '<button type="button" class="button button-small" data-soul-chart-mode="month" aria-pressed="false">' . esc_html__( 'Theo tháng', 'soul' ) . '</button>';
	echo '</div></div>';
	echo '<div class="soul-dash-chart-wrap">';
	echo '<canvas id="soul-dash-revenue-chart" height="220" aria-label="' . esc_attr__( 'Biểu đồ doanh thu', 'soul' ) . '"></canvas>';
	echo '</div>';

	printf(
		'<p class="soul-dash-footer"><a href="%s">%s</a></p>',
		esc_url( admin_url( 'edit.php?post_type=soul_order' ) ),
		esc_html__( 'Xem danh sách đơn hàng →', 'soul' )
	);
}
