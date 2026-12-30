<?php
/**
 * Etape 2-4: Google texts, category texts, product data, delivery choice by postcode, FAQ.
 * era_e2_live() = false shows it to administrators only.
 */
if (!defined('ABSPATH')) exit;

function era_e2_live() { return true; } // Maria godkendte 2026-12-24
function era_e2_on() { return era_e2_live() || current_user_can('manage_options'); }

/* ---------- Google titles and descriptions ---------- */
/** Slug => [title, description]. {pris} is the product's current lowest price, so it never goes out of date. */
function era_e2_meta() {
    $lev = '{lev}';
    return [
        'product' => [
            'rundt-carrara-spisebord' => ['Rundt marmor spisebord i hvid Carrara | ERA STUDIO', "Rundt spisebord i hvid Carrara marmor fra Toscana med mat overflade. {pris} $lev Laves også i dine mål."],
            'rundt-travertin-spisebord' => ['Rundt travertin spisebord Ø120-150 cm | ERA STUDIO', "Rundt spisebord i 100 % travertin med riflet søjlefod. {pris} $lev Laves også i dine mål."],
            'firkantet-travertin-stuebord-2' => ['Travertin sofabord, firkantet 100-120 cm | ERA STUDIO', "Lavt, firkantet sofabord i 100 % lys travertin. {pris} $lev Laves også i dine mål."],
            'rektangulaert-travertin-vintage-stil' => ['Rektangulært travertin spisebord, Sabbia | ERA STUDIO', "Rektangulært spisebord i 100 % lys travertin med søjlefod. {pris} $lev Laves også i dine mål."],
            'lyst-travertin-spisebord-i-vintage-stil' => ['Langt travertin spisebord 180-250 cm | ERA STUDIO', "Langt spisebord i travertin fra 180 til 250 cm. {pris} $lev Laves også i dine mål."],
            'travertine-spisebord' => ['Kvadratisk travertin spisebord | ERA STUDIO', "Kvadratisk spisebord i travertin fra 110 x 110 til 150 x 150 cm. {pris} $lev Laves også i dine mål."],
            'ovalt-travertin-spisebord' => ['Ovalt travertin spisebord, Lagune | ERA STUDIO', "Ovalt spisebord i 100 % travertin med bløde linjer. {pris} $lev Laves også i dine mål."],
            'togo-2' => ['Ovalt travertin spisebord 200 x 90 cm | ERA STUDIO', "Ovalt spisebord i travertin, 200 x 90 x 75 cm. {pris} $lev Laves også i dine mål."],
            'rundt-travertin-sofabord' => ['Rundt travertin sofabord Ø90 og Ø110 | ERA STUDIO', "Rundt sofabord i travertin, Ø90 eller Ø110 cm. {pris} $lev Laves også i dine mål."],
            'coffee-tables-travertin' => ['3 travertin sofaborde i forskellige højder | ERA STUDIO', "Tre sofaborde i travertin, 50 x 50 cm i højderne 20, 30 og 40 cm. {pris} $lev Laves også i dine mål."],
            'calacatta-viola-sofabord' => ['Sengebord og sidebord i marmor, Calacatta Viola | ERA STUDIO', "Firkantet bord i Calacatta Viola marmor, 60 x 60 cm. Kan bruges som sengebord, sidebord eller sofabord. {pris} $lev"],
            'calacatta-viola-porro' => ['Rundt marmor sidebord, Calacatta Viola | ERA STUDIO', "Rundt sidebord i Calacatta Viola marmor. {pris} $lev Laves også i dine mål."],
        ],
        'product_cat' => [
            'spisebord' => ['Spiseborde i travertin og marmor | ERA STUDIO', 'Runde, ovale, kvadratiske og rektangulære spiseborde i travertin og marmor. Leveret helt hjem og båret ind. Laves også i dine mål.'],
            'stuebord' => ['Sofaborde i travertin og marmor | ERA STUDIO', 'Sofaborde og sideborde i travertin, Carrara og Calacatta. Vi leverer i hele Danmark. Laves også i dine mål.'],
            'narutrsten-plader-sten-marmor' => ['Natursten i travertin og marmor | ERA STUDIO', 'Natursten i travertin og marmor til gulve, vægge og møbler. Få rådgivning og et tilbud på dit projekt hos ERA STUDIO i København.'],
            'dekoration' => ['Natursten pr. m² i travertin og marmor | ERA STUDIO', 'Se natursten pr. m² i Calacatta Viola, Carrara Cristallo, Rosso Levanto og flere slags travertin. Skriv til ERA STUDIO og få et tilbud til dit projekt.'],
            'natursten' => ['Natursten til projekter i marmor og travertin | ERA STUDIO', 'Se vores marmor og travertin til køkken, bad, gulve og møbler. Vi rådgiver fra valg af sten til det færdige resultat.'],
        ],
        'page' => [
            'levering-afhentning' => ['Levering af stenborde i Danmark og Europa | ERA STUDIO', 'Levering helt hjem og indbæring er med i prisen på vores store borde i Danmark. Få en samlet pris til 16 andre lande.'],
            'delivery-in-europe' => ['Travertine and marble tables delivered in Europe | ERA STUDIO', 'Dining and coffee tables in travertine and marble from Copenhagen, also made to measure. Delivered to your address in 16 European countries.'],
            'specialfremstillede-moebler' => ['Spisebord på specialmål i travertin og marmor | ERA STUDIO', 'Få lavet dit bord i den sten og de mål, du ønsker. Borde, bordplader og håndvaske i marmor og travertin. Få et uforpligtende tilbud.'],
            'professionelle' => ['Natursten og borde til professionelle | ERA STUDIO', 'Borde og natursten til arkitekter, indretningsdesignere, hoteller, restauranter og forhandlere. Fra ét bord til hele projekter i travertin og marmor.'],
        ] + era_en_meta(),
    ];
}
/** The texts for the page being shown, or null. */
function era_e2_current() {
    if (!era_e2_on()) return null;
    $o = get_queried_object();
    if ($o instanceof WP_Post) { $type = $o->post_type; $slug = $o->post_name; }
    elseif ($o instanceof WP_Term) { $type = $o->taxonomy; $slug = $o->slug; }
    else return null;
    $m = era_e2_meta()[$type][$slug] ?? null;
    if (!$m) return null;
    if (strpos($m[1], '{pris}') !== false) {
        $p = wc_get_product($o->ID);
        $variable = $p && $p->is_type('variable');
        $price = $p ? (float) ($variable ? $p->get_variation_price('min', true) : wc_get_price_to_display($p)) : 0;
        $m[1] = str_replace('{pris}', $price > 0 ? ($variable ? 'Fra ' : 'Pris ') . number_format($price, 0, ',', '.') . ' kr.' : 'Prisen er', $m[1]);
        $m[1] = str_replace('{lev}', $p && era_lev_stor($p) ? 'leveret og båret ind i dit hjem.' : 'inkl. levering til vores terminal i Avedøre Holme.', $m[1]);
    }
    return $m;
}
foreach (['title' => 0, 'description' => 1] as $era_k => $era_i) {
    $era_f = function ($t) use ($era_i) { $m = era_e2_current(); return $m ? $m[$era_i] : $t; };
    add_filter("rank_math/frontend/$era_k", $era_f, 30);
    foreach (['facebook', 'twitter'] as $era_n) add_filter("rank_math/opengraph/$era_n/{$era_n}_$era_k", $era_f, 30);
}

/* ---------- Product data for Google and AI ---------- */
/** Stone per product, taken from the product texts. Products that are not listed get no material. */
function era_e2_material($slug) {
    $m = [
        'Travertin' => ['rundt-travertin-spisebord', 'firkantet-travertin-stuebord-2', 'rektangulaert-travertin-vintage-stil', 'lyst-travertin-spisebord-i-vintage-stil', 'travertine-spisebord', 'ovalt-travertin-spisebord', 'togo-2', 'rundt-travertin-sofabord', 'coffee-tables-travertin'],
        'Carrara marmor' => ['rundt-carrara-spisebord', 'carrara-coffee-tables-koebes-enkelt-eller-samlet'],
        'Calacatta marmor' => ['calacatta-coffee-table-2'],
        'Calacatta Viola marmor' => ['calacatta-viola-sofabord', 'calacatta-viola-porro'],
    ];
    foreach ($m as $name => $slugs) if (in_array($slug, $slugs, true)) return $name;
    return '';
}
add_filter('rank_math/json_ld', function ($data) {
    if (!era_e2_on() || !is_product()) return $data;
    $p = wc_get_product(get_queried_object_id());
    if (!$p) return $data;
    foreach ($data as $k => $e) {
        if (!is_array($e) || !in_array('Product', (array) ($e['@type'] ?? ''), true)) continue;
        $data[$k]['name'] = wp_strip_all_tags($p->get_name());
        if ($m = era_e2_current()) $data[$k]['description'] = $m[1]; // same text as in Google, with the right delivery terms
        $data[$k]['brand'] = ['@type' => 'Brand', 'name' => 'ERA STUDIO'];
        $data[$k]['sku'] = $p->get_sku() ?: (string) $p->get_id();
        if ($mat = era_e2_material($p->get_slug())) $data[$k]['material'] = $mat;
        // One set of measurements is wrong for a table that is sold in several sizes.
        if ($p->is_type('variable')) unset($data[$k]['height'], $data[$k]['width'], $data[$k]['depth'], $data[$k]['weight']);
        // Google calls a product without a price invalid, so stone sold on request has no product data.
        if ($p->get_price() === '' || (float) $p->get_price() <= 0) unset($data[$k]);
    }
    return $data;
}, 120);

/* ---------- Category texts ---------- */
function era_e2_cat() {
    $t = is_product_category() ? get_queried_object()->slug : '';
    $u = fn($path, $text) => '<a href="' . esc_url(home_url($path)) . '">' . $text . '</a>';
    $all = [
        'spisebord' => [
            'Runde, ovale, kvadratiske og rektangulære spiseborde i travertin og marmor. Alle borde har en mat topcoat og kan laves i dine mål.',
            'Vælg det rigtige spisebord i natursten',
            'Et rundt bord samler alle om midten, mens et langt bord giver plads til mange gæster. Regn med cirka 60 cm bordkant pr. person og mindst 80-90 cm fri plads rundt om bordet. Læs vores guide til ' . $u('/saadan-vaelger-du-travertin-spisebord/', 'form og størrelse') . '. Finder du ikke det rigtige mål, laver vi ' . $u('/specialfremstillede-moebler/#forespoergsel', 'bordet efter dine ønsker') . '.',
        ],
        'stuebord' => [
            'Sofaborde og sideborde i travertin, Carrara og Calacatta. Vælg et enkelt bord eller sæt flere sammen.',
            'Sofaborde i marmor og travertin',
            'Travertin har varme, sandede farver og små naturlige porer. Marmor er køligere i udtrykket og har tydelige årer. Alle vores borde har en mat topcoat og tørres af med en fugtig klud. Læs om ' . $u('/indretningsopgaver/', 'pleje af natursten') . ', eller få et tilbud på ' . $u('/specialfremstillede-moebler/#forespoergsel', 'et sofabord i dine mål') . '.',
        ],
    ];
    return $all[$t] ?? null;
}
add_action('woocommerce_archive_description', function () {
    if (era_e2_on() && !is_paged() && ($c = era_e2_cat())) echo '<p class="lead era-cat-in">' . esc_html($c[0]) . '</p>';
}, 5);
add_action('woocommerce_after_shop_loop', function () {
    if (era_e2_on() && !is_paged() && ($c = era_e2_cat())) echo '<section class="era-cat-out"><h2>' . esc_html($c[1]) . '</h2><p>' . $c[2] . '</p></section>';
}, 30);

