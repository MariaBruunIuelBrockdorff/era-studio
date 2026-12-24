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
    $lev = 'inkl. levering og montering i Storkøbenhavn.';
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
        ],
        'product_cat' => [
            'spisebord' => ['Spiseborde i travertin og marmor | ERA STUDIO', 'Runde, ovale, kvadratiske og rektangulære spiseborde i travertin og marmor. Priser inkl. levering og montering i Storkøbenhavn. Laves også i dine mål.'],
            'stuebord' => ['Sofaborde i travertin og marmor | ERA STUDIO', 'Sofaborde og sideborde i travertin, Carrara og Calacatta. Priser inkl. levering og montering i Storkøbenhavn. Laves også i dine mål.'],
            'narutrsten-plader-sten-marmor' => ['Natursten i travertin og marmor | ERA STUDIO', 'Natursten i travertin og marmor til gulve, vægge og møbler. Få rådgivning og et tilbud på dit projekt hos ERA STUDIO i København.'],
            'natursten' => ['Natursten til projekter i marmor og travertin | ERA STUDIO', 'Se vores marmor og travertin til køkken, bad, gulve og møbler. Vi rådgiver fra valg af sten til det færdige resultat.'],
        ],
        'page' => [
            'specialfremstillede-moebler' => ['Spisebord på specialmål i travertin og marmor | ERA STUDIO', 'Få lavet dit bord i den sten og de mål, du ønsker. Borde, bordplader og håndvaske i marmor og travertin. Få et uforpligtende tilbud.'],
        ],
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
        'Calacatta Viola marmor' => ['calacatta-viola-sofabord', 'calacatta-viola-porro', 'calacatta-viola-fungo'],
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
        $data[$k]['brand'] = ['@type' => 'Brand', 'name' => 'ERA STUDIO'];
        $data[$k]['sku'] = $p->get_sku() ?: (string) $p->get_id();
        if ($mat = era_e2_material($p->get_slug())) $data[$k]['material'] = $mat;
        // One set of measurements is wrong for a table that is sold in several sizes.
        if ($p->is_type('variable')) unset($data[$k]['height'], $data[$k]['width'], $data[$k]['depth'], $data[$k]['weight']);
        // Without a price the offer is invalid in Google, so it is left out.
        if ($p->get_price() === '' || (float) $p->get_price() <= 0) unset($data[$k]['offers']);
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

/* ---------- Delivery by postcode ---------- */
/** 'kbh' = included, 'sj' = Zealand, 1.500 kr. extra, 'uden' = pick-up, '' = no valid postcode yet. */
function era_postcode_area($pc) {
    $pc = preg_replace('/\D/', '', (string) $pc);
    if (!preg_match('/^\d{4}$/', $pc)) return '';
    $n = (int) $pc;
    if ($n >= 1000 && $n <= 2999) return 'kbh'; // Storkøbenhavn, approved by Maria 2026-12-24
    if (($n >= 3000 && $n <= 3699) || ($n >= 4000 && $n <= 4799 && !in_array($n, [4780, 4791, 4792, 4793], true))) return 'sj'; // not Bornholm, Møn and Bogø
    return 'uden';
}
const ERA_SJ_SURCHARGE = 1500; // Maria 2026-12-24
add_filter('woocommerce_package_rates', function ($rates, $package) {
    if (!era_e2_on() || ($package['destination']['country'] ?? '') !== 'DK') return $rates;
    $area = era_postcode_area($package['destination']['postcode'] ?? '');
    if ($area === '') return $rates;
    $out = $rates;
    foreach ($rates as $id => $r) {
        if ((int) $r->get_instance_id() === 8) $out[$id]->set_label('Afhentning på vores terminal i Avedøre Holme');
        // The site's own methods: 7 = delivery, 8 = pick-up at the terminal.
        if ((int) $r->get_instance_id() === 7) {
            if ($area === 'uden') unset($out[$id]);
            if ($area === 'sj') {
                // The surcharge is the price the customer pays, VAT included.
                $taxes = wc_tax_enabled() ? WC_Tax::get_shipping_tax_rates() : [];
                $tax = $taxes ? WC_Tax::calc_inclusive_tax(ERA_SJ_SURCHARGE, $taxes) : [];
                $out[$id]->set_cost(ERA_SJ_SURCHARGE - array_sum($tax));
                $out[$id]->set_taxes($tax);
                $out[$id]->set_label('Levering, indbæring og montering på Sjælland uden for Storkøbenhavn');
            }
        }
    }
    return $out ?: $rates; // never leave the customer without a way to order
}, 20, 2);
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
        ['Er levering inkluderet i prisen?', 'Ja, i Storkøbenhavn er levering, indbæring og montering inkluderet. På resten af Sjælland koster det 1.500 kr. ekstra.'],
        ['Hvad gør jeg, hvis jeg bor på Fyn eller i Jylland?', 'Du henter bordet på vores terminal i Avedøre Holme eller arrangerer selv transport derfra. Du får besked, når bordet er klar.'],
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
