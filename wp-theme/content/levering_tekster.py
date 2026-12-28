"""Text replacements for pages, posts and products stored in WordPress: delivery inside the price of the large tables.
Not live before Maria's approval. The shortcodes print the amounts from the constants in inc/etape2.php."""
TERMINAL = 'Levering til vores terminal i Avedøre Holme er med i prisen.'
HJEM = 'Bor du på Sjælland, kan du vælge hjemlevering til for [era_hjem_pris] inkl. moms. Så bærer vi bordet ind, pakker det ud og tager emballagen med.'
INKL = 'er inklusive levering til vores terminal i Avedøre Holme.'
STOR = 'Prisen på spiseborde og store sofaborde er med levering helt hjem i Danmark, undtagen på øer uden bro. Vi bærer bordet ind, pakker det ud og tager emballagen med.'
SMAA = 'Til små borde kan du vælge hjemlevering til for [era_hjem_pris] på Sjælland og [era_hjem_pris_vest] på Fyn og i Jylland. Ellers henter du bordet på vores terminal i Avedøre Holme.'
SELV = 'Henter du selv et stort bord i Avedøre Holme, sparer du [era_lev_pris] Køber du flere store borde på én gang, betaler du kun levering én gang.'
OEER = 'Bor du på Bornholm eller en anden ø uden bro, henter du bordet i Avedøre Holme eller arrangerer selv transport derfra. Skriv til os, hvis du vil have en pris på levering helt hjem.'
REPLACEMENTS = {
    ('pages', 15): [
        ('Alle vores priser ' + INKL, 'Prisen på spiseborde og store sofaborde er med levering helt hjem i Danmark.'),
        ('<h2>Levering til terminalen</h2>', '<h2>Store borde</h2>'),
        (TERMINAL + ' Du får besked, når bordet er klar til afhentning.', STOR + ' ' + SELV),
        ('<h2>Hjemlevering på Sjælland</h2>', '<h2>Små borde</h2>'),
        (HJEM, SMAA + ' Så får du besked, når det er klar.'),
        ('<h2>Uden for Sjælland</h2>', '<h2>Bornholm og øer uden bro</h2>'),
        ('Bor du fx på Fyn eller i Jylland, henter du selv bordet på vores terminal i Avedøre Holme, eller du arrangerer selv transport derfra. Du får besked, når bordet er klar til afhentning.', OEER),
    ],
    ('pages', 214): [
        (TERMINAL, STOR + ' ' + SELV),
        (HJEM, SMAA),
        ('Uden for Sjælland, fx på Fyn og i Jylland, henter du selv bordet på vores terminal i Avedøre Holme eller arrangerer selv transport derfra.', OEER),
    ],
    ('posts', 2308): [('Priserne ' + INKL, 'Prisen på de store borde er med levering helt hjem i Danmark, undtagen på øer uden bro.')],
    ('posts', 2293): [('Vores priser ' + INKL + ' ' + HJEM, STOR), ('Bor du uden for Sjælland, kan bordet hentes på vores terminal i Avedøre Holme.', 'Henter du selv i Avedøre Holme, sparer du [era_lev_pris]')],
    ('product', 2173): [(TERMINAL, 'Leveret helt hjem i Danmark, undtagen på øer uden bro.')],
    ('product', 647): [(TERMINAL, 'Leveret helt hjem i Danmark, undtagen på øer uden bro.')],
}
