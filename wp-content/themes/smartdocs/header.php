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

<?php 
	$header_html = get_option('custom_header_html');
	if ( !empty($header_html) ) {
		// Thực thi code PHP bên trong chuỗi HTML (nếu có)
		eval("?> $header_html <?php ");
	}
?>