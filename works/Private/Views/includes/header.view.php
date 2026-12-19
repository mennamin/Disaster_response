<header class="hb">
  <a class="logo" id="name" href="#">Disaster Response System</a>
  <div class="panel" id="hb-panel">
    <nav aria-label="Main"><ul class="links"><li><a href="<?= rtrim(preg_replace('#/Public/index\.php$#i', '', $_SERVER['SCRIPT_NAME']), '/') ?>/home" aria-current="page">Home</a></li><li><a href="<?= rtrim(preg_replace('#/Public/index\.php$#i', '', $_SERVER['SCRIPT_NAME']), '/') ?>/login">Log In</a></li><li><a href="<?= rtrim(preg_replace('#/Public/index\.php$#i', '', $_SERVER['SCRIPT_NAME']), '/') ?>/home#aboutus">About</a></li></ul></nav>
    <a class="cta" id="hotline" >Hotline 1234 <span aria-hidden="true">→</span></a>
  </div>
  <button class="toggle" type="button" aria-expanded="false" aria-controls="hb-panel" aria-label="Menu"><i></i><i></i><i></i></button>
</header>

<style>
   #hotline
      {
        cursor:default;
      }
    #name
      {
        cursor:default;
      }
.hb{
 width:100%;

}
.hb{--hb-ink:rgb(21, 42, 100) ;--hb-pink:rgb(204, 220, 249);--hb-yellow: rgb(204, 220, 249);--hb-green:#6b7699;
  display:flex;flex-wrap:wrap;align-items:center;gap:0 18px;margin:22px;padding:14px 20px;background:#fff;border:3px solid var(--hb-ink);
  border-radius:14px;box-shadow:7px 7px 0 var(--hb-ink);color:var(--hb-ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
.hb,.hb *{box-sizing:border-box}
.hb ul{list-style:none;margin:0;padding:0}
.hb a{text-decoration:none}
.hb a:focus-visible,.hb button:focus-visible{outline:3px solid #2563eb;outline-offset:3px}
.hb .logo{font-weight:900;font-size:1.15rem;letter-spacing:-.02em;color:var(--hb-ink);background:var(--hb-pink);border:3px solid var(--hb-ink);border-radius:9px;padding:6px 12px;box-shadow:3px 3px 0 var(--hb-ink)}
.hb .panel{margin-left:auto;display:flex;align-items:center;gap:18px}
.hb .links{display:flex;gap:10px}
.hb .links a{display:block;font-size:.88rem;font-weight:800;color:var(--hb-ink);padding:9px 14px;border:3px solid transparent;border-radius:9px;transition:transform .12s,box-shadow .12s,background .12s,border-color .12s}
.hb .links a:hover{border-color:var(--hb-ink);background:var(--hb-yellow);box-shadow:3px 3px 0 var(--hb-ink);transform:translate(-1px,-1px)}
.hb .links a[aria-current="page"]{border-color:var(--hb-ink);background:var(--hb-yellow)}
.hb .cta{display:block;font-size:.88rem;font-weight:900;text-transform:uppercase;letter-spacing:.03em;color:var(--hb-ink);background:var(--hb-green);border:3px solid var(--hb-ink);
  border-radius:9px;padding:10px 18px;box-shadow:4px 4px 0 var(--hb-ink);white-space:nowrap;transition:transform .12s,box-shadow .12s}
.hb .cta:hover{transform:translate(2px,2px);box-shadow:1px 1px 0 var(--hb-ink)}
.hb .toggle{display:none;width:46px;height:46px;flex-direction:column;align-items:center;justify-content:center;gap:5px;margin-left:auto;
  background:var(--hb-yellow);border:3px solid var(--hb-ink);border-radius:9px;box-shadow:3px 3px 0 var(--hb-ink);cursor:pointer}
.hb .toggle i{display:block;width:20px;height:3px;background:var(--hb-ink);transition:transform .15s,opacity .15s}
.hb .toggle[aria-expanded="true"] i:nth-child(1){transform:translateY(8px) rotate(45deg)}
.hb .toggle[aria-expanded="true"] i:nth-child(2){opacity:0}
.hb .toggle[aria-expanded="true"] i:nth-child(3){transform:translateY(-8px) rotate(-45deg)}
@media (max-width:991.98px){
  .hb{margin:14px;padding:12px 14px;box-shadow:5px 5px 0 var(--hb-ink)}
  .hb .toggle{display:flex}
  .hb .panel{display:none;order:9;flex-basis:100%;margin:0;flex-direction:column;align-items:stretch;gap:12px;padding:16px 0 4px}
  .hb .panel[data-open]{display:flex}
  .hb .links{flex-direction:column;gap:6px}
  .hb .cta{text-align:center}
}

@media (prefers-reduced-motion:reduce){.hb *{transition:none!important}.hb .links a:hover,.hb .cta:hover{transform:none}}
 
</style>

<script>
(() => {
  const toggle = document.querySelector('.hb .toggle'); if (!toggle) return;
  const panel = document.getElementById(toggle.getAttribute('aria-controls'));
  const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';
  const set = open => { toggle.setAttribute('aria-expanded', open); panel.toggleAttribute('data-open', open); };
  toggle.addEventListener('click', () => set(!isOpen()));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && isOpen()) { set(false); toggle.focus(); } });
})();
    </script>