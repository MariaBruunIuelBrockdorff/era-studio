<?php
/**
 * ERA Trade-program: new /professionelle/ page (hero, intro, benefits, application form).
 * Applications are saved under "Forespørgsler" in the admin and mailed to info@erastudio.dk.
 * PREVIEW: only administrators see it until era_trade_live() returns true.
 */
if (!defined('ABSPATH')) exit;

function era_trade_live() { return false; } // sæt til true når Maria har godkendt
function era_trade_show() { return era_trade_live() || current_user_can('manage_options'); }

function era_trade_types() { return ['Arkitekt', 'Indretningsdesigner', 'Hotel', 'Restaurant', 'Forhandler / butik', 'Ejendom / developer', 'Andet']; }

add_action('admin_post_nopriv_era_trade', 'era_trade_handle');
add_action('admin_post_era_trade', 'era_trade_handle');
function era_trade_handle() {
    $back = function ($q) { wp_safe_redirect(add_query_arg($q, home_url('/professionelle/')) . '#ansoeg'); exit; };
    $t = (int) ($_POST['t'] ?? 0);
    if (!empty($_POST['website']) || ($t && time() - $t < 4)) $back(['sendt' => '1']);
    $ip = preg_replace('/[^0-9a-f:.]/i', '', $_SERVER['REMOTE_ADDR'] ?? '');
    $rk = 'era_trade_rl_' . md5($ip);
    if ((int) get_transient($rk) >= 3) $back(['fejl' => 'mange']);

    $f = fn($k) => sanitize_text_field(wp_unslash($_POST[$k] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if (!$f('fornavn') || !$f('firma') || !is_email($email)) $back(['fejl' => 'felter']);
    $type = in_array($f('type'), era_trade_types(), true) ? $f('type') : '';
    $rows = [
        'Navn' => trim($f('fornavn') . ' ' . $f('efternavn')),
        'Virksomhed' => $f('firma'),
        'CVR' => $f('cvr'),
        'Type' => $type,
        'E-mail' => $email,
        'Telefon' => $f('telefon'),
        'Land / by' => $f('land'),
        'Website / Instagram' => $f('web'),
        'Nyhedsbrev' => empty($_POST['nyhedsbrev']) ? 'Nej' : 'Ja',
    ];
    $besked = sanitize_textarea_field(wp_unslash($_POST['besked'] ?? ''));
    $body = "Ny ansøgning til ERA Trade-programmet:\n\n";
    foreach ($rows as $k => $v) if ($v !== '') $body .= "$k: $v\n";
    $body .= "\nOm virksomheden / projektet:\n$besked\n\nGodkend ved at oprette brugeren med rollen Forhandler under Brugere i WordPress.\n";
    $title = 'Trade-ansøgning: ' . $rows['Virksomhed'] . ' (' . $rows['Navn'] . ')';
    wp_insert_post(['post_type' => 'era_request', 'post_status' => 'private', 'post_title' => $title, 'post_content' => $body]);
    wp_mail('info@erastudio.dk', $title, $body, ['Reply-To: ' . $rows['Navn'] . ' <' . $email . '>']);
    set_transient($rk, (int) get_transient($rk) + 1, HOUR_IN_SECONDS);
    $back(['sendt' => '1']);
}

add_action('template_redirect', function () {
    if (!is_page('professionelle') || !era_trade_show()) return;
    if (!era_trade_live()) add_action('wp_head', fn() => print('<meta name="robots" content="noindex,nofollow">' . "\n"), 1);
    get_header();
    $img = ERA_IMG;
    $errs = ['felter' => 'Udfyld venligst fornavn, firmanavn og e-mail.', 'mange' => 'Du har sendt flere ansøgninger på kort tid. Prøv igen om en time, eller skriv til info@erastudio.dk.'];
    $e = sanitize_key($_GET['fejl'] ?? '');
    ?>
<main class="era-trade">
  <section class="trd-hero">
    <img src="<?php echo $img; ?>b-carrara-room.jpg" alt="Carrara marmor i et lyst interiør">
    <div class="trd-hero-tx">
      <div class="kicker">ERA STUDIO for professionelle</div>
      <h1>Bliv en del af ERA Trade</h1>
      <p>For arkitekter, indretningsdesignere, hoteller, restauranter og forhandlere. Få adgang til forhandlerpriser, vores sten og en fast kontakt hos os.</p>
      <div class="cta"><a class="btn" href="#ansoeg">Ansøg her</a><a class="btn ghost" href="/b2b/">Log ind</a></div>
    </div>
  </section>

  <section class="trd-intro wrap">
    <div>
      <h2>ERA Trade-programmet</h2>
      <p class="lead">Vi samarbejder med dem, der skaber rum. Som trade-partner arbejder I direkte med os om borde og møbler i marmor og travertin, fra et enkelt bord til hele hoteller og restauranter.</p>
      <p>I får jeres egne priser på hele kollektionen, rådgivning om sten og finish, og custom made efter jeres tegninger og mål, udført i samme kvalitet hele vejen igennem.</p>
      <p style="margin-top:28px"><a class="btn ghost" href="#ansoeg">Ansøg her</a></p>
    </div>
    <div class="trd-intro-im"><img src="<?php echo $img; ?>w-workshop.jpg" alt="Natursten bearbejdes i værkstedet" loading="lazy"></div>
  </section>

  <section class="trd-benefits">
    <div class="wrap"><div class="kicker">Fordele</div><h2>Det får I som trade-partner</h2></div>
    <div class="trd-ben">
      <div class="im"><img src="<?php echo $img; ?>fichi-wide.jpg" alt="Fichi sofabord i travertin" loading="lazy"></div>
      <div class="tx"><span class="no">01</span><h3>Forhandlerpriser</h3><p>Log ind og se jeres egne priser på hele kollektionen af borde i marmor og travertin. Større projekter aftaler vi særskilt.</p><a class="btn ghost" href="#ansoeg">Ansøg nu</a></div>
    </div>
    <div class="trd-ben rev">
      <div class="im"><img src="<?php echo $img; ?>d-viola-oval.jpg" alt="Ovalt spisebord i Calacatta Viola" loading="lazy"></div>
      <div class="tx"><span class="no">02</span><h3>Custom made til jeres projekter</h3><p>Vi laver borde, bordplader, håndvaske og inventar i natursten efter jeres tegninger, mål og finish. I får en fast kontakt hos os gennem hele projektet.</p><a class="btn ghost" href="#ansoeg">Ansøg nu</a></div>
    </div>
    <div class="trd-ben">
      <div class="im"><img src="<?php echo $img; ?>calacatta-top.jpg" alt="Calacatta marmor set ovenfra" loading="lazy"></div>
      <div class="tx"><span class="no">03</span><h3>Først med det nye</h3><p>Som trade-partner hører I først om nye borde, nye sten og nye kollektioner, før de kommer på hjemmesiden.</p><a class="btn ghost" href="#ansoeg">Ansøg nu</a></div>
    </div>
    <div class="trd-ben rev">
      <div class="im"><img src="<?php echo $img; ?>b-pool.jpg" alt="Natursten ved pool" loading="lazy"></div>
      <div class="tx"><span class="no">04</span><h3>Rådgivning om sten</h3><p>Vi hjælper med at vælge den rigtige sten, overflade og pleje til rummet, så resultatet holder i mange år. Alle vores borde har mat topcoat.</p><a class="btn ghost" href="#ansoeg">Ansøg nu</a></div>
    </div>
  </section>

  <section class="trd-res wrap">
    <div class="kicker">Ressourcer</div><h2>Alt for professionelle</h2>
    <div class="era-pro-grid trd-grid">
      <?php foreach (era_pro_tiles() as $t) : ?>
      <a class="era-pro-tile" href="<?php echo esc_url($t[2]); ?>"><span class="im"><img src="<?php echo $img . $t[3]; ?>" alt="" loading="lazy"></span><span class="tx"><b><?php echo esc_html($t[0]); ?></b><small><?php echo esc_html($t[1]); ?></small></span></a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="trd-apply" id="ansoeg">
    <div class="trd-apply-in">
      <h2>Ansøg om en ERA Trade-konto</h2>
      <p class="lead">Vi samarbejder med arkitekter, indretningsdesignere, hoteller, restauranter og forhandlere. Udfyld formularen, så vender vi tilbage inden for to arbejdsdage.</p>
      <?php if (!empty($_GET['sendt'])) : ?>
        <div class="ok"><b>Tak for jeres ansøgning.</b> Vi kigger på den og vender tilbage inden for to arbejdsdage.</div>
      <?php else : if ($e && isset($errs[$e])) echo '<div class="err">' . esc_html($errs[$e]) . '</div>'; ?>
      <form class="form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="era_trade">
        <input type="hidden" name="t" value="" class="trd-t">
        <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <div><label for="tr-fn">Fornavn *</label><input id="tr-fn" name="fornavn" required autocomplete="given-name"></div>
        <div><label for="tr-en">Efternavn</label><input id="tr-en" name="efternavn" autocomplete="family-name"></div>
        <div><label for="tr-em">E-mail *</label><input id="tr-em" name="email" type="email" required autocomplete="email"></div>
        <div><label for="tr-tl">Telefon</label><input id="tr-tl" name="telefon" type="tel" autocomplete="tel"></div>
        <div><label for="tr-fi">Firmanavn *</label><input id="tr-fi" name="firma" required autocomplete="organization"></div>
        <div><label for="tr-cvr">CVR-nummer</label><input id="tr-cvr" name="cvr" inputmode="numeric"></div>
        <div class="full"><label>Hvad laver I?</label><div class="chips">
          <?php foreach (era_trade_types() as $i => $v) echo '<label><input type="radio" name="type" value="' . esc_attr($v) . '"' . ($i ? '' : ' checked') . '><span>' . esc_html($v) . '</span></label>'; ?>
        </div></div>
        <div><label for="tr-la">Land / by</label><input id="tr-la" name="land" autocomplete="country-name" placeholder="fx Danmark, København"></div>
        <div><label for="tr-web">Website eller Instagram</label><input id="tr-web" name="web" placeholder="fx www.firma.dk eller @firma"></div>
        <div class="full"><label for="tr-be">Fortæl kort om jeres virksomhed eller projekt</label><textarea id="tr-be" name="besked" maxlength="3000"></textarea></div>
        <div class="full era-pl-terms"><label><input type="checkbox" name="nyhedsbrev" value="1"> Send mig nyheder om nye borde, sten og kollektioner.</label></div>
        <div class="full"><button class="btn" type="submit">Send ansøgning</button></div>
        <p class="full trd-small">Læs vores <a href="/kunde-privatlivspolitik/">privatlivspolitik</a> og <a href="/handelsbetingelser/">handelsbetingelser</a>. Har I allerede en konto? <a href="/b2b/">Log ind her</a>.</p>
      </form>
      <script>document.querySelectorAll('.trd-t').forEach(function(i){i.value=Math.floor(Date.now()/1000)});</script>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php
    get_footer();
    exit;
}, 5);
