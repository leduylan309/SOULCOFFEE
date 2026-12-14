<?php
/**
 * Orders admin — list ops, detail metabox, KPI/chart enqueue.
 *
 * @package Soul
 */

declare(strict_types=1);

/* ——— Labels / hide Add New ——— */

add_filter(
	'post_type_labels_soul_order',
	static function ( $labels ) {
		$labels->name          = __( 'Đơn hàng', 'soul' );
		$labels->singular_name = __( 'Đơn hàng', 'soul' );
		$labels->edit_item     = __( 'Chi tiết đơn', 'soul' );
		$labels->search_items  = __( 'Tìm đơn hàng', 'soul' );
		$labels->not_found     = __( 'Không có đơn nào.', 'soul' );
		$labels->add_new_item  = __( 'Thêm đơn', 'soul' );
		$labels->add_new       = __( 'Thêm đơn', 'soul' );
		$labels->menu_name     = __( 'Đơn hàng', 'soul' );
		return $labels;
	}
);

add_action(
	'admin_menu',
	static function (): void {
		global $submenu;
		if ( empty( $submenu['edit.php?post_type=soul_order'] ) || ! is_array( $submenu['edit.php?post_type=soul_order'] ) ) {
			return;
		}
		foreach ( $submenu['edit.php?post_type=soul_order'] as $i => $item ) {
			if ( isset( $item[2] ) && $item[2] === 'post-new.php?post_type=soul_order' ) {
				unset( $submenu['edit.php?post_type=soul_order'][ $i ] );
			}
		}
	},
	999
);

add_action(
	'admin_head',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $screen->post_type !== 'soul_order' ) {
			return;
		}
		echo '<style>.page-title-action{display:none!important}</style>';
	}
);

/* ——— Assets ——— */

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $screen->post_type !== 'soul_order' ) {
			return;
		}
		wp_enqueue_style(
			'soul-admin-orders',
			SOUL_URI . '/assets/css/admin-orders.css',
			[],
			SOUL_VERSION
		);
		if ( in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'soul-admin-order-paperwork',
				SOUL_URI . '/assets/js/admin-order-paperwork.js',
				[ 'jquery' ],
				SOUL_VERSION,
				true
			);
			wp_localize_script(
				'soul-admin-order-paperwork',
				'soulOrderPaperwork',
				[
					'title'  => __( 'Đính kèm paperwork vào đơn', 'soul' ),
					'button' => __( 'Gắn vào đơn', 'soul' ),
					'remove' => __( 'Gỡ', 'soul' ),
				]
			);
		}
		if ( $hook === 'edit.php' ) {
			wp_enqueue_script(
				'chartjs',
				'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
				[],
				'4.4.1',
				true
			);
			$stats = soul_order_revenue_stats();
			wp_add_inline_script(
				'chartjs',
				'window.soulOrderChart=' . wp_json_encode(
					[
						'labels'  => $stats['chart']['labels'],
						'revenue' => $stats['chart']['revenue'],
						'paid'    => $stats['chart']['paid'],
					]
				) . ';
document.addEventListener("DOMContentLoaded",function(){
  var el=document.getElementById("soul-order-revenue-chart");
  if(!el||!window.Chart||!window.soulOrderChart)return;
  new Chart(el,{type:"bar",data:{labels:soulOrderChart.labels,datasets:[
    {label:"Doanh thu",data:soulOrderChart.revenue,backgroundColor:"rgba(142,75,51,.75)"},
    {label:"Đã thu",data:soulOrderChart.paid,backgroundColor:"rgba(39,41,45,.35)"}
  ]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:"bottom"}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return new Intl.NumberFormat("vi-VN").format(v)+"₫";}}}}}});
});',
				'after'
			);
		}
	}
);

/* ——— List columns ——— */

add_filter(
	'manage_soul_order_posts_columns',
	static function ( array $cols ): array {
		return [
			'cb'              => $cols['cb'] ?? '',
			'soul_code'       => __( 'Mã đơn', 'soul' ),
			'soul_customer'   => __( 'Khách', 'soul' ),
			'soul_payment'    => __( 'Thanh toán', 'soul' ),
			'soul_ship'       => __( 'Giao hàng', 'soul' ),
			'soul_status'     => __( 'Trạng thái', 'soul' ),
			'soul_pay_status' => __( 'Thu tiền', 'soul' ),
			'soul_cod'        => __( 'COD', 'soul' ),
			'soul_assign'     => __( 'Xử lý', 'soul' ),
			'soul_total'      => __( 'Tổng', 'soul' ),
			'date'            => __( 'Ngày đặt', 'soul' ),
		];
	}
);

/** Date column: orders are placed, not “Published”. */
add_filter(
	'post_date_column_status',
	static function ( $status, $post ) {
		if ( ! $post instanceof \WP_Post || $post->post_type !== 'soul_order' ) {
			return $status;
		}
		if ( $post->post_status === 'publish' ) {
			return __( 'Đặt đơn', 'soul' );
		}
		if ( $post->post_status === 'trash' ) {
			return __( 'Đã xoá', 'soul' );
		}
		return __( 'Ngày đặt', 'soul' );
	},
	10,
	2
);

