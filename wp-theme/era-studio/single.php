<?php get_header(); ?>
<?php while (have_posts()) : the_post();
  $post_obj = get_post();
  $dek = has_excerpt() ? get_the_excerpt() : wp_trim_words(wp_strip_all_tags(get_the_content()), 32, ' …');
?>
<article class="mag-post">
  <header class="mag-head wrap">
    <div class="mag-no"><a href="<?php echo esc_url(get_permalink(get_option('page_for_posts'))); ?>">Journal</a> <span><?php echo esc_html(era_journal_kicker($post_obj)); ?></span></div>
    <h1><?php the_title(); ?></h1>
    <p class="mag-dek"><?php echo esc_html($dek); ?></p>
    <p class="mag-by">ERA STUDIO · <?php echo esc_html(get_the_date('j. F Y')); ?></p>
  </header>
  <?php $cover = era_cover_ids(get_the_ID(), (int) get_post_thumbnail_id()); if ($cover) : ?>
    <div class="mag-cover wrap"><?php foreach ($cover as $k => $cid) echo wp_get_attachment_image($cid, 'large', false, ['sizes' => '(max-width:700px) 50vw, 33vw', 'loading' => $k ? 'lazy' : 'eager']); ?></div>
  <?php endif; ?>
  <div class="mag-body prose">
    <?php the_content(); ?>
  </div>
  <aside class="mag-end wrap">
    <div class="kicker">Kan du lide, hvad du ser?</div>
    <h2>Lad os lave et bord <em>til dit hjem</em></h2>
    <p class="lead">Alle vores borde kan laves i en anden sten eller andre mål. Ring på <a href="tel:+4540828260">+45 40 82 82 60</a> eller skriv til <a href="mailto:info@erastudio.dk">info@erastudio.dk</a>, så hjælper vi dig personligt.</p>
    <p class="cta"><a class="btn" href="<?php echo esc_url(home_url('/specialfremstillede-moebler/#forespoergsel')); ?>">Start et projekt</a> <a class="btn ghost" href="<?php echo esc_url(home_url('/borde/')); ?>">Se borde</a></p>
  </aside>
  <?php
  $also = new WP_Query(['posts_per_page' => 2, 'post__not_in' => [get_the_ID()], 'ignore_sticky_posts' => true, 'meta_key' => '_thumbnail_id']);
  if ($also->have_posts()) : ?>
  <section class="band"><div class="wrap">
    <div class="kicker">Læs også</div>
    <div class="mag mag-two">
    <?php $n = 0; while ($also->have_posts()) : $also->the_post(); $n++; ?>
      <a class="mag-card" href="<?php the_permalink(); ?>">
        <div class="mag-img"><?php the_post_thumbnail('medium_large', ['loading' => 'lazy']); ?></div>
        <div class="mag-txt"><div class="mag-no"><span><?php echo esc_html(era_journal_kicker(get_post())); ?></span></div><h3><?php the_title(); ?></h3><span class="mag-more">Læs historien</span></div>
      </a>
    <?php endwhile; wp_reset_postdata(); ?>
    </div>
  </div></section>
  <?php endif; ?>
</article>
<?php endwhile; ?>
<?php get_footer();
