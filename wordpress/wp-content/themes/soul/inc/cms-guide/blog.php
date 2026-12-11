<?php
/**
 * Chương: Bài viết
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Bài viết (Blog)', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Tạo và sửa bài blog bằng Gutenberg. Ưu tiên chèn pattern bài viết Soul rồi thay chữ / ảnh.', 'soul' ); ?></p>

<?php
soul_guide_toc(
	[
		[ 'id' => 'blog-open', 'label' => '1. Mở danh sách bài viết' ],
		[ 'id' => 'blog-new', 'label' => '2. Thêm bài mới' ],
		[ 'id' => 'blog-pattern', 'label' => '3. Chèn pattern bài viết' ],
		[ 'id' => 'blog-publish', 'label' => '4. Xem trước và xuất bản' ],
	]
);
soul_guide_open( admin_url( 'edit.php' ) );

soul_guide_step(
	'blog-open',
	'1. Mở danh sách bài viết',
	'',
	[
		'Trong menu trái chọn <strong>Bài viết</strong> (Posts).',
		'Xem danh sách bài hiện có; dùng ô tìm nếu cần.',
	],
	'Danh sách bài viết đã mở.',
	'',
	'blog-01-list.png',
	[]
);

soul_guide_step(
	'blog-new',
	'2. Thêm bài mới',
	'',
	[
		'Bấm <strong>Thêm mới</strong>.',
		'Nhập tiêu đề bài.',
		'Đóng cửa sổ chào mừng editor nếu hiện (Esc hoặc Close).',
	],
	'Trình soạn thảo bài trống / sẵn sàng chỉnh.',
	'',
	'blog-02-add-new.png',
	[]
);

soul_guide_step(
	'blog-pattern',
	'3. Chèn pattern bài viết',
	'',
	[
		'Bấm nút <strong>+</strong> (Inserter) góc trên trái canvas.',
		'Chọn tab <strong>Patterns</strong>.',
		'Tìm nhóm pattern blog / bài viết Soul (vd. starter, lead, section).',
		'Chèn pattern → sửa heading/paragraph → với ảnh chọn <strong>Replace</strong>.',
	],
	'Nội dung bài đã có khung pattern đúng brand.',
	'',
	'blog-03-patterns.png',
	[]
);

soul_guide_step(
	'blog-publish',
	'4. Xem trước và xuất bản',
	'',
	[
		'Bấm <strong>Xem trước</strong> (Preview) kiểm tra front.',
		'Khi ổn, bấm <strong>Xuất bản</strong> / Cập nhật.',
		'Gán chuyên mục / thẻ nếu site đang dùng.',
	],
	'Bài đã xuất bản hoặc cập nhật thành công.',
	'',
	'blog-04-publish.png',
	[]
);


soul_guide_step(
	'blog-hub-11dec',
	'5. Hero trang danh sách Blog (EN)',
	'',
	[
		'Không sửa layout listing trong template picker của Posts page.',
		'Mở Page Blog (Settings → Reading → Posts page) bản VI, và bản EN qua Polylang.',
		'Đặt Title = tiêu đề hero; Excerpt (hoặc đoạn đầu) = intro; meta Eyebrow = nhãn nhỏ.',
		'Front listing đọc theo ngôn ngữ hiện tại.',
	],
	'Team sửa được hero Blog EN.',
	'',
	'',
	[]
);
