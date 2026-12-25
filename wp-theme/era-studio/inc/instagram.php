<?php
/**
 * ERA Instagram: siden /instagram/, som linket i Instagram-profilen peger på (Maria 2026-12-25).
 * Skjult for alle andre end administratorer, indtil era_ig_live() returnerer true.
 */
if (!defined('ABSPATH')) exit;

function era_ig_live() { return false; } // sæt til true når Maria har godkendt

/** Produkt-slug => billede i temaet. Navn og pris hentes fra webshoppen, så de altid passer. */
function era_ig_products() {
    return [
        'rundt-travertin-spisebord' => 'd-round-fluted.jpg',
        'firkantet-travertin-stuebord-2' => 'fichi-3.jpg',
        'ovalt-travertin-spisebord' => 'p-oval.jpg',
        'rundt-travertin-sofabord' => 'c-round-fluted.jpg',
    ];
}

add_action('template_redirect', function () {
    if (!is_page('instagram')) return;
    if (!era_ig_live() && !current_user_can('manage_options')) { wp_safe_redirect(home_url('/'), 302); exit; }
    add_action('wp_head', fn() => print('<meta name="robots" content="noindex,follow">' . "\n"), 1);
    get_header();
    era_ig_page();
    get_footer();
    exit;
}, 5);

function era_ig_page() {
    $img = ERA_IMG; ?>
<main class="era-ig">
  <section class="ig-hero">
    <img src="<?php echo $img; ?>fichi-wide.jpg" alt="Fichi sofabord i travertin" fetchpriority="high">
    <div class="ig-tx">
      <h1>Velkommen fra <em>Instagram</em></h1>
      <p>Se vores borde med priser, eller få et bord i marmor eller travertin efter dine egne mål.</p>
      <div class="cta"><a class="btn" href="#borde">Se borde og priser</a><a class="btn ghost" href="#forespoergsel">Få et tilbud</a></div>
    </div>
  </section>

  <section class="band ig-shop" id="borde"><div class="wrap">
    <div class="ig-h"><h2>Borde og priser</h2><a href="/borde/">Se alle borde</a></div>
    <div class="prods">
      <?php foreach (era_ig_products() as $slug => $pic) :
          $post = get_page_by_path($slug, OBJECT, 'product');
          $p = $post ? wc_get_product($post->ID) : null;
          if (!$p || $p->get_status() !== 'publish' || $p->get_price() === '') continue; ?>
      <a class="prod" href="<?php echo esc_url($p->get_permalink()); ?>"><div class="im"><img src="<?php echo $img . $pic; ?>" alt="<?php echo esc_attr($p->get_name()); ?>" loading="lazy"></div><h3><?php echo esc_html($p->get_name()); ?></h3><span class="price"><?php echo ($p->is_type('variable') ? 'Fra ' : '') . number_format((float) wc_get_price_to_display($p), 0, ',', '.') . ' kr.'; ?></span></a>
      <?php endforeach; ?>
    </div>
    <p class="ig-note">Levering og montering i Storkøbenhavn er med i prisen.</p>
  </div></section>

  <section class="band stoneband" id="forespoergsel">
    <div class="wrap split" style="align-items:start">
      <div>
        <h2>Så du et bord, du ikke kan finde her?</h2>
        <p class="lead" style="margin-top:22px">Send os et skærmbillede af opslaget og dine mål. Så får du et uforpligtende tilbud.</p>
        <p style="margin-top:18px"><a href="tel:+4540828260">Ring +45 40 82 82 60</a></p>
      </div>
      <?php era_lead_form(['id' => 'ig', 'product' => 'Instagram-siden']); ?>
    </div>
  </section>
</main>
<?php }
