<?php
/* ===== ERA anmeldelser (Maria 2026-12-25: "Sæt gerne en mail op så vi kan få anmeldelse efter købet ... Jeg skal lige godkende dem") =====
 * No customer is ever mailed by the clock. The morning mail tells Maria who is ready, and each mail is sent only when Maria presses send.
 * Rules behind the limits: the request must be neutral and sent soon after the sale, otherwise it needs consent
 * (Forbrugerombudsmandens spamvejledning, 6.1), and customers may not be picked by how happy they are
 * (retningslinjer om brugeranmeldelser, afsnit 7, and Google's policy on rating manipulation). No reward is offered. */
const ERA_ANM_LINK = 'https://g.page/r/CbwuhopqZS0SEBM/review';
const ERA_ANM_FRA = 7;   // days from delivery to the first reminder
const ERA_ANM_TIL = 30;  // after this many days the customer must have said yes to newsletters
const ERA_ANM_SPOERG = 28; // days from payment to the question "is the table delivered?"

function era_anm_token($id) { return substr(hash_hmac('sha256', 'era-anm-' . $id, wp_salt('auth')), 0, 24); }
function era_anm_url($id) { return add_query_arg(['era_anm' => $id, 'n' => era_anm_token($id)], home_url('/')); }

/** When the customer got the table: Maria's own answer first, then the day the order was completed. 0 = not yet. */
function era_anm_leveret($o) {
    $t = (int) $o->get_meta('_era_leveret');
    if ($t) return $t;
    return $o->get_status() === 'completed' && $o->get_date_completed() ? $o->get_date_completed()->getTimestamp() : 0;
}

/** True only when the customer has confirmed the newsletter in MailPoet and not left it again. */
function era_anm_samtykke($email) {
    if (!class_exists('\MailPoet\API\API')) return false;
    try {
        return (\MailPoet\API\API::MP('v1')->getSubscriber($email)['status'] ?? '') === 'subscribed';
    } catch (\Throwable $e) {
        return false;
    }
}

/** ikke_leveret, klar, for_tidligt, vent, for_sent, sendt or nej. */
function era_anm_status($o) {
    $s = (string) $o->get_meta('_era_anm');
    if ($s === 'nej') return 'nej';
    if (strpos($s, 'sendt') === 0) return 'sendt';
    $lev = era_anm_leveret($o);
    if (!$lev) {
        // An order this old was delivered long ago: marking it delivered today must not reopen the 30 days.
        $k = $o->get_date_created();
        if (!$k || time() - $k->getTimestamp() < 270 * DAY_IN_SECONDS) return 'ikke_leveret';
        return era_anm_samtykke($o->get_billing_email()) ? 'klar' : 'for_sent';
    }
    if (strpos($s, 'vent:') === 0 && (int) substr($s, 5) > time()) return 'vent';
    $d = (time() - $lev) / DAY_IN_SECONDS;
    // A customer Maria is helping first keeps the place in the queue: the wait does not count.
    $til = ERA_ANM_TIL + 7 * (int) $o->get_meta('_era_anm_vent');
    if ($d > $til) return era_anm_samtykke($o->get_billing_email()) ? 'klar' : 'for_sent';
    return $d < ERA_ANM_FRA ? 'for_tidligt' : 'klar';
}

function era_anm_varer($o) { return implode(' og ', array_map(fn($i) => $i->get_name(), array_values($o->get_items()))); }

/** [subject, text]. Neutral on purpose: no offers, no praise of ourselves, no reward. */
function era_anm_mail($o) {
    $n = trim($o->get_billing_first_name());
    $nr = $o->get_order_number();
    $v = era_anm_varer($o);
    if (!in_array($o->get_billing_country(), ['', 'DK'], true)) return ['How was your purchase from ERA STUDIO?', "Hello $n,\n\nThis is about your order $nr from ERA STUDIO: $v.\n\nWould you tell us how you experienced the purchase? Please be honest about what was good and what could have been better. You can review the purchase on Google here:\n" . ERA_ANM_LINK . "\n\nThe review is voluntary. It is shown publicly on Google with the name on your Google account.\n\nYou are also welcome to reply with a photo of how it looks in your home. Please write whether we may show it on our website and Instagram. We never show it without your yes, and you can always change your mind.\n\nIf there is anything we should help you with, simply reply to this e-mail. We only ask once.\n\nKind regards,\nMaria\nERA STUDIO\n+45 40 82 82 60"];
    return ['Hvordan var dit køb hos ERA STUDIO?', "Hej $n\n\nDet gælder din ordre $nr hos ERA STUDIO: $v.\n\nVil du fortælle, hvordan du har oplevet købet? Skriv gerne ærligt, hvad der var godt, og hvad der kunne være bedre. Du kan anmelde købet på Google her:\n" . ERA_ANM_LINK . "\n\nAnmeldelsen er frivillig. Den bliver vist offentligt på Google med navnet på din Google-konto.\n\nDu er også velkommen til at svare på denne mail med et billede af, hvordan det ser ud hjemme hos dig. Skriv i så fald, om vi må vise det på vores hjemmeside og Instagram. Vi viser det aldrig uden dit ja, og du kan altid fortryde.\n\nEr der noget, vi skal hjælpe med, så svar bare på denne mail. Vi spørger kun denne ene gang.\n\nVenlig hilsen\nMaria\nERA STUDIO\n+45 40 82 82 60"];
}