/* ---------- Delivery ----------
   The large tables are sold delivered (Maria 2026-12-28): one price in all of Denmark, and the customer can collect the table and save the amount.
   In WooCommerce the products keep the price without delivery. ERA_LEV is added when a price is shown or sold on the Danish site.
   Small tables keep home delivery as an extra. Dealers and the pages in other languages show the price without delivery. */
const ERA_LEV = 3995;       // home delivery inside the price of a large table, VAT included
const ERA_LEV_FRA = 16000;  // a table from this price (without delivery) is a large table
const ERA_HJEM = 3495;      // extra for home delivery of small tables on Zealand, VAT included, per order
const ERA_HJEM_VEST = 4995; // the same on Funen, in Jutland, on Lolland, Falster and Møn
function era_lev_kr($n) { return number_format($n, 0, ',', '.') . ' kr.'; }
function era_hjem_pris() { return era_lev_kr(ERA_HJEM); }
function era_lev_pris() { return era_lev_kr(ERA_LEV); }
add_shortcode('era_hjem_pris', 'era_hjem_pris');
add_shortcode('era_hjem_pris_vest', fn() => era_lev_kr(ERA_HJEM_VEST));
add_shortcode('era_lev_pris', 'era_lev_pris');

/** Runs $f with prices without delivery. */
function era_uden_lev($f) {
    $before = $GLOBALS['era_uden_lev'] ?? false;
    $GLOBALS['era_uden_lev'] = true;
    try { return $f(); } finally { $GLOBALS['era_uden_lev'] = $before; }
}
function era_lev_paa() {
    if (!era_e2_on() || !empty($GLOBALS['era_uden_lev'])) return false;
    return !did_action('wp') || era_sprog_cur() === 'da';
}
/** A large table: the price without delivery decides. A size of a table counts by its own price. */
function era_lev_stor($p) {
    static $table = [];
    if (!$p instanceof WC_Product) return false;
    $id = $p->get_parent_id() ?: $p->get_id();
    if (!isset($table[$id])) {
        $parent = $p->get_parent_id() ? wc_get_product($id) : $p;
        $table[$id] = $parent && era_is_table($parent);
    }
    if (!$table[$id]) return false;
    $n = $p->is_type('variable') ? era_uden_lev(fn() => (float) $p->get_variation_price('min')) : (float) $p->get_price('edit');
    return $n >= ERA_LEV_FRA;
}
$era_lev_add = fn($price, $p) => $price !== '' && $price !== null && era_lev_paa() && era_lev_stor($p) ? (float) $price + ERA_LEV : $price;
foreach (['', 'variation_'] as $era_v) foreach (['price', 'regular_price', 'sale_price'] as $era_k) add_filter("woocommerce_product_{$era_v}get_$era_k", $era_lev_add, 20, 2);
foreach (['price', 'regular_price', 'sale_price'] as $era_k) add_filter("woocommerce_variation_prices_$era_k", $era_lev_add, 20, 2);
add_filter('woocommerce_get_variation_prices_hash', function ($h) { $h[] = era_lev_paa() ? 'lev' . ERA_LEV . '-' . ERA_LEV_FRA : 'uden'; return $h; });
/** Every price of a large table says that delivery is in it. */
add_filter('woocommerce_get_price_html', fn($html, $p) => $html !== '' && era_lev_paa() && era_lev_stor($p) ? $html . ' <small class="era-lev">leveret helt hjem</small>' : $html, 20, 2);
/** The prices written on the cards of the front page and Borde, without delivery. */
function era_kort_pris($n, $from) {
    $big = $n >= ERA_LEV_FRA;
    return ($from ? 'Fra ' : '') . era_lev_kr($n + ($big ? ERA_LEV : 0)) . ($big ? ' <small class="era-lev">leveret helt hjem</small>' : '');
}
/** What the price covers, for the product page. */
function era_lev_tekst($p) {
    if (era_lev_stor($p)) return 'Prisen er med levering helt hjem i Danmark, undtagen på øer uden bro. Vi bærer bordet ind, pakker det ud og tager emballagen med. Henter du selv i Avedøre Holme, sparer du ' . era_lev_pris();
    return 'Prisen er med levering til vores terminal i Avedøre Holme. Du kan vælge hjemlevering til for ' . era_hjem_pris() . ' på Sjælland og ' . era_lev_kr(ERA_HJEM_VEST) . ' på Fyn og i Jylland.';
}

/** 'sj' = Zealand with Storkøbenhavn, 'vest' = the rest of Denmark with a bridge, 'oe' = islands without one (pick-up only), '' = no valid postcode yet. */
function era_postcode_area($pc) {
    $pc = preg_replace('/\D/', '', (string) $pc);
    if (!preg_match('/^\d{4}$/', $pc)) return '';
    $n = (int) $pc;
    // Bornholm, Agersø, Omø, Orø, Sejerø, Askø, Fejø, Femø, Lyø, Avernakø, Bjørnø, Strynø, Ærø, Birkholm, Fanø, Fur, Samsø, Anholt, Endelave, Tunø, Læsø
    if (($n >= 3700 && $n <= 3799) || in_array($n, [4244, 4245, 4305, 4592, 4942, 4944, 4945, 5601, 5602, 5603, 5943, 5960, 5965, 5970, 5985, 6720, 7884, 8305, 8592, 8789, 8799, 9940], true)) return 'oe';
    if (($n >= 1000 && $n <= 3699) || ($n >= 4000 && $n <= 4799 && !in_array($n, [4780, 4791, 4792, 4793], true))) return 'sj';
    return $n >= 4780 && $n <= 9999 ? 'vest' : 'oe'; // Greenland, the Faroe Islands and unknown numbers: pick-up only
}
/** How many large tables the cart holds. */
function era_lev_antal($items) {
    $n = 0;
    foreach ($items as $i) if (!empty($i['data']) && era_lev_stor($i['data'])) $n += (int) $i['quantity'];
    return $n;
}
add_filter('woocommerce_package_rates', function ($rates, $package) {
    if (!era_e2_on() || ($package['destination']['country'] ?? '') !== 'DK') return $rates;
    $area = era_postcode_area($package['destination']['postcode'] ?? '');
    $big = era_lev_antal($package['contents'] ?? []) > 0;
    $home = $pick = null;
    // The site's own methods: 7 = delivery, 8 = pick-up at the terminal.
    foreach ($rates as $id => $r) {
        if ((int) $r->get_instance_id() === 7) { $home = $r; unset($rates[$id]); }
        if ((int) $r->get_instance_id() === 8) { $pick = $r; unset($rates[$id]); }
    }
    if ($pick) $pick->set_label('Afhentning på vores terminal i Avedøre Holme');
    if (!$home || $area === 'oe') return $pick ? [$pick->get_id() => $pick] + $rates : $rates;
    $cost = $big ? 0 : ($area === 'vest' ? ERA_HJEM_VEST : ERA_HJEM);
    $taxes = $cost && wc_tax_enabled() ? WC_Tax::get_shipping_tax_rates() : [];
    $tax = $taxes ? WC_Tax::calc_inclusive_tax($cost, $taxes) : []; // the customer pays $cost, VAT included
    $home->set_cost($cost - array_sum($tax));
    $home->set_taxes($tax);
    $home->set_label('Hjemlevering med indbæring, udpakning og bortskaffelse af emballage');
    $home->set_id($home->get_id() . ($big ? ':inkl' : ':hjem')); // two ids, so a choice made for a small table does not follow to a large one
    $out = [$home->get_id() => $home];
    if ($pick) $out = $big ? $out + [$pick->get_id() => $pick] : [$pick->get_id() => $pick] + $out; // the first one is the default
    return $out + $rates;
}, 20, 2);
/** Large tables have delivery in the price: it is paid once per order, and not at all when the customer collects. */
add_action('woocommerce_cart_calculate_fees', function ($cart) {
    if (!era_e2_on() || !WC()->session || !($n = era_lev_antal($cart->get_cart()))) return;
    $chosen = (string) (((array) WC()->session->get('chosen_shipping_methods'))[0] ?? '');
    $pick = strpos($chosen, 'local_pickup') === 0;
    $off = ERA_LEV * ($pick ? $n : $n - 1);
    if (!$off) return;
    $rates = wc_tax_enabled() ? WC_Tax::get_rates('') : [];
    $ex = $off - array_sum($rates ? WC_Tax::calc_inclusive_tax($off, $rates) : []);
    $cart->add_fee($pick ? 'Du henter selv i Avedøre Holme' : 'Levering betales kun én gang', -$ex, (bool) $rates);
});
/** The choice as one box to tick. Without JavaScript the customer sees the two choices as a normal list. */
add_action('wp_footer', function () {
    if (!era_e2_on() || (!is_cart() && !is_checkout())) return; ?>
<script>
(function(){
  if(!window.jQuery)return;
  var refocus=false,save='− <?php echo era_lev_pris(); ?>';
  function box(){
    var home=document.querySelector('#shipping_method input[value$=":hjem"],#shipping_method input[value$=":inkl"]');
    if(!home)return;
    var ul=home.closest('ul'),pick=ul.querySelector('input[value^="local_pickup"]');
    if(!pick||ul.hidden)return;
    var big=/:inkl$/.test(home.value),extra=big?pick:home,std=big?home:pick;
    var price=home.parentNode.querySelector('.amount'),d=document.createElement('div');
    d.className='era-hjem';
    d.innerHTML='<p><span>'+(big?'Levering helt hjem':'Til vores terminal i Avedøre Holme')+'</span><span>Inkluderet</span></p>'+(big?'<small>Vi bærer bordet ind, pakker det ud og tager emballagen med. Bordet er forsikret hele vejen.</small>':'')+'<label><input type="checkbox"><span>'+(big?'Jeg henter selv i Avedøre Holme':'Ja tak, levér bordet hjem til mig')+'<b></b><small>'+(big?'Vi skriver til dig, når bordet er klar på terminalen.':'Vi bærer bordet ind, pakker det ud og tager emballagen med. Bordet er forsikret hele vejen.')+'</small></span></label>';
    d.querySelector('b').textContent=big?save:'+ '+(price?price.textContent.trim().replace(/,00/,''):'');
    var c=d.querySelector('input');
    c.checked=extra.checked;
    c.addEventListener('change',function(){var r=c.checked?extra:std;refocus=true;r.checked=true;jQuery(r).trigger('change');});
    var row=ul.closest('#order_review tr');
    if(row){ // a row of its own, so the box gets the full width of the order table
      var tr=document.createElement('tr'),td=document.createElement('td');
      td.colSpan=2;td.appendChild(d);tr.appendChild(td);row.parentNode.insertBefore(tr,row.nextSibling);
    }else ul.parentNode.insertBefore(d,ul);
    ul.hidden=true;
    if(refocus){refocus=false;c.focus({preventScroll:true});}
  }
  box();
  jQuery(document.body).on('updated_checkout updated_cart_totals updated_shipping_method',box);
})();
</script>
<?php }, 30);
/** The preview differs per user, so the cached rates must too. */
add_filter('woocommerce_cart_shipping_packages', function ($packages) {
    foreach ($packages as $k => $p) $packages[$k]['era_e2'] = era_e2_on() ? 1 : 0;
    return $packages;
});

