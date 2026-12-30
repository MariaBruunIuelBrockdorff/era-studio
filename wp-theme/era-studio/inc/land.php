<?php
if (!defined('ABSPATH')) exit;

/* ===== ERA landevalg (Maria 2026-12-25: "beder dem tjekke af med hvilket land de er fra og så ændre den sprog") =====
 * A box like Audo's the first time a visitor comes ("ligesom audo"): country, language and one button.
 * Since 2026-12-30 it stays away when the page is already in the language of the visitor's browser.
 * The cookie box waits until it is closed. The choice is remembered for 12 months and can be changed in the top line.
 * Nobody is sent on by a guess, only by their own choice, and search engines always see the page they asked for. */

/** Language => its front page. A language is added here when its pages are live; until then its countries get English. */
function era_langs() { return ['da' => ['/', 'Dansk'], 'en' => ['/en/', 'English']] + array_map(fn($s) => [era_sprog_paths()['/en/'][$s[0]], $s[2]], era_sprogs()); }

/** Country code => [name in the country's own language, name in the forms, language]. */
function era_lands() {
    return [
        'DK' => ['Danmark', 'Danmark', 'da'], 'NO' => ['Norge', 'Norge', 'no'], 'SE' => ['Sverige', 'Sverige', 'sv'], 'FI' => ['Suomi', 'Finland', 'fi'],
        'DE' => ['Deutschland', 'Tyskland', 'de'], 'AT' => ['Österreich', 'Østrig', 'de'], 'NL' => ['Nederland', 'Holland', 'nl'], 'BE' => ['België / Belgique', 'Belgien', 'nl'],
        'LU' => ['Luxembourg', 'Luxembourg', 'fr'], 'FR' => ['France', 'Frankrig', 'fr'], 'IT' => ['Italia', 'Italien', 'it'], 'ES' => ['España', 'Spanien', 'es'],
        'PT' => ['Portugal', 'Portugal', 'pt'], 'IE' => ['Ireland', 'Irland', 'en'], 'PL' => ['Polska', 'Polen', 'pl'], 'SK' => ['Slovensko', 'Slovakiet', 'sk'],
        'SI' => ['Slovenija', 'Slovenien', 'sl'], 'XX' => ['Other country', '', 'en'],
    ];
}

/** The script right after the box decides if it is shown, so cached pages work for everyone. */
add_action('wp_body_open', function () {
    if (function_exists('is_checkout') && (is_checkout() || is_cart())) return; // never between a customer and the payment
    $langs = era_langs();
    $cur = era_sprog_cur();
    $map = [];
    foreach (era_lands() as $k => $l) $map[$k] = [$l[0], $l[1], isset($langs[$l[2]]) ? $l[2] : 'en'];
    $t = $cur === 'da' ? ['Vælg land og sprog', 'Land', 'Sprog', 'Fortsæt', 'Luk'] : array_map('era_sprog_tr', ['Choose country and language', 'Country', 'Language', 'Continue', 'Close']); ?>
<dialog class="era-land" id="era-land" aria-labelledby="era-land-h"><form>
  <div class="t"><h2 id="era-land-h" tabindex="-1" autofocus><?php echo esc_html($t[0]); ?></h2><button type="button" class="x" aria-label="<?php echo esc_attr($t[4]); ?>"></button></div>
  <select name="land" required aria-label="<?php echo esc_attr($t[1]); ?>"><option value=""><?php echo esc_html($t[1]); ?></option><?php foreach ($map as $k => $l) echo '<option value="' . $k . '">' . esc_html($l[0]) . '</option>'; ?></select>
  <select name="sprog" aria-label="<?php echo esc_attr($t[2]); ?>"><?php foreach ($langs as $k => $l) echo '<option value="' . $k . '"' . ($k === $cur ? ' selected' : '') . '>' . esc_html($l[1]) . '</option>'; ?></select>
  <button type="submit" class="ok"><?php echo esc_html($t[3]); ?></button>
</form></dialog>
<script>
(function(){
  var d=document.getElementById('era-land'),f=d.querySelector('form'),s=f.elements.land,v=f.elements.sprog,R=document.documentElement,M=<?php echo wp_json_encode($map); ?>,H=<?php echo wp_json_encode(array_map(fn($l) => $l[0], $langs)); ?>,cur='<?php echo $cur; ?>';
  function get(){var m=document.cookie.match(/(?:^|; )era_land=([A-Z]{2})\.([a-z]{2})/);return m&&M[m[1]]?{c:m[1],l:H[m[2]]?m[2]:M[m[1]][2]}:null}
  function set(c,l){document.cookie='era_land='+c+'.'+l+';path=/;max-age=31536000;SameSite=Lax'+(location.protocol=='https:'?';Secure':'')}
  function url(l){var a=document.querySelector('link[rel=alternate][hreflang='+l+']');return a?a.href:H[l]}
  // The language the visitor's browser asks for. The box only comes when the page is in another one (Maria 2026-12-30).
  function want(){var n=(navigator.language||'da').toLowerCase().split('-')[0];if(n==='nb'||n==='nn')n='no';return H[n]?n:'en'}
  function open(){if(!d.showModal||d.open)return;R.classList.add('era-land-on');d.showModal()}
  d.addEventListener('close',function(){R.classList.remove('era-land-on');if(!get())try{sessionStorage.setItem('era_land_x','1')}catch(e){}});
  var g=get(),inside=document.referrer.indexOf(location.origin+'/')===0;
  if(g&&g.l!==cur&&location.pathname==='/'&&!inside&&!location.hash)location.replace(H[g.l]+location.search);
  var closed=0;try{closed=sessionStorage.getItem('era_land_x')}catch(e){}
  if(g)s.value=g.c;else{var r=(navigator.language||'').split('-')[1];if(r&&M[r.toUpperCase()]){s.value=r.toUpperCase();v.value=M[s.value][2]}if(!closed&&want()!==cur)open()}
  if(cur==='da'&&!/^da/i.test(navigator.language||'da')){d.lang='en';d.querySelector('h2').textContent='Choose country and language';f.querySelector('.ok').textContent='Continue'}
  s.onchange=function(){if(M[s.value])v.value=M[s.value][2]};
  f.onsubmit=function(e){e.preventDefault();if(!s.value)return;var l=v.value;set(s.value,l);d.close();if(l!==cur)location.href=url(l);else show()};
  f.querySelector('.x').onclick=function(){d.close()};
  d.onclick=function(e){if(e.target===d)d.close()};
  function show(){var g=get();if(!g)return;var b=document.querySelector('.era-land-open'),e=document.getElementById('eu-land');if(b&&g.c!=='XX')b.textContent=M[g.c][0];
    if(e&&!e.value)for(var i=0;i<e.options.length;i++)if(e.options[i].value===M[g.c][1])e.selectedIndex=i}
  document.addEventListener('DOMContentLoaded',show);
  document.addEventListener('click',function(e){var t=e.target;
    if(t.closest('.era-land-open')){v.value=cur;open()}
    var a=t.closest('.era-aud a[lang]'),g=get();if(a&&g)set(g.c,a.lang)});
})();
</script>
<?php }, 5);
