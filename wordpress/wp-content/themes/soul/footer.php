<?php
/**
 * Footer + overlays — DS SiteFooter / drawers / search.
 *
 * @package Soul
 */
$shop = get_post_type_archive_link('soul_product') ?: home_url('/products/');
$checkout = get_permalink((int) get_option('soul_checkout_page_id')) ?: home_url('/checkout/');
$soulful = get_term_by('slug', 'soulful-flavours', 'soul_collection');
$soulful_url = ($soulful && ! is_wp_error(get_term_link($soulful))) ? get_term_link($soulful) : $shop;
$spaces = get_post_type_archive_link('soul_space') ?: home_url('/spaces/');
$blog = get_permalink((int) get_option('page_for_posts')) ?: home_url('/blog/');
?>
</main>
<footer class="l-footer soul-footer">
	<div class="l-footer__cols soul-footer__grid">
		<div>
			<img class="l-footer__logo" src="<?php echo esc_url(soul_logo_uri('soul-logo-full-yellow.svg')); ?>" alt="SOUL" width="120" height="auto">
		</div>
		<?php
		if (function_exists('soul_footer_col')) {
			soul_footer_col('footer_shop', soul_t(['vi'=>'Shop','en'=>'Shop']), [
				[soul_t(['vi'=>'Tất cả sản phẩm','en'=>'All products']), $shop],
				[soul_t(['vi'=>'Soulful Collection','en'=>'Soulful Collection']), $soulful_url],
				[soul_t(['vi'=>'Mùa vụ mới','en'=>'New Crop']), home_url('/new-crop/')],
			]);
			soul_footer_col('footer_explore', soul_t(['vi'=>'Khám phá','en'=>'Explore']), [
				[soul_t(['vi'=>'Câu chuyện của Soul','en'=>'Our Story']), home_url('/our-story/')],
				[soul_t(['vi'=>'Cửa hàng','en'=>'Spaces']), $spaces],
				[soul_t(['vi'=>'Blog','en'=>'Blog']), $blog],
				[soul_t(['vi' => 'Tra cứu đơn', 'en' => 'Order lookup']), home_url('/order-lookup/')],
			]);
			soul_footer_col('footer_partners', soul_t(['vi'=>'Đối tác','en'=>'Partners']), [
				[soul_t(['vi'=>'Giải pháp cà phê','en'=>'Coffee Solutions']), home_url('/coffee-solutions/')],
				[soul_t(['vi'=>'Mua sỉ / liên hệ','en'=>'Wholesale / contact']), home_url('/coffee-solutions/#contact')],
			]);
			soul_footer_col('footer_support', soul_t(['vi'=>'Hỗ trợ','en'=>'Help']), [
				[soul_t(['vi'=>'Câu hỏi thường gặp','en'=>'FAQ']), home_url('/help/')],
				[soul_t(['vi'=>'Giao hàng','en'=>'Shipping']), home_url('/help/#shipping')],
				[soul_t(['vi'=>'Đổi trả','en'=>'Returns']), home_url('/help/#returns')],
				[soul_t(['vi'=>'Giỏ hàng / Đặt hàng','en'=>'Cart / Checkout']), $checkout],
			]);
		}
		?>
	</div>
	<div class="l-footer__bar">
		<span><?php echo esc_html(function_exists('soul_contact') ? soul_contact('tagline') : 'Crafted by Vietnamese Soul. Buôn Ma Thuột, Việt Nam.'); ?></span>
		<span>© <?php echo esc_html(gmdate('Y')); ?> SOUL Fine Robusta</span>
	</div>
</footer>

<div id="soul-search" class="soul-search-overlay" data-component="modal" hidden>
	<button type="button" class="soul-search-overlay__close" data-close aria-label="<?php echo esc_attr(soul_t(['vi'=>'Đóng','en'=>'Close'])); ?>">×</button>
	<form class="soul-search-overlay__form" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
		<label class="screen-reader-text" for="soul-q"><?php echo esc_html(soul_t(['vi'=>'Tìm kiếm','en'=>'Search'])); ?></label>
		<input id="soul-q" class="c-search-field c-search-field--hero" type="search" name="s" placeholder="<?php echo esc_attr(soul_t(['vi'=>'Tìm cà phê, cửa hàng, bài viết…','en'=>'Search coffee, stores, articles…'])); ?>" autofocus>
		<button type="submit" class="c-btn"><?php echo esc_html(soul_t(['vi'=>'Tìm','en'=>'Search'])); ?></button>
	</form>
</div>

