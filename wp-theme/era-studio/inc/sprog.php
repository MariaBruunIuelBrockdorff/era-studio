<?php
if (!defined('ABSPATH')) exit;

/* ===== ERA sprog (Maria 2026-12-25: "rater højt i de andre lande med deres søgeord på ders sprog") =====
 * Norwegian, Swedish, German, Dutch, French, Spanish and Italian versions of the English pages, each with its own address and the words people search for there.
 * /sv/bord/runt-matbord-travertin/ is served by the English page behind it: the request is mapped to that page, and the finished
 * page is translated with era_sprog_txt(). Photos, sizes and prices therefore always come from the shop, and there are no copies to keep up to date. */

/** Language => [index in era_sprog_txt(), locale, own name, name in the statistics, "From" in prices, thousands separator]. */
function era_sprogs() {
    return [
        'no' => [0, 'nb_NO', 'Norsk', 'norsk', 'Fra', "\u{A0}"], 'sv' => [1, 'sv_SE', 'Svenska', 'svensk', 'Från', "\u{A0}"], 'de' => [2, 'de_DE', 'Deutsch', 'tysk', 'Ab', '.'],
        'nl' => [3, 'nl_NL', 'Nederlands', 'hollandsk', 'Vanaf', '.'], 'fr' => [4, 'fr_FR', 'Français', 'fransk', 'À partir de', "\u{A0}"],
        'es' => [5, 'es_ES', 'Español', 'spansk', 'Desde', '.'], 'it' => [6, 'it_IT', 'Italiano', 'italiensk', 'Da', '.'],
    ];
}

