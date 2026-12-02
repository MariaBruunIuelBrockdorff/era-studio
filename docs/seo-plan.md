# SEO-plan for ny erastudio.dk

Status: udkast, 2. december 2026. Intet er ændret på live sitet.

## Teknisk beslutning

- **Vi bliver i WordPress + WooCommerce hos Simply.com.** Det bevarer alle produkt-URL'er, betaling (PensoPay/MobilePay), kunder, ordrer og den SEO-værdi, der er bygget op. Ekstra pris: 0 kr./md.
- Det nye design bygges som et let, eget tema (eller child theme), der erstatter Flatsome-layoutet. Koden ligger i dette repo, så alle ændringer kan ses og rulles tilbage.
- Arbejdet laves først på en **staging-kopi** (gratis plugin, fx WP Staging, eller Simply.coms egen kopi-funktion). Live sitet ændres først, når Maria har godkendt.
- `preview/` i dette repo er et statisk designudkast til godkendelse, ikke den endelige kode.

## URL-kort: hvad sker der med de nuværende sider

| Nuværende URL | Ny rolle | Handling |
|---|---|---|
| `/` | Forside med nyt budskab | Behold URL. Ret canonical (peger i dag på /product-category/shop/) |
| `/p/<slug>/` (alle produkter) | Produktsider | Behold alle URL'er uændret |
| `/product-category/spisebord/`, `/stuebord/`, `/natursten/` m.fl. | Kollektion | Behold URL'er |
| `/shop/` | Kollektion, alle produkter | Behold. Ret canonical til `/shop/` |
| `/b2b/` | **Erhverv / Trade & professionals** | Behold URL, fjern kodeord, ret canonical og title |
| `/blog/` | Journal-oversigt | Behold URL, ret title (står i dag som "B2B") og canonical |
| Blogindlæg (`/travertinborde-hos-olivia-salo/` m.fl.) | Journal | Behold URL'er |
| `/kontakt/` | Kontakt + forespørgsel | Behold URL, ny formular, fjern showroom |
| `/erastudio-2/` (Om ERA STUDIO) | Om | Behold URL, eller 301 til `/om/` hvis vi vil have pænere URL. Fjern showroom og evt. forældede forhandlere |
| `/erastudio/` (reparation) | Reparation af sten | Behold URL |
| `/indretningsopgaver/` (pleje) | Pleje og vedligehold | Behold URL |
| `/levering/`, `/levering-afhentning/` | Levering | To sider med samme emne og modstridende leveringstider. Behold én, 301 den anden |
| `/product-category-palm-deco-kollektion/` (Salgsplatform) | Gammel kommissionsside | Afklar med Maria: behold eller 301 til forsiden |
| `/privatlivspolitik-english/` | Gammel standardtekst med palmdeco.dk | Skriv om eller 301 til `/kunde-privatlivspolitik/` |
| `/blocks/*`, `/stoerrelse/*` | Interne Flatsome-blokke og attributter | Fjern fra sitemap (noindex i Rank Math) |

### Lamper fjernes (Marias beslutning 2. december 2026)

Alle lampeprodukter tages ud af sortimentet. Hver URL får et 301-redirect, så eventuel SEO-værdi og gamle links ikke ender på en fejlside.

| URL der fjernes | 301 til |
|---|---|
| `/p/murano-pendel/` | `/shop/` |
| `/p/murano-mushroom-pendel/` | `/shop/` |
| `/p/murano-pendel-fra-1960-haandlavet-i-venedig/` | `/shop/` |
| `/p/italiensk-lysekrone-fra-1960/` | `/shop/` |
| `/product-category/vintage-lamper/` | `/shop/` |
| `/product-category/bordlampe/` | `/shop/` |
| `/product-category/loftlampe/` | `/shop/` |
| `/product-category/vintage-murano-pendel-travertin-borde/` | `/product-category/spisebord/` |

Bemærk: "Travertin spisebord" (`/p/togo-2/`) og "Togo Metallic" (`/p/togo/`) ligger i dag også i lampekategorierne. De flyttes kun ud af kategorierne, produkterne bliver.

### Nye sider (nye URL'er, ingen redirect nødvendig)

