"""Builds the preview pages from shared parts. Run: python3 build.py
Product names, URLs and prices are copied from the current webshop (2 Dec 2026) and must be confirmed by Maria."""
import pathlib, html
P = pathlib.Path(__file__).parent
parts = P / 'parts'
rd = lambda n: (parts / n).read_text()
header, footer, form = rd('header.html'), rd('footer.html'), rd('form.html')
SHOP = 'https://erastudio.dk'

SECTIONS = [
  ('spiseborde', 'Spiseborde', 'Rektangulære, runde og ovale spiseborde i travertin og marmor.', '/product-category/spisebord/', [
    ('Rektangulært travertin spisebord', '/p/rektangulaert-travertin-vintage-stil/', 'Fra 22.995 kr.', 'rect-chrome.jpg'),
    ('Travertin rundt spisebord', '/p/rundt-travertin-spisebord/', 'Fra 21.995 kr.', 'd-round-fluted.jpg'),
    ('Ovalt travertin spisebord', '/p/ovalt-travertin-spisebord/', '24.000 kr.', 'p-oval.jpg'),
    ('Travertin spisebord', '/p/travertine-spisebord/', '20.995 kr.', 'm-travertine-rect.jpg'),
    ('Rundt Carrara spisebord', '/p/rundt-carrara-spisebord/', '35.000 kr.', 'm-carrara-round.jpg'),
    ('Travertin spisebord', '/p/togo-2/', '24.000 kr.', 'm-togo2.jpg'),
    ('Lyst rektangulært travertin spisebord', '/p/lyst-travertin-spisebord-i-vintage-stil/', 'Fra 22.995 kr.', 'regtangle.jpg'),
    ('Rundt spisebord i hvid Calacatta, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'm-calacatta-round.jpg'),
    ('Ovalt spisebord i Calacatta Viola, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'd-viola-oval.jpg'),
    ('Rundt travertin spisebord, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'd-rim.jpg'),
    ('Rektangulært Carrara spisebord, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'Screenshot-2023-12-31-at-09.39.56-1-1226x800.png'),
    ('Rektangulært travertin spisebord, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'IMG-4806-1-600x800.jpg'),
  ]),
  ('sofaborde', 'Sofaborde', 'Sofaborde i travertin og Calacatta Viola, enkeltvis eller som sæt.', '/product-category/stuebord/', [
    ('Fichi sofabord i travertin, 120 × 120 × 40 cm', '/p/firkantet-travertin-stuebord-2/', '16.995 kr.', 'fichi-3.jpg'),
    ('Ottekantet travertin sofabord i vintage stil', 'custom-made.html#forespoergsel', '12.000 kr.', 'octagon.jpg'),
    ('Rundt travertin sofabord', '/p/rundt-travertin-sofabord/', '17.995 kr.', 'c-round-fluted.jpg'),
    ('3 travertin coffee tables', '/p/coffee-tables-travertin/', '24.995 kr.', 'c-steps.jpg'),
    ('Calacatta Viola sofabord', '/p/calacatta-viola-sofabord/', '6.995 kr.', 'm-viola-sofabord.jpg'),
    ('Carrara sofaborde i sæt, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'c-carrara-four.jpg'),
    ('Travertin sofaborde i flere højder, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'c-steps-grey.jpg'),
    ('Calacatta sofabord, efter mål', 'custom-made.html#forespoergsel', 'Pris på forespørgsel', 'calacatta-top.jpg'),
  ]),
  ('sideborde', 'Sideborde og piedestaler', 'Små borde i marmor til sofa, seng og entré. Købes enkeltvis eller samlet.', '/product-category/stuebord/', [
    ('Carrara coffee tables', '/p/carrara-coffee-tables-koebes-enkelt-eller-samlet/', '7.500 kr.', 'carrara-coffee.jpg'),
    ('Lys Calacatta coffee tables', '/p/calacatta-coffee-table-2/', '7.500 kr.', 'calacatta-side.jpg'),
    ('Calacatta Viola Porro', '/p/calacatta-viola-porro/', '7.995 kr.', 'viola-porro.jpg'),
    ('Calacatta Viola Fungo', '/p/calacatta-viola-fungo/', 'Pris på forespørgsel', 'viola-fungo.jpg'),
  ]),
]

def card(name, url, price, img):
    e = html.escape
    href = url if url.endswith('.html') or '.html#' in url else SHOP + url
    return (f'<a class="prod" href="{href}"><div class="im"><img src="img/{img}" alt="{e(name)}" loading="lazy"></div>'
            f'<h3>{e(name)}</h3><span class="price">{e(price)}</span> <span class="tag">Kan fås i anden sten og andre mål</span></a>')

ASK = ('<p class="ask">Ønsker du et af bordene i en anden sten eller et andet mål? Det kan vi altid lave. '
       'Ring på <a href="tel:+4540828260">+45 40 82 82 60</a> eller skriv til <a href="mailto:info@erastudio.dk">info@erastudio.dk</a>, '
       'så finder vi den rigtige løsning sammen med dig.</p>')

def shop(limit=None, h='h2', link_to_page=False):
    out = []
    for sid, title, desc, cat, items in SECTIONS:
        its = items[:limit] if limit else items
        more = f'<a href="borde.html#{sid}">Se alle {title.lower()}</a>' if link_to_page else f'<a href="{SHOP}{cat}">Se kategorien i shoppen</a>'
        cls = 'prods three' if limit == 3 else 'prods'
        out.append(f'<div class="shopsec" id="{sid}"><div class="sh"><div><{h}>{title}</{h}><p>{desc}</p></div>{more}</div>'
                   f'<div class="{cls}">' + ''.join(card(*i) for i in its) + '</div>' + ('' if link_to_page else ASK) + '</div>')
    return '\n'.join(out) + (ASK if link_to_page else '')

NOTE = '<div class="note">Udkast. Intet er publiceret. Priser er kopieret fra den nuværende webshop og skal bekræftes. Felter med stiplet ramme udfyldes af Maria.</div>'
FONTS = '''<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;0,6..72,500;1,6..72,300;1,6..72,400&display=swap">
<link rel="stylesheet" href="style.css">'''
SCHEMA = '''<script type="application/ld+json">
{"@context":"https://schema.org","@graph":[
{"@type":"FurnitureStore","@id":"https://erastudio.dk/#org","name":"ERA STUDIO","url":"https://erastudio.dk/","slogan":"Håndlavet i natursten, efter dine ønsker.","telephone":"+45 40 82 82 60","email":"info@erastudio.dk","legalName":"W.W.W Investment Holding ApS","vatID":"DK43233491","address":{"@type":"PostalAddress","addressLocality":"København","addressCountry":"DK"},"areaServed":"DK","openingHours":"Mo-Fr 09:00-17:00","sameAs":["https://www.instagram.com/era____studio/","https://www.facebook.com/Erastudiocph/","https://www.pinterest.dk/ERA_STUDIOCPH/"]},
{"@type":"WebSite","@id":"https://erastudio.dk/#website","url":"https://erastudio.dk/","name":"ERA STUDIO","inLanguage":"da-DK","publisher":{"@id":"https://erastudio.dk/#org"}}
]}
</script>'''

PAGES = {
  'index': ('ERA STUDIO Forside', 'Borde og custom made møbler i marmor og travertin fra København. Spiseborde, sofaborde, bordplader og håndvaske på mål til private, hoteller, restauranter og arkitekter.', 'https://erastudio.dk/', None),
  'borde': ('ERA STUDIO Borde', 'Spiseborde, sofaborde og sideborde i travertin og marmor. Travertin spisebord, travertin sofabord og marmorbord, som også kan laves efter mål.', 'https://erastudio.dk/shop/', 'Borde'),
  'custom-made': ('ERA STUDIO Custom made', 'Custom made møbler i marmor og travertin til hoteller, restauranter, arkitekter og private. Spisebord på specialmål, bordplader og marmor håndvaske.', 'https://erastudio.dk/specialfremstillede-moebler/', 'Custom made'),
}
for slug, (title, desc, canon, nav) in PAGES.items():
    body = rd(f'{slug}.body.html').replace('{{FORM}}', form).replace('{{SHOP_TEASER}}', shop(4, 'h3', True)).replace('{{SHOP_FULL}}', shop())
    h = header.replace(f'>{nav}</a>', f' aria-current="page">{nav}</a>', 1) if nav else header
    meta = f'<title>{title}</title>\n<meta name="description" content="{desc}">\n<link rel="canonical" href="{canon}">\n{FONTS}'
    inner = f'{NOTE}\n<div class="announce">Alle priser er inklusive levering og montering i Storkøbenhavn. Alle borde kan laves efter mål.</div>\n{h}\n{body}\n{footer}\n<script src="form.js"></script>\n'
    if slug == 'index':  # artifact main page: published inside a generated skeleton
        out = f'{meta}\n<meta name="claude:viewport-fit-sides" content="cover">\n{SCHEMA}\n{inner}'
    else:
        out = f'<!doctype html>\n<html lang="da"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">\n{meta}</head><body>\n{inner}</body></html>\n'
    (P / f'{slug}.html').write_text(out)
print('built', ', '.join(PAGES))
