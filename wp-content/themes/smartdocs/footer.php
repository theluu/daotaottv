<?php 
	$footer_html = get_option('custom_footer_html');
	if ( !empty($footer_html) ) {
		eval("?> $footer_html <?php ");
	}
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var logoText = <?php echo wp_json_encode(get_option('daotaottv_logo_text', 'Daotaottv')); ?>;
	var logoImage = <?php echo wp_json_encode(get_option('daotaottv_logo_image', '')); ?>;
	var logoLinks = document.querySelectorAll('.site-logo a, .offcanvas__logo a, .footer-logo a');
	logoLinks.forEach(function (link) {
		var label = logoText || 'Daotaottv';
		link.textContent = '';
		link.classList.remove('daotaottv-text-logo');
		link.setAttribute('aria-label', label);
		if (logoImage) {
			var img = document.createElement('img');
			img.src = logoImage;
			img.alt = label;
			img.className = 'daotaottv-logo-image';
			link.appendChild(img);
		} else {
			link.textContent = label;
			link.classList.add('daotaottv-text-logo');
		}
	});

	document.querySelectorAll('a[href*="zalo.me"], .btn-zalo').forEach(function (link) {
		link.setAttribute('href', 'https://zalo.me/0932393036');
		link.setAttribute('target', '_blank');
		link.setAttribute('rel', 'noopener');
		link.setAttribute('aria-label', 'Liên hệ Zalo 0932393036');
	});

	document.querySelectorAll('a.ring-link, a[href="tel:0393069733"]').forEach(function (link) {
		link.setAttribute('href', 'tel:0932393036');
		link.setAttribute('aria-label', 'Gọi 0932393036');
	});
});
</script>

<?php wp_footer(); ?>
</body>
</html>
