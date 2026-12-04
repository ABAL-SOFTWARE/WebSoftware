<?php
/**
 * Theme Header
 */
if (!defined('ABSPATH')) {
    exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes">
    <link rel="icon" type="image/png" href="<?php echo esc_url(get_template_directory_uri()); ?>/assets/alesstec/favicon.png">
    <?php wp_head(); ?>
</head>
<body <?php body_class(['page-id-36', 'elementor-page', 'elementor-page-36']); ?>>
<?php wp_body_open(); ?>
<?php
if (!function_exists('elementor_theme_do_location') || !elementor_theme_do_location('header')) {
    get_template_part('template-parts/header-content');
}
?>
