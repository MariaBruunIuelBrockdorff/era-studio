<?php
/**
 * ERA Pre-loved: private sellers list a used natural stone table; ERA shares it and takes commission.
 * Submissions land as "Afventer" (pending) under "Pre-loved" in the admin. Maria only clicks Udgiv.
 * PREVIEW: only administrators see /pre-loved/ until era_pl_live() returns true.
 */
if (!defined('ABSPATH')) exit;

function era_pl_live() { return true; } // sæt til true når Maria har godkendt
function era_pl_can_see() { return era_pl_live() || current_user_can('manage_options'); }
/** Commission in percent. null = not decided yet (text then says "en kommission, som vi aftaler med dig"). */
function era_pl_commission() { return 20; }
/** Minimum commission in kr. */
function era_pl_min() { return 500; }

const ERA_PL_MAX_FILES = 8;
const ERA_PL_MAX_MB = 12;

add_action('init', function () {
    register_post_type('era_preloved', [
        'labels' => [
            'name' => 'Pre-loved', 'singular_name' => 'Pre-loved bord', 'menu_name' => 'Pre-loved',
            'all_items' => 'Alle borde', 'edit_item' => 'Rediger bord', 'view_item' => 'Se bord',
            'search_items' => 'Søg borde', 'not_found' => 'Ingen borde endnu',
        ],
        'public' => true,
        'has_archive' => 'pre-loved',
        'rewrite' => ['slug' => 'pre-loved', 'with_front' => false],
        'menu_icon' => 'dashicons-update',
        'menu_position' => 26,
        'supports' => ['title', 'editor', 'thumbnail'],
        'show_in_rest' => false,
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
    if (get_option('era_pl_rewrite') !== '1') { flush_rewrite_rules(false); update_option('era_pl_rewrite', '1'); }
});

add_action('init', function () {
    if (!get_role('era_saelger')) add_role('era_saelger', 'Pre-loved sælger', ['read' => true, 'upload_files' => false]);
});
function era_pl_is_seller($u = null) { $u = $u ?: wp_get_current_user(); return $u && in_array('era_saelger', (array) $u->roles, true); }
function era_pl_account_url() { return home_url('/pre-loved/?konto=1'); }
/* Sellers: no toolbar, no wp-admin, land on their own page after login. */
add_filter('login_redirect', function ($to, $req, $user) {
    return ($user instanceof WP_User && era_pl_is_seller($user)) ? era_pl_account_url() : $to;
}, 11, 3);
add_action('admin_init', function () {
    if (wp_doing_ajax() || !is_user_logged_in() || current_user_can('edit_posts')) return;
    if (era_pl_is_seller()) { wp_safe_redirect(era_pl_account_url()); exit; }
});

function era_pl_materials() { return ['Travertin', 'Carrara', 'Calacatta', 'Calacatta Viola', 'Anden marmor', 'Andet / ved ikke']; }
function era_pl_types() { return ['Spisebord', 'Sofabord', 'Sidebord', 'Piedestal', 'Andet']; }
function era_pl_conditions() { return ['Som ny', 'Meget god', 'God, med lette brugsspor', 'Brugsspor, skal evt. istandsættes']; }

/* ---------- Submission handler ---------- */
add_action('admin_post_nopriv_era_preloved', 'era_pl_handle');
add_action('admin_post_era_preloved', 'era_pl_handle');

function era_pl_back($q) { wp_safe_redirect(add_query_arg($q, home_url('/pre-loved/')) . '#saelg'); exit; }

function era_pl_handle() {
    if (!era_pl_can_see()) era_pl_back(['fejl' => 'luk']);
    // Bots: honeypot filled, or form sent within 4 seconds of loading.
    $t = (int) ($_POST['t'] ?? 0);
    if (!empty($_POST['website']) || ($t && time() - $t < 4)) era_pl_back(['sendt' => '1']);
    // Max 3 listings per IP per hour.
    $ip = preg_replace('/[^0-9a-f:.]/i', '', $_SERVER['REMOTE_ADDR'] ?? '');
    $rk = 'era_pl_rl_' . md5($ip);
    $count = (int) get_transient($rk);
    if ($count >= 3) era_pl_back(['fejl' => 'mange']);

    $f = fn($k) => sanitize_text_field(wp_unslash($_POST[$k] ?? ''));
    $titel = $f('titel');
    $pris = (int) preg_replace('/\D/', '', $f('pris'));
    if (!$titel || !$pris || empty($_POST['vilkaar'])) era_pl_back(['fejl' => 'felter']);
    if (empty($_FILES['billeder']['name'][0])) era_pl_back(['fejl' => 'billeder']);

    // Seller account (like DBA): logged in, or log in / create an account with e-mail + own password.
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        $navn = $user->display_name;
        $email = $user->user_email;
    } else {
        $navn = $f('navn');
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $pw = (string) wp_unslash($_POST['kodeord'] ?? '');
        if (!$navn || !is_email($email) || strlen($pw) < 8) era_pl_back(['fejl' => 'felter']);
        $existing = get_user_by('email', $email);
        if ($existing) {
            $user = wp_authenticate($existing->user_login, $pw);
            if (is_wp_error($user)) era_pl_back(['fejl' => 'login']);
        } else {
            $login = sanitize_user(strtolower($email), true);
            $uid = wp_insert_user(['user_login' => $login, 'user_email' => $email, 'user_pass' => $pw, 'display_name' => $navn, 'first_name' => $navn, 'role' => 'era_saelger']);
            if (is_wp_error($uid)) era_pl_back(['fejl' => 'server']);
            $user = get_user_by('id', $uid);
        }
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, true);
    }
    $telefon = $f('telefon') ?: get_user_meta($user->ID, 'era_pl_telefon', true);
    if ($f('telefon')) update_user_meta($user->ID, 'era_pl_telefon', $f('telefon'));

    $pick = fn($k, $list) => in_array($f($k), $list, true) ? $f($k) : '';
    $meta = [
        'type' => $pick('type', era_pl_types()),
        'sten' => $pick('sten', era_pl_materials()),
        'stand' => $pick('stand', era_pl_conditions()),
        'maal' => $f('maal'),
        'pris' => $pris,
        'by' => $f('by'),
        'navn' => $navn,
        'email' => $email,
        'telefon' => $telefon,
        'ip' => $ip,
    ];
    $beskrivelse = sanitize_textarea_field(wp_unslash($_POST['beskrivelse'] ?? ''));

    $post_id = wp_insert_post([
        'post_type' => 'era_preloved', 'post_status' => 'pending',
        'post_title' => $titel, 'post_content' => $beskrivelse, 'post_author' => $user->ID,
    ], true);
    if (is_wp_error($post_id)) era_pl_back(['fejl' => 'server']);
    foreach ($meta as $k => $v) update_post_meta($post_id, '_era_pl_' . $k, $v);
    update_post_meta($post_id, '_era_pl_tekst', $beskrivelse); // seller's own words, kept even after ERA rewrites the ad

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $mimes = ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $ids = [];
    $n = min(ERA_PL_MAX_FILES, count((array) $_FILES['billeder']['name']));
    for ($i = 0; $i < $n; $i++) {
        if ($_FILES['billeder']['error'][$i] !== UPLOAD_ERR_OK || $_FILES['billeder']['size'][$i] > ERA_PL_MAX_MB * MB_IN_BYTES) continue;
        $_FILES['era_pl_one'] = [
            'name' => $_FILES['billeder']['name'][$i], 'type' => $_FILES['billeder']['type'][$i],
            'tmp_name' => $_FILES['billeder']['tmp_name'][$i], 'error' => 0, 'size' => $_FILES['billeder']['size'][$i],
        ];
        $id = media_handle_upload('era_pl_one', $post_id, ['post_title' => $titel], ['test_form' => false, 'mimes' => $mimes]);
        if (!is_wp_error($id)) $ids[] = $id;
    }
    if (!$ids) { wp_delete_post($post_id, true); era_pl_back(['fejl' => 'billeder']); }
    update_post_meta($post_id, '_era_pl_images', $ids);
    set_post_thumbnail($post_id, $ids[0]);
    set_transient($rk, $count + 1, HOUR_IN_SECONDS);

    $body = "Nyt pre-loved bord venter på godkendelse:\n\n$titel\n";
    foreach (['type' => 'Type', 'sten' => 'Sten', 'maal' => 'Mål', 'stand' => 'Stand', 'pris' => 'Ønsket pris (kr.)', 'by' => 'By', 'navn' => 'Navn', 'email' => 'E-mail', 'telefon' => 'Telefon'] as $k => $l) {
        if ($meta[$k] !== '') $body .= "$l: {$meta[$k]}\n";
    }
    $body .= "\n$beskrivelse\n\nGodkend her: " . admin_url('post.php?post=' . $post_id . '&action=edit') . "\n";
    wp_mail('info@erastudio.dk', 'Nyt pre-loved bord: ' . $titel, $body, ['Reply-To: ' . $navn . ' <' . $email . '>']);

    wp_safe_redirect(add_query_arg('sendt', '1', era_pl_account_url()));
    exit;
}

