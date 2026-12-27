"""Text replacements for pages, posts and products stored in WordPress. Not live before Maria's approval.
[era_hjem_pris] prints the price from ERA_HJEM in inc/etape2.php."""
HJEM = 'Bor du på Sjælland, kan du vælge hjemlevering til for [era_hjem_pris] inkl. moms. Så bærer vi bordet ind, pakker det ud og tager emballagen med.'
GRATIS = 'Vi leverer gratis i Storkøbenhavn, inklusive indbæring og montering.'
SJ = 'På resten af Sjælland koster levering, indbæring og montering 1.875 kr. ekstra inkl. moms.'
TERMINAL = 'Levering til vores terminal i Avedøre Holme er med i prisen.'
INKL = 'er inklusive levering og montering i Storkøbenhavn.'
INKL_NY = 'er inklusive levering til vores terminal i Avedøre Holme.'
REPLACEMENTS = {
    ('pages', 15): [(INKL, INKL_NY), ('Levering i Storkøbenhavn', 'Levering til terminalen'), (GRATIS, TERMINAL + ' Du får besked, når bordet er klar til afhentning.'), ('Resten af Sjælland', 'Hjemlevering på Sjælland'), (SJ, HJEM)],
    ('pages', 214): [(GRATIS, TERMINAL), (SJ, HJEM)],
    ('posts', 2308): [(INKL, INKL_NY)],
    ('posts', 2293): [(INKL + ' På resten af Sjælland koster det 1.875 kr. ekstra inkl. moms.', INKL_NY + ' ' + HJEM)],
    ('product', 2173): [('Gratis levering og montering i Storkøbenhavn.', TERMINAL)],
    ('product', 647): [('Gratis levering og montering i Storkøbenhavn.', TERMINAL)],
}
SHIPPING_TITLES = {7: 'Hjemlevering med indbæring, udpakning og bortskaffelse af emballage', 8: 'Afhentning på vores terminal i Avedøre Holme'}
