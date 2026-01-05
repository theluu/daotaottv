<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <link rel="icon" type="image/x-icon" href="/wp-content/themes/smartdocs/assets/images/favicon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

	<div class="preloader_wrap">
		<img src="/wp-content/themes/smartdocs/assets/images/pre_logo.svg" class="pre_logo" alt="">
		<span class="preloader"></span> 
	</div>
	
	<div class="fix-area">
			<div class="offcanvas__info">
					<div class="offcanvas__wrapper">
							<div class="offcanvas__content">
									<div class="offcanvas__top d-flex justify-content-between align-items-center">
											<div class="offcanvas__logo">
													<a href="index.html">
															<img src="/wp-content/themes/smartdocs/assets/images/logo-dark.svg" alt="Edulink">
													</a>
											</div>
											<div class="offcanvas__close">
													<button>
															<i class="fas fa-times"></i>
													</button>
											</div>
									</div>
									<div class="mobile-menu fix mb-3"></div>  
							</div>
					</div>
			</div>
	</div>

	<div class="offcanvas__overlay"></div>

	<header class="header position-absolute z-3 start-0 top-0 w-100">
		<div class="main-header">							
			<div class="container-fluid">
				<div class="row">
					<div class="col-xl-2 col-md-3 col-4 align-self-center">
						<div class="header-left d-flex justify-content-start">	
							<div class="site-logo">
								<a href="/"><img src="/wp-content/themes/smartdocs/assets/images/logo.svg" alt="Edulink"></a>
							</div>
						</div>
					</div>
					
					<div class="col-xl-10 col-md-9 col-8 align-self-center">
						<div class="header_right d-flex gap-4 justify-content-end">	
						<nav id="main-menu">
								<ul>
										<li>
												<a href="/">Home</a>
										</li>	

										<li>
												<a href="/ve-chung-toi">Giới thiệu</a>
										</li>	
										
										<li>
												<a href="/danh-sach-khoa-hoc">Khoá học</a>
										</li>		
										
										<li>
												<a href="/blog">Blog</a>
										</li>

										<li>
												<a href="/lien-he">Liên hệ</a>
										</li>

										<?php if (is_user_logged_in()) : ?>
												<li>
														<a href="/vi-cua-toi">Ví của tôi</a>
												</li>
										<?php else : ?>
												<li>
														<a href="/dang-ky">Đăng Ký</a>
												</li>
												<li>
														<a href="/dang-nhap">Đăng Nhập</a>
												</li>
										<?php endif; ?>
								</ul>
						</nav>
							<div class="header__hamburger d-xl-none my-auto">
								<div class="sidebar__toggle">
									<i class="ph ph-list"></i>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>	
	</header>