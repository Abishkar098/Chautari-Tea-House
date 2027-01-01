<?php get_header(); ?><main class="w">
<?php if (is_home()) { ?><h1>Guides and advice</h1><p>Practical help with clearing, cleaning and getting rid of things in Rutland.</p><div class="cards">
<?php while(have_posts()){ the_post(); ?><a class="card" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium_large'); ?><h2><?php the_title(); ?></h2><?php the_excerpt(); ?></a><?php } ?></div>
<?php if (!have_posts()) echo '<p>Our first guides are coming soon.</p>'; the_posts_pagination(); }
else { while(have_posts()){ the_post(); ?><h1><?php the_title(); ?></h1><?php the_post_thumbnail('large'); the_content(); } } ?>
</main><?php get_footer(); ?>
