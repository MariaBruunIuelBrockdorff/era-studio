<?php
/* ===== ERA CRM (Maria 2026-12-25: "Undgå dobbeltregistreringer, tabte kundehenvendelser og unødvendigt kreditforbrug i Make") =====
 * Every enquiry and order is sent once to one webhook address, the moment something happens, so Make never has to look for news.
 * The case number ("F-2328", "O-2275") is the same every time: Make updates the row that has it, or adds a new one.
 * Does nothing until an address is saved under Forespørgsler > CRM-kobling. The address and key live in the database, never in the code. */

add_action('era_flow_status', fn($id) => era_crm_queue('F-' . $id, 'status'));
add_action('era_flow_start', fn($id) => era_crm_queue('F-' . $id, 'ny'));
/** Trade applications are cases too: they are followed up and sent to the CRM like the other enquiries. */
add_action('wp_after_insert_post', function ($id, $post, $update) {
    if ($update) return;
    if ($post->post_type === 'era_request' && strpos($post->post_title, 'Trade-ansøgning: ') === 0) {
        $f = era_crm_fields($post->post_content);
        foreach (['state' => 'ny', 'navn' => $f['Navn'] ?? '', 'kunde' => $f['E-mail'] ?? '', 'lang' => 'da'] as $k => $v) update_post_meta($id, '_era_' . $k, wp_slash($v));
        era_crm_queue('F-' . $id, 'ny');
    }
    if ($post->post_type === 'era_preloved' && $post->post_status === 'pending') era_crm_queue('P-' . $id, 'ny');
}, 10, 3);

/** Orders: paid, failed or cancelled. An order that is only waiting for payment is not news yet. */
add_action('woocommerce_order_status_changed', function ($id, $from, $to) {
    if (in_array($to, ['processing', 'failed', 'cancelled', 'refunded'], true)) era_crm_queue('O-' . $id, 'ordre');
}, 20, 3);

function era_crm_opt() { return wp_parse_args((array) get_option('era_crm', []), ['url' => '', 'key' => '']); }

/** Waits a moment, so files and details are in place and the customer is not kept waiting. */
function era_crm_queue($sag, $event, $try = 0) {
    if (!era_crm_opt()['url'] || !function_exists('as_schedule_single_action')) return;
    $args = [$sag, $event, $try];
    if ($try === 0 && as_has_scheduled_action('era_crm_push', $args, 'era')) return;
    as_schedule_single_action(time() + [30, 300, 3600, 21600, 86400][$try], 'era_crm_push', $args, 'era');
}

/** "Navn: Anna" lines above the customer's own message. */
function era_crm_fields($body) {
    [$top] = preg_split('/\n(?:Besked|Om virksomheden \/ projektet):\n/u', $body, 2);
    $f = [];
    foreach (explode("\n", $top) as $l) if (preg_match('/^([^:]{2,40}): (.+)$/u', trim($l), $m)) $f[$m[1]] = $m[2];
    return $f;
}

/** One flat row with the same columns for every case, or null when it is gone. */
function era_crm_row($sag) {
    [$t, $id] = explode('-', $sag) + ['', 0];
    $id = (int) $id;
    $row = array_fill_keys(['sag', 'type', 'status', 'dato', 'navn', 'email', 'telefon', 'virksomhed', 'land', 'by', 'sprog', 'produkt', 'sten', 'maal', 'antal', 'budget', 'beloeb', 'ring_op', 'kilde', 'besked', 'link'], '');
    $row['sag'] = $sag;
    if ($t === 'O') {
        $o = function_exists('wc_get_order') ? wc_get_order($id) : null;
        if (!$o) return null;
        $items = array_map(fn($i) => $i->get_quantity() . ' x ' . $i->get_name(), array_values($o->get_items()));
        return array_merge($row, ['type' => 'Ordre', 'status' => ['processing' => 'solgt', 'completed' => 'solgt', 'failed' => 'betaling fejlede', 'cancelled' => 'annulleret', 'refunded' => 'refunderet'][$o->get_status()] ?? $o->get_status(),
            'dato' => $o->get_date_created() ? $o->get_date_created()->date('c') : '', 'navn' => trim($o->get_formatted_billing_full_name()), 'email' => strtolower($o->get_billing_email()), 'telefon' => $o->get_billing_phone(),
            'virksomhed' => $o->get_billing_company(), 'land' => $o->get_billing_country(), 'by' => $o->get_billing_city(), 'produkt' => implode(', ', $items), 'beloeb' => (string) $o->get_total(),
            'kilde' => (string) $o->get_meta('_wc_order_attribution_utm_source'), 'besked' => $o->get_customer_note(), 'link' => $o->get_edit_order_url()]);
    }
    $p = get_post($id);
    if (!$p || $p->post_type !== ($t === 'P' ? 'era_preloved' : 'era_request')) return null;
    $row['dato'] = get_post_time('c', true, $p);
    if ($t === 'P') {
        $g = fn($k) => (string) get_post_meta($id, '_era_pl_' . $k, true);
        return array_merge($row, ['type' => 'Pre-loved', 'status' => 'ny', 'navn' => $g('navn'), 'email' => strtolower($g('email')), 'telefon' => $g('telefon'), 'by' => $g('by'), 'sprog' => 'da', 'produkt' => $p->post_title, 'sten' => $g('sten'), 'maal' => $g('maal'), 'beloeb' => $g('pris'), 'besked' => $g('tekst'), 'link' => admin_url('post.php?post=' . $id . '&action=edit')]);
    }
    $f = era_crm_fields($p->post_content) + array_fill_keys(['Navn', 'E-mail', 'Telefon', 'Virksomhed', 'Land', 'Land / by', 'By / adresse', 'Produkt', 'Fra produktsiden', 'Sten', 'Mål', 'Antal', 'Budget', 'Vil gerne ringes op', 'Fandt os via (kundens svar)', 'Kilde (kun ved cookie-ja)'], '');
    $msg = preg_split('/\n(?:Besked|Om virksomheden \/ projektet):\n/u', $p->post_content, 2)[1] ?? '';
    return array_merge($row, ['type' => strpos($p->post_title, 'Trade-ansøgning') === 0 ? 'Professionel' : 'Forespørgsel', 'status' => get_post_meta($id, '_era_state', true) ?: 'ny',
        'navn' => $f['Navn'], 'email' => strtolower($f['E-mail']), 'telefon' => $f['Telefon'], 'virksomhed' => $f['Virksomhed'], 'land' => $f['Land'] ?: $f['Land / by'], 'by' => $f['By / adresse'], 'sprog' => get_post_meta($id, '_era_lang', true) ?: 'da',
        'produkt' => $f['Fra produktsiden'] ?: $f['Produkt'], 'sten' => $f['Sten'], 'maal' => $f['Mål'], 'antal' => $f['Antal'], 'budget' => $f['Budget'], 'ring_op' => $f['Vil gerne ringes op'], 'kilde' => $f['Fandt os via (kundens svar)'] ?: $f['Kilde (kun ved cookie-ja)'],
        'besked' => trim(preg_replace('/\n+Godkend ved at oprette brugeren.*$/su', '', $msg)), 'link' => era_flow_url($id)]);
}