/** English path => path per language. The last part of a table's address holds the words people search for. */
function era_sprog_paths() {
    static $out = null;
    if ($out) return $out;
    $out = [
        '/en/' => ['/no/', '/sv/', '/de/', '/nl/', '/fr/', '/es/', '/it/'],
        '/en/materials/' => ['/no/materialer/', '/sv/material/', '/de/materialien/', '/nl/materialen/', '/fr/materiaux/', '/es/materiales/', '/it/materiali/'],
        '/en/contact/' => ['/no/kontakt/', '/sv/kontakt/', '/de/kontakt/', '/nl/contact/', '/fr/contact/', '/es/contacto/', '/it/contatti/'],
        '/delivery-in-europe/' => ['/no/bord/', '/sv/bord/', '/de/tische/', '/nl/tafels/', '/fr/tables/', '/es/mesas/', '/it/tavoli/'],
        '/delivery-in-europe/custom-made-stone-furniture/' => ['/no/bord-etter-mal/', '/sv/mattbestallda-bord/', '/de/tische-nach-mass/', '/nl/tafels-op-maat/', '/fr/tables-sur-mesure/', '/es/mesas-a-medida/', '/it/tavoli-su-misura/'],
    ];
    foreach ([
        'travertine-dining-tables' => ['spisebord-travertin', 'matbord-travertin', 'esstisch-travertin', 'eettafel-travertin', 'table-a-manger-travertin', 'mesa-comedor-travertino', 'tavolo-travertino'],
        'travertine-coffee-tables' => ['sofabord-travertin', 'soffbord-travertin', 'couchtisch-travertin', 'salontafel-travertin', 'table-basse-travertin', 'mesa-centro-travertino', 'tavolino-travertino'],
        'marble-tables' => ['marmorbord', 'marmorbord', 'marmortisch', 'marmeren-tafel', 'table-marbre', 'mesa-marmol', 'tavolo-marmo'],
        'round-travertine-dining-table' => ['rundt-spisebord-travertin', 'runt-matbord-travertin', 'esstisch-travertin-rund', 'eettafel-travertin-rond', 'table-a-manger-travertin-ronde', 'mesa-comedor-travertino-redonda', 'tavolo-travertino-rotondo'],
        'round-carrara-marble-dining-table' => ['rundt-spisebord-marmor', 'runt-matbord-marmor', 'marmortisch-rund', 'eettafel-marmer-rond', 'table-a-manger-marbre-ronde', 'mesa-comedor-marmol-redonda', 'tavolo-marmo-rotondo'],
        'rectangular-travertine-dining-table' => ['rektangulaert-spisebord-travertin', 'rektangulart-matbord-travertin', 'esstisch-travertin-rechteckig', 'eettafel-travertin-rechthoekig', 'table-a-manger-travertin-rectangulaire', 'mesa-comedor-travertino-rectangular', 'tavolo-travertino-rettangolare'],
        'long-travertine-dining-table' => ['langt-spisebord-travertin', 'langt-matbord-travertin', 'esstisch-travertin-lang', 'eettafel-travertin-lang', 'grande-table-a-manger-travertin', 'mesa-comedor-travertino-larga', 'tavolo-travertino-lungo'],
        'oval-travertine-dining-table' => ['ovalt-spisebord-travertin', 'ovalt-matbord-travertin', 'esstisch-travertin-oval', 'eettafel-travertin-ovaal', 'table-a-manger-travertin-ovale', 'mesa-comedor-travertino-ovalada', 'tavolo-travertino-ovale'],
        'oval-travertine-dining-table-200-cm' => ['ovalt-spisebord-travertin-200-cm', 'ovalt-matbord-travertin-200-cm', 'esstisch-travertin-oval-200-cm', 'eettafel-travertin-ovaal-200-cm', 'table-a-manger-travertin-ovale-200-cm', 'mesa-comedor-travertino-ovalada-200-cm', 'tavolo-travertino-ovale-200-cm'],
        'square-travertine-dining-table' => ['kvadratisk-spisebord-travertin', 'kvadratiskt-matbord-travertin', 'esstisch-travertin-quadratisch', 'eettafel-travertin-vierkant', 'table-a-manger-travertin-carree', 'mesa-comedor-travertino-cuadrada', 'tavolo-travertino-quadrato'],
        'square-travertine-coffee-table' => ['firkantet-sofabord-travertin', 'fyrkantigt-soffbord-travertin', 'couchtisch-travertin-quadratisch', 'salontafel-travertin-vierkant', 'table-basse-travertin-carree', 'mesa-centro-travertino-cuadrada', 'tavolino-travertino-quadrato'],
        'round-travertine-coffee-table' => ['rundt-sofabord-travertin', 'runt-soffbord-travertin', 'couchtisch-travertin-rund', 'salontafel-travertin-rond', 'table-basse-travertin-ronde', 'mesa-centro-travertino-redonda', 'tavolino-travertino-rotondo'],
        'set-of-three-travertine-coffee-tables' => ['tre-sofabord-travertin', 'tre-soffbord-travertin', 'couchtisch-travertin-set', 'salontafel-travertin-set', 'tables-basses-travertin-ensemble', 'mesas-centro-travertino-conjunto', 'tavolini-travertino-set'],
        'square-calacatta-viola-coffee-table' => ['firkantet-sofabord-marmor', 'fyrkantigt-soffbord-marmor', 'couchtisch-marmor-quadratisch', 'salontafel-marmer-vierkant', 'table-basse-marbre-carree', 'mesa-centro-marmol-cuadrada', 'tavolino-marmo-quadrato'],
        'round-calacatta-viola-side-table' => ['rundt-sidebord-marmor', 'runt-sidobord-marmor', 'beistelltisch-marmor-rund', 'bijzettafel-marmer-rond', 'table-d-appoint-marbre-ronde', 'mesa-auxiliar-marmol-redonda', 'tavolino-marmo-rotondo'],
    ] as $en => $s) $out["/delivery-in-europe/$en/"] = ["/no/bord/$s[0]/", "/sv/bord/$s[1]/", "/de/tische/$s[2]/", "/nl/tafels/$s[3]/", "/fr/tables/$s[4]/", "/es/mesas/$s[5]/", "/it/tavoli/$s[6]/"];
    return $out;
}

/** The language of the page being shown, for example 'sv', or '' on the Danish and English pages. */
function era_sprog() { return $GLOBALS['era_sprog'] ?? ''; }
function era_sprog_cur() { return era_sprog() ?: (era_is_en() ? 'en' : 'da'); }

/** Runs before WordPress reads the address. The page cache has already stored the real one, so every language is cached by itself. */
(function () {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (!preg_match('~^/(' . implode('|', array_keys(era_sprogs())) . ')(?:/[^?]*)?(?=\?|$)~', $uri, $m) || is_admin()) return;
    $i = era_sprogs()[$m[1]][0];
    $q = substr($uri, strlen($m[0]));
    foreach (era_sprog_paths() as $en => $p) {
        if ($p[$i] === $m[0]) {
            $GLOBALS['era_sprog'] = $m[1];
            $_SERVER['REQUEST_URI'] = $en . $q;
            return;
        }
        if ($p[$i] === $m[0] . '/') { // without the last slash
            add_action('init', function () use ($p, $i, $q) { wp_safe_redirect(home_url($p[$i]) . $q, 301); exit; }, 0);
            return;
        }
    }
})();

