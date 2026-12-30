<?php
/**
 * Project request form ("Start et projekt").
 * Every request is saved in WordPress (Forespørgsler in the admin menu) AND mailed to info@erastudio.dk,
 * so nothing is lost even if a mail fails.
 */
if (!defined('ABSPATH')) exit;

const ERA_REQ_TO = 'info@erastudio.dk';

add_action('init', function () {
    register_post_type('era_request', [
        'labels' => ['name' => 'Forespørgsler', 'singular_name' => 'Forespørgsel'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-email-alt',
        'supports' => ['title', 'editor'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
});

/* ---------- Kort formular (Maria 2026-12-24). ---------- */
function era_lead_live() { return true; } // Maria godkendte 2026-12-24
function era_lead_show() { return era_lead_live() || current_user_can('manage_options'); }

add_action('admin_post_nopriv_era_request', 'era_handle_request');
add_action('admin_post_era_request', 'era_handle_request');

/** Answers JSON to the script on the page, and redirects when the form is sent without JavaScript. */
function era_request_answer($ok, $msg, $extra = []) {
    if (!empty($_POST['ajax'])) {
        nocache_headers();
        wp_send_json(['ok' => $ok, 'msg' => $msg] + $extra, $ok ? 200 : 422);
    }
    $back = wp_get_referer() ?: home_url('/specialfremstillede-moebler/');
    $back = preg_replace('/#.*$/', '', remove_query_arg(['sendt', 'fejl'], $back));
    wp_safe_redirect(add_query_arg($ok ? 'sendt' : 'fejl', '1', $back) . '#forespoergsel');
    exit;
}

/**
 * No nonce here on purpose: the page is cached (W3TC), so a visitor could get an expired one and lose the enquiry.
 * The form does nothing for a logged-in user that needs protecting. Spam is handled by honeypot, time and rate limit.
 */
function era_handle_request() {
    $f = fn($k) => is_string($_POST[$k] ?? null) ? sanitize_text_field(wp_unslash($_POST[$k])) : '';
    $navn = $f('navn');
    $email = sanitize_email($f('email'));
    $telefon = $f('telefon');
    $opkald = !empty($_POST['opkald']);
    $besked = is_string($_POST['besked'] ?? null) ? sanitize_textarea_field(wp_unslash($_POST['besked'])) : '';
    $lang = $f('sprog') === 'en' || isset(era_sprogs()[$f('sprog')]) ? $f('sprog') : 'da';
    $en = $lang !== 'da';
    if ($navn === '') era_request_answer(false, $en ? era_sprog_tr('Please enter your name.', $lang) : 'Skriv venligst dit navn.', ['felt' => 'navn']);
    if (!is_email($email)) era_request_answer(false, $en ? era_sprog_tr('Please check your e-mail address.', $lang) : 'Tjek venligst din e-mailadresse.', ['felt' => 'email']);
    if (!empty($_POST['kort']) && $besked === '') era_request_answer(false, $en ? era_sprog_tr('Please tell us briefly what you would like.', $lang) : 'Skriv kort, hvad du ønsker.', ['felt' => 'besked']);
    if ($opkald && $telefon === '') era_request_answer(false, $en ? era_sprog_tr('Please enter your phone number so we can call you.', $lang) : 'Skriv dit telefonnummer, så vi kan ringe til dig.', ['felt' => 'telefon']);

    $rk = 'era_req_rl_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $sent = (int) get_transient($rk);
    if ($sent >= 8) era_request_answer(false, $en ? era_sprog_tr('We have already received several enquiries from you. Please call +45 40 82 82 60 if it is urgent.', $lang) : 'Vi har allerede modtaget flere forespørgsler fra dig. Ring på +45 40 82 82 60, hvis det haster.');

    // Suspected spam is kept and marked, never silently thrown away: autofill can trip the trap too.
    $t = (int) ($_POST['t'] ?? 0);
    $spam = !empty($_POST['website']) || ($t && $t < 3);

    $produkter = array_filter(array_map(fn($v) => is_string($v) ? sanitize_text_field(wp_unslash($v)) : '', (array) ($_POST['produkt'] ?? [])));
    $rows = [
        'Vil gerne ringes op' => $opkald ? 'Ja' : '',
        'Fra produktsiden' => $f('fra_produkt'),
        'Kundetype' => $f('kundetype'),
        'Produkt' => implode(', ', $produkter),
        'Sten' => $f('sten'),
        'Mål' => $f('maal'),
        'Antal' => $f('antal'),
        'Tidshorisont' => $f('tidshorisont'),
        'Budget' => $f('budget'),
        'Land' => $f('land'),
        'Cirkapris leveret, vist til kunden' => $f('vist_pris'),
        'By / adresse' => $f('by'),
        'Navn' => $navn,
        'Virksomhed' => $f('firma'),
        'E-mail' => $email,
        'Telefon' => $telefon,
        'Fandt os via (kundens svar)' => $f('fandt_os'),
        'Kilde (kun ved cookie-ja)' => $f('kilde'),
    ];
    $body = '';
    foreach ($rows as $k => $v) if ($v !== '') $body .= "$k: $v\n";
    $body .= "\nBesked:\n$besked\n";

    // Save first. Files and mail come after, so a problem there never costs the enquiry.
    $title = ($spam ? '[Spam?] ' : '') . 'Forespørgsel fra ' . $navn . ($rows['Virksomhed'] ? ' (' . $rows['Virksomhed'] . ')' : '');
    $id = wp_insert_post(wp_slash(['post_type' => 'era_request', 'post_status' => 'private', 'post_title' => $title, 'post_content' => $body]));

    [$files, $links, $skipped] = era_request_files();
    if ($links) $body .= "\nFiler:\n" . implode("\n", $links) . "\n";
    if ($skipped) $body .= "\nKunne ikke modtages (for stor eller forkert type): " . implode(', ', $skipped) . "\n";
    if ($id && ($links || $skipped)) wp_update_post(wp_slash(['ID' => $id, 'post_content' => $body]));

    $mailed = false;
    if (!$spam) {
        $from = str_replace(['<', '>', '"', ','], '', $navn);
        $mailed = wp_mail(ERA_REQ_TO, 'Ny forespørgsel: ' . $title, $body . ($id ? "\nNår du har svaret kunden, så tryk her:\n" . era_flow_url($id) . "\n" : ''), ['Reply-To: ' . $from . ' <' . $email . '>'], $files);
    }
    if ($id) update_post_meta($id, '_era_mail', $spam ? 'spam' : ($mailed ? 'ok' : 'fejl'));
    if ($id && !$spam) era_flow_start($id, $navn, $email, $lang, $opkald);
    if ($id && !$spam) do_action('era_flow_start', $id); // inc/crm.php listens here
    if (!$id && !$mailed) era_request_answer(false, $en ? era_sprog_tr('Your enquiry could not be sent right now. Please call +45 40 82 82 60 or write to info@erastudio.dk.', $lang) : 'Din forespørgsel kunne ikke sendes lige nu. Ring på +45 40 82 82 60, eller skriv til info@erastudio.dk.');

    set_transient($rk, $sent + 1, HOUR_IN_SECONDS);
    era_request_answer(true, $skipped ? ($en ? era_sprog_tr('We have received your enquiry, but not all files came through. Please send them to info@erastudio.dk.', $lang) : 'Vi har modtaget din forespørgsel, men ikke alle filer kom med. Send dem gerne til info@erastudio.dk.') : '', ['lead' => !$spam]);
}

/** Images, PDF, DWG. Max 5 files, 10 MB each. Random file names, because drawings can show a customer's home. */
function era_request_files() {
    $files = $links = $skipped = [];
    $in = $_FILES['filer'] ?? null;
    if (!$in || !is_array($in['name'])) return [$files, $links, $skipped];
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $allowed = ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic', 'pdf' => 'application/pdf', 'dwg' => 'application/acad'];
    foreach ($in['name'] as $i => $name) {
        if ($in['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($i >= 5 || $in['error'][$i] !== UPLOAD_ERR_OK || $in['size'][$i] > 10 * MB_IN_BYTES) { $skipped[] = sanitize_file_name($name); continue; }
        $one = ['name' => $name, 'type' => $in['type'][$i], 'tmp_name' => $in['tmp_name'][$i], 'error' => 0, 'size' => $in['size'][$i]];
        $up = wp_handle_upload($one, ['test_form' => false, 'mimes' => $allowed, 'unique_filename_callback' => fn($dir, $n, $ext) => 'forespoergsel-' . bin2hex(random_bytes(12)) . strtolower($ext)]);
        if (!empty($up['file'])) { $files[] = $up['file']; $links[] = $up['url']; } else { $skipped[] = sanitize_file_name($name); }
    }
    return [$files, $links, $skipped];
}

/** Admin list: show whether the notification mail went out, so an enquiry is never missed. */
add_filter('manage_era_request_posts_columns', fn($c) => $c + ['era_mail' => 'Mail til info@']);
add_action('manage_era_request_posts_custom_column', function ($col, $id) {
    if ($col !== 'era_mail') return;
    $m = get_post_meta($id, '_era_mail', true);
    echo ['ok' => 'Afsendt', 'fejl' => '<strong style="color:#b3261e">Ikke sendt. Svar kunden herfra.</strong>', 'spam' => 'Mulig spam, ikke sendt'][$m] ?? '–';
}, 10, 2);

/** The short form. $a: id (unique on the page), product (name, when opened from a product page). */
function era_lead_form($a = []) {
    $a += ['id' => 'l', 'product' => '', 'place' => ''];
    $i = esc_attr($a['id']);
    if (!empty($_GET['sendt'])) : ?>
<div class="ok" role="status"><b>Tak for din forespørgsel.</b> Vi har modtaget den og svarer dig inden for 24 timer. Haster det, så ring på <a href="tel:+4540828260">+45 40 82 82 60</a>.</div>
<?php return; endif; ?>
<form class="form era-lead-form"<?php echo $a['place'] ? ' data-place="' . esc_attr($a['place']) . '"' : ''; ?> method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="era_request">
  <input type="hidden" name="kort" value="1">
  <input type="hidden" name="t" value="">
  <input type="hidden" name="kilde" value="">
  <input type="hidden" name="fra_produkt" value="<?php echo esc_attr($a['product']); ?>">
  <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="err full" role="alert"<?php echo empty($_GET['fejl']) ? ' hidden' : ''; ?>>Forespørgslen blev ikke sendt. Udfyld navn, e-mail og hvad du ønsker, eller ring på +45 40 82 82 60.</div>
  <div><label for="<?php echo $i; ?>-navn">Navn</label><input id="<?php echo $i; ?>-navn" name="navn" required autocomplete="name"></div>
  <div><label for="<?php echo $i; ?>-mail">E-mail</label><input id="<?php echo $i; ?>-mail" name="email" type="email" required autocomplete="email" inputmode="email"></div>
  <div class="full"><label for="<?php echo $i; ?>-besked">Hvad ønsker du?</label><textarea id="<?php echo $i; ?>-besked" name="besked" rows="4" maxlength="5000" required placeholder="<?php echo $a['product'] ? 'Fx mål, form eller en anden sten' : 'Fx et rundt spisebord i travertin til seks personer'; ?>"></textarea></div>
  <div><label for="<?php echo $i; ?>-tlf">Telefon <span class="opt">(valgfrit)</span></label><input id="<?php echo $i; ?>-tlf" name="telefon" type="tel" autocomplete="tel">
    <label class="consent era-call"><input type="checkbox" name="opkald" value="1"> Ring mig op til en snak om mit bord</label></div>
  <div><label for="<?php echo $i; ?>-fil">Inspirationsbillede <span class="opt">(valgfrit)</span></label><input id="<?php echo $i; ?>-fil" name="filer[]" type="file" multiple accept="image/*,.pdf,.dwg"></div>
  <details class="full era-more"><summary>Tilføj mål, sten og budget <span class="opt">(valgfrit)</span></summary>
    <div class="form">
      <div><label for="<?php echo $i; ?>-maal">Mål i cm</label><input id="<?php echo $i; ?>-maal" name="maal" placeholder="fx 240 × 100 × 75"></div>
      <div><label for="<?php echo $i; ?>-sten">Sten</label><select id="<?php echo $i; ?>-sten" name="sten"><option value="">Ved ikke endnu</option><?php foreach (array_keys(era_stones()) as $s) echo '<option>' . esc_html($s) . '</option>'; ?><option>Andet</option></select></div>
      <div><label for="<?php echo $i; ?>-budget">Budget</label><input id="<?php echo $i; ?>-budget" name="budget"></div>
      <div><label for="<?php echo $i; ?>-by">By</label><input id="<?php echo $i; ?>-by" name="by" autocomplete="address-level2"></div>
      <div><label for="<?php echo $i; ?>-firma">Virksomhed</label><input id="<?php echo $i; ?>-firma" name="firma" autocomplete="organization"></div>
      <div><label for="<?php echo $i; ?>-via">Hvor fandt du os?</label><select id="<?php echo $i; ?>-via" name="fandt_os"><option value="">Vælg</option><option>Google</option><option>Instagram</option><option>Facebook</option><option>ChatGPT eller anden AI</option><option>Anbefaling</option><option>Andet</option></select></div>
    </div>
  </details>
  <div class="full"><button class="btn era-send" type="submit">Få et uforpligtende tilbud</button>
    <p class="hint">Vi bruger kun dine oplysninger til at besvare din forespørgsel. Læs vores <a href="/kunde-privatlivspolitik/">privatlivspolitik</a>.</p></div>
</form>
<?php }

/** Product pages (tables): second sales path next to "Bestil bordet", a dialog with the short form, and a fixed bar on mobile. */
function era_lead_on_product() {
    global $product;
    return function_exists('is_product') && is_product() && is_a($product, 'WC_Product') && era_is_table($product) && era_lead_show();
}
add_filter('woocommerce_product_single_add_to_cart_text', fn($t) => era_lead_on_product() ? 'Bestil bordet' : $t, 20);
add_action('woocommerce_single_product_summary', function () {
    if (!era_lead_on_product()) return;
    global $product;
    echo '<div class="era-quote"><a class="btn ghost" data-era-quote href="' . esc_url(home_url('/specialfremstillede-moebler/#forespoergsel')) . '">Få et tilbud på dine specialmål</a>';
    echo '<p>Vi laver bordet i andre størrelser og i den sten, du ønsker. Ring gerne på <a href="tel:+4540828260">+45 40 82 82 60</a>. ' . esc_html(era_lev_tekst($product)) . ' <a href="' . esc_url(home_url('/levering-afhentning/#europa')) . '">Vi leverer også til 16 andre lande</a>.</p></div>';
}, 31);
add_action('wp_footer', function () {
    if (!era_lead_on_product()) return;
    global $product;
    $buy = $product->is_purchasable() && $product->is_in_stock(); ?>
<dialog id="era-quote" class="era-dlg" aria-labelledby="era-quote-h">
  <button type="button" class="era-dlg-x" aria-label="Luk">&times;</button>
  <h2 id="era-quote-h">Lad os skabe dit drømmemøbel</h2>
  <p class="lead">Du ser på <?php echo esc_html($product->get_name()); ?>. Fortæl os lidt om dine ønsker, så får du et personligt tilbud.</p>
  <?php era_lead_form(['id' => 'p', 'product' => $product->get_name()]); ?>
</dialog>
<div class="era-bar era-buybar" hidden>
  <p><b><?php echo esc_html($product->get_name()); ?></b><span><i data-era-size><?php echo esc_html(era_maal($product)); ?></i><?php if ($buy) : ?><span data-era-price><?php echo wp_kses_post(era_bar_pris($product)); ?></span><?php endif; ?></span></p>
  <button type="button" class="btn ghost" data-era-quote>Få et tilbud</button>
  <?php if ($buy) : ?><button type="button" class="btn" data-era-buy>Bestil bordet</button><?php endif; ?>
</div>
<?php }, 20);

/* ===== ERA køb (Maria 2026-12-30: "optimere vores", four changes after Audo's shop) =====
 * The buy bar above follows the page with size and price, the size and seats stand by the price, and the cart slides in from the side. */

/** The size of a product or of one size of it, as "220 × 100 × 78 cm". */
function era_maal($p) {
    return $p->has_dimensions() && !$p->is_type('variable') ? wp_strip_all_tags(html_entity_decode(wc_format_dimensions($p->get_dimensions(false)))) : '';
}
/** The chosen size as the customer reads it, not the slug. */
function era_var_navn($v) { return implode(', ', array_filter(array_map(fn($k) => $v->get_attribute($k), array_keys($v->get_attributes())))); }
function era_bar_pris($p) {
    if (!$p->is_type('variable')) return $p->get_price_html();
    return 'Fra ' . era_lev_kr($p->get_variation_price('min', true)) . (era_lev_stor($p) ? ' <small class="era-lev">leveret helt hjem</small>' : '');
}
/** How many people a dining table seats. 200 and 250 cm, Ø120 and Ø150 are the guide on the travertine page; the sizes between follow from about 60 cm a person.
 *  Square tables have no number: the guide does not cover them. */
function era_pladser($product, $size = '') {
    if (!has_term('spisebord', 'product_cat', $product->get_parent_id() ?: $product->get_id())) return '';
    $name = $product->get_name();
    $n = preg_match('/\d{2,3}/', $size ?: (string) $product->get_length(), $m) ? (int) $m[0] : 0;
    if (stripos($name, 'kvadratisk') !== false) return '';
    $t = stripos($name, 'rundt') !== false ? [120 => '4-5', 130 => '5-6', 150 => '6'] : [180 => '6', 200 => '6-8', 220 => '8', 250 => '8-10'];
    return isset($t[$n]) ? 'Plads til ' . $t[$n] . ' personer' : '';
}
add_action('woocommerce_single_product_summary', function () {
    global $product;
    if (!era_lead_on_product()) return;
    $var = $product->is_type('variable');
    $t = implode(' · ', array_filter($var ? [] : [era_maal($product), era_pladser($product)]));
    if ($t || $var) echo '<p class="era-maal"' . ($t ? '' : ' hidden') . '>' . esc_html($t) . '</p>';
}, 12);
add_filter('woocommerce_available_variation', function ($d, $parent, $v) {
    $a = era_var_navn($v);
    $d['era_pladser'] = era_pladser($parent, $a);
    $t = preg_replace(['/[LBHØ]\s*:\s*/u', '/H\s+(?=\d)/', '/\s*[xX]\s*/'], ['', '', ' × '], $a);
    $t = preg_replace('/^(?=\d+ × \d+$)/', 'Ø', $t);
    $d['era_size'] = preg_match('/^Ø?\d+( × \d+)+$/u', $t) ? $t . ' cm' : $a;
    return $d;
}, 10, 3);

/** What the side cart shows. Empty until something is put in the cart, so cached pages never hold anyone's cart. */
function era_kurv_ind() {
    $c = function_exists('WC') ? WC()->cart : null;
    if (!$c || $c->is_empty()) return '';
    $c->calculate_totals();
    $big = era_lev_antal($c->get_cart()) > 0;
    $pick = strpos((string) (((array) WC()->session->get('chosen_shipping_methods'))[0] ?? ''), 'local_pickup') === 0;
    ob_start();
    foreach (array_reverse($c->get_cart()) as $k => $i) {
        $p = $i['data'];
        echo '<div class="r">' . $p->get_image('woocommerce_thumbnail') . '<div><b>' . esc_html(get_the_title($i['product_id'])) . '</b>' . wc_get_formatted_cart_item_data($i);
        if ($p->is_type('variation')) echo '<p>' . esc_html(era_var_navn($p)) . '</p>';
        if (!$p->is_type('variation') && ($m = era_maal($p)) && era_is_table($p)) echo '<p>' . esc_html($m) . '</p>';
        echo '<p>' . ($i['quantity'] > 1 ? (int) $i['quantity'] . ' × ' : '') . wp_kses_post($c->get_product_price($p)) . '</p></div></div>';
    }
    foreach ($c->get_fees() as $f) echo '<p class="s"><span>' . esc_html($f->name) . '</span><span>' . wc_price($f->total + $f->tax) . '</span></p>';
    if ($c->get_shipping_total() > 0) echo '<p class="s"><span>Hjemlevering</span><span>' . wc_price($c->get_shipping_total() + $c->get_shipping_tax()) . '</span></p>';
    echo '<p class="s t"><span>I alt</span><span>' . wc_price($c->get_total('edit')) . '</span></p>';
    if ($big) echo '<p>' . ($pick ? 'Du henter selv i Avedøre Holme.' : 'Leveret helt hjem i Danmark, båret ind og pakket ud.') . '</p><p>Leveringstid: 3-4 uger.</p>';
    elseif ($c->get_shipping_total() <= 0) echo '<p>Du kan vælge hjemlevering til i kassen.</p>';
    echo '<a class="btn" href="' . esc_url(wc_get_checkout_url()) . '">Gå til kassen</a><a class="btn ghost" href="' . esc_url(wc_get_cart_url()) . '">Se kurv</a>';
    return ob_get_clean();
}
add_filter('woocommerce_add_to_cart_fragments', function ($f) {
    $f['#era-kurv-ind'] = '<div id="era-kurv-ind">' . era_kurv_ind() . '</div>';
    return $f;
});
add_action('wp_footer', function () {
    if (!function_exists('is_cart') || is_cart() || is_checkout() || era_sprog_cur() !== 'da') return;
    $now = did_action('woocommerce_add_to_cart') > 0; ?>
<dialog id="era-kurv" class="era-kurv" aria-labelledby="era-kurv-h"<?php if ($now) echo ' data-open'; ?>>
  <h2 id="era-kurv-h" tabindex="-1" autofocus>Din kurv</h2><button type="button" class="era-dlg-x" aria-label="Luk">&times;</button>
  <div id="era-kurv-ind"><?php if ($now) echo era_kurv_ind(); ?></div>
</dialog>
<script>
(function(){
  var k=document.getElementById('era-kurv'),R=document.documentElement;
  function open(){if(k.showModal&&!k.open&&k.querySelector('.r')){R.classList.add('era-ck-open');k.showModal()}}
  k.addEventListener('close',function(){R.classList.remove('era-ck-open')});
  k.addEventListener('click',function(e){if(e.target===k||e.target.closest('.era-dlg-x'))k.close()});
  if(k.hasAttribute('data-open'))open();
  document.addEventListener('DOMContentLoaded',function(){if(!window.jQuery)return;
    jQuery(document.body).on('added_to_cart',function(){setTimeout(open,0)}); // after WooCommerce has filled in the cart
    var s=document.querySelector('[data-era-size]'),p=document.querySelector('[data-era-price]'),m=document.querySelector('.era-maal');
    jQuery('.variations_form').on('found_variation',function(e,v){
      if(s)s.textContent=v.era_size||'';if(p&&v.price_html)p.innerHTML=v.price_html;
      if(m){m.textContent=v.era_pladser||'';m.hidden=!v.era_pladser;}
    });
  });
})();
</script>
<?php }, 45);

/** Sends the form without leaving the page, keeps what the customer typed if something fails, and measures real enquiries only. */
add_action('wp_footer', function () {
    if (!era_lead_show()) return; ?>
<script>
(function(){
  var ENG={fail:'Your enquiry was not sent. Your details are still here. Please try again, or call +45 40 82 82 60.',send:'Sending …',big:'One of the files is over 10 MB. Please choose a smaller file, or send it to info@erastudio.dk afterwards.',ok:'<b>Thank you for your enquiry.</b> We have received it and will reply within 24 hours. If it is urgent, call <a href="tel:+4540828260">+45 40 82 82 60</a>.'};
  var FAIL='Forespørgslen blev ikke sendt. Dine oplysninger står her stadig. Prøv igen, eller ring på +45 40 82 82 60.';
  // Never send names, mail addresses, phone numbers or free text to Analytics.
  function track(n,p){if(window.gtag)gtag('event',n,p||{});}
  function consent(){try{return JSON.parse(decodeURIComponent((document.cookie.match(/(?:^|; )era_consent=([^;]+)/)||[])[1]||'null'))}catch(e){return null}}
  // Where the visit came from. Remembered between pages only when the visitor has accepted statistics.
  function source(){
    var c=consent();if(!c||!c.s)return '';
    try{
      var s=sessionStorage.getItem('era_src');if(s)return s;
      var q=new URLSearchParams(location.search),u=['utm_source','utm_medium','utm_campaign'].map(function(k){return q.get(k)}).filter(Boolean).join(' / ');
      var r=document.referrer?new URL(document.referrer).hostname:'';
      if(r===location.hostname)r='';
      s=u||r||'direkte';sessionStorage.setItem('era_src',s);return s;
    }catch(e){return ''}
  }
  source();
  // Phone photos are 3-10 MB. Scale them down first, so mobile uploads are quick and stay under the server limit.
  function shrink(f){
    if(!/^image\/(jpeg|png|webp|heic|heif)$/.test(f.type)||f.size<1500000||!window.createImageBitmap)return Promise.resolve(f);
    return createImageBitmap(f,{imageOrientation:'from-image'}).then(function(b){
      var k=Math.min(1,2000/Math.max(b.width,b.height)),c=document.createElement('canvas');
      c.width=Math.round(b.width*k);c.height=Math.round(b.height*k);
      var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(b,0,0,c.width,c.height);
      return new Promise(function(r){c.toBlob(function(o){r(o?new File([o],f.name.replace(/\.\w+$/,'')+'.jpg',{type:'image/jpeg'}):f)},'image/jpeg',.85)});
    }).catch(function(){return f});
  }
  document.querySelectorAll('.era-lead-form').forEach(function(f){
    var err=f.querySelector('.err'),btn=f.querySelector('.era-send'),label=btn.textContent,t0=Date.now(),started=false;
    var en=f.dataset.lang==='en',place=f.dataset.place||(f.elements.fra_produkt.value?'produktside':'custom made');
    function fail(m,name){
      err.textContent=m;err.hidden=false;btn.disabled=false;btn.textContent=label;
      var el=name&&f.elements[name];
      if(el){el.setAttribute('aria-invalid','true');el.focus();}else err.scrollIntoView({block:'center'});
      track('lead_form_error',{form_place:place,error_field:name||'server'});
    }
    f.addEventListener('input',function(e){
      e.target.removeAttribute('aria-invalid');
      if(!started){started=true;track('lead_form_start',{form_place:place});}
    });
    if(f.elements.opkald)f.elements.opkald.addEventListener('change',function(){f.elements.telefon.required=this.checked;if(this.checked)f.elements.telefon.focus();});
    f.addEventListener('submit',function(e){
      e.preventDefault();
      if(btn.disabled)return;
      err.hidden=true;btn.disabled=true;btn.textContent=en?ENG.send:'Sender …';
      f.elements.t.value=Math.max(1,Math.round((Date.now()-t0)/1000));f.elements.kilde.value=source();
      var d=new FormData(f);d.append('ajax','1');d.delete('filer[]');
      var files=[].slice.call(f.elements['filer[]'].files,0,5);
      Promise.all(files.map(shrink)).then(function(list){
        if(list.some(function(x){return x.size>10485760}))throw {msg:en?ENG.big:'En af filerne er over 10 MB. Vælg en mindre fil, eller send den til info@erastudio.dk bagefter.',felt:'filer[]'};
        list.forEach(function(x){d.append('filer[]',x,x.name)});
        return fetch(f.getAttribute('action'),{method:'POST',body:d,credentials:'same-origin'});
      }).then(function(r){return r.json()}).then(function(j){
        if(!j.ok)throw {msg:j.msg,felt:j.felt};
        if(j.lead)track('generate_lead',{form_place:place,item_name:f.elements.fra_produkt.value||undefined,callback:f.elements.opkald&&f.elements.opkald.checked?'ja':'nej',country:f.elements.land&&f.elements.land.value||undefined});
        var ok=document.createElement('div');ok.className='ok';ok.tabIndex=-1;ok.setAttribute('role','status');
        ok.innerHTML=en?ENG.ok:'<b>Tak for din forespørgsel.</b> Vi har modtaget den og svarer dig inden for 24 timer. Haster det, så ring på <a href="tel:+4540828260">+45 40 82 82 60</a>.';
        if(j.msg){var p=document.createElement('p');p.textContent=j.msg;ok.appendChild(p);}
        f.replaceWith(ok);ok.focus();ok.scrollIntoView({block:'center'});
      }).catch(function(x){fail(x&&x.msg||(en?ENG.fail:FAIL),x&&x.felt)});
    });
  });
  var d=document.getElementById('era-quote');
  document.addEventListener('click',function(e){
    var q=e.target.closest('[data-era-quote]'),a=e.target.closest('a[href^="tel:"],a[href^="mailto:"]');
    if(a)track('contact_click',{method:a.protocol==='tel:'?'telefon':'mail'});
    if(q&&d&&d.showModal){e.preventDefault();d.showModal();document.documentElement.classList.add('era-ck-open');track('quote_open',{});}
    if(e.target===d||e.target.closest('.era-dlg-x'))d.close();
    if(e.target.closest('[data-era-buy]')){var c=document.querySelector('form.cart'),o=c&&c.querySelector('.single_add_to_cart_button');
      if(o&&!o.disabled&&!o.classList.contains('disabled'))o.click();else if(c)c.scrollIntoView({block:'center',behavior:'smooth'});}
  });
  if(d)d.addEventListener('close',function(){document.documentElement.classList.remove('era-ck-open')});
  var bar=document.querySelector('.era-bar'),mark=document.querySelector('.era-quote');
  if(bar&&mark&&'IntersectionObserver' in window)new IntersectionObserver(function(x){bar.hidden=x[0].isIntersecting||x[0].boundingClientRect.top>0;}).observe(mark);
})();
</script>
<?php }, 40);

/* ===== ERA opfølgning (Maria 2026-12-25: "ikke miste kunder ... optimere og automatisere") =====
 * 1. The customer gets a receipt right away. 2. The mail to info@ has a link where Maria marks the case as answered.
 * 3. One mail every morning, only when something is waiting: enquiries without an answer, quotes to follow up, unpaid orders.
 * Nothing here is marketing to customers: the receipt is a service message, and Maria sends every follow-up herself. */
const ERA_FLOW_FOLLOW = 3; // days from the answer to the follow-up

function era_flow_token($id) { return substr(hash_hmac('sha256', 'era-sag-' . $id, wp_salt('auth')), 0, 24); }
function era_flow_url($id) { return add_query_arg(['era_sag' => $id, 'n' => era_flow_token($id)], home_url('/')); }

/** Opens the case and sends the receipt. The customer's text is not repeated, so the form cannot be used to mail others. */
function era_flow_start($id, $navn, $email, $lang, $opkald) {
    foreach (['state' => 'ny', 'navn' => $navn, 'kunde' => $email, 'lang' => $lang] as $k => $v) update_post_meta($id, '_era_' . $k, wp_slash($v));
    $hej = preg_match('~https?:|www\.|[/@<>]|\.\w{2,}~i', $navn) || mb_strlen($navn) > 60 ? '' : ' ' . $navn;
    if ($lang !== 'da') {
        $sub = era_sprog_tr('We have received your enquiry', $lang);
        $txt = str_replace('{navn}', $hej, era_sprog_tr("Hello{navn},\n\nThank you for your enquiry. We have received it and will reply to you personally within 24 hours.\n\nIf you have photos or measurements, simply reply to this e-mail. If it is urgent, call us on +45 40 82 82 60.\n\nKind regards,\nERA STUDIO", $lang)) . "\n+45 40 82 82 60\ninfo@erastudio.dk";
    } else {
        $sub = 'Vi har modtaget din forespørgsel';
        $txt = "Hej$hej\n\nTak for din forespørgsel. Vi har modtaget den og " . ($opkald ? 'ringer til dig' : 'svarer dig personligt') . " inden for 24 timer.\n\nHar du billeder eller mål, så svar bare på denne mail. Haster det, så ring til os på +45 40 82 82 60.\n\nVenlig hilsen\nERA STUDIO\n+45 40 82 82 60\ninfo@erastudio.dk";
    }
    update_post_meta($id, '_era_kvittering', wp_mail($email, $sub, $txt, ['Reply-To: ERA STUDIO <' . ERA_REQ_TO . '>', 'Auto-Submitted: auto-replied']) ? 'ok' : 'fejl');
}

/** The page behind the link in Maria's mails. It changes nothing until a button is pressed, so a mail scanner cannot close a case. */
add_action('template_redirect', function () {
    if (empty($_GET['era_sag']) || !is_string($_GET['era_sag'])) return;
    $id = absint($_GET['era_sag']);
    $ok = is_string($_GET['n'] ?? null) && hash_equals(era_flow_token($id), $_GET['n']) && get_post_type($id) === 'era_request';
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    if (!$ok) wp_die('Linket virker ikke længere. Find forespørgslen i WordPress under Forespørgsler.', 'ERA STUDIO', ['response' => 404]);
    $new = $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    if (in_array($new, ['besvaret', 'fulgt', 'solgt', 'lukket', 'ny'], true)) {
        update_post_meta($id, '_era_state', $new);
        if ($new === 'besvaret') update_post_meta($id, '_era_svar', time());
        do_action('era_flow_status', $id);
    }
    $st = get_post_meta($id, '_era_state', true) ?: 'ny';
    $txt = ['ny' => 'Venter på svar', 'besvaret' => 'Besvaret. Du får en påmindelse om ' . ERA_FLOW_FOLLOW . ' dage, så du kan følge op.', 'fulgt' => 'Du har fulgt op.', 'solgt' => 'Solgt. Tillykke!', 'lukket' => 'Lukket. Du får ikke flere påmindelser.'][$st] ?? $st;
    $btn = ['besvaret' => 'Jeg har svaret kunden', 'fulgt' => 'Jeg har fulgt op', 'solgt' => 'Solgt', 'lukket' => 'Ikke aktuel'];
    if ($st === 'ny') unset($btn['fulgt']); else { unset($btn['besvaret']); $btn['ny'] = 'Fortryd'; }
    unset($btn[$st]); ?>
<!doctype html><html lang="da"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forespørgsel | ERA STUDIO</title>
<style>body{margin:0;background:#171614;color:#efece4;font:18px/1.5 Georgia,serif;display:grid;place-items:center;min-height:100vh}main{width:min(420px,100vw - 40px)}h1{font-weight:400;font-size:30px;margin:0 0 6px}p{margin:0 0 26px}button{display:block;width:100%;margin:0 0 10px;padding:15px;font:inherit;background:none;color:inherit;border:1px solid #5a564d;cursor:pointer}button:first-child{background:#efece4;color:#171614}</style>
<main><h1><?php echo esc_html(get_post_meta($id, '_era_navn', true) ?: 'Forespørgsel'); ?></h1><p role="status"><?php echo esc_html($txt); ?></p>
<form method="post"><?php foreach ($btn as $k => $l) echo '<button name="status" value="' . esc_attr($k) . '">' . esc_html($l) . '</button>'; ?></form></main></html>
<?php exit;
}, 0);

/** A mail that opens ready to send in Maria's own mail program. */
function era_flow_mailto($to, $sub, $txt) { return 'mailto:' . rawurlencode($to) . '?subject=' . rawurlencode($sub) . '&body=' . rawurlencode($txt); }

/** What is waiting: [heading, explanation, [[name, detail, [[button, url], ...]], ...]]. */
function era_flow_todo() {
    $now = time();
    $get = fn($state) => get_posts(['post_type' => 'era_request', 'post_status' => 'private', 'numberposts' => 30, 'orderby' => 'date', 'order' => 'ASC', 'date_query' => [['after' => '45 days ago']], 'meta_key' => '_era_state', 'meta_value' => $state]);
    $out = [];
    $rows = [];
    foreach ($get('ny') as $p) {
        $h = max(1, (int) round(($now - get_post_time('U', true, $p)) / 3600));
        $rows[] = [get_post_meta($p->ID, '_era_navn', true), 'Har ventet i ' . ($h < 48 ? $h . ($h === 1 ? ' time' : ' timer') : floor($h / 24) . ' dage'), [['Se forespørgslen', admin_url('post.php?post=' . $p->ID . '&action=edit')], ['Jeg har svaret', era_flow_url($p->ID)]]];
    }
    if ($rows) $out[] = ['Venter på dit svar', 'I lover svar inden for 24 timer.', $rows];
    $rows = [];
    foreach ($get('besvaret') as $p) {
        $d = ($now - (int) get_post_meta($p->ID, '_era_svar', true)) / DAY_IN_SECONDS;
        if ($d < ERA_FLOW_FOLLOW || $d > ERA_FLOW_FOLLOW + 7) continue; // reminded for a week, then left alone
        $n = get_post_meta($p->ID, '_era_navn', true);
        $en = !in_array(get_post_meta($p->ID, '_era_lang', true), ['', 'da'], true);
        $mail = $en ? era_flow_mailto(get_post_meta($p->ID, '_era_kunde', true), 'Your enquiry at ERA STUDIO', "Hello $n,\n\nI would like to follow up on your enquiry. Do you have any questions about the table, the size or the delivery?\n\nYou are welcome to reply here or call me on +45 40 82 82 60.\n\nKind regards,\nMaria\nERA STUDIO")
            : era_flow_mailto(get_post_meta($p->ID, '_era_kunde', true), 'Din forespørgsel hos ERA STUDIO', "Hej $n\n\nJeg vil lige følge op på din forespørgsel. Har du spørgsmål til bordet, målene eller leveringen?\n\nDu er velkommen til at svare her eller ringe til mig på +45 40 82 82 60.\n\nVenlig hilsen\nMaria\nERA STUDIO");
        $rows[] = [$n, 'Du svarede for ' . floor($d) . ' dage siden', [['Skriv til kunden', $mail], ['Markér som færdig', era_flow_url($p->ID)]]];
    }
    if ($rows) $out[] = ['Følg op på', 'Mailen til kunden er skrevet for dig. Ret den, hvis du vil, og send.', $rows];
    $rows = $seen = [];
    foreach (function_exists('wc_get_orders') ? wc_get_orders(['type' => 'shop_order', 'status' => ['pending', 'failed'], 'limit' => 30, 'orderby' => 'date', 'order' => 'DESC', 'date_created' => '>' . ($now - 3 * DAY_IN_SECONDS)]) : [] as $o) {
        $m = strtolower($o->get_billing_email());
        if (!$m || isset($seen[$m]) || !$o->get_date_created() || $now - $o->get_date_created()->getTimestamp() < HOUR_IN_SECONDS) continue;
        $seen[$m] = 1;
        // Not when the same customer has paid another order since.
        if (wc_get_orders(['type' => 'shop_order', 'billing_email' => $o->get_billing_email(), 'status' => wc_get_is_paid_statuses(), 'limit' => 1, 'return' => 'ids', 'date_created' => '>' . $o->get_date_created()->getTimestamp()])) continue;
        $n = trim($o->get_billing_first_name());
        $nr = $o->get_order_number();
        // Only the order and the payment link: this keeps it a service message (Forbrugerombudsmanden 22/03483).
        $txt = "Hej $n\n\nBetalingen for din ordre $nr hos ERA STUDIO blev ikke gennemført, og der er ikke trukket penge.\n\nDu kan prøve igen her:\n" . $o->get_checkout_payment_url() . "\n\nØnsker du ikke længere ordren, skal du ikke gøre noget.\n\nVenlig hilsen\nMaria\nERA STUDIO\n+45 40 82 82 60";
        $rows[] = [trim($n . ' ' . $o->get_billing_last_name()), 'Ordre ' . $nr . ', ' . number_format((float) $o->get_total(), 0, ',', '.') . ' kr.', [['Skriv til kunden', era_flow_mailto($o->get_billing_email(), "Betalingen for ordre $nr blev ikke gennemført", $txt)], ['Se ordren', $o->get_edit_order_url()]]];
    }
    if ($rows) $out[] = ['Betaling ikke gennemført', 'Kunden nåede til betalingen, men ordren er ikke betalt. Tjek ordren, før du skriver.', $rows];
    return apply_filters('era_flow_todo', $out);
}
function era_flow_html($todo) {
    $h = '<div style="max-width:560px;margin:0 auto;padding:28px 20px;font:16px/1.5 Georgia,serif;color:#2a2925"><p style="font-size:24px;margin:0 0 4px">Dagens kunder</p>';
    foreach ($todo as [$t, $d, $rows]) {
        $h .= '<p style="font-size:19px;margin:28px 0 0">' . esc_html($t) . ' (' . count($rows) . ')</p><p style="margin:0 0 8px;color:#66625a;font-size:15px">' . esc_html($d) . '</p>';
        foreach ($rows as [$n, $x, $b]) {
            $h .= '<div style="border-top:1px solid #d6d0c1;padding:14px 0"><b>' . esc_html($n ?: 'Kunde') . '</b><br>' . esc_html($x) . '<br>';
            foreach ($b as $i => [$l, $u]) $h .= '<a href="' . esc_url($u, ['https', 'http', 'mailto']) . '" style="display:inline-block;margin:10px 8px 0 0;padding:9px 16px;border:1px solid #2a2925;text-decoration:none;' . ($i ? 'color:#2a2925' : 'background:#2a2925;color:#ffffff') . '">' . esc_html($l) . '</a>';
            $h .= '</div>';
        }
    }
    return $h . '</div>';
}
add_action('era_flow_daily', function () {
    $day = wp_date('Y-m-d');
    if (get_option('era_flow_sent') === $day) return;
    $todo = era_flow_todo();
    if (!$todo) return;
    $n = array_sum(array_map(fn($t) => count($t[2]), $todo));
    if (wp_mail(ERA_REQ_TO, 'Dagens kunder: ' . $n . ($n === 1 ? ' kunde venter' : ' kunder venter'), era_flow_html($todo), ['Content-Type: text/html; charset=UTF-8'])) update_option('era_flow_sent', $day, false);
});
/** Every morning at 7 UTC (8 in winter, 9 in summer), through WooCommerce's own scheduler. */
add_action('init', function () {
    if (!function_exists('as_schedule_cron_action') || get_transient('era_flow_ok')) return;
    if (!as_has_scheduled_action('era_flow_daily')) as_schedule_cron_action(time(), '0 7 * * *', 'era_flow_daily', [], 'era');
    set_transient('era_flow_ok', 1, 12 * HOUR_IN_SECONDS);
}, 20);
/** Unpaid orders stay open for three days instead of one hour, so the payment link still works. */
add_filter('woocommerce_cancel_unpaid_order', fn($cancel, $o) => $cancel && $o->get_date_created() && time() - $o->get_date_created()->getTimestamp() > 3 * DAY_IN_SECONDS, 20, 2);

/** The contact page used WPForms Lite, which only mails and keeps no copy. It gets the site's own form instead. */
add_filter('pre_do_shortcode_tag', function ($out, $tag, $attr) {
    if ($tag !== 'wpforms' || (int) ($attr['id'] ?? 0) !== 717) return $out;
    ob_start();
    era_lead_form(['id' => 'k', 'place' => 'kontakt']);
    return ob_get_clean();
}, 10, 3);