<div id="mobile-menu" class="soul-mobile-menu c-mobile-menu" data-component="modal" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Menu','en'=>'Menu'])); ?>" hidden>
	<div class="soul-mobile-menu__head">
		<img src="<?php echo esc_url(soul_logo_uri('soul-wordmark-ink.svg')); ?>" alt="SOUL" height="15" width="auto">
		<button type="button" class="c-icon-btn soul-mobile-menu__close" data-close aria-label="<?php echo esc_attr(soul_t(['vi'=>'Đóng','en'=>'Close'])); ?>">×</button>
	</div>
	<nav class="soul-mobile-menu__nav" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Mobile','en'=>'Mobile'])); ?>">
		<?php if (has_nav_menu('primary')) : ?>
			<?php
			wp_nav_menu([
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'soul-mobile-menu__list',
				'items_wrap'     => '<ul class="%2$s">%3$s</ul>',
				'depth'          => 3,
				'fallback_cb'    => false,
				'walker'         => class_exists('Soul_Mobile_Walker') ? new Soul_Mobile_Walker() : null,
			]);
			?>
			<ul class="soul-mobile-menu__list soul-mobile-menu__list--extra">
				<li><a href="<?php echo esc_url(home_url('/account/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Tài khoản', 'en' => 'Account'])); ?></a></li>
				<li><a href="<?php echo esc_url(home_url('/help/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Hỗ trợ', 'en' => 'Help'])); ?></a></li>
				<li><a href="<?php echo esc_url(home_url('/order-lookup/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Tra cứu đơn', 'en' => 'Order lookup'])); ?></a></li>
			</ul>
		<?php else : ?>
			<a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Trang chủ', 'en' => 'Home'])); ?></a>
			<a href="<?php echo esc_url($shop); ?>"><?php echo esc_html(soul_t(['vi' => 'Sản phẩm', 'en' => 'Shop'])); ?></a>
			<a href="<?php echo esc_url(home_url('/new-crop/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Mùa vụ mới', 'en' => 'New Crop'])); ?></a>
			<a href="<?php echo esc_url(home_url('/our-story/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Về Soul', 'en' => 'Our Story'])); ?></a>
			<a href="<?php echo esc_url(home_url('/coffee-solutions/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Giải pháp cà phê', 'en' => 'Coffee Solutions'])); ?></a>
			<a href="<?php echo esc_url($spaces); ?>"><?php echo esc_html(soul_t(['vi' => 'Cửa hàng', 'en' => 'Spaces'])); ?></a>
			<a href="<?php echo esc_url($blog); ?>"><?php echo esc_html(soul_t(['vi'=>'Blog','en'=>'Blog'])); ?></a>
			<a href="<?php echo esc_url(home_url('/account/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Tài khoản', 'en' => 'Account'])); ?></a>
			<a href="<?php echo esc_url(home_url('/help/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Hỗ trợ', 'en' => 'Help'])); ?></a>
			<a href="<?php echo esc_url(home_url('/order-lookup/')); ?>"><?php echo esc_html(soul_t(['vi' => 'Tra cứu đơn', 'en' => 'Order lookup'])); ?></a>
		<?php endif; ?>
	</nav>
</div>

<aside id="soul-cart" class="soul-drawer" data-component="cart-drawer" data-scrim="soul-cart-scrim" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Giỏ hàng','en'=>'Cart'])); ?>" hidden>
	<header class="soul-drawer__head">
		<div class="soul-drawer__title">
			<?php echo esc_html(soul_t(['vi'=>'Giỏ hàng','en'=>'Cart'])); ?>
			<span class="soul-drawer__count">(<span data-cart-count>0</span>)</span>
		</div>
		<button type="button" class="soul-drawer__close" data-close aria-label="<?php echo esc_attr(soul_t(['vi'=>'Đóng','en'=>'Close'])); ?>">×</button>
	</header>
	<div class="soul-drawer__body">
		<div data-cart-empty class="soul-drawer__empty">
			<p class="soul-drawer__empty-title"><?php echo esc_html(soul_t(['vi'=>'Giỏ hàng đang trống.','en'=>'Your cart is empty.'])); ?></p>
			<a class="soul-drawer__empty-link" href="<?php echo esc_url($shop); ?>" data-close><?php echo esc_html(soul_t(['vi'=>'Mua cà phê','en'=>'Shop coffee'])); ?> ↗</a>
		</div>
		<div data-cart-items class="soul-drawer__items"></div>
		<template data-cart-line>
			<div class="soul-cart-line" data-id="{{id}}">
				<img class="soul-cart-line__img" src="{{img}}" alt="">
				<div class="soul-cart-line__info">
					<div class="soul-cart-line__name">{{name}}</div>
					<div class="soul-cart-line__type">{{type}}</div>
					<div class="soul-cart-line__stepper" role="group" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Số lượng','en'=>'Quantity'])); ?>">
						<button type="button" data-cart-action="dec" aria-label="−">−</button>
						<span>{{qty}}</span>
						<button type="button" data-cart-action="inc" aria-label="+">+</button>
					</div>
				</div>
				<button type="button" class="soul-cart-line__remove" data-cart-action="remove"><?php echo esc_html(soul_t(['vi'=>'Xoá','en'=>'Remove'])); ?></button>
			</div>
		</template>
	</div>
	<footer class="soul-drawer__foot">
		<p class="soul-drawer__note"><?php echo esc_html(function_exists('soul_contact') ? soul_contact('cart_note') : 'Không thanh toán online — gửi đơn để Soul xác nhận.'); ?></p>
		<a class="soul-drawer__cta" href="<?php echo esc_url($checkout); ?>#checkout"><?php echo esc_html(soul_t(['vi'=>'Gửi đơn hàng','en'=>'Place order'])); ?></a>
		<a class="soul-drawer__view" href="<?php echo esc_url($checkout); ?>"><?php echo esc_html(soul_t(['vi'=>'Xem giỏ','en'=>'View cart'])); ?></a>
	</footer>
</aside>
<div class="soul-scrim" id="soul-cart-scrim" hidden></div>

<div data-component="toast" class="soul-toast-host"></div>
<?php wp_footer(); ?>
</body>
</html>
