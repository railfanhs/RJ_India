<?php /* RailRadar V2 Mobile Teaser — slower, smoother animations */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>RailRadar V2 — Coming Soon</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --blue:#0f65c9; --green:#2e7d32; --orange:#ff9800;
  --text:#0f172a; --muted:#64748b; --bg:#ffffff;
}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{
  font-family:Inter,system-ui,sans-serif;
  background:var(--bg);
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  overflow:hidden;color:var(--text);
}

/* Animated gradient glow (slower) */
.bg{
  position:fixed;inset:-20vmax;z-index:-2;filter:blur(60px);
  background:
    radial-gradient(40vmax 35vmax at 20% 25%,rgba(15,101,201,.14),transparent 60%),
    radial-gradient(40vmax 35vmax at 75% 80%,rgba(255,152,0,.10),transparent 60%),
    radial-gradient(40vmax 35vmax at 65% 10%,rgba(46,125,50,.14),transparent 60%);
  animation:bgFloat 14s ease-in-out infinite alternate;
}
@keyframes bgFloat{from{transform:translate(-1%,-1%)}to{transform:translate(1%,1%)}}

/* Floating particles (slower) */
.particles{position:fixed;inset:0;pointer-events:none;z-index:-1}
.p{position:absolute;width:10px;height:10px;
   clip-path:polygon(50% 0,80% 90%,50% 70%,20% 90%);
   opacity:.7;animation:float 18s linear infinite;}
.p.b{background:linear-gradient(135deg,var(--blue),#0b4ea2)}
.p.g{background:linear-gradient(135deg,var(--green),#1b5e20)}
.p.o{background:linear-gradient(135deg,var(--orange),#ef6c00)}
@keyframes float{
  0%{transform:translate3d(var(--xStart),110vh,0) rotate(0)}
  100%{transform:translate3d(var(--xEnd),-20vh,0) rotate(150deg)}
}

/* Layout */
.wrap{width:min(600px,90vw);text-align:center;padding:20px}
.marker{
  width:90px;height:90px;margin:0 auto 18px;
  background:linear-gradient(135deg,var(--blue),var(--green));
  clip-path:polygon(50% 0,80% 88%,50% 70%,20% 88%);
  animation:floatIcon 4.5s ease-in-out infinite;
}
@keyframes floatIcon{
  0%,100%{transform:translateY(0) rotate(0)}
  50%{transform:translateY(-8px) rotate(2deg)}
}
.logo{letter-spacing:.25em;font-weight:800;font-size:1.9rem;color:var(--blue);margin-bottom:8px}
.sub{font-weight:600;font-size:1.05rem;color:var(--muted);margin-bottom:22px}

/* Features */
.features{display:flex;flex-direction:column;align-items:center;gap:12px}
.pill{
  background:rgba(15,101,201,.06);
  color:var(--blue);font-weight:700;font-size:.95rem;
  padding:12px 18px;border-radius:999px;
  box-shadow:0 8px 22px rgba(15,101,201,.12);
  opacity:0;transform:translate(0,0) scale(.9);
  animation:flyIn 1.6s cubic-bezier(.15,.9,.2,1) forwards;
}
@keyframes flyIn{
  0%{opacity:0;transform:translate(var(--tx),var(--ty)) scale(.85) rotate(var(--rot))}
  70%{opacity:1;transform:translate(0,0) scale(1.03) rotate(0)}
  100%{opacity:1;transform:translate(0,0) scale(1)}
}

/* Footer */
footer{margin-top:20px;color:var(--muted);font-size:.9rem}
.badge{
  display:inline-block;margin-top:10px;
  padding:6px 12px;border-radius:999px;
  border:1px solid rgba(15,101,201,.2);color:var(--blue);font-weight:700
}

/* Respect reduced motion */
@media (prefers-reduced-motion:reduce){
  .bg,.p,.marker{animation:none!important}
  .pill{animation:none!important;opacity:1!important;transform:none!important}
}
</style>
</head>
<body>
<div class="bg"></div>
<div class="particles">
<?php
for($i=0;$i<10;$i++){
  $cls=['b','g','o'][($i%3)];
  $xs=rand(-10,110).'vw';$xe=rand(-10,110).'vw';$dur=rand(16,22);
  echo "<span class='p $cls' style='--xStart:$xs;--xEnd:$xe;left:$xs;animation-duration:{$dur}s'></span>";
}
?>
</div>

<main class="wrap">
  <div class="marker"></div>
  <div class="logo">RAILRADAR</div>
  <div class="sub">On Maintenance — V2 Coming Soon</div>

  <section class="features" id="features">
    <div class="pill">🚆 100% Train Coverage</div>
    <div class="pill">📍 Where Is My Train</div>
    <div class="pill">⛽ Diesel Tracking</div>
    <div class="pill">✨ New UI & Experience</div>
    <div class="pill">⚡ Enhanced Speed</div>
    <div class="pill">🛰️ Train Trajectory Tracker</div>
    <div class="pill">📈 Realtime Analytics</div>
  </section>

  <div class="badge">RailRadar V2 • Polishing the Engine</div>
  <footer>© <?php echo date('Y'); ?> RailRadar</footer>
</main>

<script>
// Gentle, staggered entrances (slower)
const pills = document.querySelectorAll('.pill');
pills.forEach((pill,i)=>{
  const dirs = ['left','right','top','bottom'];
  const dir = dirs[i % dirs.length];
  let tx='0',ty='0',rot='0deg';
  switch(dir){
    case 'left':  tx='-120vw'; rot='-8deg'; break;
    case 'right': tx='120vw';  rot='8deg';  break;
    case 'top':   ty='-120vh'; rot='-5deg'; break;
    case 'bottom':ty='120vh';  rot='5deg';  break;
  }
  pill.style.setProperty('--tx',tx);
  pill.style.setProperty('--ty',ty);
  pill.style.setProperty('--rot',rot);
  pill.style.animationDelay = (0.35*i)+'s'; // wider stagger
});
</script>
</body>
</html>