| Ny URL | Hovedsøgeord |
|---|---|
| `/specialfremstillede-moebler/` | specialfremstillede møbler, spisebord på specialmål, marmorbord efter mål, bespoke stone furniture |
| `/bad-og-koekken/` | marmor håndvask, bordplade i natursten |
| `/materialer/` | travertin, Carrara, Calacatta (samler de lange tekster fra forsiden) |
| `/projekter/` | cases fra hoteller, restauranter og hjem |

## Fejl der skal rettes fra start

1. **Canonical**: forside, `/b2b/`, `/blog/` og `/shop/` peger på `/product-category/shop/`. Google tror derfor, at forsiden er en kopi af shoppen. Rettes i Rank Math (fanen Advanced på hver side).
2. **Strukturerede data**: organisationen peger på palmdeco.dk. Erstattes af `FurnitureStore` med ERA STUDIO, telefon, e-mail, CVR og København (uden gadeadresse, da showroomet er lukket). Se `<head>` i `preview/index.html`.
3. **Showroom**: fjernes overalt. Står i dag i bl.a. Om-siden, produktbeskrivelser ("Se vores produkter i vores showroom"), "Click & Collect"-tekster og billedernes alt-tekster (Amaliegade 36 og Ny Vestergade 7).
4. **Alt-tekster**: flere billeder har lange alt-tekster med palmdeco.dk og gamle adresser. Skrives om til korte, beskrivende tekster.
5. **Produktnavne og slugs**: fx `/p/berber-taeppe-6/` er Calacatta Viola, og `/p/marblecarekit/` er Rosso Levanto. Navne rettes. URL'er beholdes, eller ændres kun med 301.
6. **Manglende H1** på forside og kategorisider. Nyt design har én H1 pr. side.
7. **Sitemap**: kun `/kontakt/` er med i page-sitemap. Alle rigtige sider skal med; blokke og attributter skal ud.

## Titler og metabeskrivelser (forslag)

| Side | Title | Meta description |
|---|---|---|
| Forside | Specialfremstillede møbler i marmor og travertin \| ERA STUDIO | Specialfremstillede møbler i marmor og travertin fra København. Spiseborde, sofaborde, bordplader og håndvaske på mål til private, hoteller, restauranter og arkitekter. |
| /b2b/ | Natursten til hoteller, restauranter og arkitekter \| ERA STUDIO | Borde, bordplader og håndvaske i marmor og travertin efter mål til hoteller, restauranter, arkitekter og indretningsdesignere. Send en projektforespørgsel. |
| /specialfremstillede-moebler/ | Spisebord på specialmål i travertin og marmor \| ERA STUDIO | Bestil travertin spisebord, marmorbord efter mål, sofabord eller bordplade i natursten. Vi rådgiver om sten, mål og overflade. |
| /product-category/spisebord/ | Travertin spisebord og marmor spiseborde \| ERA STUDIO | Runde, ovale og rektangulære spiseborde i travertin og marmor. Kan bestilles i dine mål. |
| /product-category/stuebord/ | Travertin sofabord og marmor sofaborde \| ERA STUDIO | Sofaborde, sideborde og piedestaler i travertin, Carrara og Calacatta. Kan bestilles i dine mål. |
| /bad-og-koekken/ | Marmor håndvask og bordplade i natursten \| ERA STUDIO | Håndvaske og bordplader i marmor og travertin til bad og køkken, til private og erhverv. |

## Søgeord (skal valideres med data)

Søgevolumen og konkurrence er endnu ikke målt. Næste skridt er at hente tal fra Google Search Console (hvad sitet allerede ranker på) og Google Keyword Planner (gratis med en Google Ads-konto uden annoncer).

## Det skal Maria levere

- Priser og evt. "fra-priser" til specialbestillinger
- Bekræftede leveringstider og leveringsvilkår (sitet siger i dag både 3-4 og 4-6 uger)
- Vilkår for erhverv (rabat, stenprøver, faktura)
- Cases og referencer fra hoteller, restauranter eller arkitekter, med kundens tilladelse
- Om forhandlerlisten (RÉVE, Maison Copenhagen, Living Trend, Alabaster Studio) stadig er aktuel
