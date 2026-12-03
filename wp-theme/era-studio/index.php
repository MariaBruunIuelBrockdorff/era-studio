<?php if (is_page('b2b') && function_exists('era_b2b_page')) { era_b2b_page(); return; } ?>
<?php get_header(); ?>
<section class="band pagehead"><div class="wrap">
  <div class="kicker">Journal</div>
  <h1><?php
    if (is_home()) echo 'Journal';
    elseif (is_search()) printf('Søgning: %s', esc_html(get_search_query()));
    else the_archive_title();
  ?></h1>
</div></section>
<section class="band" style="padding-top:0"><div class="wrap">
  <div class="posts">
  <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <a class="post" href="<?php the_permalink(); ?>">
      <?php if (has_post_thumbnail()) the_post_thumbnail('medium_large', ['loading' => 'lazy']); ?>
      <div class="d"><?php echo esc_html(get_the_date()); ?></div>
      <h3><?php the_title(); ?></h3>
      <span class="more">Læs mere</span>
    </a>
  <?php endwhile; else : ?>
    <p>Ingen indlæg fundet.</p>
  <?php endif; ?>
  </div>
  <div class="pager"><?php the_posts_pagination(['mid_size' => 1]); ?></div>
</div></section>
<?php get_footer();