/* Seller marks own table as sold. */
add_action('admin_post_era_pl_sold', function () {
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'era_pl_sold_' . $id)) wp_die('Ugyldig forespørgsel');
    $p = get_post($id);
    if (!$p || $p->post_type !== 'era_preloved' || ((int) $p->post_author !== get_current_user_id() && !current_user_can('edit_post', $id))) wp_die('Ingen adgang');
    update_post_meta($id, '_era_pl_solgt', '1');
    wp_mail('info@erastudio.dk', 'Pre-loved solgt: ' . $p->post_title, "Sælger har markeret bordet som solgt. Husk at sende faktura på kommission.\n\n" . admin_url('post.php?post=' . $id . '&action=edit'));
    wp_safe_redirect(era_pl_account_url());
    exit;
});

/* ---------- Admin: seller info box, columns, pending count ---------- */
add_action('add_meta_boxes', function () {
    add_meta_box('era_pl_info', 'Sælger og bord', function ($post) {
        $g = fn($k) => get_post_meta($post->ID, '_era_pl_' . $k, true);
        echo '<p style="margin-top:0">Godkend ved at trykke <b>Udgiv</b>. Afvis ved at flytte til papirkurven. Sælgers kontaktinfo vises ikke på siden.</p><table class="widefat striped"><tbody>';
        foreach (['type' => 'Type', 'sten' => 'Sten', 'maal' => 'Mål', 'stand' => 'Stand', 'pris' => 'Ønsket pris (kr.)', 'by' => 'By', 'navn' => 'Navn', 'email' => 'E-mail', 'telefon' => 'Telefon'] as $k => $l) {
            $v = $g($k);
            if ($k === 'email' && $v) $v = '<a href="mailto:' . esc_attr($v) . '">' . esc_html($v) . '</a>';
            elseif ($k === 'telefon' && $v) $v = '<a href="tel:' . esc_attr(preg_replace('/\s/', '', $v)) . '">' . esc_html($v) . '</a>';
            else $v = esc_html($v);
            echo '<tr><th style="width:140px">' . esc_html($l) . '</th><td>' . $v . '</td></tr>';
        }
        echo '</tbody></table>';
        if ($g('tekst')) echo '<p><b>Sælgers egen tekst:</b><br>' . nl2br(esc_html($g('tekst'))) . '</p><p><i>Skriv den salgsbare annonce i feltet ovenfor. Sælgers tekst gemmes her.</i></p>';
        echo '<p>';
        foreach ((array) $g('images') as $id) echo wp_get_attachment_image($id, 'thumbnail', false, ['style' => 'margin:6px 6px 0 0']);
        echo '</p>';
        wp_nonce_field('era_pl_save', 'era_pl_nonce');
        echo '<h4 style="margin:18px 0 6px">Ret oplysninger på siden</h4><table class="form-table" style="margin:0"><tbody>';
        foreach (era_pl_edit_fields() as $k => $l) echo '<tr><th style="padding:6px 10px 6px 0;width:160px"><label>' . esc_html($l) . '</label></th><td style="padding:6px 0"><input type="text" class="regular-text" name="era_pl[' . esc_attr($k) . ']" value="' . esc_attr(is_array($g($k)) ? implode(',', $g($k)) : $g($k)) . '"></td></tr>';
        echo '</tbody></table>';
        echo '<p><label><input type="checkbox" name="era_pl_solgt" value="1"' . checked($g('solgt'), '1', false) . '> Solgt</label></p>';
    }, 'era_preloved', 'normal', 'high');
});
add_action('save_post_era_preloved', function ($id) {
    if (!isset($_POST['era_pl_nonce']) || !wp_verify_nonce($_POST['era_pl_nonce'], 'era_pl_save') || !current_user_can('edit_post', $id)) return;
    foreach (era_pl_edit_fields() as $k => $l) {
        if (!isset($_POST['era_pl'][$k])) continue;
        $v = sanitize_text_field(wp_unslash($_POST['era_pl'][$k]));
        if ($k === 'pris' || $k === 'nypris') $v = (int) preg_replace('/\D/', '', $v) ?: '';
        if ($k === 'images') $v = array_values(array_filter(array_map('intval', explode(',', $v))));
        update_post_meta($id, '_era_pl_' . $k, $v);
    }
    update_post_meta($id, '_era_pl_solgt', empty($_POST['era_pl_solgt']) ? '' : '1');
});
add_filter('manage_era_preloved_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'era_img' => '', 'title' => 'Bord', 'era_pris' => 'Pris', 'era_saelger' => 'Sælger', 'date' => 'Dato'];
});
add_action('manage_era_preloved_posts_custom_column', function ($col, $id) {
    if ($col === 'era_img') echo get_the_post_thumbnail($id, [60, 60]);
    if ($col === 'era_pris') echo esc_html(number_format((int) get_post_meta($id, '_era_pl_pris', true), 0, ',', '.')) . ' kr.' . (get_post_meta($id, '_era_pl_solgt', true) ? ' <b>(solgt)</b>' : '');
    if ($col === 'era_saelger') echo esc_html(get_post_meta($id, '_era_pl_navn', true)) . '<br>' . esc_html(get_post_meta($id, '_era_pl_email', true));
}, 10, 2);
add_action('admin_menu', function () {
    global $menu;
    $n = (int) (wp_count_posts('era_preloved')->pending ?? 0);
    if (!$n) return;
    foreach ($menu as $k => $m) {
        if (($m[2] ?? '') === 'edit.php?post_type=era_preloved') $menu[$k][0] .= ' <span class="awaiting-mod">' . $n . '</span>';
    }
}, 99);

