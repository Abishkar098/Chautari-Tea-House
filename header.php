<!doctype html><html <?php language_attributes(); ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#content">Skip to content</a>
<header><div class="w"><a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
<nav><ul><?php foreach (['Services'=>'/services/','About us'=>'/about-us/','Blog'=>'/blog/','Contact'=>'/contact-us/'] as $t=>$u) printf('<li><a href="%s">%s</a></li>', esc_url(home_url($u)), esc_html($t)); ?>
<li><a class="btn" href="<?php echo esc_url(home_url('/contact-us/')); ?>">Get a quote</a></li></ul></nav></div></header><div id="content"></div>