/** Addresses of the current page in every language: ['da' => url, 'en' => url, 'no' => url, ...]. */
function era_alts() {
    $out = [];
    if (is_page(['delivery-in-europe', 'levering-afhentning'])) $out = ['da' => home_url('/levering-afhentning/'), 'en' => home_url('/delivery-in-europe/')];
    elseif (is_front_page() || era_en_page() === 'en') $out = ['da' => home_url('/'), 'en' => era_en_p('en')];
    elseif (is_page('kontakt') || era_en_page() === 'en/contact') $out = ['da' => home_url('/kontakt/'), 'en' => era_en_p('en/contact')];
    elseif (era_en_cat()) $out = ['en' => era_en_p('delivery-in-europe/' . era_en_cat())];
    elseif (era_en_page() === 'en/materials') $out = ['en' => era_en_p('en/materials')];
    elseif (is_page('specialfremstillede-moebler') || era_en_cm()) $out = ['da' => home_url('/specialfremstillede-moebler/'), 'en' => era_en_cm_url()];
    elseif ($id = era_en_id() ?: (is_product() ? get_queried_object_id() : 0)) $out = ['da' => get_permalink($id), 'en' => era_en_url($id)];
    if (empty($out['en'])) return [];
    $p = era_sprog_paths()[wp_parse_url($out['en'], PHP_URL_PATH)] ?? null;
    if ($p) foreach (era_sprogs() as $l => $s) $out[$l] = home_url($p[$s[0]]);
    return $out;
}
/** Links to the current page in the other languages, for the footer. */
function era_sprog_links() {
    $n = ['da' => 'Dansk', 'en' => 'English'] + array_map(fn($s) => $s[2], era_sprogs());
    $out = '';
    foreach (era_alts() as $l => $u) if ($l !== era_sprog_cur()) $out .= '<a href="' . esc_url($u) . '" hreflang="' . $l . '" lang="' . $l . '">' . $n[$l] . '</a>';
    return $out;
}

/** One text in the given language. A text without a translation is returned as it is. */
function era_sprog_tr($s, $lang = null) {
    $lang ??= era_sprog();
    if (!isset(era_sprogs()[$lang])) return $s;
    $i = era_sprogs()[$lang][0];
    $t = era_sprog_txt();
    if (isset($t[$s])) return $t[$s][$i];
    [, , , , $from, $sep] = era_sprogs()[$lang];
    $price = fn($m) => ($m[1] ? ($m[1] === 'From ' ? $from : mb_strtolower($from)) . ' ' : '') . str_replace(',', $sep, $m[2]) . "\u{A0}DKK";
    if (preg_match('/^(From |from )?DKK ([\d,]+)$/', $s, $m)) return $price($m);
    if (preg_match('/^(.+), ((?:from )?DKK [\d,]+) incl\. Danish VAT\. (.+)$/', $s, $m)) return era_sprog_tr($m[1], $lang) . ', ' . era_sprog_tr($m[2], $lang) . ' ' . $t['incl. Danish VAT'][$i] . (substr($t['incl. Danish VAT'][$i], -1) === '.' ? ' ' : '. ') . era_sprog_tr($m[3], $lang);
    if (preg_match('/^(.+), photo (\d+)$/', $s, $m)) return era_sprog_tr($m[1], $lang) . ', ' . $t['photo'][$i] . ' ' . $m[2];
    if (preg_match('/^(.+) \| ERA STUDIO$/', $s, $m)) return era_sprog_tr($m[1], $lang) . ' | ERA STUDIO';
    for ($o = 0; $o = strpos($s, '. ', $o); $o++) if (isset($t[$a = substr($s, 0, $o + 1)], $t[$b = substr($s, $o + 2)])) return $t[$a][$i] . ' ' . $t[$b][$i]; // two texts after each other
    if (preg_match('/^Ø[\d\/]+, height [\d\/]+ cm$/u', $s)) return str_replace('height', $t['height'][$i], $s);
    return $s;
}
/** An internal address: English page => the same page in the current language, with its #part. */
function era_sprog_href($u) {
    if (!preg_match('~^(' . preg_quote(home_url(), '~') . ')?(/[^#?]*)(.*)$~', $u, $m)) return $u;
    $p = era_sprog_paths()[$m[2]] ?? null;
    return $p ? $m[1] . $p[era_sprogs()[era_sprog()][0]] . $m[3] : $u;
}

add_action('template_redirect', function () {
    if (era_sprog() && !era_is_en()) { // the English page behind it is missing
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        $GLOBALS['era_sprog'] = '';
    }
    if (era_sprog()) ob_start('era_sprog_out'); // outside the English menu and footer, so they are translated too
}, 0);