/* ---------- Front end ---------- */
add_action('template_redirect', function () {
    if (!is_post_type_archive('era_preloved') && !is_singular('era_preloved')) return;
    if (!era_pl_can_see()) { wp_safe_redirect(home_url('/'), 302); exit; }
    if (!era_pl_live()) add_action('wp_head', fn() => print('<meta name="robots" content="noindex,nofollow">' . "\n"), 1);
    get_header();
    if (is_singular('era_preloved')) era_pl_single(); elseif (!empty($_GET['konto'])) era_pl_account(); elseif (era_pl_v2()) era_pl_archive_v2(); else era_pl_archive();
    get_footer();
    exit;
});

function era_pl_edit_fields() {
    return ['pris' => 'Pris (kr.)', 'nypris' => 'Nypris (kr.)', 'nypris_link' => 'Link til nyt bord', 'type' => 'Type', 'sten' => 'Sten', 'maal' => 'Mål', 'stand' => 'Stand', 'by' => 'Står i (by)', 'images' => 'Billed-ID\'er (komma)'];
}
function era_pl_new_price($id) { $n = (int) get_post_meta($id, '_era_pl_nypris', true); return $n ? 'Nypris ' . number_format($n, 0, ',', '.') . ' kr.' : ''; }
function era_pl_price($id) { return number_format((int) get_post_meta($id, '_era_pl_pris', true), 0, ',', '.') . ' kr.'; }

function era_pl_commission_text() {
    $c = era_pl_commission();
    return $c ? 'Når bordet er solgt, betaler du ' . (int) $c . ' % af salgsprisen i kommission til ERA STUDIO, dog mindst ' . (int) era_pl_min() . ' kr. Bliver det ikke solgt, koster det intet.' : 'Når bordet er solgt, betaler du en kommission af salgsprisen til ERA STUDIO, som vi aftaler med dig. Bliver det ikke solgt, koster det intet.';
}

function era_pl_faq() {
    $c = (int) era_pl_commission(); $m = (int) era_pl_min();
    return [
        ['Hvordan sælger jeg mit brugte marmorbord?', 'Udfyld formularen på denne side med billeder, mål, sten, stand og din ønskede pris. Så skriver vi annoncen, lægger den på erastudio.dk og deler den på vores Instagram og Facebook. Interesserede købere kontakter os, og vi sætter dem i forbindelse med dig.'],
        ['Hvad koster det at sælge et bord gennem ERA?', "Det er gratis at sætte bordet til salg. Når bordet er solgt, betaler du $c % af salgsprisen i kommission, dog mindst $m kr. Bliver bordet ikke solgt, koster det intet."],
        ['Hvilke borde tager I imod?', 'Spiseborde, sofaborde, sideborde og piedestaler i marmor, travertin og anden natursten, i god stand. Bordet skal være lavet 100 % af natursten: både plade og ben eller fod skal være i samme sten. Borde med ben i fx træ, metal eller glas tager vi ikke imod. Bordet behøver ikke være fra ERA STUDIO.'],
        ['Hvem står for betaling og afhentning?', 'Køber og sælger aftaler fremvisning, betaling og afhentning direkte. ERA STUDIO formidler kontakten, men ejer ikke bordet og leverer det ikke.'],
        ['Hvor hurtigt kommer mit bord online?', 'Vi ser bordet igennem og lægger annoncen op, som regel inden for to arbejdsdage.'],
        ['Kan jeg købe et brugt travertinbord eller marmorbord hos jer?', 'Ja. Alle brugte borde til salg står øverst på denne side. Skriv eller ring til ERA STUDIO på +45 40 82 82 60, så sætter vi dig i forbindelse med sælger.'],
    ];
}

function era_pl_card($id) {
    $sold = get_post_meta($id, '_era_pl_solgt', true);
    $title = get_the_title($id);
    echo '<a class="era-pl-card' . ($sold ? ' sold' : '') . '" data-type="' . esc_attr(get_post_meta($id, '_era_pl_type', true)) . '" href="' . esc_url(get_permalink($id)) . '">';
    echo '<span class="im">' . get_the_post_thumbnail($id, 'large', ['loading' => 'lazy', 'alt' => esc_attr($title)]) . ($sold ? '<i>Solgt</i>' : '') . '</span>';
    echo '<b>' . esc_html($title) . '</b>';
    echo '<small>' . esc_html(implode(' · ', array_filter([get_post_meta($id, '_era_pl_sten', true), get_post_meta($id, '_era_pl_maal', true)]))) . '</small>';
    echo '<span class="pr">' . esc_html(era_pl_price($id)) . (era_pl_new_price($id) ? ' <s>' . esc_html(era_pl_new_price($id)) . '</s>' : '') . '</span>';
    echo '</a>';
}

/** Front page section: newest pre-loved tables + buy/sell CTAs. */
function era_pl_home() {
    if (!era_pl_live()) return;
    $q = new WP_Query(['post_type' => 'era_preloved', 'post_status' => 'publish', 'posts_per_page' => 4, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true]);
    echo '<section class="band era-pl-home" id="pre-loved"><div class="wrap">';
    echo '<div class="head"><div><div class="kicker">ERA Pre-loved</div><h2>Brugte borde i <em>natursten</em></h2></div>';
    echo '<p class="lead">Køb et brugt bord i marmor eller travertin, eller sælg dit eget gennem os. Vi skriver annoncen, deler den på vores medier og finder køberen.</p></div>';
    if ($q->have_posts()) {
        echo '<div class="era-pl-grid">';
        while ($q->have_posts()) { $q->the_post(); era_pl_card(get_the_ID()); }
        wp_reset_postdata();
        echo '</div>';
    }
    echo '<div class="cta era-pl-home-cta"><a class="btn" href="/pre-loved/">Se alle pre-loved borde</a><a class="btn ghost" href="/pre-loved/#saelg">Sælg dit bord</a></div>';
    echo '</div></section>';
}

/** New "universe" layout. PREVIEW: admins only until Maria approves. */
function era_pl_v2_live() { return true; }
function era_pl_v2() { return era_pl_v2_live() || current_user_can('manage_options'); }

