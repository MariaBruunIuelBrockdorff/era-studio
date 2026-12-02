"""Builds the two subpages of the preview from shared parts. Run: python3 build.py"""
import pathlib
p = pathlib.Path(__file__).parent / 'parts'
header, footer, form = (p / 'header.html').read_text(), (p / 'footer.html').read_text(), (p / 'form.html').read_text()
pages = {
  'b2b': ('Erhverv og B2B', 'Natursten til hoteller, restauranter, arkitekter og indretningsdesignere. Borde, bordplader og håndvaske i marmor og travertin efter mål.', 'https://erastudio.dk/b2b/', 'Erhverv', False),
  'specialfremstillet': ('Specialfremstillet', 'Spisebord på specialmål i travertin og marmor. Bestil marmorbord, sofabord, bordplade eller håndvask efter mål hos ERA STUDIO i København.', 'https://erastudio.dk/specialfremstillede-moebler/', 'Specialfremstillet', True),
}
for slug, (title, desc, canon, nav, privat) in pages.items():
    body = (p / f'{slug}.body.html').read_text().replace('{{FORM}}', form.replace('{{PRIVAT}}', 'checked' if privat else '').replace('{{HOTEL}}', '' if privat else 'checked'))
    h = header.replace(f'>{nav}</a>', f' aria-current="page">{nav}</a>', 1)
    html = f'''<!doctype html>
<html lang="da"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>ERA STUDIO {title}</title>
<meta name="description" content="{desc}">
<link rel="canonical" href="{canon}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter+Tight:wght@300;400;500;600&display=swap">
<link rel="stylesheet" href="style.css"></head><body>
<div class="note">Udkast. Intet er publiceret. Felter mærket med stiplet ramme skal udfyldes af Maria.</div>
{h}
{body}
{footer}
<script src="form.js"></script>
</body></html>
'''
    (p.parent / f'{slug}.html').write_text(html)
print('ok')