/* ---------- FAQ: [era_faq] on a page shows the questions and gives them to Google as data ---------- */
function era_e2_faq() {
    return [
        ['Hvad er forskellen på marmor og travertin?', 'Travertin er en kalksten med små naturlige porer og varme, sandede farver. Marmor er tættere og har tydelige årer. Begge sten er naturlige, så hvert bord får sit eget mønster.'],
        ['Kan travertin og marmor bruges som spisebord i hverdagen?', 'Ja. Alle vores borde har en mat topcoat, der beskytter stenen. Tør spild op med det samme, især vin, citron og eddike, og brug bordskåner under varme ting.'],
        ['Hvordan gør jeg bordet rent?', 'Tør det af med en blød, fugtig klud. Brug ikke syreholdige eller slibende rengøringsmidler.'],
        ['Kan I lave et bord i mine mål?', 'Ja. Vi laver borde i den størrelse, form og sten, du ønsker. Send dine mål, så får du et skriftligt tilbud med fast pris.'],
        ['Hvilke sten kan jeg vælge?', 'Du kan blandt andet vælge travertin, Carrara, Calacatta, Calacatta Viola og Rosso Levanto. Skriv til os, hvis du ønsker en anden sten.'],
        ['Er levering inkluderet i prisen?', 'Ja. Prisen på spiseborde og store sofaborde er med levering helt hjem i Danmark, undtagen på øer uden bro. Vi bærer bordet ind, pakker det ud og tager emballagen med. Henter du selv i Avedøre Holme, sparer du ' . era_lev_pris() . ' Til små borde kan du vælge hjemlevering til for ' . era_hjem_pris() . ' på Sjælland og ' . era_lev_kr(ERA_HJEM_VEST) . ' på Fyn og i Jylland. Bordet er forsikret hele vejen.'],
        ['Leverer I til Bornholm og øer uden bro?', 'Du kan hente bordet på vores terminal i Avedøre Holme eller selv arrangere transport derfra. Prisen på de store borde er så ' . era_lev_pris() . ' lavere. Skriv til os, hvis du vil have en pris på levering helt hjem.'],
        ['Leverer I til andre lande?', 'Ja, vi leverer til din adresse i Norge, Sverige, Finland, Tyskland, Holland, Belgien, Luxembourg, Frankrig, Østrig, Italien, Spanien, Portugal, Irland, Polen, Slovakiet og Slovenien. Du får den endelige pris for bord og levering skriftligt, før du bestiller.'],
        ['Hvor lang er leveringstiden?', 'Leveringstiden er normalt 3-4 uger fra din bestilling. Vi kontakter dig og aftaler dag og tidsrum.'],
        ['Er bordet forsikret under transporten?', 'Ja. Bordet er forsikret, hvis det bliver skadet under transporten.'],
        ['Har I et showroom?', 'Nej. Vi holder til i København og rådgiver dig på telefon +45 40 82 82 60 eller på info@erastudio.dk.'],
    ];
}
add_shortcode('era_faq', function () {
    if (!era_e2_on()) return '';
    $h = '<div class="era-faq">';
    foreach (era_e2_faq() as $f) $h .= '<details><summary>' . esc_html($f[0]) . '</summary><p>' . esc_html($f[1]) . '</p></details>';
    $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], era_e2_faq())];
    return $h . '</div><script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
});

/* ===== ERA levering i Europa (Maria 2026-12-25: "vi skal klart sælge til de 17 lande") =====
 * Danish: section on /levering-afhentning/. English: /delivery-in-europe/. Delivery goes to the customer's address (Maria 2026-12-27 and 2026-12-30).
 * The table pages show an approximate price delivered, and the customer gets the final price in writing before ordering. */
function era_eu_countries() { // code => [Danish, English]
    return [
        'NO' => ['Norge', 'Norway'], 'SE' => ['Sverige', 'Sweden'], 'FI' => ['Finland', 'Finland'], 'DE' => ['Tyskland', 'Germany'],
        'NL' => ['Holland', 'Netherlands'], 'BE' => ['Belgien', 'Belgium'], 'LU' => ['Luxembourg', 'Luxembourg'], 'FR' => ['Frankrig', 'France'],
        'AT' => ['Østrig', 'Austria'], 'IT' => ['Italien', 'Italy'], 'ES' => ['Spanien', 'Spain'], 'PT' => ['Portugal', 'Portugal'],
        'IE' => ['Irland', 'Ireland'], 'PL' => ['Polen', 'Poland'], 'SK' => ['Slovakiet', 'Slovakia'], 'SI' => ['Slovenien', 'Slovenia'],
    ];
}
/** What delivery to the customer's address costs for one large table, in DKK with VAT. ASSUMED prices, not from a haulier
 *  (Maria 2026-12-30: "vi må lave en antagelse for nu og sætte ind"). A small table costs half. Correct the numbers here when the real ones come. */
const ERA_FRAGT = ['SE' => 5995, 'DE' => 5995, 'NL' => 6995, 'BE' => 6995, 'LU' => 6995, 'PL' => 6995, 'FR' => 7995, 'AT' => 7995, 'SK' => 7995, 'SI' => 7995,
    'NO' => 8995, 'FI' => 8995, 'IT' => 8995, 'ES' => 9995, 'PT' => 9995, 'IE' => 9995];
/** The country box with the approximate price delivered, on the table pages in other languages. The size buttons hold the price without delivery. */
function era_eu_pris($n) {
    $l = era_sprog();
    $en = $l === ''; ?>
<div class="era-til" data-n="<?php echo (float) $n; ?>"><label for="eu-til">See the price delivered to you</label>
  <select id="eu-til"><option value="">Choose country</option><?php foreach (era_eu_countries() as $k => $c) echo '<option value="' . $k . '" data-da="' . esc_attr($c[0]) . '" data-f="' . ERA_FRAGT[$k] . '">' . esc_html($c[1]) . '</option>'; ?></select>
  <div role="status" hidden><p><span>Delivered to your address, approx.</span> <b></b></p><small>For one table. You get the final price in writing before you order.</small><small data-no hidden>Norway is outside the EU. You pay Norwegian VAT and any customs clearance fees on import.</small></div></div>
<script>
(function(){
  var w=document.querySelector('.era-til'),s=document.getElementById('eu-til'),o=w.querySelector('[role=status]'),b=o.querySelector('b'),no=o.querySelector('[data-no]'),big=<?php echo ERA_LEV_FRA; ?>,sep=<?php echo wp_json_encode($en ? ',' : era_sprogs()[$l][5]); ?>,en=<?php echo $en ? 'true' : 'false'; ?>,auto='';
  function has(c){return c&&s.querySelector('option[value="'+c+'"]')?c:''}
  function kr(n){n=String(Math.round(n)).replace(/\B(?=(\d{3})+$)/g,sep);return en?'DKK '+n:n+'\u00a0DKK'}
  function draw(){
    var x=s.options[s.selectedIndex],n=+w.dataset.n,f=+x.dataset.f;
    o.hidden=!s.value||!n;no.hidden=s.value!=='NO';
    if(s.value)b.textContent=kr(n+(n>=big?f:(f+5)/2-5));
    var l=document.getElementById('eu-land'),v=document.getElementById('eu-vist');
    if(l&&(!l.value||l.value===auto)&&x.dataset.da)l.value=auto=x.dataset.da;
    if(v)v.value=s.value?x.dataset.da+': '+b.textContent.replace('\u00a0',' '):'';
  }
  window.eraTil=function(n){w.dataset.n=n;draw()};
  var c=(document.cookie.match(/(?:^|; )era_land=([A-Z]{2})/)||[])[1],r=(navigator.language||'').split('-')[1];
  s.value=has(c)||has(<?php echo wp_json_encode(['no' => 'NO', 'sv' => 'SE', 'de' => 'DE', 'nl' => 'NL', 'fr' => 'FR', 'es' => 'ES', 'it' => 'IT'][$l] ?? ''); ?>)||has((r||'').toUpperCase());
  s.onchange=function(){draw();if(window.gtag&&s.value)gtag('event','delivery_price',{country:s.options[s.selectedIndex].dataset.da})};
  draw();document.addEventListener('DOMContentLoaded',draw);
})();
</script>
<?php }
function era_eu_form($en, $id = 0, $cm = false) { // $id: the product, on an English table page. $cm: 'custom made' etc., the English pages that are not about one table
    $t = fn($da, $e) => $en ? $e : $da;
    if (!empty($_GET['sendt'])) {
        echo '<div class="ok" role="status">' . $t('<b>Tak for din forespørgsel.</b> Vi har modtaget den og svarer dig inden for 24 timer.', '<b>Thank you for your enquiry.</b> We have received it and will reply within 24 hours.') . '</div>';
        return;
    } ?>
<form class="form era-lead-form" data-lang="<?php echo $en ? 'en' : 'da'; ?>" data-place="<?php echo $cm ? 'engelsk ' . $cm : ($id ? 'engelsk produktside' : 'europa'); ?>" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="era_request"><input type="hidden" name="kort" value="1"><input type="hidden" name="t" value=""><input type="hidden" name="kilde" value="">
  <input type="hidden" name="fra_produkt" value="<?php echo $id ? esc_attr(get_the_title($id)) : ''; ?>"><input type="hidden" name="sprog" value="<?php echo $en ? 'en' : 'da'; ?>"><?php if ($id) echo '<input type="hidden" name="vist_pris" id="eu-vist" value="">'; ?>
  <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="err full" role="alert"<?php echo empty($_GET['fejl']) ? ' hidden' : ''; ?>><?php echo $t('Forespørgslen blev ikke sendt. Udfyld navn, e-mail og hvad du ønsker, eller ring på +45 40 82 82 60.', 'Your enquiry was not sent. Please fill in your name, e-mail and what you would like, or call +45 40 82 82 60.'); ?></div>
  <div><label for="eu-navn"><?php echo $t('Navn', 'Name'); ?></label><input id="eu-navn" name="navn" required autocomplete="name"></div>
  <div><label for="eu-mail"><?php echo $t('E-mail', 'E-mail'); ?></label><input id="eu-mail" name="email" type="email" required autocomplete="email" inputmode="email"></div>
  <div><label for="eu-land"><?php echo $t('Land', 'Country'); ?></label><select id="eu-land" name="land" required><option value=""><?php echo $t('Vælg land', 'Choose country'); ?></option><?php if ($cm) echo '<option value="Danmark">Denmark</option>'; foreach (era_eu_countries() as $c) echo '<option value="' . esc_attr($c[0]) . '">' . esc_html($c[$en ? 1 : 0]) . '</option>'; ?></select></div>
  <div><label for="eu-by"><?php echo $t('Postnummer og by', 'Postcode and city'); ?></label><input id="eu-by" name="by" required></div>
  <div class="full"><label for="eu-besked"><?php echo $cm ? 'What would you like us to make?' : $t('Hvilket bord ønsker du?', 'Which table would you like?'); ?></label><textarea id="eu-besked" name="besked" rows="4" maxlength="5000" required placeholder="<?php echo $cm ? 'For example a round travertine dining table, Ø130 cm, or 12 restaurant tables' : $t('Fx rundt spisebord i travertin, Ø130 cm', 'For example a round travertine dining table, Ø130 cm'); ?>"><?php echo $id ? esc_textarea(era_en_tables()[$id][1]) : ''; ?></textarea></div>
  <div><label for="eu-tlf"><?php echo $t('Telefon', 'Phone'); ?> <span class="opt">(<?php echo $t('valgfrit', 'optional'); ?>)</span></label><input id="eu-tlf" name="telefon" type="tel" autocomplete="tel"></div>
  <div><label for="eu-fil"><?php echo $cm ? 'Drawings or photos' : $t('Inspirationsbillede', 'Inspiration photo'); ?> <span class="opt">(<?php echo $t('valgfrit', 'optional'); ?>)</span></label><input id="eu-fil" name="filer[]" type="file" multiple accept="image/*,.pdf,.dwg"></div>
  <div class="full"><button class="btn era-send" type="submit"><?php echo $cm ? 'Send enquiry' : $t('Få en samlet pris', 'Get a total price'); ?></button>
    <p class="hint"><?php echo $t('Det er uforpligtende. Vi bruger kun dine oplysninger til at besvare din forespørgsel. Læs vores <a href="/kunde-privatlivspolitik/">privatlivspolitik</a>.', 'No obligation. We only use your details to answer your enquiry. Read our <a href="/kunde-privatlivspolitik/" hreflang="da">privacy policy (in Danish)</a>.'); ?></p></div>
</form>
<?php }
/** [era_europa] = Danish section, [era_europa lang="en"] = the English page. */
add_shortcode('era_europa', function ($a) {
    $en = (($a['lang'] ?? '') === 'en');
    $names = implode(', ', array_map(fn($c) => $c[$en ? 1 : 0], era_eu_countries()));
    $names = preg_replace('/, ([^,]+)$/', $en ? ' and $1' : ' og $1', $names);
    ob_start();
    if ($en) : ?>
<p class="lead">ERA STUDIO makes tables in travertine and marble, in our sizes or yours. We deliver to your address, and you get one total price before you order.</p>
<p class="era-eu-cta"><a class="btn" href="#forespoergsel">Get a total price</a> <span>or call <a href="tel:+4540828260">+45 40 82 82 60</a></span></p>
<h2 id="tables"><span id="dining"></span>Dining tables</h2>
<div class="era-eu-grid"><?php foreach (era_en_tables() as $id => $t) if ($t[2] === 'dining') era_en_card($id); ?></div>
<h2 id="coffee">Coffee tables</h2>
<div class="era-eu-grid"><?php foreach (era_en_tables() as $id => $t) if ($t[2] === 'coffee') era_en_card($id); ?></div>
<p class="hint">Prices include 25% Danish VAT, without delivery. Open a table and choose your country to see the price delivered to your address.</p>
<h2 id="how">How it works</h2>
<ol><li>Tell us which table you would like and where you live.</li><li>We send you a written quote with the total price for the table and delivery to your address, and the expected delivery time.</li><li>When you accept the quote, we make your table and agree a day for the delivery.</li><li>The table is delivered to your address.</li></ol>
<h2>Countries</h2>
<p>We deliver to <?php echo esc_html($names); ?>. We also deliver in Denmark.</p>
<h2 id="terms">Delivery terms</h2>
<ul><li>The price delivered on the page of a table is approximate. You get the final price in writing before you order. A dining table in stone often weighs 150-250 kg, so please tell us about stairs and narrow doors.</li>
<li>We are responsible for the table until you have received it.</li>
<li>Check the table when it arrives, and write any damage on the delivery note.</li>
<li>Norway is outside the EU. You pay Norwegian VAT and any customs clearance fees on import.</li>
<li>Tables from our standard range can be returned within 14 days if you buy as a private customer. You arrange and pay for the return. This does not apply to tables made to your own measurements or wishes.</li>
<li>Your mandatory consumer rights in the country where you live always apply.</li></ul>
<section id="forespoergsel"><h2>Get a total price</h2><?php era_eu_form(true); ?></section>
<?php else : ?>
<p>Vi leverer til din adresse i <?php echo esc_html($names); ?>.</p>
<ul><li>Du kan se en cirkapris leveret til dit land på <a href="/delivery-in-europe/#tables" hreflang="en">de engelske sider for hvert bord</a>.</li>
<li>Du får et skriftligt tilbud med den endelige pris for bord og levering, og hvor lang tid det tager, før du bestiller.</li>
<li>Vi har ansvaret for bordet, indtil du har modtaget det.</li>
<li>Bor du i Norge, betaler du norsk moms og eventuelle gebyrer for fortoldning ved importen.</li></ul>
<section id="forespoergsel"><h3>Få en samlet pris</h3><?php era_eu_form(false); ?></section>
<?php endif; ?>
<?php return preg_replace('/>\s*\n\s*</', '><', ob_get_clean()); // no blank lines, so wpautop adds nothing
});
/** The English page is marked as English, for browsers and Google. */
add_filter('language_attributes', fn($o) => era_is_en() ? 'lang="en"' : $o, 99);
add_action('wp_head', function () {
    foreach (era_alts() as $l => $u) echo '<link rel="alternate" hreflang="' . $l . '" href="' . esc_url($u) . '">';
});
/** Cart and checkout: customers in the 16 countries are told how to get a price instead of a dead end. */
function era_eu_no_shipping($html) {
    $cc = WC()->customer ? WC()->customer->get_shipping_country() : '';
    $c = era_eu_countries()[$cc] ?? null;
    if (!$c) return $html;
    return '<span class="era-eu-note">Vi leverer til din adresse i ' . esc_html($c[0]) . '. <a href="' . esc_url(home_url('/levering-afhentning/#europa')) . '">Få en samlet pris for bord og levering</a>.<br><span lang="en">We deliver to your address in ' . esc_html($c[1]) . '. <a href="' . esc_url(home_url('/delivery-in-europe/#forespoergsel')) . '">Get a total price for table and delivery</a>.</span></span>';
}
add_filter('woocommerce_no_shipping_available_html', 'era_eu_no_shipping');
add_filter('woocommerce_cart_no_shipping_available_html', 'era_eu_no_shipping');