function era_pl_archive_v2() {
    $q = new WP_Query(['post_type' => 'era_preloved', 'post_status' => 'publish', 'posts_per_page' => 60, 'orderby' => 'date', 'order' => 'DESC']);
    $types = [];
    foreach ($q->posts as $p) { $t = get_post_meta($p->ID, '_era_pl_type', true); if ($t) $types[$t] = true; }
    $buy_img = $q->have_posts() ? get_the_post_thumbnail_url($q->posts[0]->ID, 'large') : ERA_IMG . 'd-round-chairs.jpg';
    $c = (int) era_pl_commission(); $min = (int) era_pl_min();
    $errs = ['felter' => 'Udfyld venligst overskrift og pris, navn, e-mail og et kodeord på mindst 8 tegn, og sæt flueben ved vilkårene.', 'login' => 'Der findes allerede en profil med den e-mail, men kodeordet passer ikke. Log ind først, eller skriv til info@erastudio.dk.', 'billeder' => 'Tilføj mindst ét billede (JPG, PNG eller WEBP, højst ' . ERA_PL_MAX_MB . ' MB pr. billede).', 'mange' => 'Du har sendt flere borde på kort tid. Prøv igen om en time, eller skriv til info@erastudio.dk.', 'server' => 'Noget gik galt. Prøv igen, eller skriv til info@erastudio.dk.', 'luk' => 'Formularen er ikke åben endnu.'];
    $e = sanitize_key($_GET['fejl'] ?? '');
    ?>
<main class="era-pl era-plv">
  <nav class="plv-nav" aria-label="ERA Pre-loved">
    <a class="plv-brand" href="/pre-loved/">ERA <em>Pre-loved</em></a>
    <span class="plv-links"><a href="#koeb">Køb</a><a href="#spoergsmaal">Spørgsmål</a><a href="<?php echo esc_url(era_pl_account_url()); ?>"><?php echo is_user_logged_in() ? 'Mine borde' : 'Log ind'; ?></a><a class="plv-cta" href="#saelg-form">Sælg dit bord</a></span>
  </nav>

  <section class="plv-hero">
    <div class="kicker">ERA Pre-loved</div>
    <h1>Køb og sælg brugte borde i <em>marmor og travertin</em></h1>
    <p class="lead">Natursten holder i generationer. Her finder brugte borde i marmor og travertin et nyt hjem, formidlet af ERA STUDIO.</p>
    <div class="plv-how">
      <h2>Sådan fungerer det</h2>
      <ol>
        <li><b>Sælger lægger bordet op</b><span>Billeder, mål og ønsket pris. Det er gratis.</span></li>
        <li><b>Vi skriver annoncen og deler den</b><span>På erastudio.dk, Instagram og Facebook.</span></li>
        <li><b>Køber kontakter ERA</b><span>Vi sætter køber og sælger i forbindelse.</span></li>
        <li><b>I handler direkte</b><span>Betaling og afhentning aftales mellem køber og sælger. Sælger betaler <?php echo $c; ?> % i kommission (mindst <?php echo $min; ?> kr.), kun hvis bordet bliver solgt.</span></li>
      </ol>
    </div>
    <p class="plv-ask">Hvad vil du?</p>
    <div class="plv-paths">
      <a class="plv-path" href="#koeb">
        <span class="im"><img src="<?php echo esc_url($buy_img); ?>" alt=""></span>
        <span class="tx"><small>For købere</small><b>Jeg vil købe</b><span>Se brugte borde med pris og nypris. Skriv eller ring, så sætter vi dig i kontakt med sælger.</span><i>Se bordene →</i></span>
      </a>
      <a class="plv-path" href="#saelg">
        <span class="im"><img src="<?php echo ERA_IMG; ?>fichi-wide.jpg" alt=""></span>
        <span class="tx"><small>For sælgere</small><b>Jeg vil sælge</b><span>Gratis at oprette. Vi skriver annoncen, deler den og finder køberen. Du betaler kun, hvis bordet bliver solgt.</span><i>Sælg dit bord →</i></span>
      </a>
    </div>
  </section>

  <section class="plv-sec" id="koeb">
    <div class="plv-head"><div><div class="kicker">Køb</div><h2>Brugte borde til salg</h2></div>
      <ol class="plv-mini"><li><b>1</b> Find dit bord</li><li><b>2</b> Skriv eller ring til os</li><li><b>3</b> Hent bordet hos sælger</li></ol></div>
    <?php if (count($types) > 1) : ?>
    <div class="plv-filter" role="group" aria-label="Filtrér">
      <button type="button" class="on" data-f="">Alle</button>
      <?php foreach (array_keys($types) as $t) echo '<button type="button" data-f="' . esc_attr($t) . '">' . esc_html($t) . '</button>'; ?>
    </div>
    <?php endif; ?>
    <?php if ($q->have_posts()) : ?>
    <div class="era-pl-grid">
      <?php while ($q->have_posts()) : $q->the_post(); era_pl_card(get_the_ID()); endwhile; wp_reset_postdata(); ?>
    </div>
    <?php else : ?><p class="era-pl-empty">De første borde er på vej.</p><?php endif; ?>
    <div class="plv-contact"><span>Har du set et bord, du kan lide? Eller leder du efter noget bestemt?</span><a class="btn" href="tel:+4540828260">Ring +45 40 82 82 60</a><a class="btn ghost" href="mailto:info@erastudio.dk?subject=Pre-loved">Skriv til os</a></div>
  </section>

  <section class="plv-sec plv-sell" id="saelg">
    <div class="plv-head"><div><div class="kicker">Sælg</div><h2>Sælg dit brugte marmorbord eller travertinbord</h2></div>
      <p class="lead">Spiseborde, sofaborde og sideborde i marmor, travertin og anden natursten i god stand, også fra andre mærker end ERA STUDIO.</p><p class="plv-req"><b>Krav til bordet:</b> Bordet skal være lavet 100 % af natursten. Både bordplade og ben eller fod skal være i samme sten som pladen, så vi tager ikke imod borde med ben i fx træ, metal eller glas.</p></div>
    <ol class="era-pl-steps plv-dup">
      <li><b>Fortæl om dit bord</b><span>Billeder, mål, sten, stand og din ønskede pris. Det tager fem minutter, og din profil oprettes automatisk.</span></li>
      <li><b>Vi skriver annoncen</b><span>Vi skriver en salgsklar annonce, lægger den på erastudio.dk og deler den på Instagram og Facebook.</span></li>
      <li><b>Vi finder køberen</b><span>Købere kontakter os, og vi sætter dig i forbindelse med dem. I aftaler betaling og afhentning direkte.</span></li>
    </ol>

    <div class="plv-calc">
      <div><h3>Hvad får du for dit bord?</h3><p>Skriv din salgspris. Kommissionen er <?php echo $c; ?> %, dog mindst <?php echo $min; ?> kr., og betales kun ved salg.</p></div>
      <div class="plv-calc-io"><label>Salgspris<input type="text" inputmode="numeric" id="plv-price" value="15000"> kr.</label><p>Du får <b id="plv-out">12.000 kr.</b> <small>(kommission <span id="plv-fee">3.000 kr.</span>)</small></p></div>
    </div>

    <div class="plv-whyhead"><h3>Hvorfor sælge dit bord hos ERA?</h3></div>
    <div class="era-pl-why-grid plv-why">
      <div><b>Et sted kun for stenborde</b><span>Her kigger køberne efter netop borde i marmor og travertin. Dit smukke bord står mellem andre borde i natursten, ikke mellem alt muligt andet.</span></div>
      <div><b>Du betaler kun ved salg</b><span>På mange markedspladser betaler du for annoncen, uanset om bordet bliver solgt. Hos os er det gratis at sætte bordet til salg.</span></div>
      <div><b>En annonce, der sælger</b><span>Vi skriver teksten og fremhæver sten, mål og håndværk, så køberne forstår, hvad de får.</span></div>
      <div><b>De rigtige købere</b><span>Vores følgere og kunder elsker natursten og er villige til at betale for kvalitet.</span></div>
      <div><b>Vi tager henvendelserne</b><span>Vi sorterer de useriøse fra og sætter dig kun i kontakt med dem, der mener det. Din kontaktinfo vises aldrig.</span></div>
      <div><b>Hjælp til prisen</b><span>Vi kender markedet for natursten og giver dig gerne et råd om den rigtige pris.</span></div>
    </div>

    <div class="era-pl-form plv-form" id="saelg-form">
      <h3>Sæt dit bord til salg</h3>
      <?php if ($e && isset($errs[$e])) echo '<div class="err">' . esc_html($errs[$e]) . '</div>'; ?>
      <form class="form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="era_preloved">
        <input type="hidden" name="t" value="" class="era-pl-t">
        <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>

        <fieldset class="full"><legend><b>1</b> Bordet</legend><div class="form">
          <div class="full"><label for="pl-titel">Overskrift *</label><input id="pl-titel" name="titel" required maxlength="80" placeholder="fx Rundt spisebord i travertin, Ø 120 cm"></div>
          <div class="full"><label>Type</label><div class="chips">
            <?php foreach (era_pl_types() as $i => $v) echo '<label><input type="radio" name="type" value="' . esc_attr($v) . '"' . ($i ? '' : ' checked') . '><span>' . esc_html($v) . '</span></label>'; ?>
          </div></div>
          <div><label for="pl-sten">Sten</label><select id="pl-sten" name="sten"><?php foreach (era_pl_materials() as $v) echo '<option>' . esc_html($v) . '</option>'; ?></select></div>
          <div><label for="pl-maal">Mål (L × B × H i cm)</label><input id="pl-maal" name="maal" placeholder="fx 200 × 90 × 75"></div>
          <div><label for="pl-stand">Stand</label><select id="pl-stand" name="stand"><?php foreach (era_pl_conditions() as $v) echo '<option>' . esc_html($v) . '</option>'; ?></select></div>
          <div><label for="pl-by">Hvor står bordet? (by)</label><input id="pl-by" name="by" autocomplete="address-level2"></div>
          <div class="full"><label for="pl-besk">Fortæl os om bordet</label><textarea id="pl-besk" name="beskrivelse" maxlength="3000" placeholder="Hvor gammelt er det, hvor er det købt, og hvad gav du for det? Er der ridser eller skader? Vi skriver selve annoncen."></textarea></div>
        </div></fieldset>

        <fieldset class="full"><legend><b>2</b> Billeder</legend>
          <label class="plv-drop" for="pl-bil"><span>Vælg 1-<?php echo ERA_PL_MAX_FILES; ?> billeder</span><small>Gerne i dagslys og fra flere sider. JPG, PNG eller WEBP.</small><input id="pl-bil" name="billeder[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required></label>
          <div class="plv-thumbs" id="plv-thumbs"></div>
        </fieldset>

        <fieldset class="full"><legend><b>3</b> Pris</legend><div class="form">
          <div><label for="pl-pris">Ønsket pris i kr. *</label><input id="pl-pris" name="pris" required inputmode="numeric" placeholder="fx 8000"></div>
          <div class="plv-hint" id="plv-hint">Vi giver dig gerne et råd om prisen, når vi har set bordet.</div>
        </div></fieldset>

        <fieldset class="full"><legend><b>4</b> Dig</legend><div class="form">
          <?php if (is_user_logged_in()) : ?>
          <div class="full era-pl-me">Du er logget ind som <b><?php echo esc_html(wp_get_current_user()->display_name); ?></b>.</div>
          <div><label for="pl-tlf">Telefon</label><input id="pl-tlf" name="telefon" type="tel" autocomplete="tel" value="<?php echo esc_attr(get_user_meta(get_current_user_id(), 'era_pl_telefon', true)); ?>"></div>
          <?php else : ?>
          <div><label for="pl-navn">Navn *</label><input id="pl-navn" name="navn" required autocomplete="name"></div>
          <div><label for="pl-email">E-mail *</label><input id="pl-email" name="email" type="email" required autocomplete="email"></div>
          <div><label for="pl-kode">Vælg et kodeord * (mindst 8 tegn)</label><input id="pl-kode" name="kodeord" type="password" required minlength="8" autocomplete="new-password"></div>
          <div><label for="pl-tlf">Telefon</label><input id="pl-tlf" name="telefon" type="tel" autocomplete="tel"></div>
          <div class="full era-pl-me">Med e-mail og kodeord kan du senere logge ind og følge dine borde. Har du allerede en profil? <a href="<?php echo esc_url(era_pl_account_url()); ?>">Log ind</a>.</div>
          <?php endif; ?>
          <div class="full era-pl-terms"><label><input type="checkbox" name="vilkaar" value="1" required> Jeg ejer bordet, bordet er lavet 100 % af natursten med ben i samme sten som pladen, og jeg accepterer, at ERA STUDIO viser og deler annoncen på erastudio.dk, Instagram og Facebook, og at jeg betaler ERA STUDIO <?php echo $c; ?> % kommission af salgsprisen (mindst <?php echo $min; ?> kr.), hvis bordet sælges til en køber, der har fundet det gennem ERA. Salg, betaling og afhentning aftales direkte mellem mig og køber. Mine kontaktoplysninger vises ikke offentligt. Læs vores <a href="/kunde-privatlivspolitik/">privatlivspolitik</a>.</label></div>
          <div class="full"><button class="btn" type="submit">Send mit bord</button></div>
        </div></fieldset>
      </form>
    </div>
  </section>

  <a class="plv-fab" href="#saelg-form">Sælg dit bord</a>
  <section class="plv-sec era-pl-faq" id="spoergsmaal">
    <div class="plv-head"><div><div class="kicker">Spørgsmål og svar</div><h2>Sådan sælger og køber du et brugt stenbord</h2></div></div>
    <div class="era-pl-faq-list"><?php foreach (era_pl_faq() as $f) echo '<details><summary>' . esc_html($f[0]) . '</summary><p>' . esc_html($f[1]) . '</p></details>'; ?></div>
    <div class="plv-contact"><span>Kan du ikke finde svaret?</span><a class="btn" href="tel:+4540828260">Ring +45 40 82 82 60</a><a class="btn ghost" href="mailto:info@erastudio.dk?subject=Pre-loved">info@erastudio.dk</a></div>
  </section>
</main>
<script>
(function(){
  var hd=document.querySelector('header.top'),nv=document.querySelector('.plv-nav');function st(){if(hd&&nv)nv.style.top=((parseFloat(getComputedStyle(hd).top)||0)+hd.offsetHeight)+'px';}st();addEventListener('resize',st);
  document.querySelectorAll('.era-pl-t').forEach(function(i){i.value=Math.floor(Date.now()/1000)});
  var kr=function(n){return Math.round(n).toLocaleString('da-DK')+' kr.'};
  var C=<?php echo $c; ?>/100, MIN=<?php echo $min; ?>;
  var p=document.getElementById('plv-price');
  function calc(){var v=parseInt((p.value||'').replace(/\D/g,''))||0;var f=v?Math.max(v*C,MIN):0;document.getElementById('plv-fee').textContent=kr(f);document.getElementById('plv-out').textContent=kr(Math.max(v-f,0));}
  if(p){p.addEventListener('input',calc);calc();}
  var pp=document.getElementById('pl-pris'),h=document.getElementById('plv-hint');
  if(pp&&h){pp.addEventListener('input',function(){var v=parseInt((pp.value||'').replace(/\D/g,''))||0;h.textContent=v?'Sælges bordet til '+kr(v)+', får du '+kr(v-Math.max(v*C,MIN))+'.':'Vi giver dig gerne et råd om prisen, når vi har set bordet.';});}
  var fi=document.getElementById('pl-bil'),th=document.getElementById('plv-thumbs');
  if(fi&&th){fi.addEventListener('change',function(){th.innerHTML='';[].slice.call(fi.files,0,<?php echo ERA_PL_MAX_FILES; ?>).forEach(function(f){var i=document.createElement('img');i.src=URL.createObjectURL(f);th.appendChild(i);});});}
  document.querySelectorAll('.plv-filter button').forEach(function(b){b.addEventListener('click',function(){document.querySelectorAll('.plv-filter button').forEach(function(x){x.classList.toggle('on',x===b)});var f=b.getAttribute('data-f');document.querySelectorAll('#koeb .era-pl-card').forEach(function(c){c.style.display=(!f||c.getAttribute('data-type')===f)?'':'none'});});});
})();
</script>
    <?php
}

