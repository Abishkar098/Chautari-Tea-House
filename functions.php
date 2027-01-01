<?php
add_action('after_setup_theme', function(){ add_theme_support('title-tag'); add_theme_support('post-thumbnails'); register_nav_menu('main','Main menu'); });
add_action('wp_enqueue_scripts', function(){
  wp_enqueue_style('clearance', get_stylesheet_uri(), [], '0.8');
  $u = get_template_directory_uri().'/fonts/archivo-';
  wp_add_inline_style('clearance', "@font-face{font-family:Archivo;src:url({$u}400.woff2);font-weight:400;font-display:swap}@font-face{font-family:Archivo;src:url({$u}700.woff2);font-weight:700;font-display:swap}");
});

function clearance_cards(){
  echo '<div class="cards">';
  foreach (['Waste Removal','House & Property Clearance','Garage Clearance','Garage Cleaning','Domestic Cleaning'] as $t) {
    $slug=sanitize_title($t); $p=get_page_by_path($slug); if (!$p) continue;
    $img=get_the_post_thumbnail($p,'medium_large') ?: '<img src="'.esc_url(get_template_directory_uri()."/images/$slug.svg").'" alt="">';
    printf('<a class="card" href="%s">%s<h3>%s</h3><p>%s</p></a>', esc_url(get_permalink($p)), $img, esc_html($t), esc_html($p->post_excerpt));
  }
  echo '</div>';
}
add_shortcode('ct_services', function(){ ob_start(); clearance_cards(); return ob_get_clean(); });

/* Search description and local business data. */
add_action('wp_head', function(){
  $desc = (is_singular() && !is_front_page() && has_excerpt()) ? get_the_excerpt() : 'Waste removal, house and garage clearance, garage cleaning and domestic cleaning in Oakham, Uppingham and across Rutland.';
  echo '<meta name="description" content="'.esc_attr(wp_strip_all_tags($desc)).'">';
  if (!is_front_page()) return;
  $o = get_option('ct_business', []);
  $d = array_filter(['@context'=>'https://schema.org','@type'=>'LocalBusiness','name'=>get_bloginfo('name'),'url'=>home_url('/'),'telephone'=>$o['phone'] ?? '','email'=>$o['email'] ?? '','areaServed'=>'Rutland']);
  echo '<script type="application/ld+json">'.wp_json_encode($d, JSON_HEX_TAG).'</script>';
});