/* ===== ERA engelske bordsider (Maria 2026-12-25: "de 17 lande kan finde os") =====
 * One English page per table: child pages of /delivery-in-europe/ with the slugs below. The page only has to exist;
 * the layout comes from here, and photos, sizes and prices always come from the Danish product. */
/** Product ID => [slug, name, group, stone, model, bullets, text]. Texts are translated from era_pitch, nothing added. */
function era_en_tables() {
    $rome = 'Travertine is the same stone the Romans used to build the Colosseum, and St Peter\'s Basilica is built with it too. Every slab has its own pattern, so no two tables are quite alike.';
    $nano = 'The table is nano-treated with a matte finish that makes it durable for everyday use.';
    $two = 'The table is nano-treated with a matte finish and comes in two parts.';
    return [
        647 => ['round-travertine-dining-table', 'Round travertine dining table', 'dining', '100% travertine', 'Limone', ['Round dining table in solid travertine', 'Ø120, Ø130 or Ø150 cm, or made to your measurements'],
            ['Limone is a round dining table with a fluted column base, inspired by the classic design of the 1970s. Both the column and the table top are made of travertine.', $rome, $nano]],
        2158 => ['round-carrara-marble-dining-table', 'Round Carrara marble dining table', 'dining', 'Carrara marble', 'Snow', ['Round dining table in white Carrara marble', 'Ø130 cm, or made to your measurements'],
            ['Snow is a round dining table in white Carrara marble from Tuscany, the stone Michelangelo chose for his sculptures. The light base with fine grey veins gives the table a clean and timeless elegance.', 'The column and table top are made of natural stone, in a design based on the classic shapes of the 1970s. The table is nano-treated with a matte finish, so it can be used every day.']],
        815 => ['rectangular-travertine-dining-table', 'Rectangular travertine dining table', 'dining', '100% travertine', 'Sabbia', ['Rectangular dining table in solid travertine', 'From 180 to 250 cm, or made to your measurements'],
            ['Sabbia is a rectangular dining table with a solid column base, inspired by the classic design of the 1970s. Both the base and the table top are made of light travertine.', $rome, $two]],
        879 => ['long-travertine-dining-table', 'Long travertine dining table', 'dining', '100% travertine', 'Melana', ['Long dining table in light travertine', 'From 180 to 250 cm, or made to your measurements'],
            ['Melana is a dining table with soft, symmetrical lines, inspired by the classics of the 1970s. The light travertine gives a calm and natural surface.', $rome, $two]],
        2173 => ['oval-travertine-dining-table', 'Oval travertine dining table', 'dining', '100% travertine', 'Lagune', ['Oval dining table in solid travertine', 'Also made to your measurements'],
            ['Lagune is an oval dining table with soft lines, inspired by the classic design of the 1970s. Both the legs and the table top are made of travertine, so the table stands as one sculpture in the room.', $rome, $nano]],
        984 => ['oval-travertine-dining-table-200-cm', 'Oval travertine dining table, 200 cm', 'dining', 'Travertine', '', ['Oval dining table in travertine', 'Made in any size and in the stone you prefer'],
            ['A simple and strong dining table where clean lines meet the raw, organic surface of the stone. It suits both modern and classic rooms, as a dining table, a meeting table or a statement piece at home.', 'The table in the photo measures 200 × 90 × 75 cm, but we make it in exactly the size you need, in travertine, marble or another stone.']],
        856 => ['square-travertine-dining-table', 'Square travertine dining table', 'dining', '100% travertine', 'Mora', ['Square dining table in travertine', 'From 110 to 150 cm, or made to your measurements'],
            ['Mora is a square dining table with a column base, where everyone at the table sits equally close. Both the base and the table top are made of light travertine.', $rome, 'The table has a matte finish and comes in two parts.']],
        866 => ['square-travertine-coffee-table', 'Square travertine coffee table', 'coffee', '100% travertine', 'Fichi', ['Square coffee table in solid travertine', '100, 110 or 120 cm, or made to your measurements'],
            ['Fichi is a low, square coffee table with a strong and calm shape, inspired by the classic design of the 1970s. Both the base and the table top are made of light travertine.', $rome, $two]],
        971 => ['round-travertine-coffee-table', 'Round travertine coffee table', 'coffee', '100% travertine', 'Melanza', ['Round coffee table in solid travertine', 'Ø90 or Ø110 cm, or made to your measurements'],
            ['Melanza is a round coffee table with a column base, inspired by the classic design of the 1970s. Both the column and the table top are made of light travertine.', $rome, $two]],
        871 => ['set-of-three-travertine-coffee-tables', 'Set of three travertine coffee tables', 'coffee', '100% travertine', 'Mela', ['Three nesting tables in travertine', 'Heights 20, 30 and 40 cm'],
            ['Mela is three coffee tables in light travertine. Group them at different heights or spread them around the room.', $rome, 'The tables are sold as a set and are nano-treated with a matte finish.']],
        243 => ['square-calacatta-viola-coffee-table', 'Square Calacatta Viola coffee table', 'coffee', 'Calacatta Viola marble', 'Noci', ['Square coffee or side table in marble', '60 × 60 × 50 cm'],
            ['Noci is a soft and symmetrical side table in Calacatta Viola with a beautiful contrast between light and dark tones.', 'It looks great on its own and can be used as a coffee table, side table, hall table or bedside table.']],
        335 => ['round-calacatta-viola-side-table', 'Round Calacatta Viola side table', 'coffee', 'Calacatta Viola marble', 'Porro', ['Simple, round side table in dark Calacatta Viola', 'For the living room, bedroom or bathroom'],
            ['Porro is a simple, clean table in a beautiful, dark Calacatta Viola. It works as a coffee table, a side table or a small table in the bathroom.', 'Every stone has its own pattern of veins, so no two tables are quite alike.']],
    ];
}
/** The product shown on the current English table page, or 0. */
function era_en_id() {
    static $id = null;
    if ($id !== null || !did_action('wp')) return (int) $id;
    $id = 0;
    $o = get_queried_object();
    $parent = $o instanceof WP_Post && $o->post_type === 'page' ? get_post($o->post_parent) : null;
    if ($o instanceof WP_Post && $o->post_parent && $parent && $parent->post_name === 'delivery-in-europe') {
        foreach (era_en_tables() as $k => $t) if ($t[0] === $o->post_name) $id = $k;
    }
    return $id;
}
function era_is_en() { return is_page('delivery-in-europe') || era_en_id() || era_en_cm() || era_en_cat() || era_en_page(); }
/** Link to the English page of a product, or '' when there is none. */
function era_en_url($id) {
    $t = era_en_tables()[$id] ?? null;
    $p = $t ? get_page_by_path('delivery-in-europe/' . $t[0]) : null;
    return $p && $p->post_status === 'publish' ? get_permalink($p) : '';
}
function era_en_price($p) {
    $var = $p->is_type('variable');
    $n = (float) ($var ? $p->get_variation_price('min', true) : wc_get_price_to_display($p));
    return $n > 0 ? ($var && $n < (float) $p->get_variation_price('max', true) ? 'From ' : '') . 'DKK ' . number_format($n, 0, '.', ',') : '';
}
/** "L:180 x B:90 x H:75" => "180 × 90 × 75 cm", "Ø:120 x H:75" => "Ø120, height 75 cm". */
function era_en_size($s) {
    if (!preg_match_all('/([ØLBH])\s*:?\s*(\d+(?:\/\d+)*)/u', $s, $m)) return '';
    $v = array_combine($m[1], $m[2]);
    if (isset($v['Ø'])) return 'Ø' . $v['Ø'] . (isset($v['H']) ? ', height ' . $v['H'] : '') . ' cm';
    return isset($v['L'], $v['B'], $v['H']) ? $v['L'] . ' × ' . $v['B'] . ' × ' . $v['H'] . ' cm' : '';
}
/** Sizes with prices: [[size, price], ...]. A table in one size uses the measurements of the product. */
function era_en_sizes($p) {
    $out = [];
    foreach ($p->is_type('variable') ? $p->get_children() : [] as $c) {
        $v = wc_get_product($c);
        if (!$v || !$v->is_purchasable()) continue;
        $size = era_en_size(implode(' ', array_map(fn($k) => $v->get_attribute($k), array_keys($v->get_attributes()))));
        if ($size) $out[] = [$size, (float) wc_get_price_to_display($v)];
    }
    usort($out, fn($a, $b) => $a[1] <=> $b[1]);
    if (!$out && $p->get_length() && $p->get_width() && $p->get_height()) {
        [$l, $w, $h] = [$p->get_length(), $p->get_width(), $p->get_height()];
        $round = strpos(era_en_tables()[$p->get_id()][0] ?? '', 'round-') === 0;
        $out[] = [$round ? "Ø$l, height $h cm" : "$l × $w × $h cm", (float) wc_get_price_to_display($p)];
    }
    return $out;
}
/** Title and description for Google. */
function era_en_meta() {
    if (era_en_cm()) return ['custom-made-stone-furniture' => ['Custom made furniture in marble and travertine | ERA STUDIO', 'Tables, worktops, washbasins and fittings in natural stone, made to your measurements for hotels, restaurants, architects and private homes. Delivered in Europe.']];
    if ($k = era_en_cat()) return [$k => array_slice(era_en_cats()[$k], 1, 2)];
    if ($k = era_en_page()) return [basename($k) => era_en_pages()[$k]];
    $id = era_en_id();
    $p = $id ? wc_get_product($id) : null;
    if (!$p) return [];
    $t = era_en_tables()[$id];
    $price = era_en_price($p);
    return [$t[0] => [$t[1] . ' | ERA STUDIO', $t[5][0] . ($price ? ', ' . str_replace('From ', 'from ', $price) . ' incl. Danish VAT' : '') . '. Also made to measure. Delivered to your address in 16 European countries.']];
}
function era_en_card($id) {
    $p = wc_get_product($id);
    if (!$p || $p->get_status() !== 'publish') return;
    $name = era_en_tables()[$id][1];
    $url = era_en_url($id) ?: $p->get_permalink();
    echo '<div class="era-eu-item era-eu-' . $id . '"><a href="' . esc_url($url) . '">' . $p->get_image('woocommerce_single', ['alt' => $name, 'loading' => 'lazy']) . '<b>' . esc_html($name) . '</b></a><span>' . esc_html(era_en_price($p)) . '</span></div>';
}
add_filter('body_class', fn($c) => era_en_id() ? array_merge($c, ['woocommerce', 'single-product', 'postid-' . era_en_id()]) : $c);
add_action('template_redirect', function () {
    if (era_is_en()) ob_start('era_en_chrome');
}, 1);
add_action('template_redirect', function () {
    $id = era_en_id();
    $p = $id ? wc_get_product($id) : null;
    if (!$p || $p->get_status() !== 'publish') return;
    [, $name, $group, $stone, $model, $bullets, $text] = era_en_tables()[$id];
    $sizes = era_en_sizes($p);
    $imgs = array_filter(array_merge([$p->get_image_id()], $p->get_gallery_image_ids()));
    $stones = ['Travertin' => 'Travertine'];
    get_header(); ?>
<section class="band wc-band"><div class="wrap"><div class="product era-en">
  <div class="woocommerce-product-gallery images"><div class="woocommerce-product-gallery__wrapper"><?php
    foreach (array_values($imgs) as $i => $im) echo '<div class="woocommerce-product-gallery__image"><a>' . wp_get_attachment_image($im, 'woocommerce_single', false, ['alt' => $name . ($i ? ', photo ' . ($i + 1) : ''), 'loading' => $i ? 'lazy' : 'eager']) . '</a></div>'; ?></div></div>
  <div class="summary entry-summary">
    <h1 class="product_title entry-title"><?php echo esc_html($name); ?></h1>
    <p class="price" id="era-en-price"><?php echo esc_html(era_en_price($p)); ?></p>
    <?php if ($sizes) : ?><p class="era-lead">Size</p><div class="era-sw"><?php foreach ($sizes as $s) echo '<button type="button" data-size="' . esc_attr($s[0]) . '" data-n="' . $s[1] . '" data-price="' . ($s[1] > 0 ? 'DKK ' . number_format($s[1], 0, '.', ',') : '') . '">' . esc_html($s[0]) . '</button>'; ?></div><?php endif; ?>
    <?php era_eu_pris($sizes[0][1] ?? 0); ?>
    <div class="era-quote"><a class="btn" href="#forespoergsel">Get a total price</a>
      <p>We make the table in other sizes and in the stone you prefer. The price includes 25% Danish VAT. Questions? Call <a href="tel:+4540828260">+45 40 82 82 60</a>.</p></div>
  </div>
  <section class="era-info"><div class="era-info-l"><h2><?php echo esc_html($model ?: 'Made to measure'); ?></h2><p class="era-sub"><?php echo esc_html($stone); ?></p>
    <ul class="era-bul"><?php foreach ($bullets as $b) echo '<li>' . esc_html($b) . '</li>'; ?></ul>
    <div class="era-pitch"><?php foreach ($text as $x) echo '<p>' . esc_html($x) . '</p>'; ?></div></div>
    <div class="era-info-r era-faq">
      <details open><summary>Delivery</summary><p>We deliver to your address. You get a written quote with the final price and the expected delivery time before you order. We are responsible for the table until you have received it.</p><p><a href="/delivery-in-europe/#terms">Read all delivery terms</a></p></details>
      <details><summary>Care</summary><p>All our tables have a matte topcoat that protects the stone. Wipe the table with a damp cloth, and do not use acidic cleaning products.</p></details>
      <details><summary>Made to measure</summary><p>All our tables can be made in the stone and the size you want. Tell us what you have in mind, or send us a photo, and we will give you a price.</p></details>
    </div></section>
  <section class="stones"><h2>Available in <em>these stones</em></h2><div class="stones-row"><?php
    foreach (era_stones() as $n => $s) { $n = $stones[$n] ?? $n; echo '<div class="stone"><div class="stone-img">' . wp_get_attachment_image($s[0], 'medium_large', false, ['loading' => 'lazy', 'alt' => $n, 'sizes' => '(max-width:700px) 45vw, 18vw']) . '</div><span>' . esc_html($n) . '</span></div>'; } ?></div></section>
  <section class="era-en-form" id="forespoergsel"><h2>Get a total price</h2><p class="lead">Tell us where you live and what you would like. We reply within 24 hours.</p><?php era_eu_form(true, $id); ?></section>
  <section class="era-en-more"><h2>More tables</h2><div class="era-eu-grid"><?php
    $more = array_diff(array_keys(array_filter(era_en_tables(), fn($t) => $t[2] === $group)), [$id]);
    foreach (array_slice($more, 0, 4) as $m) era_en_card($m); ?></div><p class="era-cat-more"><?php echo era_en_cat_link(era_en_cat_of($id)); ?> <a href="/delivery-in-europe/#tables">See all tables</a></p></section>
</div></div></section>
<div class="era-bar" hidden><a class="btn" href="#forespoergsel">Get a total price</a></div>
<script>
(function(){
  var name=<?php echo wp_json_encode($name); ?>,b=document.querySelectorAll('.era-sw button'),t=document.getElementById('eu-besked'),last=t?t.value:'';
  function pick(x){b.forEach(function(y){y.classList.toggle('on',y===x);y.setAttribute('aria-pressed',y===x)});
    if(x.dataset.price)document.getElementById('era-en-price').textContent=x.dataset.price;
    if(window.eraTil)eraTil(+x.dataset.n);
    var v=name+', '+x.dataset.size;if(t&&t.value===last){t.value=last=v;}}
  b.forEach(function(x){x.onclick=function(){pick(x)}});if(b[0])pick(b[0]);
  var f=document.getElementById('forespoergsel'),bar=document.querySelector('.era-bar');
  if('IntersectionObserver' in window)new IntersectionObserver(function(e){bar.style.visibility=e[0].isIntersecting?'hidden':''}).observe(f);
})();
</script>
<?php get_footer(); exit;
}, 20);
/* ===== ERA oversigter (2026-12-25) =====
 * Child pages of /delivery-in-europe/ for the broad searches ("Esstisch Travertin", "salontafel travertin", "marmorbord").
 * The page only has to exist; the text is here (from the Danish journal and the tables), sizes and prices come from the shop. */