add_action(
	'manage_soul_order_posts_custom_column',
	static function ( string $col, int $post_id ): void {
		switch ( $col ) {
			case 'soul_code':
				$code = (string) get_post_meta( $post_id, 'soul_order_code', true );
				$url  = get_edit_post_link( $post_id, 'raw' );
				printf(
					'<strong><a href="%s">%s</a></strong>',
					esc_url( (string) $url ),
					esc_html( $code !== '' ? $code : ( 'SOUL-' . $post_id ) )
				);
				break;
			case 'soul_customer':
				$c = get_post_meta( $post_id, 'soul_customer', true );
				if ( ! is_array( $c ) ) {
					$c = [];
				}
				$name      = (string) ( $c['name'] ?? '' );
				$email_key = strtolower( sanitize_email( (string) ( $c['email'] ?? '' ) ) );
				$crm_url   = $email_key !== ''
					? admin_url( 'edit.php?post_type=soul_order&page=soul-customers&email=' . rawurlencode( $email_key ) )
					: '';
				$has_acct  = false;
				if ( $email_key !== '' && function_exists( 'soul_crm_get_profile_by_email' ) ) {
					$prof     = soul_crm_get_profile_by_email( $email_key );
					$has_acct = is_array( $prof ) && ! empty( $prof['has_account'] );
				}
				echo '<div class="soul-order-cust">';
				if ( $crm_url !== '' && $name !== '' ) {
					printf(
						'<strong><a class="soul-order-cust__crm" href="%s" title="%s">%s</a></strong>',
						esc_url( $crm_url ),
						esc_attr__( 'Xem CRM khách hàng', 'soul' ),
						esc_html( $name )
					);
				} else {
					echo '<strong>' . esc_html( $name !== '' ? $name : '—' ) . '</strong>';
				}
				if ( $has_acct ) {
					echo ' <span class="soul-badge soul-badge--acct">' . esc_html__( 'Có TK', 'soul' ) . '</span>';
				}
				echo '</div>';
				break;
			case 'soul_payment':
				echo esc_html( soul_order_payment_label( (string) get_post_meta( $post_id, 'soul_payment', true ) ) );
				break;
			case 'soul_ship':
				$ship = get_post_meta( $post_id, 'soul_shipping', true );
				$method = is_array( $ship ) ? (string) ( $ship['method'] ?? '' ) : '';
				echo esc_html( soul_order_shipping_label( $method ) );
				break;
			case 'soul_status':
				soul_order_badge( 'status', soul_order_get_status( $post_id ) );
				break;
			case 'soul_pay_status':
				soul_order_badge( 'pay', soul_order_get_payment_status( $post_id ) );
				break;
			case 'soul_cod':
				soul_order_badge( 'cod', soul_order_get_cod_status( $post_id ) );
				break;
			case 'soul_assign':
				$store_id = (string) get_post_meta( $post_id, 'soul_assign_store', true );
				$user_id  = (int) get_post_meta( $post_id, 'soul_assign_user', true );
				$stores   = soul_order_store_options();
				$parts    = [];
				if ( $store_id !== '' && isset( $stores[ $store_id ] ) ) {
					$parts[] = $stores[ $store_id ];
				} elseif ( $store_id !== '' ) {
					$parts[] = $store_id;
				}
				if ( $user_id > 0 ) {
					$u = get_userdata( $user_id );
					if ( $u ) {
						$parts[] = $u->display_name;
					}
				}
				echo $parts !== []
					? esc_html( implode( ' · ', $parts ) )
					: '<span class="description">—</span>';
				break;
			case 'soul_total':
				echo esc_html( soul_format_money( (int) get_post_meta( $post_id, 'soul_total', true ) ) );
				break;
		}
	},
	10,
	2
);

add_filter(
	'manage_edit-soul_order_sortable_columns',
	static function ( array $cols ): array {
		$cols['soul_total']  = 'soul_total';
		$cols['soul_status'] = 'soul_status';
		$cols['soul_code']   = 'soul_order_code';
		return $cols;
	}
);

add_filter(
	'post_row_actions',
	static function ( array $actions, WP_Post $post ): array {
		if ( $post->post_type !== 'soul_order' ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		$edit = get_edit_post_link( $post->ID, 'raw' );
		if ( $edit ) {
			$actions['edit'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $edit ),
				esc_html__( 'Xem / Sửa', 'soul' )
			);
		}
		return $actions;
	},
	10,
	2
);

/* ——— Filters ——— */