function era_pl_archive() {
    $q = new WP_Query(['post_type' => 'era_preloved', 'post_status' => 'publish', 'posts_per_page' => 48, 'orderby' => 'date', 'order' => 'DESC']);
    ?>
<main class="era-pl">
  <section class="era-pl-hero wrap">
    <div class="kicker">ERA Pre-loved</div>
    <h1>Køb og sælg brugte borde i <em>marmor og travertin</em></h1>
    <p class="lead">Udvalgte brugte borde i marmor og travertin fra private hjem, formidlet af ERA STUDIO. Natursten holder i generationer, og et godt bord fortjener et nyt hjem.</p>
    <div class="cta"><a class="btn" href="#saelg">Sælg dit bord</a><a class="btn ghost" href="#borde">Se bordene</a><a class="btn ghost" href="<?php echo esc_url(era_pl_account_url()); ?>"><?php echo is_user_logged_in() ? 'Mine borde' : 'Log ind'; ?></a></div>
  </section>

  <section class="wrap" id="borde">
    <?php if ($q->have_posts()) : ?>
    <div class="era-pl-grid">
      <?php while ($q->have_posts()) : $q->the_post(); era_pl_card(get_the_ID()); endwhile; wp_reset_postdata(); ?>
    </div>
    <?php else : ?>
    <p class="era-pl-empty">De første borde er på vej. Har du et bord i natursten, du vil sælge? <a href="#saelg">Sæt det til salg her</a>.</p>
    <?php endif; ?>
  </section>

  <section class="band era-pl-how">
    <div class="wrap">
      <div class="head"><div><div class="kicker">Sælg gennem ERA</div><h2>Sådan sælger du dit bord</h2></div>
      <p class="lead">Du gør det, du er god til: tager gode billeder. Vi gør resten.</p></div>
      <ol class="era-pl-steps">
        <li><b>Opret dit bord</b><span>Lav en gratis sælgerprofil, læg billeder op, og fortæl os om bordet: mål, sten, stand og din ønskede pris. Det tager fem minutter.</span></li>
        <li><b>Vi skriver annoncen</b><span>Vi skriver en salgsklar annonce ud fra dine oplysninger, lægger den på erastudio.dk og deler den på vores Instagram og Facebook.</span></li>
        <li><b>Vi finder køberen</b><span>Interesserede købere kontakter os, og vi sætter dem i forbindelse med dig. Du og køber aftaler fremvisning, betaling og afhentning direkte. <?php echo esc_html(era_pl_commission_text()); ?></span></li>
      </ol>
    </div>
  </section>

  <section class="wrap era-pl-why">
    <div class="head"><div><div class="kicker">Hvorfor sælge hos ERA?</div><h2>Det får du for kommissionen</h2></div>
    <p class="lead">Du betaler kun, hvis bordet bliver solgt. <?php echo esc_html(era_pl_commission_text()); ?></p></div>
    <div class="era-pl-why-grid">
      <div><b>En annonce, der sælger</b><span>Vi skriver teksten for dig og fremhæver sten, mål, håndværk og pleje, så køberne forstår, hvad de får.</span></div>
      <div><b>De rigtige købere</b><span>Bordet vises for vores følgere og kunder, der leder efter borde i natursten og er villige til at betale for kvalitet.</span></div>
      <div><b>Deling på vores medier</b><span>Vi deler bordet på ERA STUDIOs Instagram og Facebook, ikke kun i en lang liste af annoncer.</span></div>
      <div><b>Vi tager henvendelserne</b><span>Købere kontakter os først. Vi sorterer de useriøse fra og sætter dig kun i forbindelse med dem, der mener det.</span></div>
      <div><b>Hjælp til prisen</b><span>Vi kender markedet for natursten og giver dig gerne et råd om den rigtige pris.</span></div>
      <div><b>Din kontaktinfo er privat</b><span>Dit navn, din e-mail og dit telefonnummer vises aldrig på siden.</span></div>
    </div>
  </section>

  <section class="wrap era-pl-faq">
    <div class="head"><div><div class="kicker">Spørgsmål og svar</div><h2>Sådan sælger du et brugt stenbord</h2></div></div>
    <div class="era-pl-faq-list">
      <?php foreach (era_pl_faq() as $f) echo '<details><summary>' . esc_html($f[0]) . '</summary><p>' . esc_html($f[1]) . '</p></details>'; ?>
    </div>
  </section>

  <section class="wrap era-pl-form" id="saelg">
    <div class="head"><div><div class="kicker">Sælg dit bord</div><h2>Sælg dit brugte marmorbord eller travertinbord</h2></div>
    <p class="lead">Vi tager imod brugte spiseborde, sofaborde og sideborde i marmor, travertin og anden natursten i god stand, også fra andre mærker end ERA STUDIO. Det koster intet at sætte bordet til salg.</p><p class="plv-req"><b>Krav til bordet:</b> Bordet skal være lavet 100 % af natursten. Både bordplade og ben eller fod skal være i samme sten som pladen, så vi tager ikke imod borde med ben i fx træ, metal eller glas.</p></div>
    <?php
      $errs = ['felter' => 'Udfyld venligst overskrift og pris, navn, e-mail og et kodeord på mindst 8 tegn, og sæt flueben ved vilkårene.', 'login' => 'Der findes allerede en profil med den e-mail, men kodeordet passer ikke. Log ind først, eller skriv til info@erastudio.dk.', 'billeder' => 'Tilføj mindst ét billede (JPG, PNG eller WEBP, højst ' . ERA_PL_MAX_MB . ' MB pr. billede).', 'mange' => 'Du har sendt flere borde på kort tid. Prøv igen om en time, eller skriv til info@erastudio.dk.', 'server' => 'Noget gik galt. Prøv igen, eller skriv til info@erastudio.dk.', 'luk' => 'Formularen er ikke åben endnu.'];
      $e = sanitize_key($_GET['fejl'] ?? '');
      if ($e && isset($errs[$e])) echo '<div class="err">' . esc_html($errs[$e]) . '</div>';
    ?>
    <form class="form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="era_preloved">
      <input type="hidden" name="t" value="" class="era-pl-t">
      <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="full"><label for="pl-titel">Overskrift *</label><input id="pl-titel" name="titel" required maxlength="80" placeholder="fx Rundt spisebord i travertin, Ø 120 cm"></div>
      <div class="full"><label>Type</label><div class="chips">
        <?php foreach (era_pl_types() as $i => $v) echo '<label><input type="radio" name="type" value="' . esc_attr($v) . '"' . ($i ? '' : ' checked') . '><span>' . esc_html($v) . '</span></label>'; ?>
      </div></div>
      <div><label for="pl-sten">Sten</label><select id="pl-sten" name="sten"><?php foreach (era_pl_materials() as $v) echo '<option>' . esc_html($v) . '</option>'; ?></select></div>
      <div><label for="pl-maal">Mål (L × B × H i cm)</label><input id="pl-maal" name="maal" placeholder="fx 200 × 100 × 75"></div>
      <div><label for="pl-stand">Stand</label><select id="pl-stand" name="stand"><?php foreach (era_pl_conditions() as $v) echo '<option>' . esc_html($v) . '</option>'; ?></select></div>
      <div><label for="pl-pris">Ønsket pris i kr. *</label><input id="pl-pris" name="pris" required inputmode="numeric" placeholder="fx 8000"></div>
      <div class="full"><label for="pl-besk">Fortæl os om bordet</label><textarea id="pl-besk" name="beskrivelse" maxlength="3000" placeholder="Hvor gammelt er bordet, hvor er det købt, og hvad gav du for det? Er der skader eller ridser? Kan det skilles ad? Hvorfor sælger du? Vi skriver selve annoncen ud fra det."></textarea></div>
      <div class="full"><label for="pl-bil">Billeder * (1-<?php echo ERA_PL_MAX_FILES; ?> stk., gerne i dagslys og fra flere sider)</label><input id="pl-bil" name="billeder[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required></div>
      <?php if (is_user_logged_in()) : ?>
      <div class="full era-pl-me">Du er logget ind som <b><?php echo esc_html(wp_get_current_user()->display_name); ?></b>. Bordet lægges på <a href="<?php echo esc_url(era_pl_account_url()); ?>">din side</a>.</div>
      <div><label for="pl-tlf">Telefon</label><input id="pl-tlf" name="telefon" type="tel" autocomplete="tel" value="<?php echo esc_attr(get_user_meta(get_current_user_id(), 'era_pl_telefon', true)); ?>"></div>
      <?php else : ?>
      <div class="full era-pl-me">Din sælgerprofil oprettes automatisk, så du kan følge dine borde og lægge flere op. Har du allerede en profil? <a href="<?php echo esc_url(era_pl_account_url()); ?>">Log ind</a>.</div>
      <div><label for="pl-navn">Navn *</label><input id="pl-navn" name="navn" required autocomplete="name"></div>
      <div><label for="pl-email">E-mail *</label><input id="pl-email" name="email" type="email" required autocomplete="email"></div>
      <div><label for="pl-kode">Vælg et kodeord * (mindst 8 tegn)</label><input id="pl-kode" name="kodeord" type="password" required minlength="8" autocomplete="new-password"></div>
      <div><label for="pl-tlf">Telefon</label><input id="pl-tlf" name="telefon" type="tel" autocomplete="tel"></div>
      <?php endif; ?>
      <div><label for="pl-by">By / postnummer (hvor står bordet?)</label><input id="pl-by" name="by" autocomplete="address-level2"></div>
      <div class="full era-pl-terms"><label><input type="checkbox" name="vilkaar" value="1" required> Jeg ejer bordet, bordet er lavet 100 % af natursten med ben i samme sten som pladen, og jeg accepterer, at ERA STUDIO viser og deler annoncen på erastudio.dk, Instagram og Facebook, og at jeg betaler ERA STUDIO <?php $c = era_pl_commission(); echo $c ? (int) $c . ' %' : 'en aftalt'; ?> kommission af salgsprisen (mindst <?php echo (int) era_pl_min(); ?> kr.), hvis bordet sælges til en køber, der har fundet det gennem ERA. Salg, betaling og afhentning aftales direkte mellem mig og køber. Mine kontaktoplysninger vises ikke offentligt. Læs vores <a href="/kunde-privatlivspolitik/">privatlivspolitik</a>.</label></div>
      <div class="full"><button class="btn" type="submit">Send mit bord</button></div>
    </form>
    <script>document.querySelectorAll('.era-pl-t').forEach(function(i){i.value=Math.floor(Date.now()/1000)});</script>
  </section>
</main>
    <?php
}