/** Slug => [name, title, description, lead, products, heading, [[term, text], ...]]. */
function era_en_cats() {
    return [
        'travertine-dining-tables' => ['Travertine dining tables', 'Travertine dining tables: sizes and prices | ERA STUDIO', 'Round, oval, square and rectangular dining tables in real travertine. See sizes and prices, or have your table made to measure.',
            'Round, oval, square and rectangular dining tables in real travertine, in our sizes or made to your measurements.', [647, 815, 2173, 879, 856, 984], 'Which shape should you choose?', [
                ['Round', 'A round table gathers everyone around the middle. It suits a square room, or a kitchen where you need to walk around the table.'],
                ['Oval', 'An oval table seats more people than a round one and still has soft edges. It is a good choice for a long room.'],
                ['Rectangular', 'A rectangular table is the classic choice for large dinners. Ours go from 180 to 250 cm.'],
                ['Square', 'A square table from 110 to 150 cm is a strong, architectural choice that brings calm to the room.'],
            ]],
        'travertine-coffee-tables' => ['Travertine coffee tables', 'Travertine coffee tables: sizes and prices | ERA STUDIO', 'Square and round coffee tables in real travertine, and a set of three. See sizes and prices, or have your table made to measure.',
            'Square and round coffee tables in real travertine, and a set of three in different heights.', [866, 971, 871], 'Which coffee table should you choose?', [
                ['Square', 'Fichi is low and square and comes in 100, 110 or 120 cm.'],
                ['Round', 'Melanza has a round top on a column base and comes in Ø90 or Ø110 cm.'],
                ['Set of three', 'The three Mela tables are 20, 30 and 40 cm high. Group them or spread them around the room.'],
            ]],
        'marble-tables' => ['Marble tables', 'Marble tables in Carrara and Calacatta Viola | ERA STUDIO', 'Dining, coffee and side tables in real Carrara and Calacatta Viola marble. See sizes and prices, or have your table made to measure.',
            'Dining, coffee and side tables in real Carrara and Calacatta Viola marble, in our sizes or made to your measurements.', [2158, 243, 335], 'Which marble should you choose?', [
                ['Carrara', 'White or light grey marble from Tuscany with soft grey veins. Classic and timeless.'],
                ['Calacatta', 'White marble with clear grey veins and unique patterns.'],
                ['Calacatta Viola', 'White marble with deep violet veins.'],
            ]],
    ];
}
/** The slug of the category page being shown, or ''. */
function era_en_cat() {
    if (!did_action('wp')) return '';
    $o = get_queried_object();
    if (!$o instanceof WP_Post || $o->post_type !== 'page' || !isset(era_en_cats()[$o->post_name])) return '';
    return get_page_uri($o) === 'delivery-in-europe/' . $o->post_name ? $o->post_name : '';
}
/** The category page a table belongs to. */
function era_en_cat_of($id) {
    foreach (era_en_cats() as $slug => $c) if (in_array($id, $c[4], true)) return $slug;
    return '';
}
/** Link to a category page, or '' until the page is published. */
function era_en_cat_link($slug) {
    $u = $slug ? era_en_p('delivery-in-europe/' . $slug) : '';
    return $u ? '<a href="' . esc_url($u) . '">' . esc_html(era_en_cats()[$slug][0]) . '</a>' : '';
}
/** Sizes and prices of the tables side by side. */
function era_en_cat_table($ids) {
    $rows = '';
    foreach ($ids as $id) {
        $p = wc_get_product($id);
        if (!$p || $p->get_status() !== 'publish') continue;
        $sizes = array_unique(array_map(fn($s) => str_replace(' ', "\u{A0}", preg_replace('/(?:, height \d+)? cm$/', '', $s[0])), era_en_sizes($p)));
        $rows .= '<tr><th scope="row"><a href="' . esc_url(era_en_url($id) ?: $p->get_permalink()) . '">' . esc_html(era_en_tables()[$id][1]) . '</a></th><td>' . esc_html(era_en_tables()[$id][3]) . '</td><td>' . ($sizes ? esc_html(implode(', ', $sizes)) . ' cm' : '') . '</td><td>' . esc_html(era_en_price($p)) . '</td></tr>';
    }
    return $rows ? '<section class="era-vis"><h2>Sizes and prices</h2><p>Prices include 25% Danish VAT, without delivery. Open a table and choose your country to see the price delivered to your address.</p><table><thead><tr><th scope="col">Table</th><th scope="col">Stone</th><th scope="col">Size</th><th scope="col">Price</th></tr></thead><tbody>' . $rows . '</tbody></table></section>' : '';
}
function era_en_cat_body($slug) {
    [$name, , , $lead, $ids, $head, $terms] = era_en_cats()[$slug]; ?>
<section class="band pagehead"><div class="wrap"><h1><?php echo esc_html($name); ?></h1></div></section>
<section class="band" style="padding-top:0"><div class="wrap prose era-cat">
  <p class="lead"><?php echo esc_html($lead); ?></p>
  <p class="era-eu-cta"><a class="btn" href="#forespoergsel">Get a total price</a> <span>or call <a href="tel:+4540828260">+45 40 82 82 60</a></span></p>
  <div class="era-eu-grid" id="tables"><?php foreach ($ids as $id) era_en_card($id); ?></div>
  <?php echo era_en_cat_table($ids); ?>
  <section class="era-cat-q"><h2><?php echo esc_html($head); ?></h2><dl><?php foreach ($terms as $t) echo '<div><dt>' . esc_html($t[0]) . '</dt><dd>' . esc_html($t[1]) . '</dd></div>'; ?></dl></section>
  <?php if ($slug === 'travertine-dining-tables') : ?>
  <section class="era-cat-q"><h2>How big should the table be?</h2><p>Allow about 60 cm of table edge per person, and at least 80-90 cm of free floor around the table, so the chairs can be pulled out.</p>
    <dl><div><dt>Ø120 cm</dt><dd>4-5 people</dd></div><div><dt>Ø150 cm</dt><dd>6 people</dd></div><div><dt>200 cm long</dt><dd>6-8 people</dd></div><div><dt>250 cm long</dt><dd>8-10 people</dd></div></dl></section>
  <?php endif; ?>
  <section class="era-cat-q"><h2>For everyday use</h2><p>All our tables have a matte topcoat that protects the stone. Wipe the table with a damp cloth, and do not use acidic cleaning products.</p>
    <?php if ($u = era_en_p('en/materials')) echo '<p><a href="' . esc_url($u) . '">Read more about our stones</a></p>'; ?></section>
  <p class="era-cat-more"><?php echo implode(' ', array_filter(array_map('era_en_cat_link', array_diff(array_keys(era_en_cats()), [$slug])))); ?> <a href="/delivery-in-europe/#tables">See all tables</a></p>
  <section id="forespoergsel"><h2>Get a total price</h2><p class="lead">Tell us where you live and what you would like. We reply within 24 hours.</p><?php era_eu_form(true, 0, 'oversigt'); ?></section>
</div></section>
<?php }
add_action('template_redirect', function () {
    if (!$slug = era_en_cat()) return;
    get_header();
    echo '<main id="main">';
    era_en_cat_body($slug);
    echo '</main>';
    get_footer();
    exit;
}, 20);
/** Structured data: the table with its lowest price, and the way back to the overview. One page is one table, so Google can show the price. */
add_filter('rank_math/json_ld', function ($data) {
    $id = era_en_id();
    $slug = $id ? era_en_cat_of($id) : era_en_cat();
    if (!$slug) return $data;
    $url = home_url('/delivery-in-europe/' . ($id ? era_en_tables()[$id][0] : $slug) . '/');
    $trail = [['ERA STUDIO', era_en_p('en') ?: home_url('/delivery-in-europe/')]];
    if (era_en_cat_link($slug)) $trail[] = [era_en_cats()[$slug][0], home_url("/delivery-in-europe/$slug/")];
    if ($id) $trail[] = [era_en_tables()[$id][1], $url];
    $data['era_trail'] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($t, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $t[0], 'item' => $t[1]], $trail, array_keys($trail))];
    $p = $id ? wc_get_product($id) : null;
    $price = $p ? (float) ($p->is_type('variable') ? $p->get_variation_price('min', true) : wc_get_price_to_display($p)) : 0;
    if ($price <= 0) return $data;
    $img = array_values(array_filter(array_map(fn($i) => wp_get_attachment_image_url($i, 'full'), array_slice(array_merge([$p->get_image_id()], $p->get_gallery_image_ids()), 0, 4))));
    $data['era_table'] = ['@type' => 'Product', '@id' => $url . '#table', 'name' => era_en_tables()[$id][1], 'description' => era_en_tables()[$id][6][0], 'image' => $img, 'sku' => $p->get_sku() ?: (string) $id,
        'brand' => ['@type' => 'Brand', 'name' => 'ERA STUDIO'], 'material' => era_en_tables()[$id][3],
        'offers' => ['@type' => 'Offer', 'url' => $url, 'price' => number_format($price, 2, '.', ''), 'priceCurrency' => get_woocommerce_currency(), 'availability' => 'https://schema.org/' . ($p->is_in_stock() ? 'InStock' : 'OutOfStock'), 'seller' => ['@id' => home_url('/#organization')]]];
    return $data;
}, 120);