add_action(
	'restrict_manage_posts',
	static function ( string $post_type ): void {
		if ( $post_type !== 'soul_order' ) {
			return;
		}
		$status = isset( $_GET['soul_status_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_status_filter'] ) ) : '';
		$pay    = isset( $_GET['soul_payment_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_payment_filter'] ) ) : '';
		$pstat  = isset( $_GET['soul_pay_status_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_pay_status_filter'] ) ) : '';
		$cod    = isset( $_GET['soul_cod_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_cod_filter'] ) ) : '';
		$store  = isset( $_GET['soul_store_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_store_filter'] ) ) : '';
		$assignee = isset( $_GET['soul_user_filter'] ) ? (int) $_GET['soul_user_filter'] : 0;
		$from   = isset( $_GET['soul_date_from'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_date_from'] ) ) : '';
		$to     = isset( $_GET['soul_date_to'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_date_to'] ) ) : '';

		echo '<select name="soul_status_filter"><option value="">' . esc_html__( 'Mọi trạng thái', 'soul' ) . '</option>';
		foreach ( soul_order_statuses() as $slug => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $slug ), selected( $status, $slug, false ), esc_html( $label ) );
		}
		echo '</select>';

		echo '<select name="soul_payment_filter"><option value="">' . esc_html__( 'Mọi PTTT', 'soul' ) . '</option>';
		foreach ( soul_order_payment_methods() as $slug => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $slug ), selected( $pay, $slug, false ), esc_html( $label ) );
		}
		echo '</select>';

		echo '<select name="soul_pay_status_filter"><option value="">' . esc_html__( 'Thu tiền: tất cả', 'soul' ) . '</option>';
		foreach ( soul_order_payment_statuses() as $slug => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $slug ), selected( $pstat, $slug, false ), esc_html( $label ) );
		}
		echo '</select>';

		echo '<select name="soul_cod_filter"><option value="">' . esc_html__( 'COD: tất cả', 'soul' ) . '</option>';
		foreach ( soul_order_cod_statuses() as $slug => $label ) {
			if ( $slug === 'na' ) {
				continue;
			}
			printf( '<option value="%s"%s>%s</option>', esc_attr( $slug ), selected( $cod, $slug, false ), esc_html( $label ) );
		}
		echo '</select>';

		echo '<select name="soul_store_filter"><option value="">' . esc_html__( 'Mọi cửa hàng', 'soul' ) . '</option>';
		foreach ( soul_order_store_options() as $sid => $slabel ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $sid ), selected( $store, $sid, false ), esc_html( $slabel ) );
		}
		echo '</select>';

		echo '<select name="soul_user_filter"><option value="">' . esc_html__( 'Mọi người xử lý', 'soul' ) . '</option>';
		foreach ( soul_order_assignable_users() as $uid => $uname ) {
			printf( '<option value="%d"%s>%s</option>', $uid, selected( $assignee, $uid, false ), esc_html( $uname ) );
		}
		echo '</select>';

		printf(
			'<input type="date" name="soul_date_from" value="%s" title="%s">',
			esc_attr( $from ),
			esc_attr__( 'Từ ngày', 'soul' )
		);
		printf(
			'<input type="date" name="soul_date_to" value="%s" title="%s">',
			esc_attr( $to ),
			esc_attr__( 'Đến ngày', 'soul' )
		);
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( ( $query->get( 'post_type' ) ?: '' ) !== 'soul_order' ) {
			return;
		}

		$meta_query = [];

		$ops = isset( $_GET['soul_ops_view'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_ops_view'] ) ) : '';

		$status = isset( $_GET['soul_status_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_status_filter'] ) ) : '';
		if ( $status === '' && isset( $_GET['soul_status_view'] ) ) {
			$status = sanitize_text_field( wp_unslash( (string) $_GET['soul_status_view'] ) );
		}

		// Ops quick views override / supplement filters.
		if ( $ops === 'undelivered' ) {
			$meta_query[] = [
				'relation' => 'OR',
				[ 'key' => 'soul_status', 'value' => 'new' ],
				[ 'key' => 'soul_status', 'value' => 'confirmed' ],
				[ 'key' => 'soul_status', 'value' => 'processing' ],
			];
		} elseif ( $ops === 'shipping' ) {
			$status = 'shipping';
		} elseif ( $ops === 'cancelled' ) {
			$status = 'cancelled';
		} elseif ( $ops === 'unpaid' ) {
			$_GET['soul_pay_status_filter'] = 'unpaid';
		} elseif ( $ops === 'cod_pending' ) {
			$meta_query[] = [ 'key' => 'soul_payment', 'value' => 'cod' ];
			$meta_query[] = [
				'relation' => 'OR',
				[ 'key' => 'soul_cod_status', 'value' => 'pending' ],
				[
					'relation' => 'AND',
					[
						'relation' => 'OR',
						[ 'key' => 'soul_cod_status', 'value' => 'na' ],
						[ 'key' => 'soul_cod_status', 'compare' => 'NOT EXISTS' ],
					],
					[
						'relation' => 'OR',
						[ 'key' => 'soul_payment_status', 'value' => 'unpaid' ],
						[ 'key' => 'soul_payment_status', 'compare' => 'NOT EXISTS' ],
					],
				],
			];
		} elseif ( $ops === 'awaiting' || $ops === 'overdue' ) {
			$status = 'new';
			if ( $ops === 'overdue' ) {
				$query->set(
					'date_query',
					[
						[
							'before'    => gmdate( 'Y-m-d H:i:s', soul_order_overdue_cutoff_ts() ),
							'inclusive' => false,
							'column'    => 'post_date_gmt',
						],
					]
				);
			}
		} elseif ( $ops === 'new_today' ) {
			$query->set(
				'date_query',
				[
					[
						'after'     => wp_date( 'Y-m-d 00:00:00' ),
						'inclusive' => true,
						'column'    => 'post_date',
					],
				]
			);
			$meta_query[] = [
				'relation' => 'OR',
				[
					'key'     => 'soul_status',
					'value'   => 'cancelled',
					'compare' => '!=',
				],
				[
					'key'     => 'soul_status',
					'compare' => 'NOT EXISTS',
				],
			];
		}

		if ( $status !== '' && $ops !== 'undelivered' ) {
			if ( $status === 'confirmed' ) {
				$meta_query[] = [
					'relation' => 'OR',
					[
						'key'   => 'soul_status',
						'value' => 'confirmed',
					],
					[
						'key'   => 'soul_status',
						'value' => 'processing',
					],
				];
			} else {
				$meta_query[] = [
					'key'   => 'soul_status',
					'value' => $status,
				];
			}
		}

		$pay = isset( $_GET['soul_payment_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_payment_filter'] ) ) : '';
		if ( $pay !== '' ) {
			$meta_query[] = [
				'key'   => 'soul_payment',
				'value' => $pay,
			];
		}

		$pstat = isset( $_GET['soul_pay_status_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_pay_status_filter'] ) ) : '';
		if ( $ops === 'unpaid' ) {
			$pstat = 'unpaid';
		}
		if ( $pstat === 'paid' ) {
			$meta_query[] = [
				'key'   => 'soul_payment_status',
				'value' => 'paid',
			];
		} elseif ( $pstat === 'unpaid' ) {
			$meta_query[] = [
				'relation' => 'OR',
				[
					'key'   => 'soul_payment_status',
					'value' => 'unpaid',
				],
				[
					'key'     => 'soul_payment_status',
					'compare' => 'NOT EXISTS',
				],
			];
		}

		$cod = isset( $_GET['soul_cod_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_cod_filter'] ) ) : '';
		if ( $cod !== '' && $ops !== 'cod_pending' ) {
			$meta_query[] = [ 'key' => 'soul_payment', 'value' => 'cod' ];
			if ( $cod === 'pending' ) {
				$meta_query[] = [
					'relation' => 'OR',
					[ 'key' => 'soul_cod_status', 'value' => 'pending' ],
					[
						'relation' => 'AND',
						[
							'relation' => 'OR',
							[ 'key' => 'soul_cod_status', 'value' => 'na' ],
							[ 'key' => 'soul_cod_status', 'compare' => 'NOT EXISTS' ],
						],
						[
							'relation' => 'OR',
							[ 'key' => 'soul_payment_status', 'value' => 'unpaid' ],
							[ 'key' => 'soul_payment_status', 'compare' => 'NOT EXISTS' ],
						],
					],
				];
			} else {
				$meta_query[] = [ 'key' => 'soul_cod_status', 'value' => $cod ];
			}
		}

		$store = isset( $_GET['soul_store_filter'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_store_filter'] ) ) : '';
		if ( $store !== '' ) {
			$meta_query[] = [ 'key' => 'soul_assign_store', 'value' => $store ];
		}

		$assignee = isset( $_GET['soul_user_filter'] ) ? (int) $_GET['soul_user_filter'] : 0;
		if ( $assignee > 0 ) {
			$meta_query[] = [ 'key' => 'soul_assign_user', 'value' => $assignee, 'type' => 'NUMERIC' ];
		}

		if ( $meta_query !== [] ) {
			if ( count( $meta_query ) > 1 ) {
				$meta_query['relation'] = 'AND';
			}
			$query->set( 'meta_query', $meta_query );
		}

		$from = isset( $_GET['soul_date_from'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_date_from'] ) ) : '';
		$to   = isset( $_GET['soul_date_to'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_date_to'] ) ) : '';
		$dq   = [];
		if ( $from !== '' ) {
			$dq['after'] = $from;
		}
		if ( $to !== '' ) {
			$dq['before'] = $to . ' 23:59:59';
		}
		if ( $dq !== [] ) {
			$dq['inclusive'] = true;
			$query->set( 'date_query', [ $dq ] );
		}

		$orderby = $query->get( 'orderby' );
		if ( $orderby === 'soul_total' ) {
			$query->set( 'meta_key', 'soul_total' );
			$query->set( 'orderby', 'meta_value_num' );
		} elseif ( $orderby === 'soul_status' ) {
			$query->set( 'meta_key', 'soul_status' );
			$query->set( 'orderby', 'meta_value' );
		} elseif ( $orderby === 'soul_order_code' ) {
			$query->set( 'meta_key', 'soul_order_code' );
			$query->set( 'orderby', 'meta_value' );
		}
	}
);

/* ——— Views ——— */

add_filter(
	'views_edit-soul_order',
	static function ( array $views ): array {
		$base = admin_url( 'edit.php?post_type=soul_order' );
		$cur  = isset( $_GET['soul_status_view'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_status_view'] ) ) : '';
		$ops  = isset( $_GET['soul_ops_view'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_ops_view'] ) ) : '';
		$counts = [];
		foreach ( array_keys( soul_order_statuses() ) as $slug ) {
			$counts[ $slug ] = 0;
		}
		$ops_counts = soul_order_ops_counts();
		$q = new WP_Query(
			[
				'post_type'      => 'soul_order',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			]
		);
		foreach ( $q->posts as $pid ) {
			$st = soul_order_get_status( (int) $pid );
			if ( isset( $counts[ $st ] ) ) {
				$counts[ $st ]++;
			}
		}
		$all = array_sum( $counts );
		$out = [
			'all' => sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( $base ),
				( $cur === '' && $ops === '' ) ? ' class="current"' : '',
				esc_html__( 'Tất cả', 'soul' ),
				$all
			),
		];
		$ops_views = [
			'unpaid'      => [ __( 'Chưa thanh toán', 'soul' ), $ops_counts['unpaid'] ],
			'undelivered' => [ __( 'Chưa giao', 'soul' ), $ops_counts['undelivered'] ],
			'shipping'    => [ __( 'Đang giao', 'soul' ), $ops_counts['shipping'] ],
			'cod_pending' => [ __( 'COD chưa thu', 'soul' ), $ops_counts['cod_pending'] ],
			'cancelled'   => [ __( 'Đã huỷ', 'soul' ), $ops_counts['cancelled'] ],
		];
		foreach ( $ops_views as $slug => [ $label, $count ] ) {
			$url = add_query_arg( 'soul_ops_view', $slug, $base );
			$out[ 'ops_' . $slug ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( $url ),
				$ops === $slug ? ' class="current"' : '',
				esc_html( $label ),
				(int) $count
			);
		}
		foreach ( soul_order_statuses() as $slug => $label ) {
			if ( in_array( $slug, [ 'shipping', 'cancelled' ], true ) ) {
				continue; // already in ops views
			}
			$url = add_query_arg( 'soul_status_view', $slug, $base );
			$out[ $slug ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( $url ),
				( $cur === $slug && $ops === '' ) ? ' class="current"' : '',
				esc_html( $label ),
				(int) ( $counts[ $slug ] ?? 0 )
			);
		}
		return $out;
	}
);

/* ——— Bulk ——— */

add_filter(
	'bulk_actions-edit-soul_order',
	static function ( array $actions ): array {
		unset( $actions['edit'] );
		foreach ( soul_order_statuses() as $slug => $label ) {
			$actions[ 'soul_set_' . $slug ] = sprintf( __( 'Đặt trạng thái: %s', 'soul' ), $label );
		}
		$actions['soul_mark_paid']         = __( 'Đánh dấu đã thanh toán', 'soul' );
		$actions['soul_mark_unpaid']       = __( 'Đánh dấu chưa thanh toán', 'soul' );
		$actions['soul_cod_collected']     = __( 'COD: đã thu', 'soul' );
		$actions['soul_cod_pending']       = __( 'COD: chưa thu', 'soul' );
		foreach ( soul_order_store_options() as $sid => $slabel ) {
			$actions[ 'soul_assign_store_' . $sid ] = sprintf( __( 'Giao cửa hàng: %s', 'soul' ), $slabel );
		}
		foreach ( soul_order_assignable_users() as $uid => $uname ) {
			$actions[ 'soul_assign_user_' . $uid ] = sprintf( __( 'Giao người xử lý: %s', 'soul' ), $uname );
		}
		return $actions;
	}
);

add_filter(
	'handle_bulk_actions-edit-soul_order',
	static function ( string $redirect, string $action, array $post_ids ): string {
		if ( str_starts_with( $action, 'soul_set_' ) ) {
			$status = substr( $action, strlen( 'soul_set_' ) );
			if ( isset( soul_order_statuses()[ $status ] ) ) {
				foreach ( $post_ids as $pid ) {
					$pid = (int) $pid;
					$old = soul_order_get_status( $pid );
					update_post_meta( $pid, 'soul_status', $status );
					soul_order_maybe_email_status_change( $pid, $old, $status );
				}
				$redirect = add_query_arg( 'soul_bulk_status', $status, $redirect );
			}
		} elseif ( $action === 'soul_mark_paid' || $action === 'soul_mark_unpaid' ) {
			$val = $action === 'soul_mark_paid' ? 'paid' : 'unpaid';
			foreach ( $post_ids as $pid ) {
				$pid = (int) $pid;
				update_post_meta( $pid, 'soul_payment_status', $val );
				if ( $val === 'paid' && (string) get_post_meta( $pid, 'soul_payment', true ) === 'cod' ) {
					update_post_meta( $pid, 'soul_cod_status', 'collected' );
				}
			}
			$redirect = add_query_arg( 'soul_bulk_pay', $val, $redirect );
		} elseif ( $action === 'soul_cod_collected' || $action === 'soul_cod_pending' ) {
			$val = $action === 'soul_cod_collected' ? 'collected' : 'pending';
			foreach ( $post_ids as $pid ) {
				$pid = (int) $pid;
				if ( (string) get_post_meta( $pid, 'soul_payment', true ) !== 'cod' ) {
					continue;
				}
				update_post_meta( $pid, 'soul_cod_status', $val );
				if ( $val === 'collected' ) {
					update_post_meta( $pid, 'soul_payment_status', 'paid' );
				}
			}
			$redirect = add_query_arg( 'soul_bulk_cod', $val, $redirect );
		} elseif ( str_starts_with( $action, 'soul_assign_store_' ) ) {
			$store = substr( $action, strlen( 'soul_assign_store_' ) );
			$stores = soul_order_store_options();
			if ( isset( $stores[ $store ] ) ) {
				foreach ( $post_ids as $pid ) {
					$pid = (int) $pid;
					$old = (string) get_post_meta( $pid, 'soul_assign_store', true );
					update_post_meta( $pid, 'soul_assign_store', $store );
					if ( $old !== $store ) {
						soul_order_append_admin_note(
							$pid,
							sprintf( 'Assign cửa hàng: %s', $stores[ $store ] )
						);
					}
				}
				$redirect = add_query_arg( 'soul_bulk_assign', 'store', $redirect );
			}
		} elseif ( str_starts_with( $action, 'soul_assign_user_' ) ) {
			$uid = (int) substr( $action, strlen( 'soul_assign_user_' ) );
			$users = soul_order_assignable_users();
			if ( isset( $users[ $uid ] ) ) {
				foreach ( $post_ids as $pid ) {
					$pid = (int) $pid;
					$old = (int) get_post_meta( $pid, 'soul_assign_user', true );
					update_post_meta( $pid, 'soul_assign_user', $uid );
					if ( $old !== $uid ) {
						soul_order_append_admin_note(
							$pid,
							sprintf( 'Assign người xử lý: %s', $users[ $uid ] )
						);
					}
				}
				$redirect = add_query_arg( 'soul_bulk_assign', 'user', $redirect );
			}
		}
		return $redirect;
	},
	10,
	3
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! empty( $_GET['soul_bulk_status'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Đã cập nhật trạng thái đơn.', 'soul' ) . '</p></div>';
		}
		if ( ! empty( $_GET['soul_bulk_pay'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Đã cập nhật trạng thái thanh toán.', 'soul' ) . '</p></div>';
		}
		if ( ! empty( $_GET['soul_bulk_cod'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Đã cập nhật trạng thái COD.', 'soul' ) . '</p></div>';
		}
		if ( ! empty( $_GET['soul_bulk_assign'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Đã cập nhật phân công đơn.', 'soul' ) . '</p></div>';
		}
	}
);

/* ——— KPI + chart: full-width row under filters (inside tablenav, CSS breaks line) ——— */

add_action(
	'manage_posts_extra_tablenav',
	static function ( string $which ): void {
		if ( $which !== 'top' ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $screen->id !== 'edit-soul_order' ) {
			return;
		}
		$stats = soul_order_revenue_stats();
		$ops   = soul_order_ops_counts();
		$base  = admin_url( 'edit.php?post_type=soul_order' );
		$cur_ops = isset( $_GET['soul_ops_view'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['soul_ops_view'] ) ) : '';
		?>
		<div class="soul-order-ops-banner soul-order-ops-banner--stack">
			<div class="soul-order-need">
				<div class="soul-order-need__title"><?php esc_html_e( 'Cần xử lý', 'soul' ); ?></div>
				<div class="soul-order-need__grid">
					<?php
					$need = [
						'unpaid'      => [ __( 'Chưa TT', 'soul' ), $ops['unpaid'] ],
						'undelivered' => [ __( 'Chưa giao', 'soul' ), $ops['undelivered'] ],
						'shipping'    => [ __( 'Đang giao', 'soul' ), $ops['shipping'] ],
						'cod_pending' => [ __( 'COD chưa thu', 'soul' ), $ops['cod_pending'] ],
						'cancelled'   => [ __( 'Huỷ', 'soul' ), $ops['cancelled'] ],
					];
					foreach ( $need as $slug => [ $label, $count ] ) :
						$url = add_query_arg( 'soul_ops_view', $slug, $base );
						?>
						<a class="soul-order-need__tile<?php echo $cur_ops === $slug ? ' is-current' : ''; ?>" href="<?php echo esc_url( $url ); ?>">
							<span class="soul-order-need__n"><?php echo esc_html( (string) $count ); ?></span>
							<span class="soul-order-need__l"><?php echo esc_html( $label ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="soul-order-kpis">
				<?php
				$cards = [
					[ __( 'Hôm nay', 'soul' ), $stats['today'] ],
					[ __( '7 ngày', 'soul' ), $stats['d7'] ],
					[ __( '30 ngày', 'soul' ), $stats['d30'] ],
				];
				foreach ( $cards as [ $title, $row ] ) :
					?>
					<div class="soul-order-kpi">
						<div class="soul-order-kpi__label"><?php echo esc_html( $title ); ?></div>
						<div class="soul-order-kpi__count"><?php echo esc_html( (string) $row['count'] ); ?> <?php esc_html_e( 'đơn', 'soul' ); ?></div>
						<div class="soul-order-kpi__rev"><?php echo esc_html( soul_format_money( (int) $row['revenue'] ) ); ?></div>
						<div class="soul-order-kpi__paid"><?php esc_html_e( 'Đã thu', 'soul' ); ?>: <?php echo esc_html( soul_format_money( (int) $row['paid'] ) ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="soul-order-chart-panel">
				<div class="soul-order-need__title"><?php esc_html_e( 'Doanh thu 30 ngày', 'soul' ); ?></div>
				<div class="soul-order-chart-wrap">
					<canvas id="soul-order-revenue-chart" height="240" aria-label="<?php esc_attr_e( 'Biểu đồ doanh thu 30 ngày', 'soul' ); ?>"></canvas>
				</div>
			</div>
		</div>
		<?php
	}
);

/* ——— Detail metabox ——— */

add_action(
	'add_meta_boxes',
	static function (): void {
		remove_meta_box( 'soul_order_detail', 'soul_order', 'normal' );
		add_meta_box(
			'soul_order_detail',
			__( 'Chi tiết đơn hàng', 'soul' ),
			'soul_render_order_metabox',
			'soul_order',
			'normal',
			'high'
		);
		remove_meta_box( 'slugdiv', 'soul_order', 'normal' );
	},
	20
);

add_action(
	'admin_head-post.php',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $screen->post_type !== 'soul_order' ) {
			return;
		}
		echo '<style>
		#edit-slug-box,#minor-publishing-actions,#misc-publishing-actions .misc-pub-visibility,#misc-publishing-actions .misc-pub-post-status{display:none!important}
		#post-body-content{display:none}
		</style>';
	}
);

/**
 * Ops detail metabox.
 */
function soul_render_order_metabox( WP_Post $post ): void {
	$customer = get_post_meta( $post->ID, 'soul_customer', true );
	$shipping = get_post_meta( $post->ID, 'soul_shipping', true );
	$items    = get_post_meta( $post->ID, 'soul_items', true );
	$vat      = get_post_meta( $post->ID, 'soul_vat', true );
	$status   = soul_order_get_status( $post->ID );
	$pay_st   = soul_order_get_payment_status( $post->ID );
	$cod_st   = soul_order_get_cod_status( $post->ID );
	$payment  = (string) get_post_meta( $post->ID, 'soul_payment', true );
	$subtotal = (int) get_post_meta( $post->ID, 'soul_subtotal', true );
	$discount = (int) get_post_meta( $post->ID, 'soul_discount', true );
	$promo    = (string) get_post_meta( $post->ID, 'soul_code', true );
	$total    = (int) get_post_meta( $post->ID, 'soul_total', true );
	$code     = (string) get_post_meta( $post->ID, 'soul_order_code', true );
	$tracking = (string) get_post_meta( $post->ID, 'soul_tracking', true );
	$notes    = (string) get_post_meta( $post->ID, 'soul_admin_notes', true );
	$assign_store = (string) get_post_meta( $post->ID, 'soul_assign_store', true );
	$assign_user  = (int) get_post_meta( $post->ID, 'soul_assign_user', true );
	$verified     = (int) get_post_meta( $post->ID, 'soul_verified', true ) === 1;

	if ( ! is_array( $customer ) ) {
		$customer = [];
	}
	if ( ! is_array( $shipping ) ) {
		$shipping = [];
	}
	if ( ! is_array( $items ) ) {
		$items = [];
	}
	if ( ! is_array( $vat ) ) {
		$vat = [];
	}

	$ship_fee = (int) ( $shipping['fee'] ?? 0 );
	if ( $subtotal <= 0 ) {
		foreach ( $items as $line ) {
			$subtotal += (int) ( $line['price'] ?? 0 ) * max( 1, (int) ( $line['qty'] ?? 1 ) );
		}
	}

	wp_nonce_field( 'soul_order_meta', 'soul_order_meta_nonce' );
	?>
	<div class="soul-order-admin">
		<div class="soul-order-admin__header">
			<div>
				<div class="soul-order-admin__code"><?php echo esc_html( $code ); ?></div>
				<div class="soul-order-admin__total"><?php echo esc_html( soul_format_money( $total ) ); ?></div>
			</div>
			<div class="soul-order-admin__actions">
				<label><?php esc_html_e( 'Trạng thái', 'soul' ); ?>
					<select name="soul_status">
						<?php foreach ( soul_order_statuses() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $status, $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Thu tiền', 'soul' ); ?>
					<select name="soul_payment_status">
						<?php foreach ( soul_order_payment_statuses() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $pay_st, $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php if ( $payment === 'cod' ) : ?>
					<label><?php esc_html_e( 'COD', 'soul' ); ?>
						<select name="soul_cod_status">
							<?php foreach ( soul_order_cod_statuses() as $slug => $label ) : ?>
								<?php if ( $slug === 'na' ) { continue; } ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $cod_st, $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
				<label class="soul-order-admin__check">
					<input type="checkbox" name="soul_verified" value="1" <?php checked( $verified ); ?>>
					<?php esc_html_e( 'Đã xác thực liên hệ', 'soul' ); ?>
				</label>
			</div>
		</div>

		<div class="soul-order-admin__grid">
			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Khách hàng', 'soul' ); ?></h3>
				<p><strong><?php echo esc_html( (string) ( $customer['name'] ?? '' ) ); ?></strong></p>
				<p>
					<?php if ( ! empty( $customer['email'] ) ) : ?>
						<a href="mailto:<?php echo esc_attr( (string) $customer['email'] ); ?>"><?php echo esc_html( (string) $customer['email'] ); ?></a>
					<?php endif; ?>
					<?php if ( ! empty( $customer['phone'] ) ) : ?>
						· <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', (string) $customer['phone'] ) ?? '' ); ?>"><?php echo esc_html( (string) $customer['phone'] ); ?></a>
					<?php endif; ?>
				</p>
				<p><?php echo esc_html( (string) ( $customer['address'] ?? '' ) ); ?></p>
				<p class="description">
					<?php
					$geo = array_filter(
						[
							(string) ( $customer['ward'] ?? '' ),
							(string) ( $customer['province'] ?? '' ),
							(string) ( $customer['city'] ?? '' ),
							(string) ( $customer['country'] ?? '' ),
						]
					);
					echo esc_html( implode( ' · ', $geo ) );
					?>
				</p>
				<?php if ( ! empty( $customer['note'] ) ) : ?>
					<p><em><?php esc_html_e( 'Ghi chú khách:', 'soul' ); ?></em> <?php echo esc_html( (string) $customer['note'] ); ?></p>
				<?php endif; ?>
				<?php
				$email_key = strtolower( sanitize_email( (string) ( $customer['email'] ?? '' ) ) );
				if ( $email_key !== '' && function_exists( 'soul_crm_get_customer' ) ) :
					$crm = soul_crm_get_customer( $email_key );
					if ( is_array( $crm ) ) :
						$crm_url = admin_url( 'edit.php?post_type=soul_order&page=soul-customers&email=' . rawurlencode( $email_key ) );
						?>
						<div class="soul-order-crm-side">
							<?php
							if ( function_exists( 'soul_crm_echo_tier_badge' ) ) {
								soul_crm_echo_tier_badge( (string) ( $crm['tier'] ?? 'bronze' ) );
							}
							if ( function_exists( 'soul_crm_echo_lifecycle_badge' ) ) {
								echo ' ';
								soul_crm_echo_lifecycle_badge( (string) ( $crm['lifecycle'] ?? 'new' ) );
							}
							if ( ! empty( $crm['has_account'] ) ) {
								echo ' <span class="soul-badge soul-badge--acct">' . esc_html__( 'Có TK', 'soul' ) . '</span>';
							}
							?>
							<div class="soul-crm-tags-cell" style="margin-top:8px;">
								<?php
								if ( function_exists( 'soul_crm_echo_tags' ) ) {
									soul_crm_echo_tags( (array) ( $crm['tags'] ?? [] ) );
								}
								?>
							</div>
							<p>
								<?php
								printf(
									/* translators: 1: order count 2: LTV money 3: AOV money */
									esc_html__( 'Đã mua %1$d đơn · LTV %2$s · AOV %3$s', 'soul' ),
									(int) ( $crm['order_count'] ?? 0 ),
									esc_html( soul_format_money( (int) ( $crm['revenue'] ?? 0 ) ) ),
									esc_html( soul_format_money( (int) ( $crm['aov'] ?? 0 ) ) )
								);
								?>
							</p>
							<?php if ( (int) ( $crm['debt_count'] ?? 0 ) > 0 ) : ?>
								<p class="description">
									<?php
									printf(
										/* translators: %d unpaid/cod pending orders */
										esc_html__( 'Đang nợ / COD chưa thu: %d đơn', 'soul' ),
										(int) $crm['debt_count']
									);
									?>
								</p>
							<?php endif; ?>
							<p><a href="<?php echo esc_url( $crm_url ); ?>"><?php esc_html_e( 'Xem CRM khách hàng →', 'soul' ); ?></a></p>
						</div>
						<?php
					endif;
				endif;
				?>
			</section>

			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Phân công', 'soul' ); ?></h3>
				<p>
					<label for="soul_assign_store"><?php esc_html_e( 'Cửa hàng xử lý', 'soul' ); ?></label><br>
					<select class="widefat" id="soul_assign_store" name="soul_assign_store">
						<option value=""><?php esc_html_e( '— Chưa giao —', 'soul' ); ?></option>
						<?php foreach ( soul_order_store_options() as $sid => $slabel ) : ?>
							<option value="<?php echo esc_attr( $sid ); ?>" <?php selected( $assign_store, $sid ); ?>><?php echo esc_html( $slabel ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="soul_assign_user"><?php esc_html_e( 'Người xử lý', 'soul' ); ?></label><br>
					<select class="widefat" id="soul_assign_user" name="soul_assign_user">
						<option value="0"><?php esc_html_e( '— Chưa giao —', 'soul' ); ?></option>
						<?php foreach ( soul_order_assignable_users() as $uid => $uname ) : ?>
							<option value="<?php echo esc_attr( (string) $uid ); ?>" <?php selected( $assign_user, $uid ); ?>><?php echo esc_html( $uname ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			</section>

			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Giao hàng', 'soul' ); ?></h3>
				<p><?php echo esc_html( soul_order_shipping_label( (string) ( $shipping['method'] ?? '' ) ) ); ?></p>
				<p><?php esc_html_e( 'Phí ship', 'soul' ); ?>: <strong><?php echo esc_html( soul_format_money( $ship_fee ) ); ?></strong></p>
				<?php if ( ( $shipping['method'] ?? '' ) === 'pickup' ) : ?>
					<p><?php echo esc_html( (string) ( $shipping['store_name'] ?? '' ) ); ?></p>
					<p class="description"><?php echo esc_html( (string) ( $shipping['store_addr'] ?? '' ) ); ?></p>
				<?php endif; ?>
				<p>
					<label for="soul_tracking"><?php esc_html_e( 'Mã vận đơn / ghi chú giao', 'soul' ); ?></label><br>
					<input type="text" class="widefat" id="soul_tracking" name="soul_tracking" value="<?php echo esc_attr( $tracking ); ?>">
				</p>
			</section>

			<section class="soul-order-card">
				<h3><?php esc_html_e( 'Thanh toán', 'soul' ); ?></h3>
				<p><?php echo esc_html( soul_order_payment_label( $payment ) ); ?> · <?php soul_order_badge( 'pay', $pay_st ); ?></p>
				<?php if ( $payment === 'cod' ) : ?>
					<p><?php esc_html_e( 'COD', 'soul' ); ?>: <?php soul_order_badge( 'cod', $cod_st ); ?></p>
				<?php endif; ?>
				<?php if ( $promo !== '' ) : ?>
					<p><?php esc_html_e( 'Mã giảm', 'soul' ); ?>: <code><?php echo esc_html( $promo ); ?></code></p>
				<?php endif; ?>
				<?php if ( $payment === 'bank' && function_exists( 'soul_checkout_settings' ) ) : ?>
					<?php $ck = soul_checkout_settings(); ?>
					<p class="description">
						<?php
						echo esc_html(
							trim(
								$ck['bank_name'] . ' · ' . $ck['bank_account'] . ' · ' . $ck['bank_account_name']
							)
						);
						?>
					</p>
				<?php endif; ?>
			</section>

			<?php if ( ! empty( $vat['needed'] ) ) : ?>
				<section class="soul-order-card">
					<h3><?php esc_html_e( 'Xuất hoá đơn VAT', 'soul' ); ?></h3>
					<p><?php echo esc_html( (string) ( $vat['company'] ?? '' ) ); ?></p>
					<p>MST: <?php echo esc_html( (string) ( $vat['tax_id'] ?? '' ) ); ?></p>
					<p><?php echo esc_html( (string) ( $vat['email'] ?? '' ) ); ?></p>
					<p><?php echo esc_html( (string) ( $vat['address'] ?? '' ) ); ?></p>
					<?php if ( ! empty( $vat['buyer'] ) ) : ?>
						<p><?php esc_html_e( 'Người mua', 'soul' ); ?>: <?php echo esc_html( (string) $vat['buyer'] ); ?></p>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		</div>

		<section class="soul-order-card soul-order-card--wide">
			<h3><?php esc_html_e( 'Sản phẩm', 'soul' ); ?></h3>
			<table class="widefat striped soul-order-lines">
				<thead>
					<tr>
						<th></th>
						<th><?php esc_html_e( 'Sản phẩm', 'soul' ); ?></th>
						<th><?php esc_html_e( 'SL', 'soul' ); ?></th>
						<th><?php esc_html_e( 'Đơn giá', 'soul' ); ?></th>
						<th><?php esc_html_e( 'Thành tiền', 'soul' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $items as $line ) : ?>
					<?php
					$qty  = max( 1, (int) ( $line['qty'] ?? 1 ) );
					$unit = (int) ( $line['price'] ?? 0 );
					$img  = (string) ( $line['img'] ?? '' );
					?>
					<tr>
						<td class="soul-order-lines__img">
							<?php if ( $img !== '' ) : ?>
								<img src="<?php echo esc_url( $img ); ?>" alt="" width="48" height="48">
							<?php endif; ?>
						</td>
						<td>
							<strong><?php echo esc_html( (string) ( $line['name'] ?? '' ) ); ?></strong>
							<?php if ( ! empty( $line['variant'] ) ) : ?>
								<br><span class="description"><?php echo esc_html( (string) $line['variant'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( (string) $qty ); ?></td>
						<td><?php echo esc_html( soul_format_money( $unit ) ); ?></td>
						<td><?php echo esc_html( soul_format_money( $unit * $qty ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<table class="soul-order-totals">
				<tr><th><?php esc_html_e( 'Tạm tính', 'soul' ); ?></th><td><?php echo esc_html( soul_format_money( $subtotal ) ); ?></td></tr>
				<?php if ( $discount > 0 ) : ?>
					<tr><th><?php esc_html_e( 'Giảm giá', 'soul' ); ?></th><td>−<?php echo esc_html( soul_format_money( $discount ) ); ?></td></tr>
				<?php endif; ?>
				<tr><th><?php esc_html_e( 'Phí giao hàng', 'soul' ); ?></th><td><?php echo esc_html( soul_format_money( $ship_fee ) ); ?></td></tr>
				<tr class="soul-order-totals__grand"><th><?php esc_html_e( 'Tổng cộng', 'soul' ); ?></th><td><?php echo esc_html( soul_format_money( $total ) ); ?></td></tr>
			</table>
		</section>

		<section class="soul-order-card soul-order-card--wide" id="soul-order-paperwork">
			<h3><?php esc_html_e( 'Paperwork / đính kèm', 'soul' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Chỉ admin tải lên (PDF, ảnh biên lai, hợp đồng…). Khách không upload từ checkout.', 'soul' ); ?></p>
			<?php
			$files = soul_order_get_paperwork( $post->ID );
			$file_ids = array_map( static fn( $f ) => (int) $f['id'], $files );
			?>
			<ul class="soul-paperwork-list" data-soul-paperwork-list>
				<?php if ( $files === [] ) : ?>
					<li class="soul-paperwork-empty description"><?php esc_html_e( 'Chưa có file đính kèm.', 'soul' ); ?></li>
				<?php else : ?>
					<?php foreach ( $files as $file ) : ?>
						<li data-id="<?php echo esc_attr( (string) $file['id'] ); ?>">
							<span class="soul-paperwork-type"><?php echo esc_html( soul_order_paperwork_type_label( $file['mime'], $file['url'] ) ); ?></span>
							<a href="<?php echo esc_url( $file['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $file['title'] ); ?></a>
							<?php if ( $file['added_at'] !== '' ) : ?>
								<span class="description"><?php echo esc_html( $file['added_at'] ); ?></span>
							<?php endif; ?>
							<button type="button" class="button-link-delete soul-paperwork-remove" data-soul-paperwork-remove><?php esc_html_e( 'Gỡ', 'soul' ); ?></button>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
			<p>
				<button type="button" class="button" id="soul-paperwork-add"><?php esc_html_e( 'Thêm file từ Media', 'soul' ); ?></button>
			</p>
			<input type="hidden" name="soul_paperwork_ids" id="soul_paperwork_ids" value="<?php echo esc_attr( implode( ',', $file_ids ) ); ?>">
		</section>

		<section class="soul-order-card soul-order-card--wide">
			<h3><?php esc_html_e( 'Ghi chú nội bộ', 'soul' ); ?></h3>
			<?php if ( $notes !== '' ) : ?>
				<pre class="soul-order-notes"><?php echo esc_html( $notes ); ?></pre>
			<?php endif; ?>
			<p>
				<label for="soul_admin_note_new"><?php esc_html_e( 'Thêm ghi chú', 'soul' ); ?></label><br>
				<textarea class="widefat" rows="3" id="soul_admin_note_new" name="soul_admin_note_new" placeholder="<?php esc_attr_e( 'Ghi chú sẽ được thêm vào lịch sử…', 'soul' ); ?>"></textarea>
			</p>
		</section>
	</div>
	<?php
}

add_action(
	'save_post_soul_order',
	static function ( int $post_id ): void {
		if ( ! isset( $_POST['soul_order_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['soul_order_meta_nonce'] ) ), 'soul_order_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$old = soul_order_get_status( $post_id );
		$raw = sanitize_text_field( wp_unslash( (string) ( $_POST['soul_status'] ?? 'new' ) ) );
		$new = soul_order_normalize_status( $raw );
		// Accept legacy processing from old forms.
		if ( $raw === 'processing' ) {
			$new = 'confirmed';
		}
		if ( isset( soul_order_statuses()[ $new ] ) ) {
			update_post_meta( $post_id, 'soul_status', $new );
			soul_order_maybe_email_status_change( $post_id, $old, $new );
		}

		$pay_st = sanitize_text_field( wp_unslash( (string) ( $_POST['soul_payment_status'] ?? 'unpaid' ) ) );
		update_post_meta( $post_id, 'soul_payment_status', $pay_st === 'paid' ? 'paid' : 'unpaid' );

		$payment_method = (string) get_post_meta( $post_id, 'soul_payment', true );
		if ( $payment_method === 'cod' && isset( $_POST['soul_cod_status'] ) ) {
			$cod = soul_order_normalize_cod_status( sanitize_text_field( wp_unslash( (string) $_POST['soul_cod_status'] ) ) );
			if ( $cod === 'na' ) {
				$cod = 'pending';
			}
			update_post_meta( $post_id, 'soul_cod_status', $cod );
			if ( $cod === 'collected' ) {
				update_post_meta( $post_id, 'soul_payment_status', 'paid' );
			}
		} elseif ( $payment_method !== 'cod' ) {
			update_post_meta( $post_id, 'soul_cod_status', 'na' );
		}

		$old_store = (string) get_post_meta( $post_id, 'soul_assign_store', true );
		$old_user  = (int) get_post_meta( $post_id, 'soul_assign_user', true );
		$new_store = isset( $_POST['soul_assign_store'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['soul_assign_store'] ) )
			: '';
		$new_user  = isset( $_POST['soul_assign_user'] ) ? (int) $_POST['soul_assign_user'] : 0;
		$stores    = soul_order_store_options();
		if ( $new_store !== '' && ! isset( $stores[ $new_store ] ) ) {
			$new_store = '';
		}
		$users = soul_order_assignable_users();
		if ( $new_user > 0 && ! isset( $users[ $new_user ] ) ) {
			$new_user = 0;
		}
		update_post_meta( $post_id, 'soul_assign_store', $new_store );
		update_post_meta( $post_id, 'soul_assign_user', $new_user );
		if ( $old_store !== $new_store ) {
			soul_order_append_admin_note(
				$post_id,
				$new_store === ''
					? 'Bỏ assign cửa hàng'
					: sprintf( 'Assign cửa hàng: %s', $stores[ $new_store ] ?? $new_store )
			);
		}
		if ( $old_user !== $new_user ) {
			soul_order_append_admin_note(
				$post_id,
				$new_user === 0
					? 'Bỏ assign người xử lý'
					: sprintf( 'Assign người xử lý: %s', $users[ $new_user ] ?? (string) $new_user )
			);
		}

		$verified = ! empty( $_POST['soul_verified'] ) ? 1 : 0;
		update_post_meta( $post_id, 'soul_verified', $verified );

		if ( isset( $_POST['soul_tracking'] ) ) {
			update_post_meta( $post_id, 'soul_tracking', sanitize_text_field( wp_unslash( (string) $_POST['soul_tracking'] ) ) );
		}

		if ( ! empty( $_POST['soul_admin_note_new'] ) ) {
			soul_order_append_admin_note( $post_id, sanitize_textarea_field( wp_unslash( (string) $_POST['soul_admin_note_new'] ) ) );
		}

		if ( isset( $_POST['soul_paperwork_ids'] ) ) {
			$raw_ids = sanitize_text_field( wp_unslash( (string) $_POST['soul_paperwork_ids'] ) );
			$ids     = [];
			if ( $raw_ids !== '' ) {
				$parts = preg_split( '/\s*,\s*/', $raw_ids );
				$ids   = is_array( $parts ) ? $parts : [];
			}
			soul_order_save_paperwork( $post_id, $ids );
		}
	},
	20
);