function era_pl_account() {
    $status = ['pending' => 'Afventer godkendelse', 'publish' => 'Til salg', 'draft' => 'Kladde', 'private' => 'Skjult'];
    ?>
<main class="era-pl era-pl-account wrap">
  <p class="era-pl-back"><a href="/pre-loved/">← Alle pre-loved borde</a></p>
  <?php if (!is_user_logged_in()) : ?>
  <div class="era-pl-login">
    <div class="kicker">ERA Pre-loved</div>
    <h1>Log ind</h1>
    <p class="lead">Log ind med den e-mail og det kodeord, du valgte, da du satte dit første bord til salg.</p>
    <?php wp_login_form(['redirect' => era_pl_account_url(), 'label_username' => 'E-mail', 'label_password' => 'Kodeord', 'label_remember' => 'Husk mig', 'label_log_in' => 'Log ind', 'remember' => true]); ?>
    <p>Glemt kodeord? Skriv til <a href="mailto:info@erastudio.dk">info@erastudio.dk</a>, så hjælper vi.</p>
    <p>Ny sælger? <a href="/pre-loved/#saelg">Sæt dit første bord til salg</a>, så oprettes din profil automatisk.</p>
  </div>
  <?php else :
    $q = new WP_Query(['post_type' => 'era_preloved', 'author' => get_current_user_id(), 'post_status' => ['pending', 'publish', 'draft', 'private'], 'posts_per_page' => 50]);
  ?>
  <div class="head"><div><div class="kicker">Min side</div><h1>Mine borde</h1></div>
  <p class="lead">Hej <?php echo esc_html(wp_get_current_user()->display_name); ?>. Her kan du følge dine borde. <a href="<?php echo esc_url(wp_logout_url(home_url('/pre-loved/'))); ?>">Log ud</a></p></div>
  <?php if (!empty($_GET['sendt'])) : ?><div class="ok"><b>Tak, vi har modtaget dit bord.</b> Vi skriver annoncen og lægger den op, som regel inden for to arbejdsdage.</div><?php endif; ?>
  <?php if ($q->have_posts()) : ?>
  <div class="era-pl-mine">
    <?php while ($q->have_posts()) : $q->the_post(); $id = get_the_ID(); $sold = get_post_meta($id, '_era_pl_solgt', true); ?>
    <div class="row">
      <span class="im"><?php the_post_thumbnail('thumbnail'); ?></span>
      <span class="tx"><b><?php the_title(); ?></b><small><?php echo esc_html(era_pl_price($id)); ?> · <?php echo esc_html($sold ? 'Solgt' : ($status[get_post_status()] ?? '')); ?></small></span>
      <span class="ac">
        <?php if (get_post_status() === 'publish') echo '<a href="' . esc_url(get_permalink()) . '">Se annonce</a>'; ?>
        <?php if (!$sold) : ?><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="era_pl_sold"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field('era_pl_sold_' . $id); ?><button class="btn ghost" type="submit">Markér som solgt</button></form><?php endif; ?>
      </span>
    </div>
    <?php endwhile; wp_reset_postdata(); ?>
  </div>
  <?php else : ?><p>Du har ingen borde endnu.</p><?php endif; ?>
  <p style="margin-top:32px"><a class="btn" href="/pre-loved/#saelg">Sæt et bord til salg</a></p>
  <p class="note">Vil du ændre pris, billeder eller tekst? Skriv til <a href="mailto:info@erastudio.dk">info@erastudio.dk</a>, så retter vi annoncen.</p>
  <?php endif; ?>
</main>
    <?php
}