/* ===== ERA engelsk custom made (Maria 2026-12-25: "jeg ser ikke den engelske version") =====
 * Child page of /delivery-in-europe/ with this slug. The page only has to exist; the text is here, the photos come from the Danish page. */
function era_en_cm() {
    if (!did_action('wp')) return false;
    $o = get_queried_object();
    return $o instanceof WP_Post && $o->post_type === 'page' && $o->post_name === 'custom-made-stone-furniture';
}
function era_en_cm_url() {
    $p = get_page_by_path('delivery-in-europe/custom-made-stone-furniture');
    return $p && $p->post_status === 'publish' ? get_permalink($p) : '';
}
add_action('template_redirect', function () {
    if (!era_en_cm()) return;
    ob_start();
    era_partial('custom-made');
    preg_match_all('/<img[^>]*>/', ob_get_clean(), $m);
    $alts = ['Oval white marble dining table on two octagonal pedestals', 'Round travertine dining table with chairs and a lit lamp in the background', 'Low travertine tables at three heights with candles and a chess set', 'Close-up of a round travertine table top', 'Rectangular travertine dining table with chairs in front of a black steel glass wall', 'Round travertine dining table made to measure', 'Stool in natural stone in a bathroom'];
    $img = fn($i) => isset($m[0][$i]) ? preg_replace('/ alt="[^"]*"/', ' alt="' . $alts[$i] . '"', $m[0][$i]) : '';
    get_header(); ?>
<main>
<section class="hero-c cm-top">
  <?php echo $img(0); ?>
  <div class="in">
    <div class="brand">Handmade in natural stone, to your wishes.</div>
    <h1>Custom made furniture in <em>marble and travertine</em></h1>
    <div class="cta"><a class="btn" href="#forespoergsel">Send an enquiry</a><a class="btn ghost" href="tel:+4540828260">Call +45 40 82 82 60</a></div>
  </div>
</section>
<div class="cm-lead"><p class="lead">We make tables, worktops, washbasins and fittings in natural stone to your measurements. For hotels, restaurants, architects and interior designers, and for private homes that want something quite special.</p></div>
<section class="cm-biz" id="erhverv">
  <div class="cm-title">
    <h2>Natural stone for hotels, restaurants and architects</h2>
    <p class="lead">From a single restaurant table to an entire hotel. We work from your drawings and measurements and deliver in the same stone and the same quality all the way through.</p>
  </div>
  <div class="cm-room">
    <div class="cm-pic"><?php echo $img(1); ?></div>
    <div class="cm-txt"><h3>Restaurants</h3><p>Dining tables, bar tops and table tops in travertine and marble, in the number you need.</p></div>
  </div>
  <div class="cm-room cm-flip">
    <div class="cm-pic"><?php echo $img(2); ?></div>
    <div class="cm-txt"><h3>Hotels</h3><p>Tables for the lobby, lounge and rooms, washbasins and worktops for bathrooms.</p></div>
  </div>
  <div class="cm-duo">
    <div><div class="cm-pic"><?php echo $img(3); ?></div><h3>Architects</h3><p>Stone made from your drawings, with advice on stone, surface and care.</p></div>
    <div><div class="cm-pic"><?php echo $img(4); ?></div><h3>Interior designers</h3><p>Unique furniture made to measure for your clients' homes and projects.</p></div>
  </div>
  <div class="cm-terms">
    <h3>How we work with businesses</h3>
    <dl>
      <div><dt>Free advice and a fixed price</dt><dd>You receive a written quote with one total price, including delivery to your address.</dd></div>
      <div><dt>Stone samples</dt><dd>See and feel the stone before you order.</dd></div>
      <div><dt>Project price</dt><dd>For larger orders we give one price for the whole project.</dd></div>
      <div><dt>Invoice for businesses</dt><dd>For custom orders, a deposit is paid when you order and the rest on delivery.</dd></div>
      <div><dt>Safe until you receive it</dt><dd>We are responsible for the furniture until you have received it.</dd></div>
      <div><dt>Examples of our work</dt><dd>Working on a project? We are happy to send examples of previous work.</dd></div>
    </dl>
    <div class="cm-end"><a class="btn" href="#forespoergsel">Send a project enquiry</a><p>Purchases between businesses and furniture made to measure cannot be returned.</p></div>
  </div>
</section>
<section class="band" id="privat"><div class="wrap split">
  <div class="media"><?php echo $img(5); ?></div>
  <div>
    <div class="kicker">For private homes</div>
    <h2>A dining table made to measure, exactly as the room requires.</h2>
    <p class="lead" style="margin-top:22px">Choose the stone, shape and size, and we make the table for your home. Tell us how many people will sit at it, and we will help with the measurements.</p>
    <p class="muted">When we know what you would like, you receive a written quote with one total price. Custom made furniture is made to your measurements and wishes, so it cannot be returned.</p>
    <a class="btn" href="#forespoergsel">Order made to measure</a>
  </div>
</div></section>
<section class="band stoneband" id="bad-koekken"><div class="wrap split rev">
  <div class="media"><?php echo $img(6); ?></div>
  <div>
    <div class="kicker">Bathroom and kitchen</div>
    <h2>Worktops and washbasins in natural stone</h2>
    <p class="lead" style="margin-top:22px">Marble and travertine give a bathroom or kitchen a calm and warmth that no copy can imitate. We supply worktops, washbasins and slabs for floors and walls in travertine, Carrara and Calacatta.</p>
  </div>
</div></section>
<section class="band" id="proces"><div class="wrap">
  <div class="head"><div><div class="kicker">How we work</div><h2>From idea to finished piece</h2></div><p class="lead">The same simple process, whether it is one table for your home or fittings for an entire project.</p></div>
  <ol class="steps">
    <li><h3>Enquiry</h3><p>Tell us about the room, the measurements and your wishes. Feel free to send sketches, drawings or inspiration.</p></li>
    <li><h3>Advice</h3><p>We help you choose stone, surface and dimensions, so the piece suits the way it will be used.</p></li>
    <li><h3>Quote</h3><p>You receive a written quote with one total price and the expected delivery time.</p></li>
    <li><h3>Production and delivery</h3><p>We make your order and deliver it to your address in 16 European countries.</p></li>
  </ol>
</div></section>
<section class="band stoneband" id="forespoergsel"><div class="wrap split" style="align-items:start">
  <div>
    <div class="kicker">Enquiry</div>
    <h2>Tell us what you have in mind</h2>
    <p class="lead" style="margin-top:22px">Tell us a little about your wishes, and we will help with design, materials and a personal quote. You can also call +45 40 82 82 60 or write to info@erastudio.dk.</p>
  </div>
  <div><?php era_eu_form(true, 0, 'custom made'); ?></div>
</div></section>
</main>
<?php get_footer(); exit;
}, 20);
/* ===== ERA engelsk forside, materialer og kontakt (Maria 2026-12-25: "vil du anbefale hele erastudio er på engelsk?") =====
 * Pages /en/, /en/materials/ and /en/contact/. The pages only have to exist; texts are here, prices and photos come from the shop. */
