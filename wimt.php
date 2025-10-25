<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>12417 • Prayagraj Express</title>
<style>
  :root{
    --ios-blue:#0B66C3;        /* header */
    --ui-blue:#2D7BE8;         /* timeline dots */
    --timeline:#CFE1FF;        /* light blue rail */
    --ink:#0f172a;
    --muted:#6b7280;
    --card:#ffffff;
    --bg:#f7f8fc;
    --late:#E53935;
    --early:#28854A;
    --divider:#e5e7eb;
  }
  *{box-sizing:border-box}
  html,body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.25 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, system-ui}
  /* ======= TOP BAR (iOS-like) ======= */
  .topbar{
    background:var(--ios-blue);
    color:#fff;
    padding:10px 14px 12px;
    position:sticky; top:0; z-index:10;
    box-shadow:0 1px 0 rgba(0,0,0,.06);
  }
  .toprow{display:flex;align-items:center;justify-content:space-between;margin-bottom:4px}
  .time{font-size:28px;font-weight:600;letter-spacing:.2px}
  .actions{display:flex;gap:16px;opacity:.95}
  .ic{width:22px;height:22px;display:inline-block}
  .title{display:flex;align-items:center;gap:10px}
  .back{display:flex;align-items:center;gap:6px}
  .back svg{transform:translateY(1px)}
  .train-id{font-weight:700}
  .train-name{opacity:.95}
  .pillrow{margin-top:10px}
  .pill{
    display:inline-flex;align-items:center;gap:8px;
    background:#e8f1ff;color:#0c52a7;border:1px solid #c9dcff;
    padding:8px 12px;border-radius:12px;font-weight:600
  }
  .screen{max-width:760px;margin:0 auto;background:#fff}
  /* ======= HEADER ROW FOR LIST ======= */
  .hdr{
    display:grid;grid-template-columns:88px 1fr 110px;
    gap:0;padding:12px 16px;color:#6b7280;font-weight:700;
    background:#f3f6ff;border-bottom:1px solid var(--divider);
    position:sticky; top:70px; z-index:5;
  }
  /* ======= TIMELINE LIST ======= */
  .list{position:relative}
  .row{
    display:grid;grid-template-columns:88px 1fr 110px;
    gap:0;padding:18px 16px;border-bottom:1px solid var(--divider);
    background:#fff;
  }
  /* vertical rail */
  .railwrap{position:absolute;left:118px;top:0;bottom:0;width:24px;pointer-events:none}
  .rail{
    position:absolute;left:10px;top:0;bottom:0;width:4px;background:var(--timeline);border-radius:4px
  }
  .dot{
    position:absolute;left:6px;width:12px;height:12px;border-radius:50%;
    background:var(--ui-blue);box-shadow:0 0 0 3px #e9f1ff inset
  }
  .dot.start{top:88px}
  .dot.fateh{top:190px}
  .dot.kanpur{top:300px}
  .dot.aligarh{top:410px}
  /* live train bubble */
  .bubble{
    position:absolute;left:-2px;top:325px; /* near Kanpur */
    background:#fff;border-radius:999px;padding:8px;box-shadow:0 6px 18px rgba(0,0,0,.12);
    border:1px solid #e6ecff
  }
  .bubble svg{width:20px;height:20px;display:block;color:#2A74E2}
  /* cells */
  .arr,.dep{font-weight:600}
  .arr .sched,.dep .sched{color:#1f2937}
  .arr .actual,.dep .actual{display:block;font-weight:700}
  .actual.late{color:var(--late)}
  .actual.early{color:var(--early)}
  .station{
    padding:0 10px 0 32px;position:relative;
    min-height:40px
  }
  .sname{font-weight:700}
  .meta{color:var(--muted);font-size:.92rem;margin-top:3px}
  .muted{color:var(--muted)}
  .dash{color:#9aa2b1}
  .centerline{display:flex;flex-direction:column;gap:2px}
  /* ======= bottom live card ======= */
  .live{
    position:sticky;bottom:0;background:#fff;padding:12px 16px;border-top:1px solid var(--divider);
  }
  .livecard{
    background:#fff;border:1px solid #ffd6d6;border-radius:18px;padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px
  }
  .ltext{display:flex;flex-direction:column}
  .l1{font-weight:800}
  .l2{color:#b4231a;font-weight:700}
  .l3{color:var(--muted);font-size:.92rem}
  .refresh{
    width:44px;height:44px;border-radius:999px;background:#eaf3ff;border:1px solid #d9e7ff;
    display:grid;place-items:center
  }
  .refresh svg{width:22px;height:22px;color:#2b6ddc}
  /* small helpers */
  .tiny{font-size:.88rem}
</style>
</head>
<body>
  <div class="topbar">
    <div class="toprow">
      <div class="time">2:12</div>
      <div class="actions">
        <!-- wifi/cell placeholders -->
        <span class="tiny">📶  🛜  44%</span>
      </div>
    </div>

    <div class="title" aria-label="title">
      <div class="back">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
      </div>
      <div>
        <div class="train-id">12417</div>
        <div class="train-name">Prayagraj Express</div>
      </div>
      <span style="margin-left:auto" class="actions">
        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M16 6l-4-4-4 4M12 2v14"/></svg>
        <svg class="ic" viewBox="0 0 24 24" fill="white"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
      </span>
    </div>

    <div class="pillrow">
      <span class="pill">Yesterday
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0c52a7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
      </span>
    </div>
  </div>

  <div class="screen">
    <div class="hdr">
      <div>Arrival</div>
      <div class="muted">Day 1 - Oct 18, Sat</div>
      <div style="text-align:right">Departure</div>
    </div>

    <div class="list">
      <!-- timeline & live bubble -->
      <div class="railwrap">
        <div class="rail"></div>
        <div class="dot start"></div>
        <div class="dot fateh"></div>
        <div class="dot kanpur"></div>
        <div class="dot aligarh"></div>

        <div class="bubble" title="current position">
          <svg viewBox="0 0
