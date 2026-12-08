<?php
/**
 * WP Admin Dashboard — order ops widgets.
 *
 * @package Soul
 */

declare(strict_types=1);

add_action(
	'wp_dashboard_setup',
	static function (): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'soul_dash_ops',
			__( 'SOUL — Cần xử lý', 'soul' ),
			'soul_dash_render_ops'
		);
		wp_add_dashboard_widget(
			'soul_dash_revenue',
			__( 'SOUL — Doanh thu', 'soul' ),
			'soul_dash_render_revenue'
		);
		wp_add_dashboard_widget(
			'soul_dash_recent',
			__( 'SOUL — Đơn gần đây', 'soul' ),
			'soul_dash_render_recent'
		);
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
	}
);

function soul_dash_render_ops(): void {
	if ( ! function_exists( 'soul_order_ops_counts' ) ) {
		echo '<p>' . esc_html__( 'Chưa sẵn sàng.', 'soul' ) . '</p>';
		return;
	}
	$ops  = soul_order_ops_counts();
	$base = admin_url( 'edit.php?post_type=soul_order' );
	$rows = [
		'unpaid'      => __( 'Chưa thanh toán', 'soul' ),
		'undelivered' => __( 'Chưa giao', 'soul' ),
		'shipping'    => __( 'Đang giao', 'soul' ),
		'cod_pending' => __( 'COD chưa thu', 'soul' ),
		'cancelled'   => __( 'Đã huỷ', 'soul' ),
	];
	echo '<ul class="soul-dash-ops">';
	foreach ( $rows as $slug => $label ) {
		$url   = add_query_arg( 'soul_ops_view', $slug, $base );
		$count = (int) ( $ops[ $slug ] ?? 0 );
		printf(
			'<li><a href="%s"><span>%s</span><span class="soul-dash-ops__n">%s</span></a></li>',
			esc_url( $url ),
			esc_html( $label ),
			esc_html( (string) $count )
		);
	}
	echo '</ul>';
	printf(
		'<p class="soul-dash-footer"><a href="%s">%s</a></p>',
		esc_url( $base ),
		esc_html__( 'Mở danh sách đơn hàng →', 'soul' )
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
	printf(
		'<p class="soul-dash-footer"><a href="%s">%s</a></p>',
		esc_url( admin_url( 'edit.php?post_type=soul_order' ) ),
		esc_html__( 'Xem đơn hàng & biểu đồ →', 'soul' )
	);
}

function soul_dash_render_recent(): void {
	$q = new WP_Query(
		[
			'post_type'      => 'soul_order',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]
	);
	if ( $q->posts === [] ) {
		echo '<p>' . esc_html__( 'Chưa có đơn hàng.', 'soul' ) . '</p>';
		return;
	}
	echo '<table class="soul-dash-recent"><thead><tr>';
	echo '<th>' . esc_html__( 'Mã', 'soul' ) . '</th>';
	echo '<th>' . esc_html__( 'Khách', 'soul' ) . '</th>';
	echo '<th>' . esc_html__( 'TT', 'soul' ) . '</th>';
	echo '<th>' . esc_html__( 'Tổng', 'soul' ) . '</th>';
	echo '</tr></thead><tbody>';
	foreach ( $q->posts as $pid ) {
		$pid      = (int) $pid;
		$code     = (string) get_post_meta( $pid, 'soul_order_code', true );
		$customer = get_post_meta( $pid, 'soul_customer', true );
		$name     = is_array( $customer ) ? (string) ( $customer['name'] ?? '' ) : '';
		$email    = is_array( $customer ) ? (string) ( $customer['email'] ?? '' ) : '';
		$total    = (int) get_post_meta( $pid, 'soul_total', true );
		$edit     = get_edit_post_link( $pid, 'raw' );
		echo '<tr>';
		echo '<td><a href="' . esc_url( (string) $edit ) . '">' . esc_html( $code !== '' ? $code : ( 'SOUL-' . $pid ) ) . '</a></td>';
		echo '<td>' . esc_html( $name );
		if ( $email !== '' ) {
			echo '<span class="soul-dash-recent__cust">' . esc_html( $email ) . '</span>';
		}
		echo '</td><td>';
		soul_order_badge( 'status', soul_order_get_status( $pid ) );
		echo ' ';
		soul_order_badge( 'pay', soul_order_get_payment_status( $pid ) );
		echo '</td>';
		echo '<td>' . esc_html( soul_format_money( $total ) ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	$orders_url = admin_url( 'edit.php?post_type=soul_order' );
	$crm_url    = admin_url( 'edit.php?post_type=soul_order&page=soul-customers' );
	printf(
		'<p class="soul-dash-footer"><a href="%s">%s</a> · <a href="%s">%s</a></p>',
		esc_url( $orders_url ),
		esc_html__( 'Tất cả đơn', 'soul' ),
		esc_url( $crm_url ),
		esc_html__( 'CRM khách hàng', 'soul' )
	);
}