/** Returns '' when the CRM has taken the row, otherwise what went wrong. */
function era_crm_send($row) {
    $c = era_crm_opt();
    $r = wp_remote_post($c['url'], ['timeout' => 15, 'headers' => array_filter(['Content-Type' => 'application/json; charset=utf-8', 'x-make-apikey' => $c['key']]), 'body' => wp_json_encode($row, JSON_UNESCAPED_UNICODE)]);
    if (is_wp_error($r)) return $r->get_error_message();
    $code = (int) wp_remote_retrieve_response_code($r);
    return $code >= 200 && $code < 300 ? '' : 'Svar ' . $code;
}
add_action('era_crm_push', function ($sag, $event, $try = 0) {
    $row = era_crm_opt()['url'] ? era_crm_row($sag) : null;
    if (!$row) return;
    $err = era_crm_send(['haendelse' => $event] + $row);
    $log = (array) get_option('era_crm_fejl', []);
    unset($log[$sag]);
    if ($err !== '') {
        $log[$sag] = wp_date('d.m. H:i') . ': ' . $err;
        if ($try < 4) era_crm_queue($sag, $event, $try + 1); // after 5 minutes, 1 hour, 6 hours and 24 hours
    }
    update_option('era_crm_fejl', array_slice($log, -50, null, true), false);
}, 10, 3);

/* Forespørgsler > CRM-kobling */
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=era_request', 'CRM-kobling', 'CRM-kobling', 'manage_options', 'era-crm', function () {
        $c = era_crm_opt();
        $note = '';
        if (isset($_POST['era_crm']) && check_admin_referer('era_crm')) {
            $url = esc_url_raw(trim(wp_unslash($_POST['url'] ?? '')), ['https']);
            $key = sanitize_text_field(wp_unslash($_POST['key'] ?? ''));
            $c = ['url' => $url, 'key' => $key !== '' ? $key : ($url ? $c['key'] : '')];
            update_option('era_crm', $c, false);
            $note = 'Gemt.';
            if (isset($_POST['test']) && $url) {
                $err = era_crm_send(['haendelse' => 'test', 'sag' => 'TEST-1', 'type' => 'Forespørgsel', 'status' => 'ny', 'dato' => gmdate('c'), 'navn' => 'TEST ERA STUDIO', 'email' => ERA_REQ_TO, 'telefon' => '', 'virksomhed' => '', 'land' => 'Danmark', 'by' => 'København', 'sprog' => 'da', 'produkt' => 'Rundt travertin spisebord', 'sten' => 'Travertin', 'maal' => 'Ø130', 'antal' => '1', 'budget' => '', 'beloeb' => '', 'ring_op' => '', 'kilde' => 'test', 'besked' => 'Dette er en test.', 'link' => home_url('/')]);
                $note = $err === '' ? 'Testkunden er sendt til Make.' : 'Testen fejlede: ' . $err;
            }
        }
        $log = (array) get_option('era_crm_fejl', []); ?>
<div class="wrap"><h1>CRM-kobling</h1>
<?php if ($note) echo '<div class="notice notice-info"><p>' . esc_html($note) . '</p></div>'; ?>
<p>Hjemmesiden sender hver ny henvendelse og ordre til denne adresse. Er feltet tomt, sendes intet.</p>
<form method="post"><?php wp_nonce_field('era_crm'); ?><input type="hidden" name="era_crm" value="1">
<p><label>Webhook-adresse fra Make<br><input name="url" type="url" class="large-text" autocomplete="off" value="<?php echo esc_attr($c['url']); ?>"></label></p>
<p><label>Nøgle (valgfri)<br><input name="key" type="password" class="regular-text" autocomplete="new-password" placeholder="<?php echo $c['key'] ? 'Gemt. Udfyld kun for at skifte den.' : ''; ?>"></label></p>
<p><button class="button button-primary">Gem</button> <button class="button" name="test" value="1">Gem og send en testkunde</button></p></form>
<?php if ($log) { echo '<h2>Ikke modtaget af Make</h2><ul>'; foreach ($log as $k => $v) echo '<li>' . esc_html($k . ', ' . $v) . '</li>'; echo '</ul>'; } ?></div>
<?php });
});
