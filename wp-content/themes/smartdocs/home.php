	
	<?php get_header(); ?>
	<?php
	$home_page_id = get_queried_object_id();
	$home_bg_1 = get_option('daotaottv_home_bg_1', '');
	if (!$home_bg_1) {
		$home_bg_1 = $home_page_id ? get_the_post_thumbnail_url($home_page_id, 'full') : '';
	}
	if (!$home_bg_1) {
		$home_bg_1 = get_template_directory_uri() . '/assets/images/slider/1.jpg';
	}
	$home_bg_2 = get_option('daotaottv_home_bg_2', '');
	if (!$home_bg_2) {
		$home_bg_2 = get_template_directory_uri() . '/assets/images/slider/2.jpg';
	}
	?>
	
	<!-- Start Popup Search Box -->
	<div id="popup_searchbox" class="popup_searchbox_wrapper">
		<div class="searchbox_drawer position-relative">
			<a href="index.html#" class="popup_close"><i class="bx bx-x"></i></a>				
			<div class="popup_searchform text-center">
				<div class="col-lg-7 mx-auto">
					<form action="<?php echo esc_url(home_url('/danh-sach-khoa-hoc/')); ?>" class="position-relative" method="get">
						<input name="ols_search" type="text" placeholder="Tìm khoá học">
						<button type="submit"><i class="ph ph-magnifying-glass"></i> Tìm kiếm</button>
					</form>
				</div>									
			</div>									
		</div>
	</div>			
	<!-- End Popup Search Box -->

<!-- Start Home Slider -->
<section class="active-hslider text-start position-relative">
	<div class="swiper-wrapper">
		<div class="hslider-item swiper-slide align-self-center" style="background-image: url(<?php echo esc_url($home_bg_1); ?>);">
			<div class="container position-relative">
				<h2 class="animated">Không Ngừng <span class="blue-color">Học Hỏi</span> <br> 
					<span class="fw-lighter">Cuộc Sống Không Ngừng</span><br> Dạy Bạn
				</h2>
				<p class="animated">
					Khám phá hàng ngàn khóa học chất lượng cao từ các giảng viên <br> 
					hàng đầu và bắt đầu hành trình học tập của bạn ngay hôm nay.
				</p>
				<a href="index.html#" class="blue_btn animated">Bắt Đầu <i class="ph ph-arrow-right"></i></a>	

				<div class="slider_badges">
					<div class="sbadge_item wow fadeInUp" data-wow-delay="0.2s">
						<h2><span class="count">160</span>+</h2>
						<p>Giảng Viên Chuyên Nghiệp</p>
					</div>	
					
					<div class="sbadge_item green_bg wow fadeInUp" data-wow-delay="0.4s" >
						<h2><span class="count">25</span>k+</h2>
						<p>Học Viên Hài Lòng</p>
					</div>
				</div>
			</div>
		</div><!-- End Slider Item -->

		<div class="hslider-item swiper-slide align-self-center" style="background-image: url(<?php echo esc_url($home_bg_2); ?>);">
			<div class="container position-relative">
				<h2 class="animated">Ước Mơ Tin Tưởng <span class="blue-color">Thành Công</span> <br> 
					<span class="fw-lighter">Kiến Thức Là Sức Mạnh</span><br> Bắt Đầu Hôm Nay
				</h2>
				<p class="animated">
					Khám phá hàng ngàn khóa học chất lượng cao từ các giảng viên <br> 
					hàng đầu và bắt đầu hành trình học tập của bạn ngay hôm nay.
				</p>
				<a href="index.html#" class="blue_btn animated">Bắt Đầu <i class="ph ph-arrow-right"></i></a>	

				<div class="slider_badges">
					<div class="sbadge_item wow fadeInUp" data-wow-delay="0.2s">
						<h2><span class="count">160</span>+</h2>
						<p>Giảng Viên Chuyên Nghiệp</p>
					</div>	
					
					<div class="sbadge_item green_bg wow fadeInUp" data-wow-delay="0.4s">
						<h2><span class="count">25</span>k+</h2>
						<p>Học Viên Hài Lòng</p>
					</div>
				</div>
			</div>
		</div><!-- End Slider Item -->		
	</div>

	<div class="container hslider_nav">
		<!-- If we need navigation buttons -->
		<div class="hslider-prev"><i class="ph ph-arrow-left"></i></div>
		<div class="hslider-next"><i class="ph ph-arrow-right"></i></div>	
	</div>
</section>
<!-- End home-slider -->

<?php echo do_shortcode('[ols_popular_courses posts_per_page="9"]'); ?>

<?php get_footer(); ?>
