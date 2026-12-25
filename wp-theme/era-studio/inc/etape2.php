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
            'levering-afhentning' => ['Levering af stenborde i Danmark og Europa | ERA STUDIO', 'Levering og montering er inkluderet i Storkøbenhavn. Vi leverer også til en terminal nær dig i 16 andre lande. Få en samlet pris.'],
            'delivery-in-europe' => ['Travertine and marble tables delivered in Europe | ERA STUDIO', 'Dining and coffee tables in travertine and marble from Copenhagen, also made to measure. Delivered to a terminal near you in 16 European countries.'],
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
        ['Leverer I til andre lande?', 'Ja, vi leverer til en terminal nær dig i Norge, Sverige, Finland, Tyskland, Holland, Belgien, Luxembourg, Frankrig, Østrig, Italien, Spanien, Portugal, Irland, Polen, Slovakiet og Slovenien. Du får en samlet pris for bord og levering, før du bestiller. Transporten fra terminalen og hjem til dig sørger du selv for.'],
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
 * Danish: section on /levering-afhentning/. English: /delivery-in-europe/. Delivery goes to a terminal near the customer,
 * and the customer gets one total price before ordering, until there are fixed freight prices. */
function era_eu_countries() { // code => [Danish, English]
    return [
        'NO' => ['Norge', 'Norway'], 'SE' => ['Sverige', 'Sweden'], 'FI' => ['Finland', 'Finland'], 'DE' => ['Tyskland', 'Germany'],
        'NL' => ['Holland', 'Netherlands'], 'BE' => ['Belgien', 'Belgium'], 'LU' => ['Luxembourg', 'Luxembourg'], 'FR' => ['Frankrig', 'France'],
        'AT' => ['Østrig', 'Austria'], 'IT' => ['Italien', 'Italy'], 'ES' => ['Spanien', 'Spain'], 'PT' => ['Portugal', 'Portugal'],
        'IE' => ['Irland', 'Ireland'], 'PL' => ['Polen', 'Poland'], 'SK' => ['Slovakiet', 'Slovakia'], 'SI' => ['Slovenien', 'Slovenia'],
    ];
}
/** Tables shown on the English page: product ID => English name. */
function era_eu_tables() {
    return [
        647 => 'Round travertine dining table', 2158 => 'Round Carrara marble dining table', 815 => 'Rectangular travertine dining table', 2173 => 'Oval travertine dining table',
        866 => 'Square travertine coffee table', 971 => 'Round travertine coffee table', 871 => 'Set of three travertine coffee tables', 243 => 'Calacatta Viola coffee table',
    ];
}
function era_eu_form($en) {
    $t = fn($da, $e) => $en ? $e : $da;
    if (!empty($_GET['sendt'])) {
        echo '<div class="ok" role="status">' . $t('<b>Tak for din forespørgsel.</b> Vi har modtaget den og svarer dig inden for 24 timer.', '<b>Thank you for your enquiry.</b> We have received it and will reply within 24 hours.') . '</div>';
        return;
    } ?>
<form class="form era-lead-form" data-lang="<?php echo $en ? 'en' : 'da'; ?>" data-place="europa" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="era_request"><input type="hidden" name="kort" value="1"><input type="hidden" name="t" value=""><input type="hidden" name="kilde" value="">
  <input type="hidden" name="fra_produkt" value=""><input type="hidden" name="sprog" value="<?php echo $en ? 'en' : 'da'; ?>">
  <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="err full" role="alert"<?php echo empty($_GET['fejl']) ? ' hidden' : ''; ?>><?php echo $t('Forespørgslen blev ikke sendt. Udfyld navn, e-mail og hvad du ønsker, eller ring på +45 40 82 82 60.', 'Your enquiry was not sent. Please fill in your name, e-mail and what you would like, or call +45 40 82 82 60.'); ?></div>
  <div><label for="eu-navn"><?php echo $t('Navn', 'Name'); ?></label><input id="eu-navn" name="navn" required autocomplete="name"></div>
  <div><label for="eu-mail"><?php echo $t('E-mail', 'E-mail'); ?></label><input id="eu-mail" name="email" type="email" required autocomplete="email" inputmode="email"></div>
  <div><label for="eu-land"><?php echo $t('Land', 'Country'); ?></label><select id="eu-land" name="land" required><option value=""><?php echo $t('Vælg land', 'Choose country'); ?></option><?php foreach (era_eu_countries() as $c) echo '<option value="' . esc_attr($c[0]) . '">' . esc_html($c[$en ? 1 : 0]) . '</option>'; ?></select></div>
  <div><label for="eu-by"><?php echo $t('Postnummer og by', 'Postcode and city'); ?></label><input id="eu-by" name="by" required></div>
  <div class="full"><label for="eu-besked"><?php echo $t('Hvilket bord ønsker du?', 'Which table would you like?'); ?></label><textarea id="eu-besked" name="besked" rows="4" maxlength="5000" required placeholder="<?php echo $t('Fx rundt spisebord i travertin, Ø130 cm', 'For example a round travertine dining table, Ø130 cm'); ?>"></textarea></div>
  <div><label for="eu-tlf"><?php echo $t('Telefon', 'Phone'); ?> <span class="opt">(<?php echo $t('valgfrit', 'optional'); ?>)</span></label><input id="eu-tlf" name="telefon" type="tel" autocomplete="tel"></div>
  <div><label for="eu-fil"><?php echo $t('Inspirationsbillede', 'Inspiration photo'); ?> <span class="opt">(<?php echo $t('valgfrit', 'optional'); ?>)</span></label><input id="eu-fil" name="filer[]" type="file" multiple accept="image/*,.pdf,.dwg"></div>
  <div class="full"><button class="btn era-send" type="submit"><?php echo $t('Få en samlet pris', 'Get a total price'); ?></button>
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
<p class="lead">ERA STUDIO makes tables in travertine and marble, in our sizes or yours. We deliver to a freight terminal near you, and you get one total price before you order.</p>
<p class="era-eu-cta"><a class="btn" href="#forespoergsel">Get a total price</a> <span>or call <a href="tel:+4540828260">+45 40 82 82 60</a></span></p>
<h2>Our tables</h2>
<div class="era-eu-grid"><?php foreach (era_eu_tables() as $id => $name) :
        $p = wc_get_product($id);
        if (!$p || $p->get_status() !== 'publish') continue;
        $var = $p->is_type('variable');
        $price = (float) ($var ? $p->get_variation_price('min', true) : wc_get_price_to_display($p)); ?>
  <div class="era-eu-item"><a href="<?php echo esc_url($p->get_permalink()); ?>" hreflang="da"><?php echo $p->get_image('woocommerce_single', ['alt' => $name, 'loading' => 'lazy']); ?></a><b><?php echo esc_html($name); ?></b><?php if ($price > 0) echo '<span>' . ($var ? 'From ' : '') . 'DKK ' . number_format($price, 0, '.', ',') . '</span>'; ?><a class="era-eu-pick" href="#forespoergsel" data-era-pick="<?php echo esc_attr($name); ?>">Get a total price</a></div>
<?php endforeach; ?></div>
<p class="hint">Prices include 25% Danish VAT. Delivery to your country is not included. The product pages are in Danish.</p>
<h2>How it works</h2>
<ol><li>Tell us which table you would like and where you live.</li><li>We send you a written quote with the total price for the table and delivery to a terminal near you, and the expected delivery time.</li><li>When you accept the quote, we make your table and tell you when it is ready at the terminal.</li><li>You collect the table, or your own haulier brings it home to you.</li></ol>
<h2>Countries</h2>
<p>We deliver to <?php echo esc_html($names); ?>. We also deliver in Denmark.</p>
<h2>Delivery terms</h2>
<ul><li>Transport from the terminal to your home is not included. Tables in stone are heavy, often 150-250 kg for a dining table, so you will need a haulier with a tail lift or enough people to lift it.</li>
<li>We are responsible for the table until you, or a haulier you have found and hired yourself, receive it at the terminal. From then on the responsibility is yours.</li>
<li>Check the table at the terminal and write any damage on the delivery note before you take it.</li>
<li>Norway is outside the EU. You pay Norwegian VAT and any customs clearance fees on import.</li>
<li>Tables from our standard range can be returned within 14 days if you buy as a private customer. You arrange and pay for the return. This does not apply to tables made to your own measurements or wishes.</li>
<li>Your mandatory consumer rights in the country where you live always apply.</li></ul>
<section id="forespoergsel"><h2>Get a total price</h2><?php era_eu_form(true); ?></section>
<?php else : ?>
<p>Vi leverer til en terminal nær dig i <?php echo esc_html($names); ?>.</p>
<ul><li>Du får et skriftligt tilbud med den samlede pris for bord og levering til terminalen, og hvor lang tid det tager.</li>
<li>Transporten fra terminalen og hjem til dig er ikke inkluderet. Du henter selv bordet eller finder en fragtmand. Et spisebord vejer ofte 150-250 kg.</li>
<li>Ansvaret for bordet går over til dig, når du eller en fragtmand, du selv har fundet og hyret, modtager det på terminalen.</li>
<li>Bor du i Norge, betaler du norsk moms og eventuelle gebyrer for fortoldning ved importen.</li></ul>
<section id="forespoergsel"><h3>Få en samlet pris</h3><?php era_eu_form(false); ?></section>
<?php endif; ?>
<script>document.addEventListener('click',function(e){var a=e.target.closest('[data-era-pick]'),b=document.getElementById('eu-besked');if(a&&b)b.value=a.dataset.eraPick;});</script>
<?php return preg_replace('/>\s*\n\s*</', '><', ob_get_clean()); // no blank lines, so wpautop adds nothing
});
/** The English page is marked as English, for browsers and Google. */
add_filter('language_attributes', fn($o) => is_page('delivery-in-europe') ? 'lang="en"' : $o, 99);
add_action('wp_head', function () {
    if (!is_page(['delivery-in-europe', 'levering-afhentning'])) return;
    echo '<link rel="alternate" hreflang="da" href="' . esc_url(home_url('/levering-afhentning/')) . '"><link rel="alternate" hreflang="en" href="' . esc_url(home_url('/delivery-in-europe/')) . '">' . "\n";
});
/** Cart and checkout: customers in the 16 countries are told how to get a price instead of a dead end. */
function era_eu_no_shipping($html) {
    $cc = WC()->customer ? WC()->customer->get_shipping_country() : '';
    $c = era_eu_countries()[$cc] ?? null;
    if (!$c) return $html;
    return '<span class="era-eu-note">Vi leverer til en terminal nær dig i ' . esc_html($c[0]) . '. <a href="' . esc_url(home_url('/levering-afhentning/#europa')) . '">Få en samlet pris for bord og levering</a>.<br><span lang="en">We deliver to a terminal near you in ' . esc_html($c[1]) . '. <a href="' . esc_url(home_url('/delivery-in-europe/#forespoergsel')) . '">Get a total price for table and delivery</a>.</span></span>';
}
add_filter('woocommerce_no_shipping_available_html', 'era_eu_no_shipping');
add_filter('woocommerce_cart_no_shipping_available_html', 'era_eu_no_shipping');
