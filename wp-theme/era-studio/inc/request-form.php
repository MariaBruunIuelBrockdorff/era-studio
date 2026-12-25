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
    $en = $f('sprog') === 'en';
    if ($navn === '') era_request_answer(false, $en ? 'Please enter your name.' : 'Skriv venligst dit navn.', ['felt' => 'navn']);
    if (!is_email($email)) era_request_answer(false, $en ? 'Please check your e-mail address.' : 'Tjek venligst din e-mailadresse.', ['felt' => 'email']);
    if (!empty($_POST['kort']) && $besked === '') era_request_answer(false, $en ? 'Please tell us briefly what you would like.' : 'Skriv kort, hvad du ønsker.', ['felt' => 'besked']);
    if ($opkald && $telefon === '') era_request_answer(false, $en ? 'Please enter your phone number so we can call you.' : 'Skriv dit telefonnummer, så vi kan ringe til dig.', ['felt' => 'telefon']);

    $rk = 'era_req_rl_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $sent = (int) get_transient($rk);
    if ($sent >= 8) era_request_answer(false, $en ? 'We have already received several enquiries from you. Please call +45 40 82 82 60 if it is urgent.' : 'Vi har allerede modtaget flere forespørgsler fra dig. Ring på +45 40 82 82 60, hvis det haster.');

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
        $mailed = wp_mail(ERA_REQ_TO, 'Ny forespørgsel: ' . $title, $body, ['Reply-To: ' . $from . ' <' . $email . '>'], $files);
    }
    if ($id) update_post_meta($id, '_era_mail', $spam ? 'spam' : ($mailed ? 'ok' : 'fejl'));
    if (!$id && !$mailed) era_request_answer(false, $en ? 'Your enquiry could not be sent right now. Please call +45 40 82 82 60 or write to info@erastudio.dk.' : 'Din forespørgsel kunne ikke sendes lige nu. Ring på +45 40 82 82 60, eller skriv til info@erastudio.dk.');

    set_transient($rk, $sent + 1, HOUR_IN_SECONDS);
    era_request_answer(true, $skipped ? ($en ? 'We have received your enquiry, but not all files came through. Please send them to info@erastudio.dk.' : 'Vi har modtaget din forespørgsel, men ikke alle filer kom med. Send dem gerne til info@erastudio.dk.') : '', ['lead' => !$spam]);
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
    $a += ['id' => 'l', 'product' => ''];
    $i = esc_attr($a['id']);
    if (!empty($_GET['sendt'])) : ?>
<div class="ok" role="status"><b>Tak for din forespørgsel.</b> Vi har modtaget den og svarer dig inden for 24 timer. Haster det, så ring på <a href="tel:+4540828260">+45 40 82 82 60</a>.</div>
<?php return; endif; ?>
<form class="form era-lead-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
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
    echo '<p>Vi laver bordet i andre størrelser og i den sten, du ønsker. Ring gerne på <a href="tel:+4540828260">+45 40 82 82 60</a>. Prisen er inklusive levering og montering i Storkøbenhavn. <a href="' . esc_url(home_url('/levering-afhentning/#europa')) . '">Vi leverer også til 16 andre lande</a>.</p></div>';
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
<div class="era-bar" hidden>
  <?php if ($buy) : ?><button type="button" class="btn" data-era-buy>Bestil bordet</button><?php endif; ?>
  <button type="button" class="btn ghost" data-era-quote>Få et tilbud</button>
</div>
<?php }, 20);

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
    if(e.target.closest('[data-era-buy]')){var c=document.querySelector('form.cart');if(c)c.scrollIntoView({block:'center',behavior:'smooth'});}
  });
  if(d)d.addEventListener('close',function(){document.documentElement.classList.remove('era-ck-open')});
  var bar=document.querySelector('.era-bar'),mark=document.querySelector('.era-quote');
  if(bar&&mark&&'IntersectionObserver' in window)new IntersectionObserver(function(x){bar.hidden=x[0].isIntersecting||x[0].boundingClientRect.top>0;}).observe(mark);
})();
</script>
<?php }, 40);
