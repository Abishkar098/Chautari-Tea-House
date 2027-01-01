<?php get_header(); ?>
<section class="hero"><div class="w split"><div><p>Oakham, Uppingham and across Rutland</p><h1>Cleared, carted off and left clean.</h1>
<p>Waste removal, house and garage clearance and cleaning for homes and landlords in Rutland.</p>
<a class="btn" href="<?php echo esc_url(home_url('/contact-us/')); ?>">Get a quote</a> <a class="btn" href="#services">See our services</a></div>
<?php echo get_the_post_thumbnail(get_option('page_on_front'),'large') ?: '<img src="'.esc_url(get_template_directory_uri().'/images/house-property-clearance.svg').'" alt="">'; ?></div></section>
<main class="w">
<h2 id="services">What we do</h2><?php clearance_cards(); ?>
<?php do_action('ct_gallery'); ?>
<h2>How it works</h2><ol class="steps"><li><b>Request a quote.</b> Tell us what needs doing, add photos and pick a preferred day.</li>
<li><b>We review it.</b> We get in touch with your price and confirm the day.</li><li><b>We get to work.</b> We do the job as agreed.</li></ol>
<?php while(have_posts()){ the_post(); the_content(); } ?>
<h2>Common questions</h2>
<details><summary>How do I get a price?</summary><p>Send a quote request with a short description. Photos help us judge the size of the job.</p></details>
<details><summary>Is my date confirmed when I send the request?</summary><p>No. It is confirmed once we have agreed the date and price with you and received any payment due.</p></details>
<details><summary>Which areas do you cover?</summary><p>Oakham, Uppingham and across Rutland, including Cottesmore, Empingham and Market Overton.</p></details>
<div class="cta"><h2>Tell us what needs shifting or cleaning</h2><p>Serving Oakham, Uppingham and across Rutland.</p><a class="btn" href="<?php echo esc_url(home_url('/contact-us/')); ?>">Get a quote</a></div>
</main><?php get_footer(); ?>