/** Path => [title, description] for Google. */
function era_en_pages() {
    return [
        'en' => ['Tables in marble and travertine | ERA STUDIO Copenhagen', 'Dining and coffee tables in solid travertine and marble, in our sizes or made to your measurements. From Copenhagen, delivered to 16 countries in Europe.'],
        'en/materials' => ['Travertine, Carrara and Calacatta: our natural stone | ERA STUDIO', 'See the difference between travertine, Carrara, Calacatta and Calacatta Viola, and how to look after a table in natural stone.'],
        'en/contact' => ['Contact ERA STUDIO | Tables in natural stone', 'Call +45 40 82 82 60, write to info@erastudio.dk or send us your wishes. We reply within 24 hours.'],
    ];
}
function era_en_page() {
    if (!did_action('wp')) return '';
    $o = get_queried_object();
    $uri = $o instanceof WP_Post && $o->post_type === 'page' ? get_page_uri($o) : '';
    return isset(era_en_pages()[$uri]) ? $uri : '';
}
function era_en_p($uri) {
    $p = get_page_by_path($uri);
    return $p && $p->post_status === 'publish' ? get_permalink($p) : '';
}
add_action('template_redirect', function () {
    if (!$page = era_en_page()) return;
    $img = fn($f, $alt) => '<img src="' . ERA_IMG . $f . '" alt="' . esc_attr($alt) . '" loading="lazy">';
    $custom = esc_url(era_en_cm_url() ?: '/delivery-in-europe/');
    $materials = esc_url(era_en_p('en/materials') ?: '/delivery-in-europe/');
    $stones = [
        ['Travertine', 'octagon-top.jpg', 'Travertine table top with natural veins, seen from above', 'A limestone with a characteristic porous structure and warm colours in beige, brown and grey.', 'It suits wood, linen and earthy colours. Fluted columns and round shapes bring out the warmth of the stone.'],
        ['Carrara', 'm-carrara-top.jpg', 'Carrara marble table top seen from above', 'White or light grey marble from Tuscany with soft grey veins. Classic and timeless.', 'It suits a bright and simple room.'],
        ['Calacatta', 'm-calacatta-round.jpg', 'Round dining table in white Calacatta marble', 'White marble with clear grey veins and unique patterns.', 'The veins are stronger than in Carrara, so the table stands out more in the room.'],
        ['Calacatta Viola', 'm-viola-fluted.jpg', 'Fluted Calacatta Viola marble', 'White marble with deep violet veins.', 'The veins make the table the centre of the room.'],
    ];
    get_header(); ?>
<main>
<?php if ($page === 'en') : ?>
<section class="hero-c">
  <img src="<?php echo ERA_IMG; ?>fichi-wide.jpg" alt="Square Fichi coffee table in travertine" fetchpriority="high"><?php era_hero_video(); ?>
  <div class="in">
    <div class="brand">Handmade in natural stone, to your wishes.</div>
    <h1>Furniture in <em>marble and travertine</em></h1>
    <div class="cta"><a class="btn" href="#tables">See the tables</a><a class="btn ghost" href="<?php echo $custom; ?>">Custom made</a></div>
  </div>
</section>
<div class="tiles">
  <a class="tile" href="#dining"><?php echo $img('d-round-chairs.jpg', 'Round travertine dining table with chairs'); ?><span>Dining tables<small>Travertine and marble</small></span></a>
  <a class="tile" href="#coffee"><?php echo $img('fichi-1.jpg', 'Fichi coffee table in travertine'); ?><span>Coffee tables<small>Single tables or as a set</small></span></a>
  <a class="tile" href="<?php echo $custom; ?>"><img src="/wp-content/uploads/2022/09/45405B23-1865-41F0-AB29-688CBE28D146-1.jpg" alt="Rectangular travertine dining table" loading="lazy"><span>Custom made<small>For businesses and private homes</small></span></a>
</div>
<div class="facts">
  <div><b>Your measurements</b><span>Every table can be ordered in your size</span></div>
  <div><b>Real natural stone</b><span>Travertine, Carrara, Calacatta and Calacatta Viola</span></div>
  <div><b>Delivered in Europe</b><span>To your address in 16 countries</span></div>
  <div><b>From Copenhagen</b><span>Call or write, and we find the right table together</span></div>
</div>
<section class="band" id="tables"><div class="wrap">
  <div class="center-h"><h2>Our <em>tables</em></h2><p>Timeless classics in natural stone. Every model can also be made to your measurements.</p></div>
  <?php foreach (['dining' => ['Dining tables', 'Rectangular, round and oval dining tables in travertine and marble.', 'See all dining tables', [815, 647, 2173, 2158]], 'coffee' => ['Coffee and side tables', 'In travertine and Calacatta Viola, single tables or as a set.', 'See all coffee tables', [866, 971, 871, 335]]] as $k => $g) : ?>
  <div class="shopsec" id="<?php echo $k; ?>">
    <div class="sh"><div><h3><?php echo $g[0]; ?></h3><p><?php echo $g[1]; ?></p></div><a href="/delivery-in-europe/#<?php echo $k; ?>"><?php echo $g[2]; ?></a></div>
    <div class="era-eu-grid"><?php foreach ($g[3] as $id) era_en_card($id); ?></div>
  </div>
  <?php endforeach; ?>
  <p class="ask">Prices include 25% Danish VAT, without delivery. Open a table and choose your country to see the price delivered to your address. Call <a href="tel:+4540828260">+45 40 82 82 60</a> or write to <a href="mailto:info@erastudio.dk">info@erastudio.dk</a>.</p>
</div></section>
<section class="story" id="custom-made">
  <?php echo $img('b-carrara-room.jpg', 'Carrara marble in a bright interior'); ?>
  <div class="txt">
    <div class="kicker">Custom made</div>
    <h2>Made for your room, your hotel or <em>your restaurant</em></h2>
    <p>Have you fallen for a stone, but want it in another size or shape? We make it to your measurements and help with every detail, from the choice of stone to surface and dimensions.</p>
    <p><b>For businesses:</b> tables, worktops, washbasins and fittings for hotels, restaurants, architects and interior designers.</p>
    <p><b>For private homes:</b> a dining table made to measure, a coffee table in a particular stone or a washbasin for the bathroom.</p>
    <div class="cta"><a class="btn" href="<?php echo $custom; ?>">See custom made</a></div>
  </div>
</section>
<section class="band" id="materials"><div class="wrap">
  <div class="head"><div><div class="kicker">Materials</div><h2>Every stone is unique</h2></div><p class="lead">Natural stone is taken from the ground and can be sanded again, so it lasts for generations. <a href="<?php echo $materials; ?>">Read more about our stones</a>.</p></div>
  <div class="mats"><?php foreach ($stones as $s) echo '<div class="mat">' . $img($s[1], $s[2]) . '<h3>' . $s[0] . '</h3><p>' . $s[3] . '</p></div>'; ?></div>
</div></section>
<section class="band dark" id="projects"><div class="wrap">
  <div class="head"><div><div class="kicker">Projects</div><h2>Selected projects</h2></div><p class="lead">Some of our tables in private homes.</p></div>
  <div class="mosaic"><?php foreach ([['c-steps.jpg', 'Travertine coffee tables'], ['d-round-fluted.jpg', 'Round travertine dining table'], ['c-steps-grey.jpg', 'Coffee tables in natural stone'], ['d-carrara-cone.jpg', 'Round Carrara dining table'], ['c-round-window.jpg', 'Travertine in the living room']] as $i => $f) echo '<figure class="m' . ($i + 1) . '">' . $img($f[0], $f[1]) . '<figcaption>' . $f[1] . '</figcaption></figure>'; ?></div>
</div></section>
<section class="band" id="how"><div class="wrap">
  <div class="head"><div><div class="kicker">How it works</div><h2>How to order from abroad</h2></div><p class="lead">You always know the full price before you order. <a href="/delivery-in-europe/#terms">Read the delivery terms</a>.</p></div>
  <ol class="steps">
    <li><h3>Tell us your wishes</h3><p>Write which table you would like and where you live.</p></li>
    <li><h3>Get a total price</h3><p>You receive a written quote for the table and delivery, with the expected delivery time.</p></li>
    <li><h3>We make your table</h3><p>When you accept the quote, we make the table and agree a day for the delivery.</p></li>
    <li><h3>Delivered to you</h3><p>The table is delivered to your address.</p></li>
  </ol>
</div></section>
<?php elseif ($page === 'en/materials') : ?>
<section class="cm-biz era-en-stones">
  <div class="cm-title"><h1>Our <em>natural stone</em></h1><p class="lead">Natural stone is taken from the ground and can be sanded again, so it lasts for generations. Every slab has its own pattern, so no two tables are quite alike.</p></div>
  <?php foreach ($stones as $i => $s) : ?>
  <div class="cm-room<?php echo $i % 2 ? ' cm-flip' : ''; ?>"><div class="cm-pic"><?php echo $img($s[1], $s[2]); ?></div><div class="cm-txt"><h2><?php echo $s[0]; ?></h2><p><?php echo $s[3] . ' ' . $s[4]; ?></p></div></div>
  <?php endforeach; ?>
  <div class="cm-terms">
    <h2>Travertine or marble?</h2>
    <dl>
      <div><dt>Choose travertine</dt><dd>If you want a warm and calm table. The stone has small natural pores.</dd></div>
      <div><dt>Choose marble</dt><dd>If the veins should be the first thing you see. The stone is denser and has a cooler look.</dd></div>
      <div><dt>For everyday use</dt><dd>All our tables have a matte topcoat that protects the stone.</dd></div>
      <div><dt>Cleaning</dt><dd>A soft, damp cloth is enough. Avoid harsh or abrasive cleaning products.</dd></div>
      <div><dt>Wine, lemon and vinegar</dt><dd>Acids can leave matte marks on both marble and travertine. Wipe up spills straight away.</dd></div>
      <div><dt>Heat</dt><dd>Always use a trivet under hot pots and dishes.</dd></div>
    </dl>
    <div class="cm-end"><a class="btn" href="/delivery-in-europe/#tables">See the tables</a><p>We also work with other stones, for example Rosso Levanto. Just ask.</p></div>
  </div>
</section>
<?php endif;
    $contact = $page === 'en/contact'; ?>
<section class="band<?php echo $contact ? '' : ' stoneband'; ?>" id="forespoergsel"><div class="wrap split" style="align-items:start">
  <div>
    <?php echo $contact ? '<h1>Contact us</h1>' : '<div class="kicker">Enquiry</div><h2>Tell us what you have in mind</h2>'; ?>
    <p class="lead" style="margin-top:22px">Tell us a little about your wishes, and we will help with stone, measurements and a total price. We reply within 24 hours.</p>
    <p class="era-en-tel"><a href="tel:+4540828260">+45 40 82 82 60</a><br><a href="mailto:info@erastudio.dk">info@erastudio.dk</a></p>
    <?php if ($contact) echo '<p class="muted">ERA STUDIO is based in Copenhagen, Denmark. You are welcome to write in English or Danish.</p>'; ?>
  </div>
  <div><?php era_eu_form(true, 0, ['en' => 'forside', 'en/materials' => 'materialer', 'en/contact' => 'kontakt'][$page]); ?></div>
</div></section>
</main>
<?php get_footer(); exit;
}, 20);
/** Menu, footer and cookie box in English on the English pages. Links go to English content only. */
function era_en_chrome($h) {
    $id = era_en_id();
    $home = '/delivery-in-europe/';
    $front = era_en_p('en') ?: $home;
    $da = $id ? get_permalink($id) : (era_en_cm() ? '/specialfremstillede-moebler/' : (['travertine-dining-tables' => '/product-category/spisebord/', 'travertine-coffee-tables' => '/product-category/stuebord/', 'marble-tables' => '/shop/'][era_en_cat()] ?? ['en' => '/', 'en/materials' => '/#materialer', 'en/contact' => '/kontakt/'][era_en_page()] ?? '/levering-afhentning/'));
    $mat = ($u = era_en_p('en/materials')) ? '<a href="' . esc_url($u) . '">Materials</a>' : '';
    $contact = '<a href="' . (esc_url(era_en_p('en/contact')) ?: 'mailto:info@erastudio.dk') . '">Contact</a>';
    $cm = era_en_cm_url() ? '<a href="' . esc_url(era_en_cm_url()) . '">Custom made</a>' : '';
    $nav = '<a href="' . $home . '#dining">Dining tables</a><a href="' . $home . '#coffee">Coffee tables</a>' . $cm . $mat . '<a href="' . $home . '#how">How it works</a><a href="' . $home . '#terms">Delivery</a>' . $contact;
    // Four short columns like the Danish footer (Maria 2026-12-26). The single tables are linked from the overview pages.
    $tables = implode('', array_map('era_en_cat_link', ['travertine-dining-tables', 'travertine-coffee-tables', 'marble-tables']));
    $cols = '<div><h4>Tables</h4>' . $tables . '<a href="' . $home . '#dining">See all tables</a>' . $cm . '</div>'
        . '<div><h4>Customer service</h4><a href="#forespoergsel">Get a total price</a>' . $contact . '<a href="' . $home . '#terms">Delivery terms</a>' . $mat . '<a href="/kunde-privatlivspolitik/" hreflang="da">Privacy policy (in Danish)</a></div>'
        . '<div class="langs"><h4>Language</h4><div>' . era_sprog_links() . '</div></div>'
        . '<div><h4>Contact</h4><p>Call or write, and we find the right table together</p><a href="tel:+4540828260">+45 40 82 82 60</a><a href="mailto:info@erastudio.dk">info@erastudio.dk</a>';
    $sub = function ($re, $new) use (&$h) { $h = preg_replace_callback($re, fn($m) => is_callable($new) ? $new($m) : $new, $h, 1) ?? $h; };
    $l = era_sprog(); // the other languages are made from this one (inc/sprog.php)
    $sub('~<div class="era-aud">.*?</div>~s', '<div class="era-aud"><a href="' . esc_url($da) . '" hreflang="da" lang="da">Dansk</a><span>|</span><a href="' . esc_url($l ? era_alts()['en'] : $front) . '" hreflang="en" lang="en"' . ($l ? '' : ' aria-current="page"') . '>English</a>' . ($l ? '<span>|</span><a href="' . esc_url(era_alts()[$l] ?? '/' . $l . '/') . '" hreflang="' . $l . '" lang="' . $l . '" aria-current="page">' . era_sprogs()[$l][2] . '</a>' : '') . '<span>|</span><button type="button" class="era-land-open">Choose country</button></div>');
    $sub('~<a class="logo" href="/"~', '<a class="logo" href="' . esc_url($front) . '"');
    $sub('~<a class="biglogo" href="/"~', '<a class="biglogo" href="' . esc_url($front) . '"');
    $sub('~<nav class="nav".*?</nav>~s', '<nav class="nav" aria-label="Main menu">' . $nav . '</nav>');
    $sub('~<nav aria-label="Mobilmenu">.*?</nav>~s', '<nav aria-label="Mobile menu">' . $nav . '</nav>');
    $sub('~<a class="cartlink".*?</a>\s*<a class="btn".*?</a>~s', '<a class="btn" href="#forespoergsel">Get a total price</a>');
    $sub('~<div class="cols">.*?(<div class="era-social">.*?</div>)\s*</div>\s*</div>~s', fn($m) => '<div class="cols">' . $cols . $m[1] . '</div></div>');
    return strtr($h, [
        '© ERA STUDIO, København' => '© ERA STUDIO, Copenhagen', 'ERA STUDIO på Facebook' => 'ERA STUDIO on Facebook', 'ERA STUDIO på Instagram' => 'ERA STUDIO on Instagram',
        "'Vis billede '" => "'Show photo '", "' af '" => "' of '", 'Forrige billede' => 'Previous photo', 'Næste billede' => 'Next photo',
        '>Samtykke<' => '>Consent<', '>Detaljer<' => '>Details<', '>Om</button>' => '>About</button>', 'Denne hjemmeside bruger cookies' => 'This website uses cookies',
        'Vi bruger cookies til at få siden og webshoppen til at fungere, til at forstå hvordan siden bliver brugt, og til at vise relevante annoncer for vores borde. Du bestemmer selv, hvad du siger ja til, og du kan altid ændre dit valg.' => 'We use cookies to make the website and shop work, to understand how the website is used, and to show relevant ads for our tables. You decide what to accept, and you can always change your choice.',
        '>Nødvendige<' => '>Necessary<', 'Kurv, kasse, betaling og sikkerhed. Siden virker ikke uden.' => 'Cart, checkout, payment and security. The website does not work without them.',
        '>Statistik<' => '>Statistics<', 'Anonym måling af besøg, så vi kan gøre siden bedre (Google Analytics).' => 'Anonymous measurement of visits, so we can improve the website (Google Analytics).',
        'Måling og annoncer på Google, Facebook og Instagram.' => 'Measurement and ads on Google, Facebook and Instagram.',
        'Cookies er små tekstfiler, som gemmes i din browser. Nødvendige cookies må vi bruge uden samtykke. Alle andre cookies kræver dit ja. Dit valg gemmes i 12 måneder, og du kan ændre det når som helst via linket i vores privatlivspolitik.' => 'Cookies are small text files stored in your browser. We may use necessary cookies without consent. All other cookies require your consent. Your choice is stored for 12 months, and you can change it at any time via the link in our privacy policy.',
        'Læs mere i vores <a href="/kunde-privatlivspolitik/">privatlivspolitik</a>' => 'Read more in our <a href="/kunde-privatlivspolitik/">privacy policy (in Danish)</a>',
        'Kun nødvendige' => 'Necessary only', 'Tilpas' => 'Customise', 'Gem valg' => 'Save choices', 'Tillad alle cookies' => 'Allow all cookies',
    ]);
}