/** Sends once per order, also if the button is pressed twice at the same moment. */
function era_anm_send($o) {
    $lock = 'era_anm_lock_' . $o->get_id();
    if (!add_option($lock, time(), '', false)) return false;
    [$sub, $txt] = era_anm_mail($o);
    $ok = wp_mail($o->get_billing_email(), $sub, $txt, ['Reply-To: ERA STUDIO <' . ERA_REQ_TO . '>']);
    if ($ok) {
        $o->update_meta_data('_era_anm', 'sendt:' . time());
        $o->save();
    }
    delete_option($lock);
    return $ok;
}

/** The page behind the link in the morning mail. Nothing happens until a button is pressed. */
add_action('template_redirect', function () {
    if (empty($_GET['era_anm']) || !is_string($_GET['era_anm'])) return;
    $id = absint($_GET['era_anm']);
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    $o = is_string($_GET['n'] ?? null) && hash_equals(era_anm_token($id), $_GET['n']) && function_exists('wc_get_order') ? wc_get_order($id) : null;
    if (!$o || $o->get_type() !== 'shop_order' || !in_array($o->get_status(), ['processing', 'completed'], true)) wp_die('Linket virker ikke længere. Find ordren i WooCommerce.', 'ERA STUDIO', ['response' => 404]);
    $st = era_anm_status($o);
    $fejl = '';
    $do = $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['gor'] ?? null) ? $_POST['gor'] : '';
    if ($do === 'leveret' && $st === 'ikke_leveret') $o->update_meta_data('_era_leveret', time());
    if ($do === 'send' && $st === 'klar' && !era_anm_send($o)) $fejl = 'Mailen blev ikke sendt. Prøv igen om lidt.';
    if ($do === 'vent' && $st === 'klar') { $o->update_meta_data('_era_anm', 'vent:' . (time() + 7 * DAY_IN_SECONDS)); $o->update_meta_data('_era_anm_vent', 1 + (int) $o->get_meta('_era_anm_vent')); }
    if ($do === 'nej' && $st !== 'sendt') $o->update_meta_data('_era_anm', 'nej');
    if ($do === 'fortryd' && in_array($st, ['nej', 'vent'], true)) $o->delete_meta_data('_era_anm');
    if ($do !== '') { $o->save(); $st = era_anm_status($o); }
    [$sub, $txt] = era_anm_mail($o);
    $msg = ['ikke_leveret' => 'Er bordet leveret til kunden? Så kan du spørge om en anmeldelse en uge efter.', 'for_tidligt' => 'Bordet er leveret. Kunden kommer på din liste, når der er gået en uge.', 'klar' => 'Læs mailen, og send den, hvis den er rigtig.', 'vent' => 'Du bliver mindet om kunden igen om en uge.',
        'for_sent' => 'Det er for længe siden, bordet blev leveret. Nu må mailen kun sendes, hvis kunden har sagt ja til at få mails fra jer.', 'sendt' => 'Mailen er sendt. Kunden bliver ikke spurgt igen.', 'nej' => 'Kunden bliver ikke spurgt.'][$st];
    $btn = ['ikke_leveret' => ['leveret' => 'Ja, bordet er leveret'], 'klar' => ['send' => 'Send mailen', 'vent' => 'Vent en uge, jeg hjælper kunden først', 'nej' => 'Skal ikke spørges'], 'vent' => ['fortryd' => 'Fortryd'], 'nej' => ['fortryd' => 'Fortryd']][$st] ?? []; ?>
<!doctype html><html lang="da"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Anmeldelse | ERA STUDIO</title>
<style>body{margin:0;background:#171614;color:#efece4;font:18px/1.5 Georgia,serif;display:grid;place-items:center;min-height:100vh}main{width:min(560px,100vw - 40px);padding:32px 0;box-sizing:border-box}h1{font-weight:400;font-size:30px;margin:0}p{margin:0 0 22px}.o{color:#b8b2a4}.m{background:#efece4;color:#171614;padding:22px;margin:0 0 22px;font-size:16px;white-space:pre-line;overflow-wrap:anywhere}.m b{display:block;margin:0 0 12px}button{display:block;width:100%;margin:0 0 10px;padding:15px;font:inherit;background:none;color:inherit;border:1px solid #5a564d;cursor:pointer}button:first-child{background:#efece4;color:#171614}.h{font-size:15px;color:#b8b2a4;margin:14px 0 0}</style>
<main><h1><?php echo esc_html(trim($o->get_formatted_billing_full_name()) ?: 'Kunde'); ?></h1><p class="o"><?php echo esc_html('Ordre ' . $o->get_order_number() . ', ' . era_anm_varer($o)); ?></p><p role="status"><?php echo esc_html($fejl ?: $msg); ?></p>
<?php if ($st === 'klar') echo '<div class="m"><b>' . esc_html($sub) . '</b>' . esc_html($txt) . '</div>'; ?>
<form method="post"><?php foreach ($btn as $k => $l) echo '<button name="gor" value="' . esc_attr($k) . '">' . esc_html($l) . '</button>'; ?></form>
<?php if ($st === 'klar') echo '<p class="h">Er kunden utilfreds, så hjælp først, og spørg bagefter. "Skal ikke spørges" er til køb, der er fortrudt, og til kunder, der har bedt om ikke at få mails. Google og Forbrugerombudsmanden tillader ikke, at man kun spørger de glade kunder.</p>'; ?></main></html>
<?php exit;
}, 0);

