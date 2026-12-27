<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="announce"><?php echo era_is_en() ? 'Natural stone tables made to measure. Delivered to 16 countries in Europe.' : 'Alle borde kan laves efter mål. Hjemlevering kan vælges til på Sjælland.'; ?><?php if (function_exists('era_aud')) era_aud(); ?></div>
<?php era_partial('header'); ?>
<main id="main">
