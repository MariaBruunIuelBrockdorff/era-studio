<?php get_header(); ?>
<section class="band pagehead"><div class="wrap">
<?php while (have_posts()) : the_post(); ?>
  <h1><?php the_title(); ?></h1>
</div></section>
<section class="band" style="padding-top:0"><div class="wrap prose">
  <?php the_content(); ?>
<?php endwhile; ?>
</div></section>
<?php get_footer();
