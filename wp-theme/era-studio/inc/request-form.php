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

add_action('admin_post_nopriv_era_request', 'era_handle_request');
add_action('admin_post_era_request', 'era_handle_request');

function era_handle_request() {
    $back = wp_get_referer() ?: home_url('/specialfremstillede-moebler/');
    $back = remove_query_arg(['sendt', 'fejl'], $back);
    $back = preg_replace('/#.*$/', '', $back);

    if (!isset($_POST['era_nonce']) || !wp_verify_nonce($_POST['era_nonce'], 'era_req')) {
        wp_safe_redirect(add_query_arg('fejl', '1', $back) . '#forespoergsel');
        exit;
    }
    if (!empty($_POST['website'])) { // honeypot: bots fill every field
        wp_safe_redirect(add_query_arg('sendt', '1', $back) . '#forespoergsel');
        exit;
    }

    $f = fn($k) => sanitize_text_field(wp_unslash($_POST[$k] ?? ''));
    $navn = $f('navn');
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if (!$navn || !is_email($email)) {
        wp_safe_redirect(add_query_arg('fejl', '1', $back) . '#forespoergsel');
        exit;
    }
    $produkter = array_map('sanitize_text_field', (array) wp_unslash($_POST['produkt'] ?? []));
    $rows = [
        'Kundetype' => $f('kundetype'),
        'Produkt' => implode(', ', $produkter),
        'Sten' => $f('sten'),
        'Mål' => $f('maal'),
        'Antal' => $f('antal'),
        'Tidshorisont' => $f('tidshorisont'),
        'Budget' => $f('budget'),
        'By / adresse' => $f('by'),
        'Navn' => $navn,
        'Virksomhed' => $f('firma'),
        'E-mail' => $email,
        'Telefon' => $f('telefon'),
    ];
    $besked = sanitize_textarea_field(wp_unslash($_POST['besked'] ?? ''));
    $body = '';
    foreach ($rows as $k => $v) if ($v !== '') $body .= "$k: $v\n";
    $body .= "\nBesked:\n$besked\n";

    // Attachments: images, PDF, DWG. Max 5 files, 10 MB each.
    $files = [];
    $links = [];
    if (!empty($_FILES['filer']['name'][0])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $allowed = ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic', 'pdf' => 'application/pdf', 'dwg' => 'application/acad'];
        $n = min(5, count($_FILES['filer']['name']));
        for ($i = 0; $i < $n; $i++) {
            if ($_FILES['filer']['error'][$i] !== UPLOAD_ERR_OK || $_FILES['filer']['size'][$i] > 10 * MB_IN_BYTES) continue;
            $one = [
                'name' => $_FILES['filer']['name'][$i], 'type' => $_FILES['filer']['type'][$i],
                'tmp_name' => $_FILES['filer']['tmp_name'][$i], 'error' => 0, 'size' => $_FILES['filer']['size'][$i],
            ];
            $up = wp_handle_upload($one, ['test_form' => false, 'mimes' => $allowed]);
            if (!empty($up['file'])) { $files[] = $up['file']; $links[] = $up['url']; }
        }
    }
    if ($links) $body .= "\nFiler:\n" . implode("\n", $links) . "\n";

    $title = 'Forespørgsel fra ' . $navn . ($rows['Virksomhed'] ? ' (' . $rows['Virksomhed'] . ')' : '');
    wp_insert_post(['post_type' => 'era_request', 'post_status' => 'private', 'post_title' => $title, 'post_content' => $body]);

    $headers = ['Reply-To: ' . $navn . ' <' . $email . '>'];
    wp_mail(ERA_REQ_TO, 'Ny forespørgsel: ' . $title, $body, $headers, $files);

    wp_safe_redirect(add_query_arg('sendt', '1', $back) . '#forespoergsel');
    exit;
}
