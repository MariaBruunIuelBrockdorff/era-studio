"""Builds the WordPress theme from the approved design in preview/.
Run: python3 wp-theme/build_theme.py
Output: wp-theme/dist/era-studio.zip (theme code + photos). dist/ is not committed: Maria's photos stay out of the public repo."""
import pathlib, re, runpy, shutil, zipfile

ROOT = pathlib.Path(__file__).resolve().parent
PREV = ROOT.parent / 'preview'
SRC = ROOT / 'era-studio'
DIST = ROOT / 'dist'
OUT = DIST / 'era-studio'

g = runpy.run_path(str(PREV / 'build.py'))
rd = g['rd']
imgs_remote = __import__('json').loads((PREV / 'images.json').read_text())
used = set()

def img(m):
    name = m.group(1)
    if (PREV / 'img' / name).exists():
        used.add(name)
        return '<?php echo ERA_IMG; ?>' + name
    rel = imgs_remote.get(name)
    return 'https://erastudio.dk/wp-content/uploads/' + rel if rel else name

def links(s):
    s = re.sub(r'href="borde\.html', 'href="/borde/', s)
    s = re.sub(r'href="custom-made\.html', 'href="/specialfremstillede-moebler/', s)
    s = re.sub(r'href="index\.html#', 'href="/#', s)
    s = s.replace('href="index.html"', 'href="/"')
    s = s.replace('href="https://erastudio.dk/', 'href="/')
    return s

def clean(s):
    s = re.sub(r'\s*<p class="muted"><em class="ph">.*?</em></p>', '', s, flags=re.S)
    s = re.sub(r'\s*<em class="ph">.*?</em>', '', s, flags=re.S)
    s = re.sub(r'img/([a-z0-9-]+\.(?:jpg|png|svg))', img, s)
    s = s.replace('<!--INSTAGRAM-->', '<?php era_instagram(); ?>')
    s = s.replace('<!--HEROVIDEO-->', '<?php era_hero_video(); ?>')
    s = s.replace('<!--MOREHOMES-->', '<?php era_more_homes(); ?>')
    s = s.replace('[LEVPRIS]', '<?php echo era_lev_pris(); ?>')
    s = re.sub(r'<span class="price">(Fra )?(\d+)\.(\d{3}) kr\.</span>', lambda m: f'<span class="price"><?php echo era_kort_pris({m[2]}{m[3]}, {"true" if m[1] else "false"}); ?></span>', s)
    s = s.replace('<!--NEWSLETTER-->', '<?php era_newsletter(); ?>')
    s = s.replace('<a class="logo" href="index.html">ERA STUDIO</a>', '<a class="logo" href="/" aria-label="ERA STUDIO"><?php era_logo(); ?></a>')
    s = s.replace('<a class="biglogo" href="index.html">ERA STUDIO</a>', '<a class="biglogo" href="/" aria-label="ERA STUDIO"><?php era_logo(); ?></a>')
    s = re.sub(r'<!--JOURNAL-->.*?<!--/JOURNAL-->', '<?php era_journal(); ?>', s, flags=re.S)
    return links(s)

FORM_OPEN = '''<?php if (!empty($_GET['sendt'])) : ?>
<div class="ok">Tak for din forespørgsel. Vi har modtaget den og vender tilbage hurtigst muligt. Du er altid velkommen til at ringe på +45 40 82 82 60.</div>
<?php else : ?>
<?php if (!empty($_GET['fejl'])) : ?><div class="err">Noget gik galt. Udfyld venligst navn og e-mail, eller ring på +45 40 82 82 60.</div><?php endif; ?>
<form class="form" id="projektform" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="era_request">
  <?php wp_nonce_field('era_req', 'era_nonce'); ?>
  <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>'''

form = rd('form.html').replace('<form class="form" id="projektform" novalidate>', FORM_OPEN)
form = form.replace('{{PRIVAT}}', '').replace('{{HOTEL}}', '')
form = form.replace('name="filer" type="file" multiple', 'name="filer[]" type="file" multiple')
form = form.replace('<input type="checkbox" name="produkt"', '<input type="checkbox" name="produkt[]"')
form = form.replace('</form>', '</form>\n<?php endif; ?>')
# Short form (Maria 2026-12-24), shown when era_lead_show(). The long form stays until it is approved.
form = "<?php if (function_exists('era_lead_show') && era_lead_show()) : era_lead_form(); else : ?>\n" + form + "\n<?php endif; ?>"

def lead_copy(s):
    for tag, new in (('LEADH', 'Lad os skabe dit drømmemøbel'), ('LEADP', 'Fortæl os lidt om dine ønsker, så hjælper vi dig med design, materialer og et personligt tilbud.')):
        s = re.sub(f'<!--{tag}-->(.*?)<!--/{tag}-->', lambda m: f"<?php echo function_exists('era_lead_show') && era_lead_show() ? '{new}' : '{m.group(1)}'; ?>", s)
    return s

header = rd('header.html').replace(
    '<a class="btn" href="custom-made.html#forespoergsel">Start et projekt</a>',
    '<a class="cartlink" href="<?php echo esc_url(function_exists(\'wc_get_cart_url\') ? wc_get_cart_url() : \'/kurv/\'); ?>">Kurv<?php $c = era_cart_count(); if ($c) echo \' (\' . (int) $c . \')\'; ?></a>\n    <a class="btn" href="custom-made.html#forespoergsel">Start et projekt</a>')

parts = {
    'header': header,
    'footer': rd('footer.html'),
    'front': rd('index.body.html').replace('{{SHOP_TEASER}}', g['shop'](4, 'h3', True)).replace('<section class="story" id="custom-made">', "<?php if (function_exists('era_pl_home')) era_pl_home(); ?>\n<section class=\"story\" id=\"custom-made\">", 1),
    'borde': rd('borde.body.html').replace('{{SHOP_FULL}}', g['shop']()),
    'custom-made': lead_copy(rd('custom-made.body.html')).replace('{{FORM}}', form),
}

if OUT.exists(): shutil.rmtree(OUT)
shutil.copytree(SRC, OUT)
(OUT / 'partials').mkdir(exist_ok=True)
for name, html in parts.items():
    (OUT / 'partials' / f'{name}.php').write_text("<?php if (!defined('ABSPATH')) exit; ?>\n" + clean(html))

(OUT / 'assets' / 'img').mkdir(parents=True, exist_ok=True)
for n in sorted(used):
    shutil.copy(PREV / 'img' / n, OUT / 'assets' / 'img' / n)

css = (SRC / 'theme-header.css').read_text() + (PREV / 'style.css').read_text() + (SRC / 'wp.css').read_text()
(OUT / 'style.css').write_text(css)
for f in ('theme-header.css', 'wp.css'):
    (OUT / f).unlink()

z = DIST / 'era-studio.zip'
if z.exists(): z.unlink()
with zipfile.ZipFile(z, 'w', zipfile.ZIP_DEFLATED) as zf:
    for p in sorted(OUT.rglob('*')):
        if p.is_file(): zf.write(p, p.relative_to(DIST))
print('theme built:', z, f'{z.stat().st_size/1e6:.1f} MB,', len(used), 'images')