function era_pl_single() {
    the_post();
    $id = get_the_ID();
    $g = fn($k) => get_post_meta($id, '_era_pl_' . $k, true);
    $imgs = array_filter((array) $g('images')) ?: array_filter([get_post_thumbnail_id($id)]);
    $sold = $g('solgt');
    $subject = rawurlencode('Pre-loved: ' . get_the_title());
    ?>
<main class="era-pl era-pl-single wrap">
  <p class="era-pl-back"><a href="/pre-loved/">← Alle pre-loved borde</a></p>
  <div class="era-pl-detail">
    <div class="era-pl-pics"><?php foreach ($imgs as $i => $im) echo wp_get_attachment_image($im, 'large', false, ['loading' => $i ? 'lazy' : 'eager']); ?></div>
    <div class="era-pl-info">
      <div class="kicker">ERA Pre-loved</div>
      <h1><?php the_title(); ?></h1>
      <p class="pr"><?php echo $sold ? 'Solgt' : esc_html(era_pl_price($id)); ?></p>
      <?php if (era_pl_new_price($id)) : ?><p class="era-pl-new"><?php echo esc_html(era_pl_new_price($id)); ?><?php if ($g('nypris_link')) echo ' · <a href="' . esc_url($g('nypris_link')) . '">Se bordet som nyt</a>'; ?></p><?php endif; ?>
      <dl>
        <?php foreach (['type' => 'Type', 'sten' => 'Sten', 'maal' => 'Mål', 'stand' => 'Stand', 'by' => 'Står i'] as $k => $l) if ($g($k)) echo '<dt>' . esc_html($l) . '</dt><dd>' . esc_html($g($k)) . '</dd>'; ?>
      </dl>
      <?php if (get_the_content()) echo '<div class="txt">' . wpautop(esc_html(get_the_content())) . '</div>'; ?>
      <?php if (!$sold) : ?>
      <div class="cta"><a class="btn" href="mailto:info@erastudio.dk?subject=<?php echo $subject; ?>">Jeg er interesseret</a><a class="btn ghost" href="tel:+4540828260">Ring +45 40 82 82 60</a></div>
      <?php endif; ?>
      <p class="note">Brugt bord fra et privat hjem, formidlet af ERA STUDIO. Skriv eller ring til os, så sætter vi dig i forbindelse med sælger. Fremvisning, betaling og afhentning aftales direkte med sælger. ERA STUDIOs levering, montering og fortrydelsesret gælder ikke for pre-loved borde.</p>
    </div>
  </div>
</main>
    <?php
}