/* ---------- ERA synlighed: compare tables, image texts, old pages ---------- */
/** "180 × 90 × 75 cm" from the size of a variation or the measurements of the product, in Danish. */
function era_vis_sizes($p) {
    $out = [];
    // A table in one size can carry it as an attribute ("B:50 L:50 H:20/30/40"), which is more exact than the shipping measurements.
    $one = $p->is_type('variable') ? '' : (string) $p->get_attribute('pa_stoerrelse');
    $one = strpos($one, ',') === false ? era_en_size($one) : '';
    foreach ($one ? [[$one]] : era_en_sizes($p) as $s) {
        if (preg_match('/^Ø(\d+)(?:, height (\d+))? cm$/u', $s[0], $m)) $out[] = ['Ø' . $m[1], $m[2] ?? ''];
        elseif (preg_match('/^(\d+) × (\d+) × ([\d\/]+) cm$/u', $s[0], $m)) $out[] = [$m[1] . ' × ' . $m[2], $m[3]];
    }
    if (!$out) return '';
    $h = array_unique(array_column($out, 1));
    $a = array_values(array_unique(array_column($out, 0)));
    $last = array_pop($a);
    return ($a ? implode(', ', $a) . ' og ' : '') . $last . ' cm' . (count($h) === 1 && $h[0] !== '' ? ', højde ' . preg_replace('/, (\d+)$/', ' og $1', str_replace('/', ', ', $h[0])) . ' cm' : '');
}
/** All tables of the category side by side: name, stone, size and price come from the products, so they never go out of date. */
function era_vis_table() {
    if (!is_product_category(['spisebord', 'stuebord']) || is_paged()) return;
    $rows = '';
    foreach (wc_get_products(['category' => [get_queried_object()->slug], 'status' => 'publish', 'visibility' => 'catalog', 'limit' => 40, 'orderby' => 'title', 'order' => 'ASC']) as $p) {
        $var = $p->is_type('variable');
        $n = (float) ($var ? $p->get_variation_price('min', true) : wc_get_price_to_display($p));
        if ($n <= 0) continue;
        $from = $var && $n < (float) $p->get_variation_price('max', true) ? 'Fra ' : '';
        $rows .= '<tr><th scope="row"><a href="' . esc_url($p->get_permalink()) . '">' . esc_html($p->get_name()) . '</a></th><td>' . esc_html(era_e2_material($p->get_slug())) . '</td><td>' . esc_html(era_vis_sizes($p)) . '</td><td>' . $from . number_format($n, 0, ',', '.') . ' kr.</td></tr>';
    }
    if ($rows) echo '<section class="era-vis"><h2>Mål og priser samlet</h2><p>' . (is_product_category('spisebord') ? 'Priserne er med levering helt hjem i Danmark, undtagen på øer uden bro.' : 'Priserne på de store sofaborde er med levering helt hjem i Danmark, undtagen på øer uden bro. Til de små borde kan hjemlevering vælges til.') . ' Alle borde kan også laves i dine egne mål.</p><table><thead><tr><th scope="col">Bord</th><th scope="col">Sten</th><th scope="col">Mål</th><th scope="col">Pris</th></tr></thead><tbody>' . $rows . '</tbody></table></section>';
}
add_action('woocommerce_after_shop_loop', 'era_vis_table', 25);

/** Product images: the name of the product as the image text, so Google Images knows what the photo shows. */
add_filter('woocommerce_gallery_image_html_attachment_image_params', function ($a, $id) {
    global $product;
    if ($product instanceof WC_Product && era_is_table($product) && !era_is_en()) $a['alt'] = wp_strip_all_tags($product->get_name());
    return $a;
}, 20, 2);
add_filter('woocommerce_product_get_image', function ($html, $p) {
    return $p instanceof WC_Product && era_is_table($p) ? preg_replace('/ alt="[^"]*"/', ' alt="' . esc_attr(wp_strip_all_tags($p->get_name())) . '"', $html, 1) : $html;
}, 20, 2);

/** Pages that only redirect are not listed for Google. */
add_filter('rank_math/sitemap/entry', function ($url, $type, $o) {
    return $type === 'post' && is_object($o) && in_array($o->post_name ?? '', ['levering', 'privatlivspolitik-english'], true) ? false : $url;
}, 20, 3);