/** The finished English page in, the translated page out. */
function era_sprog_out($h) {
    $lang = era_sprog();
    [$i, $locale, $name, $stat] = era_sprogs()[$lang];
    $txt = era_sprog_txt();
    // Sentences with a word in italics, where the order or the ending of the words differs.
    $html = [];
    foreach ($txt as $k => $v) if (strpos($k, '<') !== false) $html[$k] = $v[$i];
    $h = strtr($h, $html);
    $parts = preg_split('~(<dialog class="era-land".*?</dialog>\s*<script.*?</script>|<script\b.*?</script>|<style\b.*?</style>|<!--.*?-->|<[^>]*>)~s', $h, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!$parts) return $h;
    $tr = function ($s) use ($lang) {
        $d = trim(preg_replace('/\s+/', ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ' ');
        $n = $d === '' ? $d : era_sprog_tr($d, $lang);
        return $n === $d ? $s : (preg_match('/^\s/', $s) ? ' ' : '') . esc_html($n) . (preg_match('/\s$/', $s) ? ' ' : '');
    };
    $js = [];
    foreach (['Thank you for your enquiry.', 'We have received it and will reply within 24 hours.', 'If it is urgent, call', 'Sending …', 'Your enquiry was not sent. Your details are still here. Please try again, or call +45 40 82 82 60.', 'One of the files is over 10 MB. Please choose a smaller file, or send it to info@erastudio.dk afterwards.', 'Previous photo', 'Next photo'] as $k) $js[$k] = $txt[$k][$i];
    foreach (['Show photo ', ' of '] as $k) $js["'$k'"] = "'" . $txt[$k][$i] . "'";
    foreach ($parts as $n => $p) {
        if ($n % 2 === 0) { // text
            if (trim($p) !== '') $parts[$n] = $tr($p);
        } elseif (strncmp($p, '<script', 7) === 0) {
            if (strpos($p, 'application/ld+json') !== false) {
                $parts[$n] = preg_replace_callback('~^(<script[^>]*>)(.*)(</script>)$~s', function ($m) use ($lang) {
                    $d = json_decode($m[2], true);
                    if (!is_array($d)) return $m[0];
                    array_walk_recursive($d, function (&$v, $k) use ($lang) {
                        if (is_string($v)) $v = $k === 'inLanguage' ? $lang : (strpos($v, home_url()) === 0 ? era_sprog_href($v) : era_sprog_tr($v, $lang));
                    });
                    return $m[1] . wp_json_encode($d, JSON_UNESCAPED_SLASHES) . $m[3];
                }, $p) ?? $p;
            } elseif (strpos($p, 'src=') === false || strpos($p, 'var ENG') !== false) {
                $parts[$n] = preg_replace_callback('/var name=(".*?"),/', fn($m) => 'var name=' . wp_json_encode(era_sprog_tr(json_decode($m[1]), $lang)) . ',', strtr($p, $js)) ?? $p;
            }
        } elseif (preg_match('~^<(?:html|meta|link|a|img|input|textarea|select|nav|button|div|section|form|iframe)\b~', $p)) {
            if (strncmp($p, '<html', 5) === 0) $p = preg_replace('/ lang="[^"]*"/', ' lang="' . $lang . '"', $p);
            if (strpos($p, 'og:locale"') !== false) $p = str_replace('da_DK', $locale, $p);
            // Links to other languages (hreflang) already have the right address.
            if (strpos($p, 'hreflang') === false && preg_match('~^<a\b|rel="canonical"|og:url~', $p)) $p = preg_replace_callback('/ (href|content)="([^"]*)"/', fn($m) => ' ' . $m[1] . '="' . esc_url(era_sprog_href($m[2])) . '"', $p);
            $p = preg_replace_callback('/ (alt|aria-label|placeholder|title|content|data-size|data-price)="([^"]+)"/', function ($m) use ($tr) { return ' ' . $m[1] . '="' . trim($tr($m[2])) . '"'; }, $p);
            $p = strtr($p, ['data-place="engelsk ' => 'data-place="' . $stat . ' ', 'name="sprog" value="en"' => 'name="sprog" value="' . $lang . '"']);
            $parts[$n] = $p;
        }
    }
    return implode('', $parts);
}

/* Own sitemap for the translated pages, linked from Rank Math's sitemap index. */
add_filter('rank_math/sitemap/index', fn($xml) => $xml . '<sitemap><loc>' . esc_url(home_url('/sitemap-sprog.xml')) . '</loc></sitemap>' . "\n");
add_action('init', function () {
    if (strtok($_SERVER['REQUEST_URI'] ?? '', '?') !== '/sitemap-sprog.xml') return;
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (era_sprog_paths() as $en => $p) {
        $page = get_page_by_path(trim($en, '/'));
        if ($page && $page->post_status === 'publish') foreach ($p as $u) echo '<url><loc>' . esc_url(home_url($u)) . "</loc></url>\n";
    }
    echo '</urlset>';
    exit;
}, 20);