/* Page titles (Rank Math otherwise shows "Pre-loved Archive"). */
function era_pl_title($t) {
    if (is_post_type_archive('era_preloved')) return !empty($_GET['konto']) ? 'Mine borde | ERA Pre-loved' : 'Sælg eller køb brugt marmorbord og travertinbord | ERA Pre-loved';
    if (is_singular('era_preloved')) return single_post_title('', false) . ', brugt | ERA Pre-loved';
    return $t;
}
add_filter('rank_math/frontend/title', 'era_pl_title', 20);
add_filter('pre_get_document_title', 'era_pl_title', 20);
add_filter('rank_math/frontend/description', function ($d) {
    return is_post_type_archive('era_preloved') ? 'Køb og sælg brugte borde i marmor og travertin gennem ERA STUDIO. Vi skriver annoncen, deler den på vores medier og finder køberen.' : $d;
}, 20);


/* SEO: titles, descriptions, sitemap and structured data. */
add_filter('rank_math/frontend/title', function ($t) {
    if (is_post_type_archive('era_preloved') && empty($_GET['konto'])) return 'Sælg eller køb brugt marmorbord og travertinbord | ERA Pre-loved';
    if (is_singular('era_preloved')) return single_post_title('', false) . ', brugt | ERA Pre-loved';
    return $t;
}, 30);
add_filter('rank_math/frontend/description', function ($d) {
    if (is_post_type_archive('era_preloved')) return 'Sælg dit brugte marmorbord eller travertinbord gennem ERA STUDIO. Vi skriver annoncen, deler den og finder køberen. Gratis at oprette, kommission kun ved salg.';
    if (is_singular('era_preloved')) {
        $id = get_queried_object_id();
        return wp_trim_words(get_the_title($id) . '. ' . era_pl_price($id) . (era_pl_new_price($id) ? ' (' . era_pl_new_price($id) . ')' : '') . '. ' . wp_strip_all_tags(get_post_field('post_content', $id)), 28, '…');
    }
    return $d;
}, 30);
add_filter('rank_math/frontend/robots', function ($r) {
    if (is_post_type_archive('era_preloved') && !empty($_GET['konto'])) { $r['index'] = 'noindex'; }
    return $r;
});
add_filter('rank_math/sitemap/exclude_post_type', function ($ex, $type) { return $type === 'era_preloved' ? false : $ex; }, 10, 2);
add_action('wp_footer', function () {
    if (!era_pl_live()) return;
    if (is_post_type_archive('era_preloved') && empty($_GET['konto'])) {
        $faq = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], era_pl_faq())];
        echo '<script type="application/ld+json">' . wp_json_encode($faq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
    if (is_singular('era_preloved')) {
        $id = get_queried_object_id();
        $g = fn($k) => get_post_meta($id, '_era_pl_' . $k, true);
        $imgs = array_values(array_filter(array_map(fn($i) => wp_get_attachment_image_url($i, 'large'), (array) $g('images'))));
        $p = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => get_the_title($id), 'description' => wp_strip_all_tags(get_post_field('post_content', $id)), 'image' => $imgs, 'material' => $g('sten'), 'category' => $g('type'),
            'offers' => ['@type' => 'Offer', 'price' => (int) $g('pris'), 'priceCurrency' => 'DKK', 'itemCondition' => 'https://schema.org/UsedCondition', 'availability' => $g('solgt') ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock', 'url' => get_permalink($id), 'seller' => ['@type' => 'Organization', 'name' => 'ERA STUDIO']]];
        echo '<script type="application/ld+json">' . wp_json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
}, 20);

/* Own sitemap for Pre-loved (Rank Math does not list this post type), linked from Rank Math's sitemap index. */
function era_pl_sitemap_lastmod() {
    $p = get_posts(['post_type' => 'era_preloved', 'post_status' => 'publish', 'numberposts' => 1, 'orderby' => 'modified']);
    return $p ? get_post_modified_time('c', true, $p[0]) : gmdate('c');
}
add_filter('rank_math/sitemap/index', function ($xml) {
    if (!era_pl_live()) return $xml;
    return $xml . '<sitemap><loc>' . esc_url(home_url('/sitemap-pre-loved.xml')) . '</loc><lastmod>' . esc_html(era_pl_sitemap_lastmod()) . "</lastmod></sitemap>\n";
});
add_action('init', function () {
    if (!era_pl_live() || strtok($_SERVER['REQUEST_URI'] ?? '', '?') !== '/sitemap-pre-loved.xml') return;
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    echo '<url><loc>' . esc_url(home_url('/pre-loved/')) . '</loc><lastmod>' . esc_html(era_pl_sitemap_lastmod()) . "</lastmod></url>\n";
    foreach (get_posts(['post_type' => 'era_preloved', 'post_status' => 'publish', 'numberposts' => 500]) as $p) {
        echo '<url><loc>' . esc_url(get_permalink($p)) . '</loc><lastmod>' . esc_html(get_post_modified_time('c', true, $p)) . "</lastmod></url>\n";
    }
    echo '</urlset>';
    exit;
}, 20);