/** Paid orders, newest first. */
function era_anm_ordrer($days, $limit = 200) {
    return function_exists('wc_get_orders') ? wc_get_orders(['type' => 'shop_order', 'status' => ['processing', 'completed'], 'limit' => $limit, 'orderby' => 'date', 'order' => 'DESC', 'date_created' => '>' . (time() - $days * DAY_IN_SECONDS)]) : [];
}

/** Two more sections in Maria's morning mail. */
add_filter('era_flow_todo', function ($out) {
    $klar = $lev = [];
    foreach (era_anm_ordrer(400) as $o) {
        if (!$o->get_billing_email()) continue;
        $st = era_anm_status($o);
        $n = trim($o->get_formatted_billing_full_name());
        $x = 'Ordre ' . $o->get_order_number() . ', ' . era_anm_varer($o);
        // Old orders with consent stay on the page in WordPress and do not fill the morning mail.
        if ($st === 'klar' && time() - era_anm_leveret($o) < (ERA_ANM_TIL + 7 * (int) $o->get_meta('_era_anm_vent')) * DAY_IN_SECONDS) $klar[] = [$n, $x, [['Læs og send', era_anm_url($o->get_id())]]];
        $d = $o->get_date_created() ? (time() - $o->get_date_created()->getTimestamp()) / DAY_IN_SECONDS : 0;
        if ($st === 'ikke_leveret' && $d >= ERA_ANM_SPOERG && fmod($d - ERA_ANM_SPOERG, 14) < 1) $lev[] = [$n, $x, [['Ja, det er leveret', era_anm_url($o->get_id())]]]; // asked once every other week
    }
    if ($klar) $out[] = ['Spørg om en anmeldelse', 'Mailen er skrevet. Den bliver først sendt, når du trykker på send.', $klar];
    if ($lev) $out[] = ['Er bordet leveret?', 'Svar, når kunden har fået bordet. Så ved vi, hvornår vi kan spørge om en anmeldelse.', $lev];
    return $out;
});

/* Forespørgsler > Anmeldelser: every earlier buyer in one list. */
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=era_request', 'Anmeldelser', 'Anmeldelser', 'manage_woocommerce', 'era-anmeldelser', function () {
        $g = array_fill_keys(['klar', 'ikke_leveret', 'for_tidligt', 'vent', 'for_sent', 'sendt', 'nej'], []);
        foreach (era_anm_ordrer(3650, 500) as $o) if ($o->get_billing_email()) $g[era_anm_status($o)][] = $o;
        $t = ['klar' => ['Kan få mailen nu', 'Læs og send'], 'ikke_leveret' => ['Er bordet leveret?', 'Svar'], 'for_tidligt' => ['Leveret for mindre end en uge siden', 'Se'], 'vent' => ['Du hjælper kunden først', 'Se'], 'for_sent' => ['Ældre køb: må kun få mailen, hvis de har sagt ja til mails fra jer', 'Se'], 'sendt' => ['Spurgt', 'Se'], 'nej' => ['Skal ikke spørges', 'Se']];
        echo '<div class="wrap"><h1>Anmeldelser</h1><p>Ingen kunde får en mail, før du har læst den og trykket på send.</p>';
        foreach ($g as $k => $os) {
            if (!$os) continue;
            echo '<h2>' . esc_html($t[$k][0]) . ' (' . count($os) . ')</h2><table class="widefat striped"><thead><tr><th>Kunde</th><th>Ordre</th><th>Købt</th><th></th></tr></thead><tbody>';
            foreach ($os as $o) echo '<tr><td>' . esc_html(trim($o->get_formatted_billing_full_name())) . '</td><td>' . esc_html($o->get_order_number() . ', ' . era_anm_varer($o)) . '</td><td>' . esc_html($o->get_date_created() ? $o->get_date_created()->date('d.m.Y') : '') . '</td><td><a class="button" href="' . esc_url(era_anm_url($o->get_id())) . '">' . esc_html($t[$k][1]) . '</a></td></tr>';
            echo '</tbody></table>';
        }
        echo '</div>';
    });
});
