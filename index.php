<?php
// All server-side data fetching and API logic has be-en removed.
// The application will now function as a front-end only template.
require_once __DIR__ . '/Forum/config.php';
require_once __DIR__ . '/Forum/Database.php';
require_once __DIR__ . '/Forum/Auth.php';

$forumAuth = new Auth();
$forumCurrentUser = $forumAuth->getCurrentUser();
$forumCsrfToken = $forumAuth->generateCSRFToken();

$page_url = "https://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  
  <!-- SEO Meta Tags --><title>RailRadar: Live Train Running Status, Where is My Train</title>
  <meta name="description" content="Get live train running status with RailRadar. Track any Indian Railways train in real-time on our interactive map. Find out 'where is my train', check live status, speed, and location instantly." />
  <meta name="keywords" content="train running status, live train status, where is my train, rail radar, live train tracker, train tracking, RailRadar, Indian Railways, live loco tracker, real-time train location, railway tracking" />
  <link rel="canonical" href="<?php echo $page_url; ?>" />
  <meta name="robots" content="index, follow">

  <!-- Open Graph / Facebook --><meta property="og:type" content="website" />
  <meta property="og:url" content="<?php echo $page_url; ?>" />
  <meta property="og:title" content="RailRadar: Live Train Running Status & Real-Time Map" />
  <meta property="og:description" content="Instantly track any Indian Railways train with RailRadar's live running status map. Find out 'where is my train' with real-time location, speed, and delay information." />
  <meta property="og:image" content="https://railjournal.in/gallery/22435.jpg" />
  <meta property="og:site_name" content="Railjournal" />

  <!-- Twitter --><meta property="twitter:card" content="summary_large_image" />
  <meta property="twitter:url" content="<?php echo $page_url; ?>" />
  <meta property="twitter:title" content="RailRadar: Live Train Running Status & Real-Time Map" />
  <meta property="twitter:description" content="Instantly track any Indian Railways train with RailRadar's live running status map. Find out 'where is my train' with real-time location, speed, and delay information." />
  <meta property="twitter:image" content="https://railjournal.in/gallery/22435.jpg" />

  <!-- JSON-LD Structured Data --><!-- Google tag (gtag.js) --><script async src="https://www.googletagmanager.com/gtag/js?id=G-BVB9J4ZJZN"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-BVB9J4ZJZN');
</script>
  <script type="application/ld+json">
  [{
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "RailRadar",
      "url": "<?php echo $page_url; ?>",
      "description": "Live tracking map for Indian Railways trains and locomotives. View real-time train status, speed, and location.",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "<?php echo $page_url; ?>?search={search_term_string}",
        "query-input": "required name=search_term_string"
      },
      "publisher": {
          "@type": "Organization",
          "name": "Railjournal",
          "url": "https://railjournal.in"
      }
    },
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "RailRadar",
      "operatingSystem": "WEB",
      "applicationCategory": "TravelApplication",
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "4.5",
        "ratingCount": "1250"
      },
      "offers": {
        "@type": "Offer",
        "price": "0"
      }
    },
    {
      "@context": "https://schema.org",
      "@type": "FAQPage",
      "mainEntity": [{
        "@type": "Question",
        "name": "How do I check my live train running status on RailRadar?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "Simply click on any moving train on our interactive map to view its real-time location, speed, and detailed route information. You can also use the search bar to find a specific train by its number to track it live."
        }
      },{
        "@type": "Question",
        "name": "What does 'Where is My Train' mean on RailRadar?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "The 'Where is My Train' feature on RailRadar provides the exact live GPS location of any Indian Railways train on a map. It shows you the last reported station, current delays, and the next scheduled stop, giving you a precise answer to your query."
        }
      },{
        "@type": "Question",
        "name": "Is the train location tracking on RailRadar accurate?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "Yes, RailRadar uses real-time data from official sources to provide highly accurate train locations. The data is updated frequently to ensure you have the most current information about the train's running status, speed, and delays."
        }
      }]
    }

    
    ]
  </script>

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700&family=Orbitron:wght@500&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">


<style>
  :root {
    --primary-bg: #f0f2f5;
    --secondary-bg: #ffffff;
    --accent-color: #00529B;
    --accent-hover: #0066CC;
    --accent-gradient: linear-gradient(135deg, #00529B, #0066CC);
    --text-primary: #1d2d35;
    --text-secondary: #5a6e78;
    --border-color: #dfe6e9;
    --font-sans-serif: 'Inter', 'Roboto', Arial, sans-serif;
    --success-color: #28a745;
    --danger-color: #dc3545;
    --warning-color: #ffc107;
    --timeline-line-color: #cdd5db;
    --panel-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  }

  html, body { 
    height: 100%; 
    margin: 0; 
    padding: 0; 
    font-family: var(--font-sans-serif); 
    overflow: hidden; 
    background-color: var(--primary-bg); 
  }
    /* Blinking loader for nearby container */
    @keyframes rr-blink {
        0% { opacity: 1; }
        50% { opacity: 0.25; }
        100% { opacity: 1; }
    }
    .loader.blinking {
        animation: rr-blink 1s linear infinite;
    }
  body { 
    touch-action: manipulation; 
    display: flex; 
    flex-direction: column; 
  }

  /* --- Sidebar Styles --- */
  .sidebar {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    height: auto;
    width: auto;
    background: var(--secondary-bg);
    border: 1px solid var(--border-color);
    z-index: 1002;
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: center;
    padding: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    border-radius: 30px;
  }
  .sidebar-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    margin: 0 8px;
    color: var(--text-secondary);
    background: transparent;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
        position: relative;
  }

      color: var(--accent-color);
      background-color: #e7f3ff;
  }
  .sidebar-icon:hover, .sidebar-icon.active {
    color: var(--accent-color);
    background-color: #e7f3ff;
  }
  .sidebar-icon svg {
    width: 24px;
    height: 24px;
  }

    .sidebar-badge {
            position: absolute;
            top: 4px;
            right: 6px;
            min-width: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc2626;
            color: #ffffff;
            font-size: 11px;
            font-weight: 600;
            line-height: 18px;
            text-align: center;
            box-shadow: 0 0 0 1px rgba(255,255,255,0.35);
    }

    .sidebar-badge[hidden] {
            display: none;
    }

  .navbar {
    height: 50px;
    background: var(--secondary-bg);
    color: var(--text-primary);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    position: relative;
    z-index: 1001;
    flex-shrink: 0;
    border-bottom: 1px solid #000;
    box-shadow: 0 2px 4px rgba(0,0,0,0.06);
    transition: box-shadow 0.3s ease;
  }
  .brand-title {
    font-family: 'Roboto Condensed', sans-serif;
    font-weight: 700;
    font-size: 24px;
    color: var(--text-primary);
    letter-spacing: 5px;
    flex-grow: 1;
    text-align: center;
  }
  #clock {
    font-family: 'Orbitron', sans-serif;
    font-size: 18px;
    color: var(--accent-color);
  }
  
  .main-content {
      flex-grow: 1;
      position: relative;
  }

  #map {
    position: absolute; 
    top: 0; 
    left: 0; 
    right: 0; 
    bottom: 0;
    z-index: 1;
  }

  .ad-container {
      position: absolute;
      top: 60px;
      left: calc(50% + 30px); /* Adjust for sidebar */
      transform: translateX(-50%);
      width: 728px;
      height: 90px;
      z-index: 2;
      pointer-events: none;
  }

  .ad-container > ins {
      pointer-events: auto;
  }

  /* --- Train Panel Design --- */
  .train-panel {
    position: absolute;
    bottom: -100vh;
    left: 0;
    width: 100%;
    max-height: 65vh;
    background: var(--secondary-bg);
    color: var(--text-primary);
    border-radius: 20px 20px 0 0;
    box-shadow: 0 -5px 25px rgba(0,0,0,0.12);
    display: flex;
    flex-direction: column;
    z-index: 1003;
    visibility: hidden;
        transition: all 360ms cubic-bezier(0.22, 0.9, 0.18, 1);
  }

  .train-panel.visible {
    bottom: 0;
    visibility: visible;
  }

    /* Minimized state */
    .train-panel.minimized {
        height: 56px;
        max-height: none;
        bottom: 12px;
        left: 12px;
        right: auto;
        width: 320px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        padding: 8px 12px;
        visibility: visible;
        pointer-events: auto;
    }
        .train-panel.minimized { background: transparent; box-shadow: none; }
        .train-panel.minimized .panel-title-bar { border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,0.18); }

    /* Panel replace animation helpers */
    .train-panel.panel-replace-out {
        transform: translateY(12%);
        opacity: 0;
        transition: transform 300ms ease, opacity 300ms ease;
    }
    .train-panel.panel-replace-in {
        transform: translateY(0%);
        opacity: 1;
        transition: transform 360ms cubic-bezier(0.22, 0.9, 0.18, 1), opacity 360ms cubic-bezier(0.22, 0.9, 0.18, 1);
    }

    /* Fade effect when minimizing/restoring */
    .train-panel, .train-panel.minimized {
        will-change: transform, opacity, width, height;
        transition: all 360ms cubic-bezier(0.22, 0.9, 0.18, 1);
    }

    /* Snackbar for undo */
    .follow-snackbar {
        position: fixed;
        left: 50%;
        bottom: 90px;
        transform: translateX(-50%);
        background: rgba(0,0,0,0.85);
        color: #fff;
        padding: 10px 14px;
        border-radius: 8px;
        display: flex;
        gap: 12px;
        align-items: center;
        z-index: 1100;
        box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        opacity: 0;
        pointer-events: none;
        transition: opacity 280ms ease, transform 320ms cubic-bezier(0.2,0.9,0.2,1);
    }
    .follow-snackbar.visible {
        opacity: 1;
        pointer-events: auto;
        transform: translateX(-50%) translateY(0);
    }
    .follow-snackbar button {
        background: #fff;
        color: #333;
        border: none;
        padding: 6px 8px;
        border-radius: 6px;
        cursor: pointer;
    }

        /* Trajectory popup styling */
        .traj-popup { font-family: var(--font-sans-serif); font-size: 13px; line-height: 1.2; }
        .traj-popup .speed { font-weight: 700; margin-bottom:4px; }
        .traj-popup .station { margin-bottom:4px; }

        /* Full screen blur + loader overlay */
            .follow-overlay {
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.28);
                backdrop-filter: blur(6px);
                z-index: 1200;
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                pointer-events: none;
                transition: opacity 240ms ease;
            }
            .follow-overlay.visible { opacity: 1; pointer-events: auto; }
            .follow-overlay .loader-svg { width: 72px; height: 72px; }
            .follow-overlay .loader-svg circle { stroke: rgba(255,255,255,0.18); stroke-width: 8; fill: none; }
            .follow-overlay .loader-svg .spin { stroke: #fff; stroke-width: 8; fill: none; stroke-linecap: round; transform-origin: center; animation: spin 900ms linear infinite; }
            @keyframes spin { to { transform: rotate(360deg); } }
  
  .panel-title-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 18px;
    background: var(--accent-gradient);
    color: #ffffff;
    cursor: grab;
    flex-shrink: 0;
    font-family: 'Roboto Condensed', sans-serif;
    transition: background-color 0.3s ease;
  }
  .panel-title-bar:active { cursor: grabbing; }

  #panel-title-full {
    font-size: 1.2em;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-shadow: 0 1px 2px rgba(0,0,0,0.25);
  }
  
  .warning-banner {
    display: none; /* Hidden by default */
    background-color: var(--warning-color);
    color: var(--text-primary);
    padding: 5px; /* Equal padding for icon */
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    margin-left: 10px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1; /* prevent extra height */
  }
  /* Specific style for when it's text */
  .warning-banner.is-text {
      padding: 3px 8px;
  }
  .warning-banner.visible {
    display: flex;
    animation: blinkAnimation 1.2s infinite;
  }
  .warning-banner svg {
      width: 16px;
      height: 16px;
      fill: var(--text-primary);
  }

  @keyframes blinkAnimation {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
  }

  #panel-close {
    position: static;
    font-size: 28px;
    font-weight: bold;
    color: #ffffff;
    opacity: 0.8;
    text-shadow: none;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.15s ease;
    padding: 0 0 0 10px;
    line-height: 1;
  }
  #panel-close:hover {
      opacity: 1;
      transform: scale(1.1);
  }
  #panel-close:active {
      transform: scale(0.95);
  }

  .panel-visuals {
    position: relative;
    height: 180px;
    background-size: cover;
    background-position: center;
    flex-shrink: 0;
    overflow: hidden;
    transition: transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  }
  
  .train-panel:hover .panel-visuals {
    transform: scale(1.03);
  }
  
  .visuals-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.1) 40%, rgba(0,0,0,0) 60%, rgba(0,0,0,0.5) 100%);
    z-index: 1;
  }

  .speedometer-section {
    position: absolute;
    bottom: 12px;
    right: 15px;
    z-index: 2;
    color: #ffffff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.6);
    display: flex;
    flex-direction: column-reverse;
    align-items: flex-end;
    gap: 8px;
  }
  
  .signal-head {
      background-color: #2b2b2b;
      border-radius: 8px;
      padding: 6px 5px;
      display: flex;
      flex-direction: column;
      gap: 5px;
      border: 1px solid #1a1a1a;
      box-shadow: inset 0 1px 2px rgba(0,0,0,0.5);
  }

  .light {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background-color: #4d4d4d; /* Off state */
      border: 1px solid #1a1a1a;
      transition: background-color 0.3s, box-shadow 0.3s;
  }

  #signal-red.on {
      background-color: #ff4757;
      box-shadow: 0 0 12px #ff4757, 0 0 24px #ff4757;
  }

  #signal-yellow.on {
      background-color: #ffa502;
      box-shadow: 0 0 12px #ffa502, 0 0 24px #ffa502;
  }

  #signal-green.on {
      background-color: #2ed573;
      box-shadow: 0 0 12px #2ed573, 0 0 24px #2ed573;
  }

  .digital-speed {
    display: flex;
    align-items: baseline;
  }

  #speed-text-value {
    font-size: 38px;
    font-weight: 500;
    line-height: 1;
    font-family: 'Orbitron', sans-serif;
  }

  .speed-unit {
    font-size: 14px;
    font-weight: 500;
    margin-left: 4px;
    opacity: 0.9;
    font-family: 'Orbitron', sans-serif;
  }

  .panel-tabs {
    display: flex;
    background: var(--secondary-bg);
    border-bottom: 1px solid var(--border-color);
    flex-shrink: 0;
    align-items: center;
  }

    .tab-button {
        /* Make tabs share available horizontal space evenly (three equal parts) */
        flex: 1;
        padding: 12px 5px;
    text-align: center;
    font-weight: 500;
    font-size: 14px;
    color: var(--text-secondary);
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    transition: color 0.2s, border-color 0.2s, background-color 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }
  .tab-button:hover {
    color: var(--text-primary);
    background-color: var(--primary-bg);
  }
  .tab-button.active {
    color: var(--accent-color);
    border-bottom-color: var(--accent-color);
    font-weight: 600;
    background-color: #e7f3ff;
  }
  .tab-button svg {
    width: 16px;
    height: 16px;
    stroke: currentColor;
    flex-shrink: 0;
  }
  .tab-button:active {
    transform: translateY(1px);
  }
    /* All tabs are now center-aligned */
    #train-panel .tab-button:last-of-type {
        justify-content: center;
        padding-right: 5px; /* match other tabs */
        padding-left: 5px;
    }

    .more-options-container {
        position: relative;
        /* place the more-options at the extreme right with a tiny gap */
        margin-left: auto;
        display: flex;
        align-items: center;
        padding-right: 6px;
    }

  .more-options-btn {
        padding: 4px;
    background: transparent;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-secondary);
    transition: background-color 0.2s, color 0.2s;
    flex-shrink: 0;
  }
  .more-options-btn:hover {
    background-color: var(--primary-bg);
    color: var(--text-primary);
  }
    .more-options-btn svg {
        width: 16px;
        height: 16px;
    }

  .more-options-dropdown {
    position: absolute;
    bottom: calc(100% + 5px);
    right: 0;
    background-color: var(--secondary-bg);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    z-index: 1005;
    min-width: 180px;
    padding: 5px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s;
  }
  .more-options-dropdown.visible {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
  }
  .dropdown-item {
      display: block;
      width: 100%;
      padding: 10px 15px;
      text-align: left;
      background: none;
      border: none;
      font-size: 14px;
      font-weight: 500;
      color: var(--text-primary);
      cursor: pointer;
      border-radius: 6px;
      transition: background-color 0.2s, color 0.2s;
  }
  .dropdown-item:hover {
      background-color: var(--primary-bg);
      color: var(--accent-color);
  }

  @keyframes contentFadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .panel-tab-content {
    flex-grow: 1;
    overflow-y: auto;
    padding: 15px;
    -webkit-overflow-scrolling: touch; /* Momentum scrolling for iOS */
  }
  .tab-pane {
    display: none;
  }
  .tab-pane.active {
    display: block;
    animation: contentFadeIn 0.4s ease-out forwards;
  }
  
  .info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
  }
    .info-grid-full {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
  }

  .info-item {
    font-size: 14px;
  }
  .info-item .label {
    font-size: 12px;
    color: var(--text-secondary);
    margin-bottom: 2px;
    font-weight: 500;
  }
  .info-item .value {
    font-weight: 600;
    color: var(--text-primary);
  }

    /* Make the Last Reported Location slightly more prominent and centered */
    #status-last-location {
        font-size: 16px;
        font-weight: 700;
        text-align: center;
        color: var(--accent-color);
        padding: 6px 4px;
        border-radius: 6px;
        background: linear-gradient(90deg, rgba(0,82,155,0.04), rgba(0,102,204,0.03));
        display: inline-block;
        min-width: 120px;
    }

    /* Ensure the Last Reported container itself centers its content */
    #last-reported {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
    }

    /* Styles for the distance/next-station text (two-line layout) */
    .distance-line {
        font-size: 13px;
        color: var(--text-secondary);
        margin-top: 6px;
    }

    /* Train master load/rake/coach display — will be styled with marker color at runtime */
    #tm-load-rake {
        font-weight: 700;
        padding: 6px 10px;
        border-radius: 8px;
        display: inline-block;
        min-width: 160px;
        text-align: center;
    }

    /* Ensure its container centers the value */
    .info-grid-full > .info-item:first-child {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
    }

        /* Route summary (source → destination) */
        #route-summary {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding-top: 6px;
        }
        .route-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .route-src, .route-dst {
            font-weight: 800;
            font-size: 18px;
            color: var(--text-primary);
            background: rgba(0,0,0,0.03);
            padding: 6px 10px;
            border-radius: 8px;
            min-width: 64px;
            text-align: center;
        }
        .route-arrow {
            font-size: 18px;
            color: var(--text-secondary);
        }
        .route-names {
            display: flex;
            gap: 18px;
            font-size: 13px;
            color: var(--text-secondary);
        }
  #status-delay.delayed {
    color: var(--danger-color);
  }
  #status-delay.ontime {
    color: var(--success-color);
  }

  .loco-info-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-top: 20px;
  }

  #loco-info-date-display {
    font-weight: 500;
    color: var(--accent-color);
    background: var(--primary-bg);
    padding: 8px 12px;
    border-radius: 6px;
    border: 1px solid var(--border-color);
  }

  @media (max-width: 600px) {
    .loco-info-content {
      grid-template-columns: 1fr;
      gap: 15px;
    }
  }
  
  #tab-route {
    padding: 0;
    background-color: var(--secondary-bg);
  }
  
  .route-layout {
      font-family: var(--font-sans-serif);
      padding: 0 8px;
  }
  .route-header {
      display: grid;
      grid-template-columns: 65px 40px 1fr 65px;
      padding: 10px 0;
      font-size: 12px;
      font-weight: 600;
      color: var(--text-secondary);
      border-bottom: 1px solid var(--border-color);
      text-transform: uppercase;
  }
  .header-arrival {
      text-align: center;
  }
  .header-departure {
      text-align: center;
  }
  .route-body {
      position: relative;
  }
  .station-row {
      display: grid;
      grid-template-columns: 65px 40px 1fr 65px;
      align-items: start;
      min-height: 70px;
      position: relative;
  }
  .station-row.non-stopping {
      min-height: 50px;
      opacity: 0.7;
  }
  .station-row.non-stopping .station-name-main {
      font-size: 14px;
      font-weight: 500;
  }
  .station-row.non-stopping .station-meta-info {
      font-size: 12px;
  }
  .station-row.non-stopping .time-col {
      padding-top: 5px;
  }
  .train-status-at-station {
      margin-top: 8px;
  }
  .time-col {
      font-size: 14px;
      font-weight: 500;
      display: flex;
      flex-direction: column;
      text-align: center;
      padding-top: 10px;
  }
  .actual-time { color: var(--text-primary); }
  .eta-time {
    font-size: 14px;
    font-weight: 600;
  }
  .time-diff {
    font-size: 12px;
    font-weight: 600;
  }
  .time-delayed { color: var(--danger-color); }
  .time-early-ontime { color: var(--accent-color); }
  
  .timeline-col {
      position: relative;
      height: 100%;
      display: flex;
      justify-content: center;
  }
  .timeline-rod {
      width: 3px;
      height: 100%;
      background-color: var(--timeline-line-color);
      position: relative;
  }
  .timeline-rod-progress {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      background-color: #007bff; /* Changed from var(--accent-color) */
  }

  .train-status-row .timeline-rod {
      height: 50%;
      position: absolute;
      top: 0;
      background-color: #007bff; /* Changed from var(--accent-color) */
      z-index: 3;
  }

  .station-row:first-child .timeline-rod {
      margin-top: 18px;
      height: calc(100% - 18px);
  }
  .station-row:last-child .timeline-rod {
      height: 18px;
  }
  .timeline-dot {
    position: absolute;
    top: 18px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: var(--secondary-bg);
    border: 3px solid var(--timeline-line-color);
    z-index: 1;
    transition: all 0.3s ease;
  }
  .station-row.passed .timeline-dot {
    border-color: #007bff; /* Changed from var(--accent-color) */
    background-color: #007bff; /* Changed from var(--accent-color) */
  }
  .station-row.current .timeline-dot {
    border-color: #007bff; /* Changed from var(--accent-color) */
    background-color: #007bff; /* Changed from var(--accent-color) */
    transform: scale(1.3);
  }
  .station-row.source .timeline-dot, .station-row.destination .timeline-dot {
      transform: scale(1.2);
  }
  .last-passed .timeline-rod {
  }
  
  .station-info-col {
      padding: 10px 0 10px 15px;
  }
  .station-name-main { font-size: 16px; font-weight: 600; color: var(--text-primary); }
  .station-meta-info { font-size: 13px; color: var(--text-secondary); margin-top: 2px; }

  .station-row.passed .station-name-main, .station-row.passed .station-meta-info {
      color: var(--text-secondary);
      opacity: 0.8;
  }

  .train-status-row {
      min-height: 70px;
      align-items: center;
  }
  .train-status-row .station-info-col {
      padding-top: 5px;
      padding-bottom: 5px;
      display: flex;
      align-items: center;
  }
  .train-status-text {
      background-color: #fffbe6;
      color: #8a6d3b;
      padding: 8px 12px;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 500;
      width: 100%;
      border: 1px solid #fde081;
      box-shadow: 0 1px 2px rgba(0,0,0,0.05);
      line-height: 1.4;
  }
  .train-status-row .timeline-col::after {
      content: '🚆';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      font-size: 18px;
      z-index: 4;
  }

  .journey-progress { margin-bottom: 15px; }
  .progress-wrapper {
      position: relative;
      padding-bottom: 20px;
  }
  #progress-bar-label {
      position: absolute;
      top: 12px;
      font-size: 11px;
      font-weight: 500;
      color: var(--text-secondary);
      white-space: nowrap;
      transform: translateX(-50%);
  }
  .progress-labels { display: flex; justify-content: space-between; font-size: 12px; font-weight: 500; margin-bottom: 5px; }
  .progress-container { height: 8px; background-color: #e9ecef; border-radius: 4px; overflow: hidden; }
  #progress-bar { height: 100%; width: 0%; background-color: var(--success-color); border-radius: 4px; transition: width 0.5s ease-in-out; }
  #next-station-info { text-align: center; margin-top: 10px; font-size: 14px; }
  #next-station-info .label { color: var(--text-secondary); }

  .nearby-section {
      margin-bottom: 20px;
  }
  .nearby-section h4 {
      font-size: 14px;
      font-weight: 600;
      color: var(--text-secondary);
      margin-bottom: 10px;
      padding-bottom: 5px;
      border-bottom: 1px solid var(--border-color);
  }
  
  .off-track-train-item {
      display: flex;
      justify-content: space-between;
      padding: 12px 5px;
      border-bottom: 1px solid #f0f2f5;
  }
  .off-track-train-item:last-child {
      border-bottom: none;
  }
  .off-track-train-item .left-info .line-one {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 4px;
  }
   .off-track-train-item .left-info .train-number {
      font-weight: 700;
      font-size: 16px;
      color: var(--text-primary);
  }
  .off-track-train-item .left-info .train-subtype {
      font-size: 10px;
      font-weight: 700;
      padding: 2px 6px;
      border-radius: 4px;
      background-color: var(--accent-color);
      color: white;
      text-transform: uppercase;
  }
  .off-track-train-item .left-info .train-name {
      font-size: 14px;
      font-weight: 500;
      color: var(--text-primary);
      margin-bottom: 6px;
  }
  .off-track-train-item .left-info .train-last-event {
      font-size: 13px;
      color: var(--text-secondary);
  }
  .off-track-train-item .right-info {
      text-align: right;
      flex-shrink: 0;
      margin-left: 10px;
  }
  .off-track-train-item .right-info .time {
      font-size: 16px;
      font-weight: 700;
      color: var(--text-primary);
  }
  .off-track-train-item .right-info .delay {
      font-size: 13px;
      font-weight: 600;
  }
  .off-track-train-item .right-info .delay.delayed {
      color: var(--danger-color);
  }
   .off-track-train-item .right-info .delay.ontime {
      color: var(--success-color);
  }

  .no-nearby-trains {
      text-align: center;
      color: var(--text-secondary);
      font-size: 14px;
      padding: 15px;
  }
  
  .train-type-label {
    font-size: 11px;
    font-weight: 500;
    color: var(--text-secondary);
    text-transform: capitalize;
  }

  .nearby-trajectory .timeline-dot {
    display: none;
  }

  /* --- Nearby Tracks Styling --- */
  .timeline-col {
    background-image: linear-gradient(to right, #333333 2px, transparent 2px, transparent 18px, #333333 2px);
    background-size: 20px 100%;
    background-repeat: no-repeat;
    background-position: center;
  }
  .track-sleepers {
    position: absolute;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 24px;
    height: 100%;
    background-image: repeating-linear-gradient(to bottom, transparent, transparent 8px, #616161 8px, #616161 10px);
  }
  .station-info-col.current {
    /* No special styling, the dot on the timeline indicates the current station */
  }
  .nearby-trajectory .station-row {
      grid-template-columns: 1fr 40px 1fr; /* Center the track */
      align-items: center;
  }
  .nearby-trajectory .station-info-col {
      text-align: left;
      padding: 10px 0 10px 15px;
      grid-column: 3 / 4; /* Place in the third column */
  }
  .nearby-trajectory .time-col {
      display: none;
  }
  .nearby-trajectory .station-info-col.current {
      padding-left: 13px;
  }
  .train-icon-on-track {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    width: 24px;
    height: 24px;
    z-index: 5;
    display: flex;
        stroke: #ffffff;
  }
  .train-icon-on-track.seed .train-body { fill: var(--accent-color); }
  .train-icon-on-track.ahead .train-body { fill: var(--success-color); }
  .train-icon-on-track.behind .train-body { fill: var(--warning-color); }
  .train-icon-on-track.crossing .train-body { fill: var(--danger-color); }

  .train-icon-on-track .direction-arrow {
    display: none;
  }
  
  .crossing-trains-container {
    grid-column: 1 / 2; /* Place in the first column */
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-end; /* Align icons to the right edge of the container */
    gap: 10px;
    padding-right: 10px;
    height: 100%;
  }

  .same-section-trains-container {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 10px;
    align-items: flex-start; /* Align icons to the left */
  }


  .train-icon-label {
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    background-color: rgba(0,0,0,0.7);
    color: white;
    font-size: 10px;
    font-weight: bold;
    padding: 2px 5px;
    border-radius: 4px;
    white-space: nowrap;
    margin-top: 2px;
  }
  
  .train-icon-on-track.blinking {
      animation: blink-animation 2.5s infinite;
  }
  
  @keyframes blink-animation {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.4; }
  }

  /* --- Train Details on Track --- */
  .train-icon-on-track .train-details-on-track {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: #ffffff;
    border: 1px solid var(--border-color);
    border-radius: 6px;
    padding: 4px 8px;
    font-size: 11px;
    line-height: 1.4;
    z-index: 10;
    box-shadow: 0 2px 5px rgba(0,0,0,0.15);
    display: flex;
    flex-direction: column;
    gap: 2px;
    width: 150px; /* Give it some space */
    pointer-events: auto;
    transition: box-shadow 0.2s ease, transform 0.2s ease, border-color 0.2s ease;
  }
  .train-details-on-track.nearby-train-popup {
    cursor: pointer;
  }
  .train-details-on-track.nearby-train-popup:hover {
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      transform: translateY(-50%) scale(1.03);
  }
  .train-details-on-track.seed-popup {
      cursor: default;
      border: 2px solid var(--accent-color);
  }

  .train-details-on-track.details-left {
    right: calc(100% + 10px);
    left: auto;
  }

  .train-details-on-track.details-right {
    left: calc(100% + 10px);
    right: auto;
  }

  /* --- Callout Arrows for Nearby Train Details --- */
  .train-icon-on-track .train-details-on-track::before,
  .train-icon-on-track .train-details-on-track::after {
      content: '';
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 0;
      height: 0;
      border-style: solid;
      z-index: 11;
  }

  /* Pointer for boxes on the LEFT (pointing right) */
  .train-details-on-track.details-left::before { /* Border */
      left: 100%;
      border-width: 7px 0 7px 9px;
      border-color: transparent transparent transparent var(--border-color);
  }
  .train-details-on-track.details-left::after { /* Fill */
      left: calc(100% - 1px);
      border-width: 6px 0 6px 8px;
      border-color: transparent transparent transparent var(--secondary-bg);
  }

  /* Pointer for boxes on the RIGHT (pointing left) */
  .train-details-on-track.details-right::before { /* Border */
      right: 100%;
      border-width: 7px 9px 7px 0;
      border-color: transparent var(--border-color) transparent transparent;
  }
  .train-details-on-track.details-right::after { /* Fill */
      right: calc(100% - 1px);
      border-width: 6px 8px 6px 0;
      border-color: transparent var(--secondary-bg) transparent transparent;
  }


  @media (min-width: 768px) {
    .train-panel {
      width: 420px; /* Make panel slightly wider */
    }
    
    .nearby-trajectory {
      overflow-x: hidden;
    }
    
    .train-details-on-track .train-name {
        white-space: normal; /* Allow wrapping */
        max-width: 140px; /* Give it a max width before wrapping */
    }
  }
  
  .train-details-on-track .train-details-line-one {
    display: flex;
    align-items: center;
  }
  .train-details-on-track .train-name {
    font-weight: bold;
    color: var(--text-primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100px;
  }
  .train-details-on-track .train-subtype {
    color: white;
    padding: 1px 4px;
    border-radius: 3px;
    font-size: 9px;
    margin-right: 5px;
    font-weight: 500;
  }
  .train-details-on-track .train-details-last-event {
    font-size: 10px;
    color: var(--text-secondary);
    white-space: normal;
  }
  .train-details-on-track .train-details-time-info {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
  }
  .train-details-on-track .delay {
    font-weight: bold;
  }
  .train-details-on-track .delay.delayed {
    color: var(--danger-color);
  }
  .train-details-on-track .delay.ontime {
    color: var(--success-color);
  }


  @media (min-width: 768px) {
    .train-panel {
      bottom: auto;
      top: 60px;
      left: -420px; /* Start off-screen */
      width: 420px;
      max-height: calc(100% - 80px);
      border-radius: 12px;
      border: 1px solid var(--border-color);
      box-shadow: var(--panel-shadow);
    }

    .train-panel.visible {
      left: 20px; /* Slide in to the right of the desktop sidebar */
      bottom: auto;
    }
    .panel-visuals {
       border-radius: 12px 12px 0 0;
    }
    .panel-title-bar {
        border-radius: 12px 12px 0 0;
    }
  }

  .leaflet-div-icon-transparent {
      background: transparent;
      border: none;
      transition: opacity 0.3s ease-in-out;
  }
  .train-icon-image {
    width: 100%;
    height: 100%;
    filter: drop-shadow(0 2px 3px rgba(0,0,0,0.3));
  }
  
  .leaflet-control-zoom {
    border: 1px solid var(--border-color) !important;
    border-radius: 8px !important;
  }
  
  .leaflet-control-zoom a {
    background-color: var(--secondary-bg) !important;
    color: var(--text-primary) !important;
    border-bottom: 1px solid var(--border-color) !important;
    border-radius: 0 !important;
  }
  .leaflet-control-zoom-in {
      border-radius: 7px 7px 0 0 !important;
  }
  .leaflet-control-zoom-out {
      border-radius: 0 0 7px 7px !important;
  }
  
  .leaflet-control-zoom a:hover {
      background-color: #f8f9fa !important;
  }

  .clock-refreshing { color: var(--accent-hover); transition: color 0.3s; }

  /* Modal Animations */
  @keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
  }
  @keyframes scaleIn {
    from { transform: scale(0.95); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
  }

  .modal { 
    position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
    background: rgba(0,0,0,0.5); 
    z-index: 10000; 
    justify-content: center; align-items: center;
    display: none; /* Hidden by default */
  }
  .modal.visible {
    display: flex;
    animation: fadeIn 0.3s ease-out forwards;
  }
  .modal-content { 
    background: var(--secondary-bg); margin: auto; padding: 25px; 
    border: 1px solid var(--border-color); border-radius: 12px; 
    text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.2); 
    color: var(--text-primary); max-width: 500px; width: 90%;
    animation: scaleIn 0.3s ease-out forwards;
    position: relative;
  }
  .modal-content h3 { margin-top: 0; color: var(--accent-color); font-size: 1.5rem; }
  .modal-content button, .congrats-modal-button { 
    background: var(--accent-gradient); color: #ffffff; border: none; 
    border-radius: 8px; padding: 12px 25px; cursor: pointer; 
    font-size: 16px; margin-top: 15px; 
    transition: all 0.3s ease; 
    min-width: 150px; font-weight: bold; 
    box-shadow: 0 4px 10px rgba(0,123,255,0.3);
  }
  .modal-content button:hover, .congrats-modal-button:hover { 
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(0,123,255,0.4);
  }
  .modal-content button:active, .congrats-modal-button:active { transform: scale(0.97); }

    .muted-small { font-size: 12px; color: var(--text-secondary); opacity: 0.9; margin-top: 4px; }

        .nearby-badge {
            display: block;
            background: transparent;
            color: var(--text-primary);
            padding: 0;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            font-size: 14px;
            line-height: 1.25;
        }
        .nearby-badge > div:first-child {
            font-weight: 400; /* plain weight */
        }
        .nearby-badge > div.distance-to-next, .nearby-badge > div.time-to-next-station, .nearby-badge > div:last-child {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 2px;
            font-weight: 500;
        }
    /* nearby-badge no longer contains an svg */

  .loader { border: 5px solid #f3f3f3; border-top: 5px solid var(--accent-color); border-radius: 50%; width: 50px; height: 50px; animation: spin 1s linear infinite; }
  @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
  
  .app-footer { 
    position: absolute; 
    bottom: 0; 
    left: 0; 
    right: 0; 
    background: #ffffff; 
    color: var(--text-secondary); 
    text-align: center; 
    padding: 10px 15px;
    font-size: 12px;
    z-index: 997; 
    line-height: 1.4; 
    border-top: 1px solid #000;
    box-shadow: 0 -1px 3px rgba(0,0,0,0.08);
    transition: box-shadow 0.3s ease;
  }
  
  /* Fan Message Ticker Styles */
  .fan-message-bar {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 2;
    background: rgba(0, 0, 0, 0.6);
    color: #fff;
    font-size: 13px;
    font-weight: 500;
    overflow: hidden;
    white-space: nowrap;
    display: none;
    padding: 6px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    text-shadow: 0 1px 2px rgba(0,0,0,0.7);
    backdrop-filter: blur(2px);
  }
  .fan-message-bar.visible {
    display: block;
  }
  .ticker-move {
    display: inline-block;
    padding-left: 100%;
    animation: ticker-animation 30s linear infinite;
  }
  @keyframes ticker-animation {
    0% { transform: translateX(0); }
    100% { transform: translateX(-100%); }
  }
  .fan-message-bar:hover .ticker-move {
    animation-play-state: paused;
  }

    /* --- Station Panel Design --- */
        .station-panel, .feed-panel, .notifications-panel {
    position: absolute;
    bottom: -100vh;
    left: 0;
    width: 100%;
    max-height: 65vh;
    background: var(--secondary-bg);
    color: var(--text-primary);
    border-radius: 16px 16px 0 0;
    box-shadow: 0 -5px 25px rgba(0,0,0,0.12);
    display: flex;
    flex-direction: column;
    z-index: 1003; /* Higher than train panel */
    visibility: hidden;
    transition: bottom 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  }

    .station-panel.visible, .feed-panel.visible, .notifications-panel.visible {
    bottom: 0;
    visibility: visible;
  }
  
  .station-panel .panel-tab-content {
      padding: 0;
  }

  .station-board-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    white-space: nowrap;
  }
  .station-board-table th, .station-board-table td {
      border-bottom: 1px solid var(--border-color);
      padding: 10px 12px;
      text-align: left;
  }
  .station-board-table th {
      background-color: var(--primary-bg);
      font-weight: 600;
      position: sticky;
      top: 0;
      font-size: 12px;
      text-transform: uppercase;
      color: var(--text-secondary);
  }
  .station-board-table tr:hover {
      background-color: #e7f3ff;
  }
  .station-board-table td:nth-child(1) {
      white-space: normal;
      font-weight: 500;
  }
  .status-delayed {
    color: var(--danger-color);
    font-weight: 600;
  }
  .status-ontime {
    color: var(--success-color);
    font-weight: 600;
  }
  .status-arrived-departed {
    color: var(--accent-color);
    font-weight: 600;
  }

    /* --- Realtime Railways Panel --- */
        .analytics-panel, .feed-panel, .notifications-panel {
    position: absolute;
    bottom: -100vh;
    left: 0;
    width: 100%;
    max-height: 65vh;
    background: var(--secondary-bg);
    color: var(--text-primary);
    border-radius: 16px 16px 0 0;
    box-shadow: 0 -5px 25px rgba(0,0,0,0.12);
    display: flex;
    flex-direction: column;
    z-index: 1003;
    visibility: hidden;
    transition: bottom 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  }
    .analytics-panel.visible, .feed-panel.visible, .notifications-panel.visible {
      bottom: 0;
      visibility: visible;
  }
  .analytics-panel .panel-tab-content {
    padding-bottom: 20px; /* Add some breathing room at the bottom */
  }

  .feed-panel .panel-title-bar {
      background: linear-gradient(135deg, rgba(0, 82, 155, 0.95), rgba(0, 102, 204, 0.88));
  }

  .feed-body {
      display: flex;
      flex-direction: column;
      gap: 16px;
      padding: 16px 18px 20px;
      overflow-y: auto;
      max-height: calc(65vh - 60px);
  }

  .notifications-panel .panel-title-bar {
      background: linear-gradient(135deg, rgba(15, 23, 42, 0.9), rgba(30, 64, 175, 0.9));
  }

  .notifications-body {
      display: flex;
      flex-direction: column;
      gap: 14px;
      padding: 16px 18px 20px;
      overflow-y: auto;
      max-height: calc(65vh - 60px);
  }

  .notifications-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
  }

  .notifications-title {
      margin: 0;
      font-size: 16px;
      font-weight: 600;
      color: var(--text-primary);
  }

  .notifications-refresh {
      border: none;
      border-radius: 999px;
      padding: 8px 14px;
      font-size: 12px;
      font-weight: 600;
      background: rgba(37, 99, 235, 0.12);
      color: var(--accent-color);
      cursor: pointer;
      transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
  }

  .notifications-refresh:hover {
      background: rgba(37, 99, 235, 0.2);
      transform: translateY(-1px);
      box-shadow: 0 10px 18px -14px rgba(37, 99, 235, 0.6);
  }

  .notifications-refresh:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      box-shadow: none;
  }

  .notifications-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
  }

  .notifications-item {
      border: 1px solid rgba(148, 163, 184, 0.3);
      border-radius: 14px;
      padding: 14px 16px;
      background: rgba(255, 255, 255, 0.95);
      box-shadow: 0 18px 36px -34px rgba(15, 23, 42, 0.6);
      transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
  }

  .notifications-item:hover {
      border-color: rgba(37, 99, 235, 0.45);
      transform: translateY(-1px);
      box-shadow: 0 24px 48px -32px rgba(37, 99, 235, 0.55);
  }

  .notifications-item.is-unread {
      border-color: rgba(37, 99, 235, 0.45);
      background: rgba(37, 99, 235, 0.08);
  }

  .notifications-item-title {
      margin: 0 0 6px;
      font-size: 15px;
      font-weight: 600;
      color: var(--text-primary);
  }

  .notifications-item-message {
      margin: 0 0 8px;
      font-size: 13px;
      line-height: 1.45;
      color: var(--text-secondary);
  }

  .notifications-item-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      font-size: 12px;
      color: var(--text-secondary);
      flex-wrap: wrap;
  }

  .notifications-link {
      margin-left: auto;
      font-weight: 600;
      color: var(--accent-color);
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
  }

  .notifications-link svg {
      width: 14px;
      height: 14px;
      stroke: currentColor;
  }

  .notifications-link:hover {
      text-decoration: underline;
  }

  .notifications-loading,
  .notifications-error,
  .notifications-empty {
      font-size: 13px;
      color: var(--text-secondary);
      text-align: center;
      padding: 14px;
      border-radius: 10px;
      background: rgba(15, 23, 42, 0.04);
  }

  .notifications-error {
      color: var(--danger-color);
      background: rgba(220, 53, 69, 0.08);
  }

  .feed-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
  }

  .feed-controls h3 {
      margin: 0;
      font-size: 16px;
      font-weight: 600;
      color: var(--text-primary);
  }

  .feed-controls-left,
  .feed-controls-right {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
  }

  .feed-controls-left {
      min-width: 0;
  }

  .feed-controls-right {
      justify-content: flex-end;
  }

  .feed-user-greeting {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(0, 82, 155, 0.08);
      color: var(--accent-color);
      font-size: 13px;
      font-weight: 600;
      padding: 6px 12px;
      border-radius: 999px;
      white-space: nowrap;
  }

  .feed-header-button {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      font-weight: 600;
      border-radius: 999px;
      border: none;
      cursor: pointer;
      padding: 6px 14px;
      background: rgba(0, 82, 155, 0.08);
      color: var(--accent-color);
      flex-shrink: 0;
      transition: transform 0.15s ease, box-shadow 0.2s ease, background-color 0.2s ease, color 0.2s ease;
  }

  .feed-header-button svg {
      width: 16px;
      height: 16px;
  }

  .feed-header-button:disabled {
      opacity: 0.6;
      cursor: not-allowed;
  }

  .feed-header-button.primary {
      background: var(--accent-gradient);
      color: #ffffff;
      box-shadow: 0 14px 32px -18px rgba(0, 82, 155, 0.7);
  }

  .feed-header-button.primary:hover {
      transform: translateY(-1px);
      box-shadow: 0 18px 36px -18px rgba(0, 82, 155, 0.8);
  }

  .feed-header-button.outline {
      border: 1px solid rgba(0, 82, 155, 0.16);
  }

  .feed-header-button.outline:hover {
      background: rgba(0, 82, 155, 0.12);
  }

  .feed-sort {
      display: inline-flex;
      align-items: center;
      background: rgba(0, 82, 155, 0.08);
      border-radius: 999px;
      padding: 4px;
      gap: 4px;
  }

  .feed-sort button {
      border: none;
      background: transparent;
      color: var(--text-secondary);
      font-size: 13px;
      font-weight: 600;
      padding: 6px 14px;
      border-radius: 999px;
      cursor: pointer;
      transition: background-color 0.2s ease, color 0.2s ease;
  }

  .feed-sort button.active {
      background: #ffffff;
      color: var(--accent-color);
      box-shadow: 0 6px 16px -10px rgba(0, 82, 155, 0.6);
  }

  .feed-status {
      font-size: 13px;
      color: var(--text-secondary);
      padding: 12px;
      border-radius: 10px;
      background: rgba(15, 23, 42, 0.04);
  }

  .feed-list {
      display: flex;
      flex-direction: column;
      gap: 14px;
  }

  .feed-card {
      border: 1px solid rgba(148, 163, 184, 0.25);
      border-radius: 16px;
      padding: 16px 18px;
      background: rgba(255, 255, 255, 0.92);
      box-shadow: 0 24px 46px -38px rgba(15, 23, 42, 0.6);
      transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
  }

  .feed-card:hover {
      transform: translateY(-2px);
      border-color: rgba(37, 99, 235, 0.45);
      box-shadow: 0 28px 56px -34px rgba(37, 99, 235, 0.55);
  }

  .feed-card-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 10px;
      flex-wrap: wrap;
  }

  .feed-card-flair {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.03em;
      border-radius: 999px;
      text-transform: uppercase;
      background: rgba(37, 99, 235, 0.1);
      color: var(--accent-color);
  }

  .feed-card-meta {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      color: var(--text-secondary);
  }

  .feed-card-title {
      margin: 0 0 8px;
      font-size: 18px;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.35;
  }

  .feed-card-snippet {
      margin: 0 0 14px;
      font-size: 13px;
      color: var(--text-secondary);
      line-height: 1.5;
  }

  .feed-card-media {
      margin: 0 0 14px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 10px;
  }

  .feed-card-media.feed-card-media-single {
      grid-template-columns: 1fr;
  }

  .feed-card-media a {
      position: relative;
      display: block;
      border-radius: 14px;
      overflow: hidden;
      background: rgba(15, 23, 42, 0.85);
  }

  .feed-card-media.feed-card-media-single a {
      aspect-ratio: 16 / 9;
      max-height: 360px;
  }

  .feed-card-media:not(.feed-card-media-single) a {
      aspect-ratio: 1;
  }

  .feed-card-media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      object-position: center;
      display: block;
  }

  .feed-card-media-more {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      font-weight: 700;
      color: #ffffff;
      background: rgba(15, 23, 42, 0.55);
  }

  .feed-card-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      font-size: 12px;
      color: var(--text-secondary);
      width: 100%;
  }

  .feed-card-actions {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
  }

  .feed-action-button {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 999px;
      border: 1px solid rgba(148, 163, 184, 0.4);
      background: rgba(248, 250, 252, 0.78);
      color: var(--text-secondary);
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
  }

  .feed-action-button svg {
      width: 14px;
      height: 14px;
      stroke: currentColor;
  }

  .feed-action-button:hover {
      background: rgba(37, 99, 235, 0.12);
      border-color: rgba(37, 99, 235, 0.45);
      color: var(--accent-color);
      transform: translateY(-1px);
      box-shadow: 0 18px 32px -28px rgba(0, 82, 155, 0.55);
  }

  .feed-action-button.is-active {
      background: rgba(37, 99, 235, 0.16);
      border-color: rgba(37, 99, 235, 0.6);
      color: var(--accent-color);
      box-shadow: 0 20px 36px -30px rgba(0, 82, 155, 0.55);
  }

  .feed-action-button.feed-action-upvote.is-active {
      color: #c2410c;
      border-color: rgba(234, 88, 12, 0.4);
      background: rgba(254, 215, 170, 0.5);
  }

  .feed-action-button.feed-action-downvote.is-active {
      color: #1d4ed8;
      border-color: rgba(59, 130, 246, 0.45);
      background: rgba(191, 219, 254, 0.5);
  }

  .feed-action-button.is-busy {
      pointer-events: none;
      opacity: 0.6;
  }

  .feed-action-count {
      font-variant-numeric: tabular-nums;
  }

  .feed-card-chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 999px;
      background: rgba(15, 23, 42, 0.08);
      color: var(--text-secondary);
      font-weight: 600;
  }

  .feed-card-chip svg {
      width: 14px;
      height: 14px;
      stroke: currentColor;
  }

  .forum-auth-overlay {
      position: fixed;
      inset: 0;
      display: grid;
      place-items: center;
      padding: 16px;
      background: rgba(15, 23, 42, 0.6);
      z-index: 2000;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.25s ease;
  }

  .forum-auth-overlay.visible {
      opacity: 1;
      pointer-events: auto;
  }

  .forum-auth-dialog {
      width: min(420px, calc(100vw - 32px));
      background: #ffffff;
      border-radius: 18px;
      box-shadow: 0 28px 60px -30px rgba(15, 23, 42, 0.55);
      padding: 30px;
      transform: translateY(20px);
      transition: transform 0.28s ease;
      position: relative;
      color: var(--text-primary);
  }

  .forum-auth-overlay.visible .forum-auth-dialog {
      transform: translateY(0);
  }

  .forum-auth-close {
      position: absolute;
      top: 14px;
      right: 16px;
      background: transparent;
      border: none;
      color: var(--text-secondary);
      font-size: 24px;
      font-weight: 600;
      cursor: pointer;
      line-height: 1;
      transition: color 0.2s ease, transform 0.2s ease;
  }

  .forum-auth-close:hover {
      color: var(--accent-color);
      transform: scale(1.05);
  }

  .forum-auth-title {
      margin: 0 0 8px;
      font-size: 22px;
      font-weight: 700;
      color: var(--text-primary);
  }

  .forum-auth-subtitle {
      margin: 0 0 20px;
      font-size: 14px;
      color: var(--text-secondary);
  }

  .forum-auth-form {
      display: flex;
      flex-direction: column;
      gap: 16px;
  }

  .forum-auth-field {
      display: flex;
      flex-direction: column;
      gap: 6px;
  }

  .forum-auth-field label {
      font-size: 13px;
      font-weight: 600;
      color: var(--text-secondary);
  }

  .forum-auth-input {
      width: 100%;
      border-radius: 12px;
      border: 1px solid rgba(148, 163, 184, 0.6);
      padding: 13px 14px;
      font-size: 14px;
      font-family: inherit;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
      background: rgba(248, 250, 252, 0.9);
      box-sizing: border-box;
  }

  .forum-auth-input:focus {
      outline: none;
      border-color: rgba(0, 82, 155, 0.65);
      box-shadow: 0 0 0 3px rgba(0, 82, 155, 0.18);
      background: #ffffff;
  }

  .forum-auth-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      font-size: 13px;
  }

  .forum-auth-remember {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--text-secondary);
      font-weight: 500;
      cursor: pointer;
  }

  .forum-auth-remember input {
      width: 16px;
      height: 16px;
      accent-color: var(--accent-color);
  }

  .forum-auth-forgot {
      color: var(--accent-color);
      text-decoration: none;
      font-weight: 600;
  }

  .forum-auth-forgot:hover {
      text-decoration: underline;
  }

  .forum-auth-error {
      background: rgba(220, 53, 69, 0.1);
      border: 1px solid rgba(220, 53, 69, 0.4);
      color: #b91c1c;
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 13px;
  }

  .forum-auth-submit {
      border: none;
      border-radius: 999px;
      padding: 12px 18px;
      background: linear-gradient(135deg, var(--accent-color), var(--accent-hover));
      color: #ffffff;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      box-shadow: 0 18px 32px -24px rgba(0, 82, 155, 0.65);
      transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
  }

  .forum-auth-submit:hover {
      transform: translateY(-1px);
      box-shadow: 0 22px 38px -20px rgba(0, 82, 155, 0.7);
  }

  .forum-auth-submit:disabled {
      opacity: 0.7;
      cursor: not-allowed;
      box-shadow: none;
  }

  .forum-auth-footer {
      margin-top: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      font-size: 13px;
      color: var(--text-secondary);
  }

  .forum-auth-footer a {
      color: var(--accent-color);
      font-weight: 600;
      text-decoration: none;
  }

  .forum-auth-footer a:hover {
      text-decoration: underline;
  }

  .feed-create-overlay {
      position: fixed;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(15, 23, 42, 0.46);
      backdrop-filter: blur(3px);
      padding: 24px;
      z-index: 1100;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.2s ease;
  }

  .feed-create-overlay[hidden] {
      display: none;
  }

  .feed-create-overlay.visible {
      opacity: 1;
      pointer-events: auto;
  }

  .feed-create-dialog {
      width: min(620px, 100%);
      background: rgba(255, 255, 255, 0.98);
      border-radius: 18px;
      box-shadow: 0 28px 60px -24px rgba(15, 23, 42, 0.55);
      padding: 26px 28px;
      color: var(--text-primary);
      transform: translateY(16px) scale(0.98);
      transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease;
      opacity: 0;
      max-height: 90vh;
      overflow-y: auto;
  }

  .feed-create-overlay.visible .feed-create-dialog {
      transform: translateY(0) scale(1);
      opacity: 1;
  }

  .feed-create-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 18px;
  }

  .feed-create-title {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      color: var(--text-primary);
  }

  .feed-create-subtitle {
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--text-secondary);
  }

  .feed-create-close {
      background: none;
      border: none;
      font-size: 24px;
      line-height: 1;
      cursor: pointer;
      color: var(--text-secondary);
      transition: color 0.2s ease, transform 0.2s ease;
  }

  .feed-create-close:hover {
      color: var(--text-primary);
      transform: rotate(90deg);
  }

  .feed-create-form {
      display: flex;
      flex-direction: column;
      gap: 16px;
  }

  .feed-create-field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 6px;
      color: var(--text-secondary);
  }

  .feed-create-input,
  .feed-create-textarea {
      width: 100%;
      padding: 10px 12px;
      border-radius: 12px;
      border: 1px solid rgba(148, 163, 184, 0.35);
      background: rgba(255, 255, 255, 0.92);
      font-size: 14px;
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
      box-sizing: border-box;
  }

  .feed-create-input:focus,
  .feed-create-textarea:focus {
      outline: none;
      border-color: rgba(37, 99, 235, 0.6);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
      background: #ffffff;
  }

  .feed-create-textarea {
      min-height: 120px;
      resize: vertical;
      line-height: 1.45;
  }

  .feed-create-meta-grid {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
  }

  .feed-create-meta-grid > .feed-create-autocomplete {
      flex: 1;
      min-width: 140px;
  }

  .feed-create-meta-grid > input {
      flex: 1;
      min-width: 140px;
  }

  .feed-create-field.feed-create-attachment {
      display: flex;
      flex-direction: column;
      gap: 8px;
  }

  .feed-create-attachment input {
      font-size: 13px;
  }

  .feed-create-tip {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--text-secondary);
  }

  .feed-create-error {
      background: rgba(220, 53, 69, 0.12);
      color: #b02a37;
      padding: 10px 12px;
      border-radius: 10px;
      font-size: 13px;
  }

  .feed-create-error[hidden] {
      display: none;
  }

  .feed-create-footer {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 12px;
      flex-wrap: wrap;
  }

  .feed-create-autocomplete {
      position: relative;
  }

  .feed-create-suggestions,
  .suggestions {
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      right: 0;
      background: #ffffff;
      border: 1px solid rgba(148, 163, 184, 0.25);
      border-radius: 14px;
      max-height: 220px;
      overflow-y: auto;
      z-index: 1000;
      display: none;
      box-shadow: 0 8px 20px -8px rgba(15, 23, 42, 0.3);
  }

  .feed-create-suggestions[hidden],
  .suggestions[hidden] {
      display: none;
  }

  .feed-create-suggestion-item,
  .suggestion-item {
      padding: 12px 16px;
      cursor: pointer;
      transition: background-color 0.15s ease, color 0.15s ease;
      border-bottom: 1px solid rgba(15, 23, 42, 0.06);
      font-size: 14px;
  }

  .feed-create-suggestion-item:last-child,
  .suggestion-item:last-child {
      border-bottom: none;
  }

  .feed-create-suggestion-item:hover,
  .feed-create-suggestion-item.selected,
  .suggestion-item:hover,
  .suggestion-item.selected {
      background-color: rgba(37, 99, 235, 0.12);
      color: var(--accent-color);
  }

  .feed-create-suggestion-primary,
  .train-number,
  .loco-display,
  .station-code {
      font-weight: 600;
      color: var(--text-primary);
      font-size: 14px;
  }

  .feed-create-suggestion-secondary,
  .train-name,
  .station-name,
  .loco-meta {
      font-size: 12px;
      color: var(--text-secondary);
      margin-top: 2px;
  }

  .selected-flairs,
  #feed-selected-flairs {
      margin-top: 12px;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
  }

  .selected-flair {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      background: rgba(37, 99, 235, 0.12);
      color: var(--accent-color);
      border-radius: 999px;
      font-size: 13px;
      font-weight: 600;
  }

  .selected-flair button {
      border: none;
      background: transparent;
      color: inherit;
      font-size: 16px;
      line-height: 1;
      cursor: pointer;
      padding: 0 0 0 2px;
  }

  @media (max-width: 540px) {
      .feed-create-dialog {
          padding: 22px 20px;
          border-radius: 16px;
      }
  }

  .feed-card-stat {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-weight: 600;
  }

  .feed-card-stat svg {
      width: 16px;
      height: 16px;
      stroke: currentColor;
  }

  .feed-card-link {
      margin-left: auto;
      font-weight: 600;
      color: var(--accent-color);
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
  }

  .feed-card-link svg {
      width: 14px;
      height: 14px;
      stroke: currentColor;
  }

  .feed-card-link:hover {
      text-decoration: underline;
  }

  .feed-loading,
  .feed-empty,
  .feed-error {
      font-size: 13px;
      color: var(--text-secondary);
      text-align: center;
      padding: 14px;
      border-radius: 10px;
      background: rgba(15, 23, 42, 0.04);
  }

  .feed-error {
      color: var(--danger-color);
      background: rgba(220, 53, 69, 0.08);
  }

  .feed-load-more {
      align-self: center;
      padding: 10px 20px;
      border-radius: 999px;
      border: none;
      background: linear-gradient(135deg, var(--accent-color), var(--accent-hover));
      color: #ffffff;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      box-shadow: 0 18px 32px -24px rgba(0, 82, 155, 0.65);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .feed-load-more:hover {
      transform: translateY(-1px);
      box-shadow: 0 22px 38px -22px rgba(0, 82, 155, 0.7);
  }

  .feed-load-more:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      box-shadow: none;
  }

  .feed-media-indicator {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 11px;
      font-weight: 600;
      color: var(--text-secondary);
  }
  .analytics-section {
      margin-bottom: 25px;
  }
  .analytics-section h3 {
      font-size: 16px;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 12px;
      padding-bottom: 8px;
      border-bottom: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      gap: 8px;
  }
   .analytics-section h3 svg {
       width: 20px;
       height: 20px;
       stroke: var(--accent-color);
   }
  .analytics-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
      min-height: 300px;
  }
  .analytics-item {
      display: flex;
      align-items: center;
      background-color: #f8f9fa;
      padding: 10px;
      border-radius: 8px;
      border: 1px solid var(--border-color);
  }
  .rank-circle {
      flex-shrink: 0;
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background-color: var(--accent-color);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 14px;
      margin-right: 12px;
  }
  .analytics-item:nth-child(1) .rank-circle { background-color: #d4af37; } /* Gold */
  .analytics-item:nth-child(2) .rank-circle { background-color: #c0c0c0; } /* Silver */
  .analytics-item:nth-child(3) .rank-circle { background-color: #cd7f32; } /* Bronze */

  .item-info .title {
      font-weight: 600;
      font-size: 14px;
      margin-bottom: 2px;
  }
   .item-info .subtitle {
      font-size: 12px;
      color: var(--text-secondary);
  }
  .item-value {
      margin-left: auto;
      font-weight: 700;
      font-size: 16px;
      text-align: right;
  }
  .item-value.delayed {
      color: var(--danger-color);
  }
   .item-value .unit {
       font-size: 12px;
       font-weight: 500;
       color: var(--text-secondary);
   }




    @media (min-width: 1024px) {
        .station-panel {
      left: 50%;
      transform: translateX(-50%);
      bottom: -100vh;
      top: auto;
      width: 90%;
      max-width: 700px;
      max-height: calc(100vh - 150px);
      border-radius: 16px 16px 0 0;
      transition: bottom 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }
    .station-panel.visible {
      bottom: 90px; /* Position above the floating bottom bar with a 10px gap */
    }
    .analytics-panel, .feed-panel, .notifications-panel {
        left: 50%;
        transform: translateX(-50%);
        bottom: -100vh;
        top: auto;
        width: 90%;
        max-width: 700px;
        max-height: calc(100vh - 150px);
        border-radius: 16px 16px 0 0;
        transition: bottom 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        opacity: 1; /* Ensure it's not transparent */
    }
    .analytics-panel.visible, .feed-panel.visible, .notifications-panel.visible {
        bottom: 90px; /* Position above the floating bottom bar with a 10px gap */
        transform: translateX(-50%);
        visibility: visible;
    }
    .feed-body {
        max-height: calc(100vh - 210px);
    }
  }
  
  /* --- Search Modal --- */
  .search-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(5px);
    z-index: 10000;
    display: flex;
    justify-content: center;
    align-items: center;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s ease, visibility 0.3s ease;
  }
  .search-modal.visible {
    opacity: 1;
    visibility: visible;
  }
  .search-modal-content {
    background: var(--secondary-bg);
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    width: 90%;
    max-width: 450px;
    text-align: center;
    transform: scale(0.95);
    transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  }
  .search-modal.visible .search-modal-content {
      transform: scale(1);
  }
  .search-modal-content h3 {
    margin-top: 0;
    margin-bottom: 20px;
    color: var(--text-primary);
    font-size: 1.8rem;
    font-family: 'Roboto Condensed', sans-serif;
  }
  .search-form-group {
    margin-bottom: 15px;
    text-align: left;
  }
  .search-form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: var(--text-secondary);
    font-size: 14px;
  }
  .search-form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    font-size: 16px;
    box-sizing: border-box; /* Important */
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  .search-form-group input:focus {
    outline: none;
    border-color: var(--accent-color);
    box-shadow: 0 0 0 3px rgba(0, 82, 155, 0.2);
  }
  .search-modal-button {
    background: var(--accent-gradient); color: #ffffff; border: none; 
    border-radius: 8px; padding: 12px 25px; cursor: pointer; 
    font-size: 16px; margin-top: 15px; 
    transition: all 0.3s ease; 
    width: 100%; font-weight: bold; 
    box-shadow: 0 4px 10px rgba(0,123,255,0.3);
  }
   .search-modal-button:hover { 
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(0,123,255,0.4);
  }

  /* --- Search Suggestions --- */
  .suggestions-container {
    position: absolute;
    background-color: white;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    width: 100%;
    top: calc(100% - 10px);
    left: 0;
    z-index: 10;
    max-height: 200px;
    overflow-y: auto;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    box-sizing: border-box;
  }
  .suggestion-item {
    padding: 10px 12px;
    cursor: pointer;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
  }
  .suggestion-item:last-child {
      border-bottom: none;
  }
  .suggestion-item:hover {
    background-color: var(--primary-bg);
  }
  .suggestion-item .number {
    font-weight: bold;
    color: var(--text-primary);
  }
  .suggestion-item .name {
    color: var(--text-secondary);
    margin-left: 8px;
    font-size: 14px;
  }
  .search-form-group {
    position: relative; /* for suggestion positioning */
  }
  .search-error {
    color: var(--danger-color);
    font-size: 13px;
    margin-top: 5px;
    text-align: left;
    display: none; /* hidden by default */
  }

  /* --- Search Suggestor --- */
  .search-suggestor {
    position: fixed;
    background-color: var(--accent-color);
    color: white;
    padding: 8px 12px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    z-index: 10001; /* Above everything */
    font-size: 14px;
    font-weight: 500;
    opacity: 0;
    visibility: hidden;
    white-space: nowrap;
    transition: opacity 0.4s ease, transform 0.4s ease;
    transform: scale(0.9);
  }
  .search-suggestor.visible {
    opacity: 1;
    visibility: visible;
    transform: scale(1);
  }
  .search-suggestor.fade-out {
    opacity: 0;
    transform: scale(0.9);
  }
  .suggestor-arrow {
    position: absolute;
    width: 0;
    height: 0;
    border-style: solid;
  }
  /* Arrow pointing right (for desktop) */
  .search-suggestor.desktop .suggestor-arrow {
    top: 50%;
    right: 100%; /* Arrow is on the left side of the box */
    margin-top: -7px;
    border-width: 7px 7px 7px 0;
    border-color: transparent var(--accent-color) transparent transparent;
  }
  /* Arrow pointing down (for mobile) */
  .search-suggestor.mobile .suggestor-arrow {
    top: 100%;
    left: 50%;
    margin-left: -7px;
    border-width: 7px 7px 0;
    border-color: var(--accent-color) transparent transparent transparent;
  }

  /* --- Filters Modal --- */
  .filters-container {
    max-height: 400px;
    overflow-y: auto;
  }
  .filter-group {
    margin-bottom: 20px;
  }
  .filter-group h4 {
    margin: 0 0 10px 0;
    color: var(--text-primary);
    font-size: 16px;
    font-weight: 600;
  }
  .filter-checkbox {
    display: flex;
    align-items: center;
    cursor: pointer;
    margin-bottom: 8px;
    padding: 8px;
    border-radius: 6px;
    transition: background-color 0.2s;
  }
  .filter-checkbox:hover {
    background-color: var(--primary-bg);
  }
  .filter-checkbox input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    cursor: pointer;
  }
  .checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid var(--border-color);
    border-radius: 4px;
    margin-right: 12px;
    position: relative;
    transition: all 0.2s;
  }
  .filter-checkbox input[type="checkbox"]:checked ~ .checkmark {
    background-color: currentColor;
    border-color: currentColor;
  }
  .filter-checkbox input[type="checkbox"]:checked ~ .checkmark::after {
    content: '';
    position: absolute;
    left: 6px;
    top: 2px;
    width: 6px;
    height: 10px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
  }
  .filter-label {
    font-size: 14px;
    color: var(--text-primary);
  }

  .station-tooltip {
    cursor: pointer;
  }

  /* Responsive adjustments for sidebar */
  @media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: 60px;
        bottom: 0;
        top: auto;
        left: 0;
        flex-direction: row;
        justify-content: space-around;
      border-right: none;
      border-top: 1px solid var(--border-color);
      border-radius: 0;
      transform: none;
    }
    .navbar, .main-content {
        padding-left: 0;
    }
    .app-footer {
        display: none;
    }
    .main-content {
        /* Add padding to bottom to avoid overlap with bottom bar */
        padding-bottom: 60px; 
    }
    .train-panel.visible, .station-panel.visible, .analytics-panel.visible, .feed-panel.visible, .notifications-panel.visible {
        bottom: 60px; /* Position above mobile sidebar */
    }
    .feed-body {
        max-height: calc(65vh - 100px);
    }
    .ad-container {
      left: 50%;
    }
  }

  @keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}

.blinking {
    animation: blink 1.5s infinite;
}

.station-row.passed .timeline-rod {
    background-color: #007bff;
}
</style>

</head>
<body>

    <nav class="sidebar">
        <button class="sidebar-icon" id="feed-icon" title="Feed">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16"></path><path d="M4 12h16"></path><path d="M4 18h16"></path><circle cx="7" cy="6" r="1"></circle><circle cx="7" cy="12" r="1"></circle><circle cx="7" cy="18" r="1"></circle></svg>
        </button>
    <button class="sidebar-icon" id="analytics-icon" title="Realtime Railways">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="m19 9-5 5-4-4-3 3"></path></svg>
    </button>
    <button class="sidebar-icon" id="search-icon" title="Search Train">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
    </button>
    <button class="sidebar-icon" id="notifications-icon" title="Notifications">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
        <span class="sidebar-badge" id="notifications-badge" hidden></span>
    </button>
    <button class="sidebar-icon" id="filters-icon" title="Filters">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
    </button>
  </nav>
    
  <header class="navbar">
    <h1 class="brand-title" style="flex-grow: 1; text-align: center; font-size: 24px; letter-spacing: 5px; margin: 0;">R A I L R A D A R</h1>
    <div id="clock"></div>
  </header>
  <main class="main-content">
      <div id="map"></div>
     
      <!-- New Redesigned Panel --><div class="train-panel" id="train-panel">
        
        <div class="panel-title-bar">
            <div style="display: flex; align-items: center; min-width: 0;">
                <h2 id="panel-title-full" style="font-size: 1.1em; font-weight: 700; margin: 0; text-shadow: 1px 1px 1px rgba(0,0,0,0.2);">TRAIN DETAILS</h2>
                <span id="panel-warning-banner" class="warning-banner"></span>
            </div>
            <button id="panel-close" title="Close" aria-label="Close train details panel" style="background: none; border: none; font-size: 28px; font-weight: bold; color: #ffffff; opacity: 0.8; cursor: pointer; transition: opacity 0.2s, transform 0.15s ease; padding: 0 0 0 10px; line-height: 1; flex-shrink: 0;">×</button>
        </div>

        <div class="panel-visuals" id="panel-visuals-container">
          <div class="fan-message-bar" id="fan-message-bar">
              <div class="ticker-move" id="ticker-text"></div>
          </div>
          <div class="visuals-overlay"></div>
          <div class="speedometer-section">
            <div class="signal-head">
                <span class="light" id="signal-green"></span>
                <span class="light" id="signal-yellow"></span>
                <span class="light" id="signal-red"></span>
            </div>
            <div class="digital-speed">
              <span id="speed-text-value">0</span>
              <span class="speed-unit">km/h</span>
            </div>
          </div>
        </div>

        <div class="panel-tabs">
          <button class="tab-button active" data-tab="status">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            <span>About</span>
          </button>
          <button class="tab-button" data-tab="route">
             <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="6" y1="3" x2="6" y2="15"></line><circle cx="18" cy="6" r="3"></circle><circle cx="6" cy="18" r="3"></circle><path d="M18 9a9 9 0 0 1-9 9"></path></svg>
             <span>Track Train</span>
          </button>
          <button class="tab-button" data-tab="details">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
            <span>Nearby</span>
          </button>
          <div class="more-options-container">
            <button id="loco-info-menu-btn" class="more-options-btn" title="More Options">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>
            </button>
            <div id="more-options-dropdown" class="more-options-dropdown">
                <button id="open-loco-info-btn" class="dropdown-item">Locomotive Info</button>
                <button id="share-train-btn" class="dropdown-item">Follow Train</button>
                <button id="track-locomotive-btn" class="dropdown-item">Track Locomotive</button>
            </div>
          </div>
        </div>

        <div class="panel-tab-content">
        <div class="tab-pane active" id="tab-status">
            <div class="info-grid-full">
                            <div class="info-item" id="route-summary">
                                <div class="route-row">
                                    <div class="route-src" id="train-src-code">-</div>
                                    <div class="route-arrow">→</div>
                                    <div class="route-dst" id="train-dst-code">-</div>
                                </div>
                                <div class="route-names">
                                    <div class="route-src-name" id="train-src-name">-</div>
                                    <div class="route-dst-name" id="train-dst-name">-</div>
                                </div>
                            </div>
                            <div class="info-item" id="last-reported">
                                <div class="label">Last Reported Location</div>
                                <div class="value" id="status-last-location">-</div>
                            </div>
               <div class="info-item">
                <div class="label">Delay</div>
                <div class="value" id="status-delay">-</div>
              </div>
              <div class="info-item">
                <div class="label">Overall Status</div>
                <div class="value" id="status-overall">-</div>
              </div>
              <div id="next-station-info" class="info-item">
                <div class="label">Next Stop</div>
                <div class="value" id="status-next-station">-</div>
              </div>
            </div>
            <div class="journey-progress">
                <div class="progress-labels">
                    <span id="progress-source">SRC</span>
                    <span id="progress-dest">DST</span>
                </div>
                <div class="progress-wrapper">
                    <div class="progress-container">
                        <div id="progress-bar"></div>
                    </div>
                    <div id="progress-bar-label"></div>
                </div>
            </div>
             <div class="info-grid" style="margin-top: 15px; border-top: 1px solid var(--border-color); padding-top: 15px;">
              <div class="info-item">
                <div class="label">Train Name</div>
                <div class="value" id="details-train-name">-</div>
              </div>
              <div class="info-item">
                <div class="label">Start Date</div>
                <div class="value" id="details-start-date">-</div>
              </div>
              <div class="info-item">
                <div class="label">Train Type</div>
                <div class="value" id="details-train-type">-</div>
              </div>
               <div class="info-item">
                <div class="label">From</div>
                <div class="value" id="details-from-station">-</div>
              </div>
               <div class="info-item">
                <div class="label">To</div>
                <div class="value" id="details-to-station">-</div>
              </div>
            </div>
                        <!-- Train Master: additional public train metadata fetched on panel open -->
                        <div class="info-grid" id="trainmaster-info" style="margin-top: 15px; border-top: 1px solid var(--border-color); padding-top: 15px;">
                            <div class="info-item">
                                <div class="label">Operator</div>
                                <div class="value" id="tm-owning-rly">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Coach Count</div>
                                <div class="value" id="tm-total-coaches">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Rake Type</div>
                                <div class="value" id="tm-rake-type">-</div>
                            </div>
                            <div class="info-item" style="width:100%;">
                                <div class="label">Rake · Coaches</div>
                                <div class="value" id="tm-load-rake">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Runs</div>
                                <div class="value" id="tm-days-of-run">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Distance</div>
                                <div class="value" id="tm-total-distance">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Avg Speed</div>
                                <div class="value" id="tm-average-speed">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Source · Dep</div>
                                <div class="value" id="tm-src-dep">-</div>
                            </div>
                            <div class="info-item">
                                <div class="label">Destination · Arr</div>
                                <div class="value" id="tm-dst-arr">-</div>
                            </div>
                            <div class="info-item" style="width:100%;">
                                <div class="label">Validity</div>
                                <div class="value" id="tm-validity">-</div>
                            </div>
                        </div>
          </div>
          <div class="tab-pane" id="tab-details">
            <!-- Nearby trains content will be dynamically generated here -->
          </div>
          <div class="tab-pane" id="tab-route">
              <!-- Route timeline will be generated here --></div>
        </div>
      </div>


      <!-- Realtime Railways Panel -->
      <div class="analytics-panel" id="analytics-panel">
          <div class="panel-title-bar" style="background-color: #495057;">
              <h2 id="analytics-panel-title" style="font-size: 1.1em; font-weight: 700; margin: 0;">Realtime Railways</h2>
              <button id="analytics-panel-close" title="Close" aria-label="Close realtime railways panel" style="background: none; border: none; font-size: 28px; font-weight: bold; color: #ffffff; opacity: 0.8; cursor: pointer; transition: opacity 0.2s, transform 0.15s ease; padding: 0 0 0 10px; line-height: 1;">×</button>
          </div>
          <div class="panel-tab-content">
              <div id="analytics-content">
                <div class="analytics-section">
                    <h3>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                        Busiest Sections
                    </h3>
                    <div id="busiest-sections-list" class="analytics-list">
                        <canvas id="busiest-sections-chart" style="max-height: 300px;"></canvas>
                    </div>
                </div>
                 <div class="analytics-section">
                    <h3>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        Most Delayed Trains
                    </h3>
                    <div id="most-delayed-list" class="analytics-list">
                        <canvas id="most-delayed-trains-chart" style="max-height: 300px;"></canvas>
                    </div>
                </div>
              </div>
          </div>
      </div>

      <!-- Notifications Panel -->
      <div class="notifications-panel" id="notifications-panel">
          <div class="panel-title-bar">
              <h2 style="font-size: 1.1em; font-weight: 700; margin: 0;">Notifications</h2>
              <button id="notifications-panel-close" title="Close" aria-label="Close notifications panel" style="background: none; border: none; font-size: 28px; font-weight: bold; color: #ffffff; opacity: 0.85; cursor: pointer; transition: opacity 0.2s, transform 0.15s ease; padding: 0 0 0 10px; line-height: 1;">×</button>
          </div>
          <div class="notifications-body">
              <div class="notifications-controls">
                  <h3 class="notifications-title">Live alerts from RailJournal</h3>
                  <button type="button" class="notifications-refresh" id="notifications-refresh">Refresh</button>
              </div>
              <div class="notifications-loading" id="notifications-loading" hidden>Loading notifications...</div>
              <div class="notifications-error" id="notifications-error" hidden>Unable to load notifications right now.</div>
              <div class="notifications-empty" id="notifications-empty" hidden>You're all caught up.</div>
              <div class="notifications-list" id="notifications-list"></div>
          </div>
      </div>

      <!-- Forum Feed Panel -->
      <div class="feed-panel" id="feed-panel">
          <div class="panel-title-bar">
              <h2 style="font-size: 1.1em; font-weight: 700; margin: 0;">Forum Feed</h2>
              <button id="feed-panel-close" title="Close" aria-label="Close forum feed panel" style="background: none; border: none; font-size: 28px; font-weight: bold; color: #ffffff; opacity: 0.85; cursor: pointer; transition: opacity 0.2s, transform 0.15s ease; padding: 0 0 0 10px; line-height: 1;">×</button>
          </div>
          <div class="feed-body">
              <div class="feed-controls">
                  <div class="feed-controls-left">
                      <h3>Live from RailJournal Forum</h3>
                      <?php if ($forumCurrentUser): ?>
                          <span class="feed-user-greeting" id="feed-user-greeting">Welcome <?php echo htmlspecialchars($forumCurrentUser['username']); ?></span>
                      <?php else: ?>
                          <button type="button" class="feed-header-button outline" id="feed-sign-in-button" aria-label="Sign in to RailJournal" title="Sign in">
                              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                              <span>Sign in</span>
                          </button>
                      <?php endif; ?>
                  </div>
                  <div class="feed-controls-right">
                      <div class="feed-sort" role="tablist" aria-label="Sort forum feed">
                          <button type="button" class="active" data-feed-sort="hot" aria-pressed="true">Trending</button>
                          <button type="button" data-feed-sort="new" aria-pressed="false">Newest</button>
                      </div>
                      <button type="button" class="feed-header-button primary" id="feed-create-button" aria-label="Create a new forum post" title="Create post">
                          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                          <span>Create</span>
                      </button>
                  </div>
              </div>
              <div class="feed-loading" id="feed-loading" hidden>Loading feed...</div>
              <div class="feed-error" id="feed-error" hidden>Unable to load forum posts right now.</div>
              <div class="feed-empty" id="feed-empty" hidden>No forum posts to display yet.</div>
              <div class="feed-list" id="feed-list"></div>
              <button type="button" class="feed-load-more" id="feed-load-more" hidden>Load more</button>
          </div>
      </div>

      <!-- New Station Panel -->
      <div class="station-panel" id="station-panel">
        <div class="panel-title-bar" style="background-color: #6c757d;">
            <h2 id="station-panel-title" style="font-size: 1.1em; font-weight: 700; margin: 0;">Live Station Board</h2>
            <button id="station-panel-close" title="Close" aria-label="Close station board panel" style="background: none; border: none; font-size: 28px; font-weight: bold; color: #ffffff; opacity: 0.8; cursor: pointer; transition: opacity 0.2s, transform 0.15s ease; padding: 0 0 0 10px; line-height: 1;">×</button>
        </div>
        <div class="panel-tab-content" id="station-board-content" style="padding: 0;">
            <!-- Live board table will be generated here -->
        </div>
      </div>
      
      <footer class="app-footer" id="app-footer">
          RailRadar is your ultimate tool for checking the live train running status of any Indian Railways train. Instantly answer "where is my train" with our real-time map tracker, providing accurate location, speed, delay information, and ETA for all stations. Our platform offers a comprehensive solution for passengers to monitor their journey, ensuring they are always updated. Track your train now!
      </footer>
  </main>

  <div id="info-modal" class="modal">
    <div class="modal-content">
      <h3></h3>
      <p></p>
      <div style="margin-top: 20px;">
          <button id="info-modal-close-button" class="congrats-modal-button"></button>
      </div>
    </div>
  </div>
  
    <div id="loading-modal" class="modal">
        <div class="modal-content" style="background: transparent; border: none; box-shadow: none; text-align: center;">
            <div class="loader" style="margin: 0 auto;"></div>
            <p style="margin-top: 20px; font-size: 16px; color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">Loading train data...</p>
        </div>
    </div>

    <!-- Search Modal -->
    <div id="search-modal" class="search-modal">
        <div class="search-modal-content">
            <button id="search-modal-close" style="position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 28px; cursor: pointer; color: var(--text-secondary); line-height: 1; padding: 5px;">&times;</button>
            <h3>Track Your Train</h3>
            <form id="train-search-form" onsubmit="return false;">
                <div class="search-form-group">
                    <label for="train-number-input">Train Number or Name</label>
                    <input type="text" id="train-number-input" name="train-number" placeholder="e.g., 12417 or Prayagraj Exp" required maxlength="5" autocomplete="off">
                    <div id="suggestions-container" class="suggestions-container" style="display: none;"></div>
                    <div id="search-error" class="search-error"></div>
                </div>
                <div class="search-form-group">
                    <label for="start-date-input">Start Date (Optional)</label>
                    <input type="date" id="start-date-input" name="start-date">
                </div>
                <button type="submit" class="search-modal-button">Search Train</button>
            </form>
        </div>
    </div>

    <!-- Filters Modal -->
    <div id="filters-modal" class="search-modal">
        <div class="search-modal-content">
            <button id="filters-modal-close" style="position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 28px; cursor: pointer; color: var(--text-secondary); line-height: 1; padding: 5px;">&times;</button>
            <h3>Filter Trains by Type</h3>
            <div class="filters-container">
                <div class="filter-group">
                    <label class="filter-checkbox">
                        <input type="checkbox" id="filter-all" checked>
                        <span class="checkmark"></span>
                        <span class="filter-label">All Trains</span>
                    </label>
                </div>
                <div class="filter-group">
                    <h4>Express Trains</h4>
                    <label class="filter-checkbox">
                        <input type="checkbox" class="filter-type" data-types="RAJ,DRNT,SHT,JSH,VNDB,TEJ,UDAY,MAMN,DDCK" checked>
                        <span class="checkmark" style="background-color: #D32F2F;"></span>
                        <span class="filter-label">Premium Trains</span>
                    </label>
                    <label class="filter-checkbox">
                        <input type="checkbox" class="filter-type" data-types="GBR,AMTB,HMSF,VNDM" checked>
                        <span class="checkmark" style="background-color: #EC407A;"></span>
                        <span class="filter-label">Semi-premium</span>
                    </label>
                    <label class="filter-checkbox">
                        <input type="checkbox" class="filter-type" data-types="SUF,MEX,MXMU,MXDU,ANTY,CLON" checked>
                        <span class="checkmark" style="background-color: #1976D2;"></span>
                        <span class="filter-label">Superfast and ME Trains</span>
                    </label>
                    <label class="filter-checkbox">
                        <input type="checkbox" class="filter-type" data-types="RTOD,TOD,TODU,PUJA,SUMR,PILT,EXRH,PPSP" checked>
                        <span class="checkmark" style="background-color: #FB8C00;"></span>
                        <span class="filter-label">Special Trains</span>
                    </label>
                </div>
                <div class="filter-group">
                    <h4>Intercity Suburban trains</h4>
                    <label class="filter-checkbox">
                        <input type="checkbox" class="filter-type" data-types="PAS,PLOW,MEMU,DMU,EMU,MMTS,SUB" checked>
                        <span class="checkmark" style="background-color: #28a745;"></span>
                        <span class="filter-label">Passenger/MEMU</span>
                    </label>
                </div>
            </div>
            <div style="margin-top: 20px; text-align: center;">
                <button id="apply-filters-btn" class="search-modal-button">Apply Filters</button>
                <button id="reset-filters-btn" class="search-modal-button" style="margin-left: 10px; background: #6c757d;">Reset</button>
            </div>
        </div>
    </div>

    <!-- Locomotive Info Modal -->
    <div id="loco-info-modal" class="modal">
        <div class="modal-content">
            <button id="loco-info-modal-close" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-secondary); line-height: 1; padding: 5px; z-index: 1;">&times;</button>
            <h3>Locomotive Information</h3>
            <div id="loco-info-date-display"></div>
            <div class="loco-info-content">
              <div class="info-item">
                <div class="label">Loco Number</div>
                <div class="value" id="modal-loco-number">-</div>
              </div>
              <div class="info-item">
                <div class="label">Loco Type</div>
                <div class="value" id="modal-loco-type">-</div>
              </div>
              <div class="info-item">
                <div class="label">Home Shed</div>
                <div class="value" id="modal-loco-shed">-</div>
              </div>
              <div class="info-item">
                <div class="label">Owning Railway</div>
                <div class="value" id="modal-loco-railway">-</div>
              </div>
            </div>
            <div class="loco-date-change" style="margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border-color);">
              <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                <div class="search-form-group" style="flex: 1;">
                  <label for="loco-train-no-input" style="display: block; margin-bottom: 5px; font-weight: 500;">Train No</label>
                  <input type="text" id="loco-train-no-input" name="loco-train-no" placeholder="Enter train number" style="width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--primary-bg); color: var(--text-primary);">
                </div>
                <div class="search-form-group" style="flex: 1;">
                  <label for="loco-start-date-input" style="display: block; margin-bottom: 5px; font-weight: 500;">Start Date</label>
                  <input type="date" id="loco-start-date-input" name="loco-start-date" style="width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--primary-bg); color: var(--text-primary);">
                </div>
              </div>
              <button id="loco-date-submit-btn" class="search-modal-button" style="width: 100%;">Update Train Data</button>
            </div>
        </div>
    </div>

    <div id="search-suggestor" class="search-suggestor">
        Search for your train here!
        <div class="suggestor-arrow"></div>
    </div>


  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
  <script>
    const map = L.map('map', {zoomControl: false}).setView([22.9734, 78.6569], 6);
    L.control.zoom({position: 'bottomright'}).addTo(map);
    Chart.register(ChartDataLabels);

    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
        subdomains: 'abcd',
        maxZoom: 19
    }).addTo(map);

    const individualMarkersLayerGroup = L.layerGroup();
    map.addLayer(individualMarkersLayerGroup);

    const stationMarkersLayerGroup = L.layerGroup();
    map.addLayer(stationMarkersLayerGroup);
    // Layer group to hold the trajectory drawn by fetch_follow_train.php
    const followTrajectoryLayer = L.layerGroup();
    map.addLayer(followTrajectoryLayer);

    // State used while following a train
    let savedOtherMarkers = [];
    let isFollowing = false;
    let savedStationMarkers = [];
    let trajectoryAnimationToken = { cancelled: false };
    // Nearby text captured from renderNearbyTrains so we can show it alongside route status
    let nearbyLastLocationText = null;

    // Small utility to escape HTML when injecting into innerHTML
    function escapeHtml(unsafe) {
        if (!unsafe && unsafe !== 0) return '';
        return String(unsafe)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
    
    // State used by the running trajectory animation so other UI (skip button) can control it
    let followAnimationState = {
        livePolyline: null,
        points: [],
        currentIndex: -1,
        lastOpenedMarker: null,
        token: null,
        isPlaying: false
    };

    function minimizeTrainPanel() {
        const panel = document.getElementById('train-panel');
        if (!panel) return;
        panel.classList.remove('visible');
        panel.classList.add('minimized');

    // Hide station markers too
    savedStationMarkers = [];
    stationMarkersLayerGroup.eachLayer(layer => savedStationMarkers.push(layer));
    stationMarkersLayerGroup.clearLayers();

    // Use the existing title bar as the minimized visible element and insert a stop button into it
    const titleBar = panel.querySelector('.panel-title-bar');
    if (titleBar) {
        // Hide everything else in the panel
        Array.from(panel.children).forEach(ch => {
            if (ch !== titleBar) ch.style.display = 'none';
        });

        // Apply the train color to the title bar if available
        const tc = panel.dataset.trainColor || panel.style.backgroundColor || '';
        if (tc) {
            titleBar.style.background = tc.startsWith('#') ? `linear-gradient(135deg, ${tc}, ${newShade(tc, -30)})` : titleBar.style.background;
        }

        // Insert stop button (avoid duplicating)
        if (!titleBar.querySelector('#stop-follow-btn')) {
            const stopBtn = document.createElement('button');
            stopBtn.id = 'stop-follow-btn';
            stopBtn.style.display = 'inline-flex';
            stopBtn.style.alignItems = 'center';
            stopBtn.style.gap = '8px';
            stopBtn.style.background = '#ffffff';
            stopBtn.style.color = '#333';
            stopBtn.style.border = 'none';
            stopBtn.style.padding = '6px 10px';
            stopBtn.style.borderRadius = '8px';
            stopBtn.style.cursor = 'pointer';
            stopBtn.style.marginLeft = '12px';
            stopBtn.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="4" y="4" width="16" height="16" rx="2" fill="#ff3b30"/></svg>
                <span style="font-weight:600;">Stop</span>`;
            stopBtn.addEventListener('click', stopFollowing);
            titleBar.appendChild(stopBtn);
        }
        // Insert skip animation button
        if (!titleBar.querySelector('#skip-animation-btn')) {
            const skipBtn = document.createElement('button');
            skipBtn.id = 'skip-animation-btn';
            skipBtn.style.display = 'inline-flex';
            skipBtn.style.alignItems = 'center';
            skipBtn.style.gap = '8px';
            skipBtn.style.background = '#ffffff';
            skipBtn.style.color = '#333';
            skipBtn.style.border = 'none';
            skipBtn.style.padding = '6px 10px';
            skipBtn.style.borderRadius = '8px';
            skipBtn.style.cursor = 'pointer';
            skipBtn.style.marginLeft = '8px';
            skipBtn.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 3v18l14-9L5 3z" fill="#007bff"/></svg>
                <span style="font-weight:600;">Skip</span>`;
            skipBtn.addEventListener('click', () => {
                skipAnimation();
            });
            titleBar.appendChild(skipBtn);
        }
    }
        // Hide the undo snackbar (we'll place the panel where the snackbar used to be)
        hideUndoSnackbar();

        // Center the minimized panel at the bottom (where the snackbar appears)
        // Compute bottom offset using the bottom sidebar if present
        const bottomBar = document.querySelector('.sidebar');
        let bottomOffset = 90; // default pixels above bottom
        if (bottomBar) {
            try {
                const r = bottomBar.getBoundingClientRect();
                bottomOffset = Math.ceil(r.height) + 20;
            } catch (e) {}
        }
        panel.style.left = '50%';
        panel.style.transform = 'translateX(-50%)';
        panel.style.bottom = `${bottomOffset}px`;
        panel.style.width = '420px';
    }

    function stopFollowing() {
        hideUndoSnackbar();
        // cancel any running animation
        if (trajectoryAnimationToken) trajectoryAnimationToken.cancelled = true;
        // reset follow animation state
        if (followAnimationState && followAnimationState.livePolyline) {
            followAnimationState.livePolyline = null;
        }
        followAnimationState.points = [];
        followAnimationState.currentIndex = -1;
        followAnimationState.lastOpenedMarker = null;
        followAnimationState.token = null;
        followAnimationState.isPlaying = false;
        // Remove trajectory
        followTrajectoryLayer.clearLayers();

        // Restore previously hidden markers
        if (savedOtherMarkers && savedOtherMarkers.length) {
            savedOtherMarkers.forEach(m => individualMarkersLayerGroup.addLayer(m));
            savedOtherMarkers = [];
        }
        if (savedStationMarkers && savedStationMarkers.length) {
            savedStationMarkers.forEach(m => stationMarkersLayerGroup.addLayer(m));
            savedStationMarkers = [];
        }

        // Restore panel
        const panel = document.getElementById('train-panel');
        if (panel) {
            panel.classList.remove('minimized');
            // Restore display of panel children
            Array.from(panel.children).forEach(ch => ch.style.display = '');
            // Remove stop button from title bar if present
            const titleBar = panel.querySelector('.panel-title-bar');
            const stopBtn = titleBar ? titleBar.querySelector('#stop-follow-btn') : null;
            if (stopBtn) stopBtn.remove();
            const skipBtn = titleBar ? titleBar.querySelector('#skip-animation-btn') : null;
            if (skipBtn) skipBtn.remove();
            // Reset bottom style
            panel.style.bottom = '';
            // Reset left/transform/width used in minimized mode
            panel.style.left = '';
            panel.style.transform = '';
            panel.style.width = '';
        }

        isFollowing = false;
    }

    // Snackbar helpers
    function ensureSnackbar() {
        let sn = document.querySelector('.follow-snackbar');
        if (!sn) {
            sn = document.createElement('div');
            sn.className = 'follow-snackbar';
            sn.innerHTML = `<div>Following train</div><div><button id="undo-follow-btn">Undo</button></div>`;
            document.body.appendChild(sn);
            document.getElementById('undo-follow-btn').addEventListener('click', () => {
                stopFollowing();
            });
        }
        return sn;
    }

    function showUndoSnackbar() {
        const sn = ensureSnackbar();
        sn.classList.add('visible');
        // Auto hide after 6s
        clearTimeout(sn._hideTimeout);
        sn._hideTimeout = setTimeout(() => {
            sn.classList.remove('visible');
        }, 6000);
    }

    function hideUndoSnackbar() {
        const sn = document.querySelector('.follow-snackbar');
        if (sn) {
            sn.classList.remove('visible');
            clearTimeout(sn._hideTimeout);
        }
    }
    
    const allMarkers = [];
    const stationMarkers = [];
    let speedFluctuationIntervalId = null;
    let currentBaseSpeed = 0;

    let locoData = [];
    let currentlySelectedLocoId = null;
    let isPanelOpening = false; // Flag to prevent rapid panel opening/closing

    // --- Chart instances ---
    let busiestSectionsChart = null;
    let mostDelayedTrainsChart = null;

    // --- Caching Implementation ---
    const dataCache = new Map();
    const CACHE_DURATION_MS = 2 * 60 * 1000; // 2 minutes

    function getCachedData(key) {
        if (!dataCache.has(key)) {
            return null;
        }
        const entry = dataCache.get(key);
        if (Date.now() - entry.timestamp > CACHE_DURATION_MS) {
            dataCache.delete(key); // Expired
            return null;
        }
        return entry.data;
    }

    function setCachedData(key, data) {
        dataCache.set(key, { timestamp: Date.now(), data });
    }
    // --- End Caching Implementation ---
    
    // --- Helper function to convert date from "d Mmm yy" to "YYYY-MM-DD" ---
    function convertShortDateToYYYYMMDD(shortDate) { // e.g., "19 Oct 25"
        if (!shortDate || typeof shortDate !== 'string') return null;
        const parts = shortDate.split(' ');
        if (parts.length !== 3) return null;
        
        const day = parts[0];
        const monthAbbr = parts[1];
        const yearShort = parts[2];
        
        const months = {
            'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04', 'May': '05', 'Jun': '06',
            'Jul': '07', 'Aug': '08', 'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12'
        };
        
        const month = months[monthAbbr];
        if (!month) return null;
        
        const year = `20${yearShort}`;
        
        return `${year}-${month}-${String(day).padStart(2, '0')}`;
    }

    const trainTypeColors = {
        "RAJ": "#D32F2F", "DRNT": "#D32F2F", "SHT": "#D32F2F", "JSH": "#D32F2F", "VNDB": "#D32F2F", "TEJ": "#D32F2F", "UDAY": "#D32F2F", "MAMN": "#D32F2F", "DDCK": "#D32F2F",
        "GBR": "#EC407A", "AMTB": "#EC407A", "HMSF": "#EC407A", "VNDM": "#EC407A",
        "SUF": "#1976D2", "MEX": "#1976D2", "MXMU": "#1976D2", "MXDU": "#1976D2", "ANTY": "#1976D2", "CLON": "#1976D2",
        "RTOD": "#FB8C00", "TOD": "#FB8C00", "TODU": "#FB8C00", "PUJA": "#FB8C00", "SUMR": "#FB8C00", "PILT": "#FB8C00", "EXRH": "#FB8C00", "PPSP": "#FB8C00",
        "PAS": "#28a745", "PLOW": "#28a745", "MEMU": "#28a745", "DMU": "#28a745", "EMU": "#28a745", "MMTS": "#28a745", "SUB": "#28a745",
        "RPCG": "#6D4C41"
    };
    const defaultColor = '#6c757d'; // Neutral grey for others

    function getTrainColor(trainSubType) {
        if (!trainSubType) return defaultColor;
        const types = trainSubType.split(',').map(t => t.trim());
        for(const type of types) {
            if(trainTypeColors[type]) {
                return trainTypeColors[type];
            }
        }
        return trainTypeColors[trainSubType] || defaultColor;
    }

    // Return either '#000000' or '#ffffff' depending on which contrasts better with the provided hex color
    function getReadableTextColor(hex) {
        if (!hex || typeof hex !== 'string') return '#ffffff';
        hex = hex.replace('#', '');
        if (hex.length === 3) {
            hex = hex.split('').map(c => c + c).join('');
        }
        const r = parseInt(hex.substr(0,2), 16);
        const g = parseInt(hex.substr(2,2), 16);
        const b = parseInt(hex.substr(4,2), 16);
        // Perceived luminance
        const luminance = (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;
        return luminance > 0.6 ? '#000000' : '#ffffff';
    }

    function formatDate(inputDate) {
        const date = new Date(inputDate);
        if (isNaN(date.getTime())) {
            console.warn("Invalid date for formatting:", inputDate);
            return inputDate; // Return original if invalid
        }
        
        const day = String(date.getDate()).padStart(2, '0');
        const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
        const month = months[date.getMonth()];
        const year = String(date.getFullYear()).slice(-2);
        
        return `${day}-${month}-${year}`;
    }

    function isValid(value) {
        return value !== null && value !== undefined && String(value).trim() !== '' && String(value).trim().toUpperCase() !== 'NULL' && String(value).trim().toUpperCase() !== 'N/A';
    }

   function setElementDisplay(element, shouldDisplay) {
      if (!element) return;
      if (shouldDisplay) {
        element.classList.add('visible');
      } else {
        element.classList.remove('visible');
      }
    }

    function setElementText(element, text) {
        if(element) element.textContent = text || '-';
    }

    function getEventStatus(eventCode) {
        const statuses = { 'L': 'Skipping', 'D': 'Departure', 'A': 'Arrival', 'H': 'Entering', 'R': 'Skipping', 'SI': 'Shed In', 'SO': 'Shed Out', 'PG': 'P to G', 'GP': 'G to P', 'DP': 'Departed', 'AT': 'Attached' };
        return statuses[eventCode] || eventCode || null;
    }

    function formatTimeDifference(sta, eta) {
        // If STA is provided but ETA is not, it's considered on time.
        if (isValid(sta) && !isValid(eta)) {
            return { text: 'RT', className: 'time-early-ontime' };
        }

        // Clean the input strings to remove any asterisks that might interfere with parsing.
        if (sta) sta = sta.replace('*', '');
        if (eta) eta = eta.replace('*', '');

        if (!sta || !eta || !sta.includes(':') || !eta.includes(':')) {
            return { text: null, className: '' };
        }

        const parseDateTime = (dateTimeStr) => {
            const parts = dateTimeStr.split(' ');
            if (parts.length < 2) return null;
            const timeParts = parts[0].split(':');
            const dateParts = parts[1].split('-');
            if (timeParts.length < 2 || dateParts.length < 2) return null;

            const months = { "Jan": 0, "Feb": 1, "Mar": 2, "Apr": 3, "May": 4, "Jun": 5, "Jul": 6, "Aug": 7, "Sep": 8, "Oct": 9, "Nov": 10, "Dec": 11 };
            
            const year = new Date().getFullYear(); 
            
            const day = parseInt(dateParts[0], 10);
            const month = months[dateParts[1]];
            const hour = parseInt(timeParts[0], 10);
            const minute = parseInt(timeParts[1], 10);

            if (isNaN(day) || month === undefined || isNaN(hour) || isNaN(minute)) return null;

            return new Date(year, month, day, hour, minute);
        };

        const staDate = parseDateTime(sta);
        const etaDate = parseDateTime(eta);

        if (!staDate || !etaDate || isNaN(staDate.getTime()) || isNaN(etaDate.getTime())) {
            return { text: null, className: '' };
        }

        let diff = etaDate.getTime() - staDate.getTime();
        
        if (Math.abs(diff) < 60000) {
            return { text: 'RT', className: 'time-early-ontime' };
        }

        const isLate = diff > 0;
        const suffix = isLate ? 'LT' : 'BT';
        const className = isLate ? 'time-delayed' : 'time-early-ontime';
        diff = Math.abs(diff);

        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        diff -= days * (1000 * 60 * 60 * 24);

        const hours = Math.floor(diff / (1000 * 60 * 60));
        diff -= hours * (1000 * 60 * 60);

        const mins = Math.floor(diff / (1000 * 60));

        let result = '';
        if (days > 0) {
            result += `${days} day${days > 1 ? 's' : ''} `;
        }
        if (hours > 0) {
            result += `${hours} hr `;
        }
        if (mins > 0) {
            result += `${mins} min `;
        }
        
        if (result === '') {
             return { text: 'RT', className: 'time-early-ontime' };
        }

        return { text: `${result.trim()} ${suffix}`, className: className };
    }

    function formatDelay(minutes) {
        if (isNaN(minutes) || minutes === null) {
            return 'On Time';
        }

        minutes = parseInt(minutes, 10);

        if (minutes === 0) {
            return 'On Time';
        }

        if (minutes < 0) {
            const absMinutes = Math.abs(minutes);
            return `${absMinutes} min early`;
        }

        // It's a positive delay (late)
        if (minutes < 60) {
            return `${minutes} min late`;
        } else {
            const hours = Math.floor(minutes / 60);
            const remainingMinutes = minutes % 60;
            if (remainingMinutes === 0) {
                return `${hours} hr late`;
            } else {
                return `${hours} hr ${remainingMinutes} min late`;
            }
        }
    }

    // Format seconds into human-friendly text (prefer H hr M min, or minutes/sec)
    function formatDurationSec(seconds) {
        if (seconds === null || seconds === undefined || isNaN(seconds)) return null;
        seconds = Math.max(0, Math.round(seconds));
        if (seconds < 60) return `${seconds} sec`;
        const mins = Math.floor(seconds / 60);
        if (mins < 60) return `${mins} min`;
        const hrs = Math.floor(mins / 60);
        const remMins = mins % 60;
        if (remMins === 0) return `${hrs} hr`;
        return `${hrs} hr ${remMins} min`;
    }

    // Helper to format date from YYYY-MM-DD input to "D Mmm YY" format for matching
    function convertInputDate(dateString) { // Expects "YYYY-MM-DD"
        if (!dateString) return null;
        // This handles the date as local time correctly without timezone shifts
        const parts = dateString.split('-');
        if (parts.length !== 3) return null;
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10) - 1; // JS months are 0-indexed
        const day = parseInt(parts[2], 10);

        const date = new Date(year, month, day);
        if (isNaN(date.getTime())) return null;

        const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
        const monthName = months[date.getMonth()];
        const yearShort = String(date.getFullYear()).slice(-2);
        
        return `${date.getDate()} ${monthName} ${yearShort}`;
    }

    function drawStaticSpeedometer(speedToDraw) {
        const speedValueElement = document.getElementById('speed-text-value');
        const signalRed = document.getElementById('signal-red');
        const signalYellow = document.getElementById('signal-yellow');
        const signalGreen = document.getElementById('signal-green');

        if (!speedValueElement || !signalRed || !signalYellow || !signalGreen) return;

        const speed = Math.max(0, speedToDraw);
        const speedText = (speed > 0) ? speed.toFixed(0) : '0';
        
        speedValueElement.textContent = speedText;
        
        signalRed.classList.remove('on');
        signalYellow.classList.remove('on');
        signalGreen.classList.remove('on');

        if (speed > 50) {
            signalGreen.classList.add('on');
        } else if (speed > 0) {
            signalYellow.classList.add('on');
        } else { 
            signalRed.classList.add('on');
        }
    }

    function fluctuateAndDraw() { drawStaticSpeedometer(currentBaseSpeed > 0 ? Math.max(0, currentBaseSpeed + (Math.random() * 2) - 1) : 0); }
    
    function renderRouteData(profileData, nearbyData) {
        const routeContainer = document.getElementById('tab-route');
        if (!routeContainer) return;
        // Shared effective last-location text used across this renderer. Start with nearby value;
        // it may be overridden below with profile data if nearby is missing/unknown.
        let effectiveLastLocationText = nearbyLastLocationText;
        
        const getEtaColorClass = (actual, scheduled) => {
            if (!actual || !scheduled || !actual.includes(':') || !scheduled.includes(':')) {
                return '';
            }
            // Use parseInt, which correctly ignores trailing non-numeric characters like '*'.
            const [actualH, actualM] = actual.split(':').map(v => parseInt(v, 10));
            const [scheduledH, scheduledM] = scheduled.split(':').map(v => parseInt(v, 10));
            const actualTotalMinutes = actualH * 60 + actualM;
            const scheduledTotalMinutes = scheduledH * 60 + scheduledM;

            if (actualTotalMinutes > scheduledTotalMinutes) {
                return 'time-delayed';
            } else {
                return 'time-early-ontime';
            }
        };

        if (profileData.trainCurrentPosition) {
            const pos = profileData.trainCurrentPosition;
            // Mirror the About/Last reported location logic: capture backend-provided
            // Train Status/Last Location as a fallback so we can show it immediately.
            let lastKnownTrackStatusText = pos['Train Status/Last Location'] || pos['Last Station/Location'] || null;
            if (lastKnownTrackStatusText && String(lastKnownTrackStatusText).trim().toLowerCase() === 'train location unknown') {
                lastKnownTrackStatusText = null;
            }

            const statusEl = document.getElementById('status-last-location');
            try {
                if (statusEl) {
                    if (nearbyLastLocationText) {
                        // Build the nearby badge DOM so we can append the time-to-next inside it
                        const badgeDiv = document.createElement('div');
                        badgeDiv.className = 'nearby-badge';
                        // Minimal two-line badge (plain text, no svg)
                        const locParts = String(nearbyLastLocationText || '').replace(/^At\s+/i, '').trim();
                        badgeDiv.innerHTML = '\n  <div class="distance-to-next"></div>\n';
                        // Compute minutes remaining to next station and fill the second line
                        try {
                            const nextText = (document.getElementById('status-next-station') || {}).textContent || '';
                            const m = nextText.match(/\(([^)]+)\)/);
                            if (m && m[1]) {
                                const etaRaw = m[1];
                                const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                                if (etaDate) {
                                    const diffMs = etaDate.getTime() - Date.now();
                                    const minutes = Math.max(0, Math.round(diffMs / (1000 * 60)));
                                    const stationNameMatch = nextText.match(/^\s*([^\(]+)/);
                                    const stationLabel = stationNameMatch && stationNameMatch[1] ? stationNameMatch[1].trim() : 'next station';
                                    const timeEl = badgeDiv.querySelector('.time-to-next-station');
                                    if (timeEl) {
                                        if (minutes < 2) {
                                            timeEl.textContent = `Arriving shortly at ${stationLabel}`;
                                        } else {
                                            timeEl.textContent = `${minutes} min to ${stationLabel}`;
                                        }
                                    }
                                }
                            }
                        } catch (e) {}
                        // Populate distance line if nearbyData.seed is available
                        try {
                            const distEl = badgeDiv.querySelector('.distance-to-next');
                            if (distEl) {
                                if (nearbyData && nearbyData.seed && nearbyData.seed.distance_to_next != null) {
                                    const displayKm = Number(nearbyData.seed.distance_to_next);
                                    const nxt = nearbyData.seed.next_station_name || '';
                                    distEl.textContent = `${isFinite(displayKm) ? displayKm.toFixed(2) : displayKm} km to ${nxt || 'next station'}`;
                                } else {
                                    distEl.textContent = '';
                                }
                            }
                        } catch (e) {}
                        // (Duplication removed) the .time-to-next-station div was already populated above.

                        statusEl.innerHTML = '';
                        statusEl.appendChild(badgeDiv);
                    } else {
                        const primary = pos['Last Station/Location'] || '-';
                        statusEl.textContent = (String(primary).trim().toLowerCase() === 'train location unknown') ? '-' : primary;
                    }
                }
            } catch (e) {
                setElementText(document.getElementById('status-last-location'), pos['Last Station/Location']);
            }

            setElementText(document.getElementById('status-delay'), pos['Last Station/Location Delay']);
            // Display an overall status: prefer backend Train Status/Last Location -> Nearby -> placeholder
            setElementText(document.getElementById('status-overall'), lastKnownTrackStatusText || nearbyLastLocationText || '-');
            setElementText(document.getElementById('details-from-station'), pos['Train Source']);
            setElementText(document.getElementById('details-to-station'), pos['Train Destination']);
        }
        if (nearbyData && nearbyData.full_route && profileData.etaTable) {
            routeContainer.innerHTML = ''; // Clear existing content before rendering
            const layout = document.createElement('div');
            layout.className = 'route-layout';

            const header = document.createElement('div');
            header.className = 'route-header';
            header.innerHTML = `
                <div class="header-arrival">Arrival</div>
                <div></div>
                <div></div>
                <div class="header-departure">Departure</div>
            `;
            layout.appendChild(header);

            const body = document.createElement('div');
            body.className = 'route-body';
            layout.appendChild(body);

            // Create a map of etaTable data by station code for quick lookup
            const etaMap = new Map();
            profileData.etaTable.forEach(stop => {
                etaMap.set(stop['Station'], stop);
            });

            // Create a map of api1.raw data (which contains is_current)
            const api1RawMap = new Map();
            if (nearbyData && nearbyData.api1 && nearbyData.api1.raw) {
                nearbyData.api1.raw.forEach(stop => {
                    api1RawMap.set(stop.station, stop);
                });
            }

            // Merge etaTable and api1.raw data into full_route stations
            const stationList = nearbyData.full_route.map(routeStop => {
                const etaData = etaMap.get(routeStop.station);
                const api1Data = api1RawMap.get(routeStop.station);
                
                return {
                    ...routeStop,
                    etaData: etaData || null,
                    isStopping: routeStop.wtt_stop === 'Y',
                    is_current: api1Data ? api1Data.is_current : "No" // Get is_current from api1.raw
                };
            });

            let lastPassedIndex = -1;
            stationList.forEach((stop, index) => {
                if (stop.etaData && stop.etaData['Has Departed ?'] === 'Yes') {
                    lastPassedIndex = index;
                }
            });

            let visualLastPassedIndex = lastPassedIndex;
            if (nearbyData && nearbyData.seed && nearbyData.seed.current_code) {
                // First try to match with etaTable stations
                let matchedIndex = -1;
                stationList.forEach((stop, index) => {
                    if (stop.etaData && stop.etaData['Station'] === nearbyData.seed.current_code) {
                        matchedIndex = index;
                    }
                });
                if (matchedIndex !== -1) {
                    visualLastPassedIndex = matchedIndex;
                } else {
                    // If not found in etaTable, match with full_route stations
                    stationList.forEach((stop, index) => {
                        if (stop.station === nearbyData.seed.current_code) {
                            visualLastPassedIndex = index;
                        }
                    });
                }
            } else if (profileData.trainCurrentPosition && profileData.trainCurrentPosition['Last Station/Location']) {
                // Fallback to last location from profile if nearby not available
                const lastLoc = profileData.trainCurrentPosition['Last Station/Location'];
                const match = lastLoc.match(/^([A-Z]+)\s*\(/);
                if (match) {
                    const stationCode = match[1];
                    stationList.forEach((stop, index) => {
                        if (stop.station === stationCode) {
                            visualLastPassedIndex = index;
                        }
                    });
                }
            }
            
            let totalDistance = 0;
            if (stationList.length > 0) {
               totalDistance = parseInt(stationList[stationList.length - 1].distance) || 0;
            }

            let distanceCovered = 0;
            if(visualLastPassedIndex > -1) {
                distanceCovered = parseInt(stationList[visualLastPassedIndex].distance) || 0;
            }

            // Update Progress Bar & Next Station
            if (stationList.length > 1) {
                const progressBar = document.getElementById('progress-bar');
                const progressBarLabel = document.getElementById('progress-bar-label');
                let progress = 0;
                if (totalDistance > 0) {
                    progress = (distanceCovered / totalDistance) * 100;
                    if(progressBar) progressBar.style.width = `${progress}%`;
                    
                    if (progressBarLabel) {
                        // Use nearby location in the progress label instead of the Train Status field
                        progressBarLabel.textContent = nearbyLastLocationText || '';
                        progressBarLabel.style.left = `${progress}%`;
                    }
                }
                setElementText(document.getElementById('progress-source'), stationList[0].station);
                setElementText(document.getElementById('progress-dest'), stationList[stationList.length-1].station);

                if(visualLastPassedIndex < stationList.length -1) {
                    const nextStation = stationList[visualLastPassedIndex + 1];
                    const stationName = nearbyData && nearbyData.seed && nearbyData.seed.next_station_name ? nearbyData.seed.next_station_name : nextStation.station_name;
                    setElementText(document.getElementById('status-next-station'), `${stationName} (${nextStation['ETA']})`);
                    // Also compute time-to-next-station (ETA - now in IST) and append it next to the current location
                    try {
                        const etaRaw = nextStation['ETA'];
                        const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                        if (etaDate) {
                            const diffMs = etaDate.getTime() - Date.now();
                            const durText = formatDurationMs(diffMs > 0 ? diffMs : 0);
                            if (durText) {
                                const statusEl = document.getElementById('status-last-location');
                                if (statusEl) {
                                    // Append a small helper span; preserve existing HTML (badge or text)
                                    const span = document.createElement('span');
                                    span.style.marginLeft = '8px';
                                    span.style.fontSize = '12px';
                                    span.style.color = 'var(--text-secondary)';
                                    span.className = 'time-to-next-station';
                                    const nextStationName = (document.getElementById('status-next-station') || {}).textContent || '';
                                    let stationLabel = nearbyData && nearbyData.seed && nearbyData.seed.next_station_name ? nearbyData.seed.next_station_name : 'next station';
                                    if (stationLabel === 'next station') {
                                        const mName = nextStationName.match(/^\s*([^\(]+)/);
                                        if (mName && mName[1]) stationLabel = mName[1].trim();
                                    }
                                    try {
                                        const diffMs2 = (etaDate && !isNaN(etaDate.getTime())) ? (etaDate.getTime() - Date.now()) : null;
                                        let totalMinutes2 = null;
                                        if (diffMs2 !== null) totalMinutes2 = Math.max(0, Math.round(diffMs2 / (1000 * 60)));
                                        const hrs = totalMinutes2 !== null ? Math.floor(totalMinutes2 / 60) : 0;
                                        const mins = totalMinutes2 !== null ? (totalMinutes2 % 60) : 0;
                                        const parts = [];
                                        if (hrs > 0) parts.push(`${hrs} hr`);
                                        if (mins > 0) parts.push(`${mins} min`);
                                        const dur = parts.join(' ') || '0 min';
                                        // Prefer writing into existing .time-to-next-station element if present
                                        const timeElExisting = statusEl.querySelector('.time-to-next-station');
                                        if (timeElExisting) {
                                            if (totalMinutes2 !== null && totalMinutes2 < 2) {
                                                timeElExisting.textContent = `Arriving shortly at ${stationLabel}`;
                                            } else {
                                                timeElExisting.textContent = `${dur} to ${stationLabel}`;
                                            }
                                        } else {
                                            // Fallback: create a simple div and append
                                            const newDiv = document.createElement('div');
                                            newDiv.className = 'time-to-next-station';
                                            newDiv.textContent = (totalMinutes2 !== null && totalMinutes2 < 2) ? `Arriving shortly at ${stationLabel}` : `${dur} to ${stationLabel}`;
                                            statusEl.appendChild(newDiv);
                                        }
                                    } catch (e) {
                                        const timeElExisting = statusEl.querySelector('.time-to-next-station');
                                        if (timeElExisting) {
                                            timeElExisting.textContent = `0 min to ${stationLabel}`;
                                        } else {
                                            const newDiv = document.createElement('div');
                                            newDiv.className = 'time-to-next-station';
                                            newDiv.textContent = `0 min to ${stationLabel}`;
                                            statusEl.appendChild(newDiv);
                                        }
                                    }
                                }
                            }
                        }
                    } catch (e) { /* non-critical */ }
                } else {
                    setElementText(document.getElementById('status-next-station'), 'Journey Completed');
                }
            }

            stationList.forEach((stop, index) => {
                const item = document.createElement('div');
                item.className = 'station-row';
                
                const classes = [];
                if (index === 0) classes.push('source');
                if (index === stationList.length - 1) classes.push('destination');
                if (!stop.isStopping) classes.push('non-stopping');
                
                if (index < visualLastPassedIndex) {
                    classes.push('passed');
                } else if (index === visualLastPassedIndex) {
                    classes.push('current');
                    if (visualLastPassedIndex === lastPassedIndex) {
                        // Train has departed this station, so its rod should be blue
                        classes.push('passed');
                    }
                    classes.push('last-passed');
                    item.id = 'current-station-row';
                    if (visualLastPassedIndex > lastPassedIndex) {
                        // Train is AT this station (not departed), so blink
                        classes.push('blinking');
                    }
                }
                // No 'else' needed, stations after current get no class

                item.classList.add(...classes);
                
                let schArr = '';
                let schDep = '';
                let actArrFull = '';
                let actDepFull = '';
                let pf = '';
                let stationName = stop.station_name;
                let distance = stop.distance;

                if (stop.etaData) {
                    schArr = (stop.etaData['STA'] || '').split(' ')[0];
                    schDep = (stop.etaData['STD'] || '').split(' ')[0];
                    
                    actArrFull = stop.etaData['ETA'] || '';
                    actDepFull = stop.etaData['ETD'] || '';

                    if (index > lastPassedIndex) {
                        if (actArrFull && !actArrFull.endsWith('*')) actArrFull += '*';
                        if (actDepFull && !actDepFull.endsWith('*')) actDepFull += '*';
                    }

                    pf = stop.etaData['PF'] || '';
                }

                const actArr = (actArrFull || '').split(' ')[0];
                const actDep = (actDepFull || '').split(' ')[0];

                const arrDiffObj = stop.etaData ? formatTimeDifference(stop.etaData['STA'], actArrFull) : { text: '', className: '' };
                const depDiffObj = stop.etaData ? formatTimeDifference(stop.etaData['STD'], actDepFull) : { text: '', className: '' };

                const arrColorClass = stop.etaData ? getEtaColorClass(actArr, schArr) : '';
                const depColorClass = stop.etaData ? getEtaColorClass(actDep, schDep) : '';
                
                // Show the ETA time value only if it's provided AND different from STA
                const showActualArrTime = stop.etaData && isValid(stop.etaData['ETA']) && actArr !== schArr;
                const showActualDepTime = stop.etaData && isValid(stop.etaData['ETD']) && actDep !== schDep;

                                                item.innerHTML = `
                    <div class="time-col">
                      <span class="actual-time">${schArr || '--:--'}</span>
                      ${showActualArrTime ? `<span class="eta-time ${arrColorClass}">${actArr}</span>` : ''}
                      ${arrDiffObj.text ? `<span class="time-diff ${arrDiffObj.className}">${arrDiffObj.text}</span>` : ''}
                    </div>
                    <div class="timeline-col">
                        <div class="timeline-rod"></div>
                        <div class="timeline-dot"></div>
                    </div>
                    <div class="station-info-col">
                                                            <div class="station-name-main">${stationName}</div>
                      <div class="station-meta-info">${distance} km | Platform ${pf?.replace('*','') || '-'}</div>
                      ${stop.is_current === "Yes" ? '<div class="train-status-at-station"></div>' : ''}
                    </div>
                    <div class="time-col">
                      <span class="actual-time">${schDep || '--:--'}</span>
                      ${showActualDepTime ? `<span class="eta-time ${depColorClass}">${actDep}</span>` : ''}
                      ${depDiffObj.text ? `<span class="time-diff ${depDiffObj.className}">${depDiffObj.text}</span>` : ''}
                    </div>
                `;
                body.appendChild(item);

                // Add train status info to the current station (based on is_current flag)
                if (stop.is_current === "Yes" && index < stationList.length - 1) {
                    const nextStation = stationList[index + 1];
                    
                    let showStatusInfo = true;
                    if (nearbyData && nearbyData.seed && nearbyData.seed.current_code && nextStation) {
                        if (nearbyData.seed.current_code === nextStation.station) {
                            showStatusInfo = false;
                        }
                    }

                    if (showStatusInfo) {
                        const statusContainer = item.querySelector('.train-status-at-station');
                        if (statusContainer) {
                            // Use the effective last-location text computed earlier
                            let statusText = '';
                            try {
                                const mainLast = document.getElementById('status-last-location');
                                if (mainLast) statusText = mainLast.innerText || mainLast.textContent || '';
                            } catch (e) { statusText = effectiveLastLocationText || ''; }

                            // Build DOM nodes for the status info
                            if (String(statusText).trim().startsWith('At ')) {
                                const badgeDiv = document.createElement('div');
                                badgeDiv.className = 'nearby-badge';
                                const locParts = String(statusText || '').replace(/^At\s+/i, '').trim();
                                const line1 = `Passed ${escapeHtml(locParts)}`;
                                badgeDiv.innerHTML = '\n  <div>' + line1 + '</div>\n  <div class="distance-to-next"></div>\n  <div class="time-to-next-station"></div>\n';
                                
                                // Populate distance if nearbyData.seed is available
                                try {
                                    const distEl = badgeDiv.querySelector('.distance-to-next');
                                    if (distEl && nearbyData && nearbyData.seed && nearbyData.seed.distance_to_next != null) {
                                        const displayKm = Number(nearbyData.seed.distance_to_next);
                                        const nxt = nearbyData.seed.next_station_name || '';
                                        distEl.textContent = `${isFinite(displayKm) ? displayKm.toFixed(2) : displayKm} km to ${nxt || 'next station'}`;
                                    }
                                } catch (e) {}

                                // Compute ETA remaining and populate time-to-next
                                try {
                                    const nextText = (document.getElementById('status-next-station') || {}).textContent || '';
                                    const m = nextText.match(/\(([^)]+)\)/);
                                    if (m && m[1]) {
                                        const etaRaw = m[1];
                                        const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                                        if (etaDate) {
                                            const diffMs = etaDate.getTime() - Date.now();
                                            const minutes = Math.max(0, Math.round(diffMs / (1000 * 60)));
                                            const stationNameMatch = nextText.match(/^\s*([^\(]+)/);
                                            const stationLabel = stationNameMatch && stationNameMatch[1] ? stationNameMatch[1].trim() : 'next station';
                                            const timeEl = badgeDiv.querySelector('.time-to-next-station');
                                            if (timeEl) {
                                                if (minutes < 2) {
                                                    timeEl.textContent = `Arriving shortly at ${stationLabel}`;
                                                } else {
                                                    timeEl.textContent = `${minutes} min to ${stationLabel}`;
                                                }
                                            }
                                        }
                                    }
                                } catch (e) {}

                                statusContainer.appendChild(badgeDiv);
                            } else {
                                // Fallback: plain text
                                statusContainer.textContent = statusText || '';
                            }
                        }
                    }
                }
            });
            
            routeContainer.appendChild(layout);
        }
    }

    async function renderNearbyTrains(nearbyData, expectedTrainNo, expectedDate) {
        const container = document.getElementById('tab-details');
        if (!container) return;

        // If the train panel's stored context does not match the expected
        // identifiers for this response, abort to avoid updating UI with stale data.
        try {
            const panel = document.getElementById('train-panel');
            if (panel) {
                const panelTrainNo = panel.dataset.trainNo || '';
                const panelStartDate = panel.dataset.startDate || '';
                if (expectedTrainNo && panelTrainNo && String(expectedTrainNo) !== String(panelTrainNo)) {
                    // stale response for a different train
                    return;
                }
                if (expectedDate && panelStartDate && String(expectedDate) !== String(panelStartDate)) {
                    // stale response for a different date
                    return;
                }
            }
        } catch (e) {
            // if anything goes wrong with context checks, proceed (fail-open)
        }

        // --- 1. Data Validation ---
        if (!nearbyData || !nearbyData.ok || !nearbyData.api1?.raw || nearbyData.api1.raw.length === 0) {
            container.innerHTML = '<p class="no-nearby-trains">Could not load nearby train data.</p>';
            return;
        }

    const { seed, crossings, same_major, api1 } = nearbyData;
        const stationSrMap = new Map();
        api1.raw.forEach(st => stationSrMap.set(st.station, st.sr));

        const trajectoryStations = [...api1.raw].reverse();

        // If Nearby returned a seed location, surface it into the Track Train status area
        try {
            if (seed && seed.location) {
                // Try to find a human-friendly station name in the trajectory stations
                const match = trajectoryStations.find(st => (st.station && st.station === seed.location) || (st.Code && st.Code === seed.location) || (st.code && st.code === seed.location));
                let stationName = null;
                if (match) {
                    stationName = match['Station Name'] || match.Name || match.station_name || match.name || null;
                }
                // Format: "At 'full_location' 'loco_recv_ago'". Fallback to stationName/location if full_location missing.
                const locText = seed.full_location || (stationName ? `${stationName} (${seed.location})` : seed.location);
                const agoText = seed.loco_recv_ago || seed.loco_recvdatetime || '';
                const display = `At ${locText} ${agoText}`.trim();
                // Avoid storing the literal 'Train location unknown' coming from nearby API
                if (String(locText).trim().toLowerCase() === 'train location unknown') {
                    nearbyLastLocationText = null;
                } else {
                    nearbyLastLocationText = display;
                }
            }
        } catch (e) {
            console.warn('Could not set nearby station into status-last-location', e);
            nearbyLastLocationText = null;
        }
        // If the main status element exists, update it immediately so the nearby badge
        // is visible even if route rendering already ran earlier.
        try {
            const statusEl = document.getElementById('status-last-location');
            if (statusEl) {
                if (nearbyLastLocationText) {
                    // Create the same badge element but using DOM APIs so we can inject the time-to-next inside the box
                    const badgeDiv = document.createElement('div');
                    badgeDiv.className = 'nearby-badge';
                    const locParts = String(nearbyLastLocationText || '').replace(/^At\s+/i, '').trim();
                    const line1 = `Passed ${escapeHtml(locParts)}`;
                    badgeDiv.innerHTML = '\n  <div>' + line1 + '</div>\n  <div class="distance-to-next"></div>\n  <div class="time-to-next-station"></div>\n';
                    try {
                        const distEl = badgeDiv.querySelector('.distance-to-next');
                        if (distEl && seed && seed.distance_to_next != null) {
                            const displayKM = Number(seed.distance_to_next);
                            const nxt = seed.next_station_name || '';
                            distEl.textContent = `${isFinite(displayKM) ? displayKM.toFixed(2) : displayKM} km to ${nxt || 'next station'}`;
                        }
                    } catch (e) {}
                    try {
                        const nextText = (document.getElementById('status-next-station') || {}).textContent || '';
                        const m = nextText.match(/\(([^)]+)\)/);
                        if (m && m[1]) {
                            const etaRaw = m[1];
                            const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                            if (etaDate) {
                                const diffMs = etaDate.getTime() - Date.now();
                                const minutes = Math.max(0, Math.round(diffMs / (1000 * 60)));
                                const stationNameMatch = nextText.match(/^\s*([^\(]+)/);
                                const stationLabel = stationNameMatch && stationNameMatch[1] ? stationNameMatch[1].trim() : 'next station';
                                const secondLine = `${minutes} min to "${stationLabel}"`;
                                const timeEl = badgeDiv.querySelector('.time-to-next-station');
                                if (timeEl) timeEl.textContent = secondLine;
                            }
                        }
                    } catch (e) {}
                    // If we already have a next-station ETA displayed, extract it and append the time-to-next inside the badge
                    try {
                        const nextText = (document.getElementById('status-next-station') || {}).textContent || '';
                        const m = nextText.match(/\(([^)]+)\)/);
                        if (m && m[1]) {
                            const etaRaw = m[1];
                            const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                            if (etaDate) {
                                const diffMs = etaDate.getTime() - Date.now();
                                const durText = formatDurationMs(diffMs > 0 ? diffMs : 0);
                                if (durText) {
                                    const span = document.createElement('span');
                                    span.style.marginLeft = '8px';
                                    span.style.fontSize = '12px';
                                    span.style.color = 'var(--text-secondary)';
                                    span.className = 'time-to-next-station';
                                    const nextStationName = (document.getElementById('status-next-station') || {}).textContent || '';
                                    let stationLabel = seed && seed.next_station_name ? seed.next_station_name : 'next station';
                                    if (stationLabel === 'next station') {
                                        const mName = nextStationName.match(/^\s*([^\(]+)/);
                                        if (mName && mName[1]) stationLabel = mName[1].trim();
                                    }
                                    try {
                                        const diffMs2 = (etaDate && !isNaN(etaDate.getTime())) ? (etaDate.getTime() - Date.now()) : null;
                                        let totalMinutes2 = null;
                                        if (diffMs2 !== null) totalMinutes2 = Math.max(0, Math.round(diffMs2 / (1000 * 60)));
                                        let existingTimeEl = badgeDiv.querySelector('.time-to-next-station');
                                        if (totalMinutes2 !== null) {
                                            if (totalMinutes2 < 2) {
                                                const txt = `Arriving shortly at ${stationLabel}`;
                                                if (existingTimeEl) existingTimeEl.textContent = txt;
                                                else {
                                                    const divEl = document.createElement('div');
                                                    divEl.className = 'time-to-next-station';
                                                    divEl.style.fontSize = '12px';
                                                    divEl.style.color = 'var(--text-secondary)';
                                                    divEl.textContent = txt;
                                                    badgeDiv.appendChild(divEl);
                                                }
                                            } else {
                                                const hrs = Math.floor(totalMinutes2 / 60);
                                                const mins = totalMinutes2 % 60;
                                                const parts = [];
                                                if (hrs > 0) parts.push(`${hrs} hr`);
                                                if (mins > 0) parts.push(`${mins} min`);
                                                const dur = parts.join(' ') || '0 min';
                                                if (existingTimeEl) existingTimeEl.textContent = `${dur} to ${stationLabel}`;
                                                else {
                                                    const divEl = document.createElement('div');
                                                    divEl.className = 'time-to-next-station';
                                                    divEl.style.fontSize = '12px';
                                                    divEl.style.color = 'var(--text-secondary)';
                                                    divEl.textContent = `${dur} to ${stationLabel}`;
                                                    badgeDiv.appendChild(divEl);
                                                }
                                            }
                                        } else {
                                            if (existingTimeEl) existingTimeEl.textContent = `0 min to ${stationLabel}`;
                                            else {
                                                const divEl = document.createElement('div');
                                                divEl.className = 'time-to-next-station';
                                                divEl.style.fontSize = '12px';
                                                divEl.style.color = 'var(--text-secondary)';
                                                divEl.textContent = `0 min to ${stationLabel}`;
                                                badgeDiv.appendChild(divEl);
                                            }
                                        }
                                    } catch (e) {
                                        const existingTimeEl = badgeDiv.querySelector('.time-to-next-station');
                                        if (existingTimeEl) existingTimeEl.textContent = `0 min to ${stationLabel}`;
                                        else {
                                            const divEl = document.createElement('div');
                                            divEl.className = 'time-to-next-station';
                                            divEl.style.fontSize = '12px';
                                            divEl.style.color = 'var(--text-secondary)';
                                            divEl.textContent = `0 min to ${stationLabel}`;
                                            badgeDiv.appendChild(divEl);
                                        }
                                    }
                                }
                            }
                        }
                    } catch (e) {}

                    statusEl.innerHTML = '';
                    statusEl.appendChild(badgeDiv);
                } else {
                    // If there's no nearby text, don't overwrite any existing primary status.
                    // Leave the element as rendered by renderRouteData.
                }
            }
        } catch (err) {
            console.warn('Could not inject nearby badge into status element', err);
        }
        // Also update any Track Train status rows in the route timeline so they
        // display the same nearby text when available.
        try {
            if (nearbyLastLocationText) {
                const trackEls = document.querySelectorAll('.train-status-text');
                trackEls.forEach(el => {
                    try {
                        // Build a badge and replace the train-status-text content so the same yellow box appears in the timeline
                        const badgeDiv = document.createElement('div');
                        badgeDiv.className = 'nearby-badge';
                        const locParts = String(nearbyLastLocationText || '').replace(/^At\s+/i, '').trim();
                        const line1 = `Passed ${escapeHtml(locParts)}`;
                        badgeDiv.innerHTML = '\n  <div>' + line1 + '</div>\n  <div class="distance-to-next"></div>\n  <div class="time-to-next-station"></div>\n';
                        try {
                            const distEl = badgeDiv.querySelector('.distance-to-next');
                            if (distEl) {
                                if (typeof seed !== 'undefined' && seed && seed.distance_to_next != null) {
                                    const displayKM2 = Number(seed.distance_to_next);
                                    const nxt = seed.next_station_name || '';
                                    distEl.textContent = `${isFinite(displayKM2) ? displayKM2.toFixed(2) : displayKM2} km to ${nxt || 'next station'}`;
                                } else {
                                    // No numeric distance available; leave blank to avoid confusion
                                    distEl.textContent = '';
                                }
                            }
                        } catch (e) {}
                        try {
                            const nextText = (document.getElementById('status-next-station') || {}).textContent || '';
                            const m = nextText.match(/\(([^)]+)\)/);
                            if (m && m[1]) {
                                const etaRaw = m[1];
                                const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                                if (etaDate) {
                                    const diffMs = etaDate.getTime() - Date.now();
                                    const minutes = Math.max(0, Math.round(diffMs / (1000 * 60)));
                                    const stationNameMatch = nextText.match(/^\s*([^\(]+)/);
                                    const stationLabel = stationNameMatch && stationNameMatch[1] ? stationNameMatch[1].trim() : 'next station';
                                    const secondLine = `${minutes} min to "${stationLabel}"`;
                                    const timeEl = badgeDiv.querySelector('.time-to-next-station');
                                    if (timeEl) timeEl.textContent = secondLine;
                                }
                            }
                        } catch (e) {}

                        // If next-station exists, append the time-to-next inside the badge
                        try {
                            const nextText = (document.getElementById('status-next-station') || {}).textContent || '';
                            const m = nextText.match(/\(([^)]+)\)/);
                            if (m && m[1]) {
                                const etaRaw = m[1];
                                const etaDate = parseEtaToUtcDate(String(etaRaw || ''));
                                if (etaDate) {
                                    const diffMs = etaDate.getTime() - Date.now();
                                    const durText = formatDurationMs(diffMs > 0 ? diffMs : 0);
                                    if (durText) {
                                        const nextStationName = (document.getElementById('status-next-station') || {}).textContent || '';
                                        let stationLabel = seed && seed.next_station_name ? seed.next_station_name : 'next station';
                                        if (stationLabel === 'next station') {
                                            const mName = nextStationName.match(/^\s*([^\(]+)/);
                                            if (mName && mName[1]) stationLabel = mName[1].trim();
                                        }
                                        try {
                                            const diffMs2 = (etaDate && !isNaN(etaDate.getTime())) ? (etaDate.getTime() - Date.now()) : null;
                                            let totalMinutes2 = null;
                                            if (diffMs2 !== null) totalMinutes2 = Math.max(0, Math.round(diffMs2 / (1000 * 60)));
                                            let dur = '0 min';
                                            if (totalMinutes2 !== null) {
                                                const hrs = Math.floor(totalMinutes2 / 60);
                                                const mins = totalMinutes2 % 60;
                                                const parts = [];
                                                if (hrs > 0) parts.push(`${hrs} hr`);
                                                if (mins > 0) parts.push(`${mins} min`);
                                                dur = parts.join(' ') || '0 min';
                                            }
                                            const existingTimeEl = badgeDiv.querySelector('.time-to-next-station');
                                            if (existingTimeEl) {
                                                existingTimeEl.textContent = `${dur} to ${stationLabel}`;
                                            } else {
                                                const divEl = document.createElement('div');
                                                divEl.className = 'time-to-next-station';
                                                divEl.style.fontSize = '12px';
                                                divEl.style.color = 'var(--text-secondary)';
                                                divEl.textContent = `${dur} to ${stationLabel}`;
                                                badgeDiv.appendChild(divEl);
                                            }
                                        } catch (e) {
                                            const existingTimeEl = badgeDiv.querySelector('.time-to-next-station');
                                            if (existingTimeEl) existingTimeEl.textContent = `0 min to ${stationLabel}`;
                                            else {
                                                const divEl = document.createElement('div');
                                                divEl.className = 'time-to-next-station';
                                                divEl.style.fontSize = '12px';
                                                divEl.style.color = 'var(--text-secondary)';
                                                divEl.textContent = `0 min to ${stationLabel}`;
                                                badgeDiv.appendChild(divEl);
                                            }
                                        }
                                    }
                                }
                            }
                        } catch (e) {}

                        el.innerHTML = '';
                        el.appendChild(badgeDiv);
                    } catch(e) {}
                });
            }
        } catch(e) {}
        // Mark nearby as loaded for the current panel context so renderRouteData
        // knows it can safely use nearby values and avoid immediate fallback.
        try {
            const panel = document.getElementById('train-panel');
            if (panel) panel.dataset.nearbyLoaded = 'true';
        } catch (e) {}

        // Populate any remaining .distance-to-next nodes inside nearby badges (timeline etc.)
        try {
                if (typeof seed !== 'undefined' && seed && seed.distance_to_next != null) {
                const apiD = Number(seed.distance_to_next);
                const nxt = seed.next_station_name || '';
                document.querySelectorAll('.nearby-badge .distance-to-next, .distance-to-next').forEach(el => {
                    try { el.textContent = `${isFinite(apiD) ? apiD.toFixed(2) : apiD} km to ${nxt || 'next station'}`; } catch (e) {}
                });
            }
        } catch (e) {}
        const ahead = same_major?.ahead || [];
        const behind = same_major?.behind || [];
        
        // --- Group trains by their anchor station ---
        const trainsByAnchorStation = new Map();
        
        const allNearbyTrains = [
            { type: 'seed', ...seed, location: seed.location }, // Ensure seed train has a location property
            ...ahead.map(t => ({ type: 'ahead', ...t })),
            ...behind.map(t => ({ type: 'behind', ...t })),
            ...crossings.map(t => ({ type: 'crossing', ...t }))
        ];
        
        const trajectoryStationCodes = new Set(trajectoryStations.map(st => st.station));

        const seedStationDataForAnchor = trajectoryStations.find(st => st.is_current === "Yes");

        

        allNearbyTrains.forEach(train => {
            let anchorStation = null;
            const locCode = train.location;

            if (train.type === 'seed' && seedStationDataForAnchor) {
                anchorStation = seedStationDataForAnchor.station;
            } else if (trajectoryStationCodes.has(locCode)) {
                 anchorStation = locCode;
            } else if (train.minor_section && train.minor_section.includes('-')) {
                const [stn1, stn2] = train.minor_section.split('-');
                if (trajectoryStationCodes.has(stn1)) {
                    anchorStation = stn1;
                } else if (trajectoryStationCodes.has(stn2)) {
                    const stn2Index = trajectoryStations.findIndex(st => st.station === stn2);
                    if (stn2Index > 0) {
                        anchorStation = trajectoryStations[stn2Index - 1].station;
                    }
                }
            }
            
            if (anchorStation) {
                if (!trainsByAnchorStation.has(anchorStation)) {
                    trainsByAnchorStation.set(anchorStation, []);
                }
                trainsByAnchorStation.get(anchorStation).push(train);
            }
        });


        // --- Build HTML ---
        let trajectoryHTML = '<div class="nearby-section"><h4>Same Section Trajectory</h4>';
        trajectoryHTML += '<div class="route-layout nearby-trajectory" style="padding: 10px 8px 0;">';
        
        let globalTrainRenderIndex = 0; // New global counter for alternating sides

        trajectoryStations.forEach((station, index) => {
            const stationCode = station.station;
            let allTrainsAtStation = trainsByAnchorStation.get(stationCode) || [];

            // Sort trains at the same station based on their departure time
            allTrainsAtStation.sort((a, b) => {
                const timeAgoA = a.actual_time ? parseInt(a.actual_time.match(/(\d+)/)?.[0] || '0', 10) : 0;
                const timeAgoB = b.actual_time ? parseInt(b.actual_time.match(/(\d+)/)?.[0] || '0', 10) : 0;
                
                // If a train is at the station ('A' for Arrived), it should be considered the 'latest' event (0 minutes ago)
                const effectiveTimeA = a.status === 'A' ? 0 : timeAgoA;
                const effectiveTimeB = b.status === 'A' ? 0 : timeAgoB;

                return effectiveTimeA - effectiveTimeB; // Sort ascending by minutes ago
            });

            if (seed.location_updated === "Yes" && stationCode === seed.location) {
                const seedTrainIndex = allTrainsAtStation.findIndex(t => t.type === 'seed');
                if (seedTrainIndex > -1) {
                    const seedTrain = allTrainsAtStation.splice(seedTrainIndex, 1)[0]; 
                    allTrainsAtStation.push(seedTrain); 
                }
            }
            
            const isCurrentStationRow = (station.is_current === "Yes");
            const rowMinHeight = 100 + (allTrainsAtStation.length * 60);
            const rowId = isCurrentStationRow ? 'id="nearby-current-station-row"' : '';

            const allTrainsHTML = allTrainsAtStation.map((train, trainIndex) => {
                const totalTrains = allTrainsAtStation.length;
                const ySpacing = 60; // Vertical pixels between trains
                const totalHeight = (totalTrains - 1) * ySpacing;
                const startY = -totalHeight / 2;
                
                let trainIsMovingUpVisual = true; 
                
                if (train.minor_section && train.minor_section.includes('-')) {
                    const [stn1, stn2] = train.minor_section.split('-');
                    const sr1 = stationSrMap.get(stn1);
                    const sr2 = stationSrMap.get(stn2);

                    if (sr1 !== undefined && sr2 !== undefined) {
                        if (sr2 < sr1) {
                            trainIsMovingUpVisual = false; 
                        }
                    }
                } else if (train.type === 'seed') {
                     const seedSr = stationSrMap.get(seed.location);
                    if (seedSr !== undefined) {
                        if (ahead.length > 0) {
                            const aheadSr = stationSrMap.get(ahead[0].location);
                            if(aheadSr !== undefined && aheadSr > seedSr) {
                                trainIsMovingUpVisual = true; 
                            } else if (aheadSr !== undefined && aheadSr < seedSr){
                                 trainIsMovingUpVisual = false;
                            }
                        } else if (behind.length > 0) {
                            const behindSr = stationSrMap.get(behind[0].location);
                             if(behindSr !== undefined && behindSr < seedSr) {
                                trainIsMovingUpVisual = true;
                            } else if (behindSr !== undefined && behindSr > seedSr) {
                                trainIsMovingUpVisual = false; 
                            }
                        }
                    }
                }

                // If moving up, the stacking order should be reversed so the train that left earlier is higher
                let yPos = startY + (trainIndex * ySpacing);
                if (trainIsMovingUpVisual) {
                    yPos = startY + ((totalTrains - 1 - trainIndex) * ySpacing);
                }

                const trainRotationStyle = trainIsMovingUpVisual ? '' : 'style="transform: rotate(180deg);"';

                let verticalOffset = 0;
                const timeAgoMatch = train.actual_time ? train.actual_time.match(/(\d+)\s+min\s+ago/) : null;
                if (train.status !== 'A' && timeAgoMatch) {
                    const minutes = parseInt(timeAgoMatch[1], 10);
                    if (minutes < 8) {
                        const percentage = minutes * 10;
                        const offsetPixels = (rowMinHeight / 2) * (percentage / 100);
                        verticalOffset = trainIsMovingUpVisual ? -offsetPixels : offsetPixels;
                    }
                }
                const finalYPos = yPos + verticalOffset;

                const classNames = `train-icon-on-track ${train.type} ${train.type === 'seed' ? 'blinking' : ''} ${train.type === 'crossing' ? 'crossing' : ''}`;
                const color = getTrainColor(train.train_sub_type);
                let verb = train.status === 'T' || train.status === 'D' ? 'departed' : (train.status === 'A' ? 'standing at' : 'is at');
                const full_location = train.full_location || train.location || 'N/A';
                
                const delay = parseInt(train.delay, 10);
                const delayText = formatDelay(train.delay);
                const delayClass = isNaN(delay) ? '' : (delay > 0 ? 'delayed' : 'ontime');

                const detailSideClass = globalTrainRenderIndex % 2 === 0 ? 'details-left' : 'details-right';
                globalTrainRenderIndex++;

                const isSeedTrain = train.type === 'seed';
                const popupClass = isSeedTrain ? 'seed-popup' : 'nearby-train-popup';


                return `
                    <div class="${classNames}" style="top: calc(50% + ${finalYPos}px);">
                       <svg viewBox="0 0 24 24" class="train-svg" ${trainRotationStyle}>
                           <path class="train-body" d="M12 2 L2 22 L12 17 L22 22 Z" />
                       </svg>
                       <div class="train-icon-label">${train.train_no}</div>
                       <div class="train-details-on-track ${detailSideClass} ${popupClass}" data-train-no="${train.train_no}" data-start-date="${train.start_date}">
                            <div class="train-details-line-one">
                                <span class="train-subtype" style="background-color: ${color};">${train.train_sub_type || 'TRAIN'}</span>
                                <span class="train-name" title="${train.train_name || 'N/A'}">${train.train_name || 'N/A'}</span>
                            </div>
                            <div class="train-details-last-event">${verb} <strong>${full_location}</strong></div>
                            <div class="train-details-time-info">
                                <span class="delay ${delayClass}">${delayText}</span>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            
            trajectoryHTML += `
                <div class="station-row" ${rowId} style="min-height: ${rowMinHeight}px;">
                    <div class="crossing-trains-container">
                       <!-- This space is for layout, icons are on the track -->
                    </div>
                    <div class="timeline-col">
                        <div class="track-sleepers" style="${index === 0 ? 'margin-top: 18px; height: calc(100% - 18px);' : ''} ${index === trajectoryStations.length - 1 ? 'height: 18px;' : ''}"></div>
                        <div class="timeline-dot ${isCurrentStationRow ? 'current' : ''}"></div>
                        ${allTrainsHTML}
                    </div>
                    <div class="station-info-col">
                        <div class="station-name-main" style="font-size: 14px;">${station.station_name || station.station} (${stationCode})</div>
                         <!-- This container is for layout, icons are on the track -->
                        <div class="same-section-trains-container"></div>
                    </div>
                </div>
            `;
        });
        trajectoryHTML += '</div></div>';

        if (allNearbyTrains.length <= 1) {
             trajectoryHTML += '<p class="no-nearby-trains">No other nearby trains found.</p>';
        }

        container.innerHTML = trajectoryHTML;
    }


    async function showLocoPanel(data, marker) {
        // Prevent rapid opening/closing that causes glitching
        if (isPanelOpening) {
            return;
        }
        isPanelOpening = true;
        
        if (typeof window.__closeForumFeedPanel === 'function') {
            window.__closeForumFeedPanel();
        }

        if (typeof window.__closeNotificationsPanel === 'function') {
            window.__closeNotificationsPanel();
        }

        closeStationPanel(); // Close station panel if open
        if (speedFluctuationIntervalId) { clearInterval(speedFluctuationIntervalId); speedFluctuationIntervalId = null; }
        
        const isSameTrain = currentlySelectedLocoId === data.LocoNumber;

        // Immediately show the panel with loading state (only for first open)
        const panel = document.getElementById('train-panel');
        
        // Always ensure panel is visible for the selected train (prevent glitching)
        if (panel) {
            // Use requestAnimationFrame to ensure DOM is ready
            requestAnimationFrame(() => {
                panel.classList.add('visible');
                // Force the panel to stay visible for a short time to prevent glitching
                setTimeout(() => {
                    if (panel && currentlySelectedLocoId === data.LocoNumber) {
                        panel.classList.add('visible');
                    }
                }, 100);
                    // Refresh map/markers so marker event handlers remain attached and clickable.
                    try {
                        if (map && typeof map.invalidateSize === 'function') map.invalidateSize();
                        // Re-render visible markers (same as on moveend) to ensure layers are interactive
                        setTimeout(() => { try { renderVisibleMarkers(); } catch(e) { console.warn('renderVisibleMarkers failed after panel open', e); } }, 50);
                        setTimeout(() => { try { renderVisibleMarkers(); } catch(e) { console.warn('renderVisibleMarkers failed after panel open (2)', e); } }, 300);
                    } catch(e) { console.warn('map refresh after panel open failed', e); }
            });
        }

        // Set up loading states only when opening panel for a different train
        if (!isSameTrain) {
            setElementText(document.getElementById('panel-title-full'), 'Loading...');
            const warningBannerEl = document.getElementById('panel-warning-banner');
            if (warningBannerEl) {
                warningBannerEl.innerHTML = '';
                warningBannerEl.classList.remove('visible', 'is-text');
                warningBannerEl.removeAttribute('title');
            }
            const visualsContainerEl = document.getElementById('panel-visuals-container');
            if (visualsContainerEl) visualsContainerEl.style.backgroundImage = `url('https://via.placeholder.com/400x180/e9ecef/6c757d/?text=Loading...')`;
            drawStaticSpeedometer(0); // Reset speed to 0 and red signal
            
            // Reset About tab info
            setElementText(document.getElementById('status-last-location'), '-');
            setElementText(document.getElementById('status-delay'), '-');
            setElementText(document.getElementById('status-overall'), '-');
            setElementText(document.getElementById('status-next-station'), '-');
            setElementText(document.getElementById('details-train-name'), '-');
            setElementText(document.getElementById('details-start-date'), '-');
            setElementText(document.getElementById('details-train-type'), '-');
            setElementText(document.getElementById('details-from-station'), '-');
            setElementText(document.getElementById('details-to-station'), '-');
            // Also clear route summary codes/names immediately to avoid flash of previous values
            try {
                const tsc = document.getElementById('train-src-code'); if (tsc) { tsc.textContent = '-'; tsc.style.background = ''; tsc.style.color = ''; }
                const tdc = document.getElementById('train-dst-code'); if (tdc) { tdc.textContent = '-'; tdc.style.background = ''; tdc.style.color = ''; }
                const tsn = document.getElementById('train-src-name'); if (tsn) { tsn.textContent = '-'; tsn.style.color = ''; }
                const tdn = document.getElementById('train-dst-name'); if (tdn) { tdn.textContent = '-'; tdn.style.color = ''; }
            } catch (e) {}
            
            // Reset progress bar
            const progressBarEl = document.getElementById('progress-bar');
            if (progressBarEl) progressBarEl.style.width = '0%';
            setElementText(document.getElementById('progress-source'), 'SRC');
            setElementText(document.getElementById('progress-dest'), 'DEST');
            const progressBarLabelEl = document.getElementById('progress-bar-label');
            if(progressBarLabelEl) progressBarLabelEl.textContent = '';

            // Clear route and nearby tabs with loading animation
            const routeContainerEl = document.getElementById('tab-route');
            if(routeContainerEl) routeContainerEl.innerHTML = '<div class="loader" style="margin: 20px auto;"></div>';
            const nearbyContainerEl = document.getElementById('tab-details');
            if(nearbyContainerEl) nearbyContainerEl.innerHTML = '<div class="loader" style="margin: 20px auto;"></div>';
        }

        // If the panel is already visible with a different train, animate the transition
        try {
            const panelNow = document.getElementById('train-panel');
            if (panelNow && panelNow.classList.contains('visible') && !isSameTrain && panelNow.dataset.trainNo && panelNow.dataset.trainNo !== String(data.Train_no)) {
                // Play replace-out animation
                panelNow.classList.add('panel-replace-out');
                // After animation, remove the class and let the normal flow update content
                await new Promise(resolve => setTimeout(resolve, 320));
                panelNow.classList.remove('panel-replace-out');
                // briefly ensure panel is in replace-in state so the content update animates
                panelNow.classList.add('panel-replace-in');
                // clear the replace-in class after animation completes
                setTimeout(() => { try { panelNow.classList.remove('panel-replace-in'); } catch(e) {} }, 420);

                // --- START: Immediate UI Reset when switching trains ---
                // Reset title and warning
                setElementText(document.getElementById('panel-title-full'), 'Loading...');
                // Reset visuals and speed
                const visualsContainerEl = document.getElementById('panel-visuals-container');
                if (visualsContainerEl) visualsContainerEl.style.backgroundImage = `url('https://via.placeholder.com/400x180/e9ecef/6c757d/?text=Loading...')`;
                drawStaticSpeedometer(0); // Reset speed to 0 and red signal
                // Reset About tab info
                setElementText(document.getElementById('status-last-location'), '-');
                setElementText(document.getElementById('status-delay'), '-');
                setElementText(document.getElementById('status-overall'), '-');
                setElementText(document.getElementById('status-next-station'), '-');
                setElementText(document.getElementById('details-train-name'), '-');
                setElementText(document.getElementById('details-start-date'), '-');
                setElementText(document.getElementById('details-train-type'), '-');
                setElementText(document.getElementById('details-from-station'), '-');
                setElementText(document.getElementById('details-to-station'), '-');
                // Also clear route summary codes/names immediately during replace
                try {
                    const tsc = document.getElementById('train-src-code'); if (tsc) { tsc.textContent = '-'; tsc.style.background = ''; tsc.style.color = ''; }
                    const tdc = document.getElementById('train-dst-code'); if (tdc) { tdc.textContent = '-'; tdc.style.background = ''; tdc.style.color = ''; }
                    const tsn = document.getElementById('train-src-name'); if (tsn) { tsn.textContent = '-'; tsn.style.color = ''; }
                    const tdn = document.getElementById('train-dst-name'); if (tdn) { tdn.textContent = '-'; tdn.style.color = ''; }
                } catch (e) {}
                // Reset progress bar
                const progressBarEl = document.getElementById('progress-bar');
                if (progressBarEl) progressBarEl.style.width = '0%';
                setElementText(document.getElementById('progress-source'), 'SRC');
                setElementText(document.getElementById('progress-dest'), 'DEST');
                const progressBarLabelEl = document.getElementById('progress-bar-label');
                if(progressBarLabelEl) progressBarLabelEl.textContent = '';
                // Clear route and nearby tabs (will show loader later)
                const routeContainerEl = document.getElementById('tab-route');
                if(routeContainerEl) routeContainerEl.innerHTML = '';
                const nearbyContainerEl = document.getElementById('tab-details');
                if(nearbyContainerEl) nearbyContainerEl.innerHTML = '';
                // --- END: Immediate UI Reset ---
            }
        } catch(e) {}
        
        // --- Reset tabs to default (Status tab) only on NEW train click ---
        if (!isSameTrain) {
            const tabButtons = document.querySelectorAll('#train-panel .tab-button');
            const tabPanes = document.querySelectorAll('#train-panel .tab-pane');
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabPanes.forEach(pane => pane.classList.remove('active'));

            const statusButton = document.querySelector('#train-panel .tab-button[data-tab="status"]');
            const statusPane = document.getElementById('tab-status');
            if (statusButton) statusButton.classList.add('active');
            if (statusPane) statusPane.classList.add('active');
        }
        
        currentlySelectedLocoId = data.LocoNumber;
        
        // Set panel dataset early to prevent unwanted replace animations
        if (panel) {
            panel.dataset.trainNo = data.Train_no || '';
            panel.dataset.startDate = convertShortDateToYYYYMMDD(data.Start_date) || '';
            panel.dataset.nearbyLoaded = 'false';
        }
        
        const routeContainer = document.getElementById('tab-route');
        const nearbyContainer = document.getElementById('tab-details');

        // Persist train context on the panel DOM element early so async responses
        // (like nearby/profile) can check whether their data still applies to the
        // currently selected train before updating the UI. Also mark nearby as not yet loaded.
        try {
            if (panel) {
                // Dataset already set above
                // When switching to a different train, clear any user-scroll lock so
                // auto-scroll can run for the newly opened train panel. If the user
                // intentionally scrolls, the scroll listener will set this back to 'true'.
                if (!isSameTrain) {
                    panel.dataset.userScrolled = 'false';
                    // Disable persistent route auto-scroll for new train
                    delete panel.dataset.routeAutoScrollEnabled;
                    // Allow the very next auto-scroll to run for this freshly opened train
                    // even if userScrolled had been true earlier.
                    panel.dataset.forceAutoScroll = 'true';
                    setTimeout(() => { try { delete panel.dataset.forceAutoScroll; } catch (e) {} }, 1500);
                }
            }
        } catch (e) {}
        
        if (!isSameTrain && routeContainer) {
            // Reset scroll position to top so subsequent auto-scroll calculations
            // start from a consistent baseline.
            try { routeContainer.scrollTop = 0; } catch (e) {}
        }

        // Clear any nearby-last-location cached value and UI when switching trains so
        // the previous train's nearby location doesn't briefly appear.
        if (!isSameTrain) {
            try {
                nearbyLastLocationText = null;
            } catch (e) {}
            // Clear status elements that might show the nearby badge/text
            try {
                const statusEl = document.getElementById('status-last-location');
                if (statusEl) {
                    // Replace with a minimal placeholder so UI doesn't show previous train info
                    statusEl.textContent = '-';
                }
                const overallEl = document.getElementById('status-overall');
                if (overallEl) overallEl.textContent = '';
            } catch (e) {}
        }

        // --- Fetch both Profile and Nearby in parallel, then render deterministically ---
        if (data.Train_no && data.Start_date) {
            const formattedDate = formatDate(data.Start_date);
            const profileApiKey = `profile_${data.Train_no}_${formattedDate}`;

            // --- SAVE SCROLL POSITION ---
            let outerScrollContainer = null;
            let prevOuterScrollTop = null;
            if (isSameTrain) {
                try {
                    const panel = document.getElementById('train-panel');
                    outerScrollContainer = panel?.querySelector('.panel-tab-content');
                    if(outerScrollContainer) prevOuterScrollTop = outerScrollContainer.scrollTop;
                } catch(e) { console.warn('Could not save scroll position', e); }
            }

            // Show loaders
            if (!isSameTrain && routeContainer) routeContainer.innerHTML = '<div class="loader" style="margin: 20px auto;"></div>';
            if (!isSameTrain && nearbyContainer) {
                nearbyContainer.innerHTML = '<div class="loader blinking" style="margin: 20px auto;"></div>';
                try { nearbyContainer.scrollTop = 0; } catch (e) {}
            }

            // Prepare fetch promises
            const cachedProfileData = getCachedData(profileApiKey);
            const profilePromise = cachedProfileData ? Promise.resolve({ ok: true, fromCache: true, data: cachedProfileData }) : fetch(`fetch_traininfo.php?trainNo=${data.Train_no}&start_date=${formattedDate}`).then(r => r.json()).then(d => ({ ok: true, fromCache: false, data: d })).catch(err => ({ ok: false, err }));

            const nearbyApiDate = convertShortDateToYYYYMMDD(data.Start_date);
            const nearbyPromise = nearbyApiDate ? fetch(`fetch_nearby.php?train_no=${data.Train_no}&date=${nearbyApiDate}`).then(r => r.json()).then(d => ({ ok: true, data: d })).catch(err => ({ ok: false, err })) : Promise.resolve({ ok: false, err: 'no-date' });

            // Wait for both to settle (but do not block the UI thread). We intentionally
            // use allSettled->then to avoid unhandled rejections and to remain robust.
            const [profileRes, nearbyRes] = await Promise.all([profilePromise, nearbyPromise]);

            // If panel has changed, abort applying results
            try {
                const panelNow = document.getElementById('train-panel');
                if (panelNow && panelNow.dataset.trainNo && panelNow.dataset.trainNo !== String(data.Train_no)) {
                    // user selected another train while we were waiting
                    return;
                }
            } catch (e) {}
            
            // Process profile result
            if (profileRes && profileRes.ok && profileRes.data) {
                try {
                    if (!profileRes.fromCache) setCachedData(profileApiKey, profileRes.data);
                } catch (e) {}
                renderRouteData(profileRes.data, nearbyRes && nearbyRes.ok ? nearbyRes.data : null);
                
                // Auto-scroll to current station if route tab is active and auto-scroll is enabled
                try {
                    const panelEl = document.getElementById('train-panel');
                    const activeTab = document.querySelector('.tab-button.active');
                    if (panelEl && activeTab && activeTab.getAttribute('data-tab') === 'route' && 
                        (panelEl.dataset.routeAutoScrollEnabled === 'true' || panelEl.dataset.forceAutoScroll === 'true')) {
                        const scrollContainer = panelEl.querySelector('.panel-tab-content');
                        const currentStationElement = document.getElementById('current-station-row');
                        if (scrollContainer && currentStationElement) {
                            const containerRect = scrollContainer.getBoundingClientRect();
                            const elementRect = currentStationElement.getBoundingClientRect();
                            const offset = elementRect.top - containerRect.top;
                            const desiredScrollTop = scrollContainer.scrollTop + offset - (containerRect.height / 2) + (elementRect.height / 2);
                            
                            // Mark as programmatic scroll
                            panelEl.dataset.programmaticScroll = 'true';
                            setTimeout(() => { try { delete panelEl.dataset.programmaticScroll; } catch (e) {} }, 1000);
                            
                            scrollContainer.scrollTo({ top: desiredScrollTop, behavior: 'smooth' });
                        }
                    }
                } catch (e) {}
            } else {
                if (routeContainer && !isSameTrain) routeContainer.innerHTML = '<p style="text-align:center; padding: 15px;">Could not load route details.</p>';
            }

            // Process nearby result
            if (nearbyRes && nearbyRes.ok && nearbyRes.data) {
                // Ensure we still belong to the same panel before rendering
                try {
                    const panelCheck = document.getElementById('train-panel');
                    if (panelCheck && panelCheck.dataset.trainNo && panelCheck.dataset.trainNo !== String(data.Train_no)) {
                        return; // stale
                    }
                } catch (e) {}

                renderNearbyTrains(nearbyRes.data, data.Train_no, nearbyApiDate);
                // Update delay text if available
                if (nearbyRes.data && nearbyRes.data.ok && nearbyRes.data.seed) {
                    const delayInMinutes = parseInt(nearbyRes.data.seed.delay, 10);
                    const formattedDelay = formatDelay(delayInMinutes);
                    const delayElement = document.getElementById('status-delay');
                    setElementText(delayElement, formattedDelay);
                    if (delayElement) {
                        delayElement.classList.remove('delayed', 'ontime');
                        if (!isNaN(delayInMinutes)) {
                            if (delayInMinutes > 0) delayElement.classList.add('delayed'); else delayElement.classList.add('ontime');
                        }
                    }
                }
            } else {
                if (nearbyContainer && !isSameTrain) nearbyContainer.innerHTML = '<p class="no-nearby-trains">Nearby train data is not available.</p>';
            }

            // --- Fetch Train Master (public metadata) ---
            try {
                const trainNoForMaster = data.Train_no || null;
                if (trainNoForMaster) {
                    const tmCacheKey = `trainmaster_${trainNoForMaster}`;
                    const cachedTm = getCachedData(tmCacheKey);
                    if (cachedTm) {
                        renderTrainMaster(cachedTm);
                    } else {
                        fetch(`fetch_trainmaster.php?train_no=${encodeURIComponent(trainNoForMaster)}`)
                            .then(r => r.ok ? r.json() : Promise.reject(r))
                            .then(tmData => {
                                try { setCachedData(tmCacheKey, tmData); } catch (e) {}
                                renderTrainMaster(tmData);
                            })
                            .catch(err => {
                                console.warn('Failed to fetch train master:', err);
                                // leave defaults in UI
                            });
                    }
                }
            } catch (e) { console.warn('Train master fetch failed', e); }

            // --- RESTORE SCROLL POSITION ---
            if (isSameTrain && outerScrollContainer && prevOuterScrollTop !== null) {
                requestAnimationFrame(() => {
                    if(outerScrollContainer) outerScrollContainer.scrollTop = prevOuterScrollTop;
                });
            }
        } else {
            if (routeContainer) routeContainer.innerHTML = '<p style="text-align:center; padding: 15px;">Route details are not available.</p>';
            if (nearbyContainer) nearbyContainer.innerHTML = '<p class="no-nearby-trains">Nearby train data is not available.</p>';
        }


        // --- Fetch and Render Fan Messages (with Caching) ---
        const fanMessageBar = document.getElementById('fan-message-bar');
        const tickerText = document.getElementById('ticker-text');
        if(fanMessageBar) fanMessageBar.classList.remove('visible');
        if(tickerText) tickerText.innerHTML = '';

        const trainNoForFanApi = data.Train_no || null;
        const locoNoForFanApi = data.LocoNumber || null;
        const fanApiKey = `fan_${trainNoForFanApi}_${locoNoForFanApi}`;
        
        const renderFanMessages = (messageData) => {
            if (messageData && messageData.ok && messageData.count > 0 && messageData.data) {
                const messages = messageData.data.map(item => {
                    const parts = [];
                    const messageText = (item.message || '').replace(/\n/g, ' ').trim();
                    const liveryText = (item.livery || '').trim();
                    if (messageText) parts.push(messageText);
                    if (liveryText) parts.push(liveryText);
                    return parts.join(' • ');
                }).filter(text => text.length > 0).join(' • ');
                
                if (messages && tickerText && fanMessageBar) {
                    tickerText.textContent = messages;
                    fanMessageBar.classList.add('visible');
                }
            }
        };

        const cachedFanData = getCachedData(fanApiKey);
        if (cachedFanData) {
            renderFanMessages(cachedFanData);
        } else if (trainNoForFanApi || locoNoForFanApi) {
            fetch('./fetch_fan_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ train: trainNoForFanApi, loco: locoNoForFanApi })
            })
            .then(response => response.json())
            .then(messageData => {
                setCachedData(fanApiKey, messageData);
                renderFanMessages(messageData);
            })
            .catch(error => console.error('Failed to fetch fan message:', error));
        }

        // Helper: render Train Master public metadata into the About section
        function renderTrainMaster(tmData) {
            try {
                console.debug('renderTrainMaster called with tmData:', tmData);
                if (!tmData || !tmData.ok || !tmData.data || !Array.isArray(tmData.data) || tmData.data.length === 0) {
                    // clear or leave as-is
                    console.debug('renderTrainMaster: tmData missing or empty');
                    return;
                }
                const rec = tmData.data[0] || {};
                setElementText(document.getElementById('tm-owning-rly'), rec.OWNING_RLY || rec.TRAIN_OWNING_DIVISION || '-');
                setElementText(document.getElementById('tm-total-coaches'), rec.TOTAL_COACHES != null ? String(rec.TOTAL_COACHES) : '-');
                setElementText(document.getElementById('tm-rake-type'), rec.RAKE_TYPE || rec.TRAIN_CONSIST_COACH_TYPE || '-');
                setElementText(document.getElementById('tm-days-of-run'), rec.DAYS_OF_RUN || rec.DAYS_OF_RUN || '-');
                setElementText(document.getElementById('tm-total-distance'), rec.TOTAL_TRAVEL_DISTANCE != null ? `${rec.TOTAL_TRAVEL_DISTANCE} km` : '-');
                setElementText(document.getElementById('tm-average-speed'), rec.TRAIN_AVERAGE_SPEED != null ? `${rec.TRAIN_AVERAGE_SPEED} km/h` : '-');
                const src = rec.TRAIN_SRC || rec.TRAIN_DEP_TIME_SRC ? `${rec.TRAIN_SRC || '-'} · ${rec.TRAIN_DEP_TIME_SRC || '-'}` : '-';
                const dst = rec.TRAIN_DSTN || rec.TRAIN_ARR_TIME_DSTN ? `${rec.TRAIN_DSTN || '-'} · ${rec.TRAIN_ARR_TIME_DSTN || '-'}` : '-';
                setElementText(document.getElementById('tm-src-dep'), src);
                setElementText(document.getElementById('tm-dst-arr'), dst);
                const validity = (rec.TRAIN_VALID_FROM || '-') + ' → ' + (rec.TRAIN_VALID_TO || '-');
                setElementText(document.getElementById('tm-validity'), validity);
                // Also populate route summary (codes and names) from train master
                try {
                    // Be permissive: try many possible key names including lowercase and alternate fields
                    const srcCode = rec.TRAIN_SRC || rec.SOURCE || rec.TRAIN_SRC_CODE || rec.source || rec.train_src || rec.src || '-';
                    const dstCode = rec.TRAIN_DSTN || rec.DESTINATION || rec.TRAIN_DSTN_CODE || rec.destination || rec.train_dstn || rec.dst || '-';
                    const srcName = rec.TRAIN_SRC_NAME || rec.TRAIN_SRC_STATION_NAME || rec.TRAIN_SRC_FULL || rec.SOURCE_NAME || rec.source_name || rec.src_name || rec.train_src_name || '-';
                    const dstName = rec.TRAIN_DSTN_NAME || rec.TRAIN_DSTN_STATION_NAME || rec.TRAIN_DSTN_FULL || rec.DESTINATION_NAME || rec.destination_name || rec.dst_name || rec.train_dstn_name || '-';
                    // Load / Rake / Coaches fields
                    const normalLoad = rec.NORMAL_LOAD || rec['NORMAL_LOAD'] || rec.normal_load || rec.normalLoad || '-';
                    const rakeType = rec.RAKE_TYPE || rec.TRAIN_CONSIST_COACH_TYPE || rec.rake_type || rec.rakeType || '-';
                    const coaches = rec.TOTAL_COACHES != null ? String(rec.TOTAL_COACHES) : (rec.total_coaches != null ? String(rec.total_coaches) : '-');
                    console.debug('renderTrainMaster: tm fields', { normalLoad, rakeType, coaches });
                    console.debug('renderTrainMaster: resolved route fields', { srcCode, dstCode, srcName, dstName });
                    setElementText(document.getElementById('train-src-code'), srcCode);
                    setElementText(document.getElementById('train-dst-code'), dstCode);
                    setElementText(document.getElementById('train-src-name'), srcName);
                    setElementText(document.getElementById('train-dst-name'), dstName);
                    // Populate combined rake/coaches in the train master block (exclude NORMAL_LOAD)
                    try {
                        const loadRakeEl = document.getElementById('tm-load-rake');
                        if (loadRakeEl) {
                            const parts = [];
                            if (rakeType && rakeType !== '-') parts.push(String(rakeType));
                            if (coaches && coaches !== '-') parts.push(`${coaches} coaches`);
                            loadRakeEl.textContent = parts.length ? parts.join(' · ') : '-';
                        }
                    } catch (e) { console.warn('Failed to populate tm-load-rake', e); }
                } catch (e) { console.warn('Could not populate route summary from train master', e); }
            } catch (e) { console.warn('renderTrainMaster error', e); }
        }

        // --- Populate Other Panel Details ---
        const fullTitle = `${data.Train_no || ''} ${data.TRAIN_NAME || 'Train Details'}`.trim();
        setElementText(document.getElementById('panel-title-full'), fullTitle);
        document.title = `${fullTitle} | Live Running Status | RailRadar`;

        const warningBanner = document.getElementById('panel-warning-banner');
        if (warningBanner) {
            const isWrongLoco = data['wrong loco'] === 'yes';
            const isNonGps = data['Non-gps'] === 'Yes';
            
            // Reset banner first
            warningBanner.innerHTML = '';
            warningBanner.classList.remove('visible', 'is-text');
            warningBanner.removeAttribute('title');

            if (isNonGps) {
                warningBanner.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20.94,20.65L20.65,20.94L3,3.27L3.27,3L20.94,20.65M12,14.27C12,14.27 12,14.27 12,14.27C10.74,14.27 9.73,13.26 9.73,12C9.73,11.1 10.21,10.3 10.91,9.89L14.11,13.09C13.7,13.79 12.9,14.27 12,14.27M12,10.27C12,10.27 12,10.27 12,10.27C12.9,10.27 13.7,10.75 14.11,11.45L12.54,9.88C12.38,9.79 12.19,9.73 12,9.73C10.74,9.73 9.73,10.74 9.73,12C9.73,12.19 9.79,12.38 9.88,12.54L11.45,14.11C10.75,13.7 10.27,12.9 10.27,12C10.27,11.04 11.04,10.27 12,10.27M12,3C16.97,3 21,7.03 21,12C21,14.08 20.25,16 19.03,17.43L17.59,16C18.45,14.9 19,13.5 19,12C19,8.13 15.87,5 12,5C10.5,5 9.1,5.55 8,6.41L6.57,4.97C7.94,3.75 9.89,3 12,3M4.97,6.57L6.41,8C5.55,9.1 5,10.5 5,12C5,15.87 8.13,19 12,19C13.5,19 14.9,18.45 16,17.59L17.43,19.03C16,20.25 14.08,21 12,21C7.03,21 3,16.97 3,12C3,9.89 3.75,7.94 4.97,6.57Z" /></svg>`;
                warningBanner.title = 'Non-GPS Location';
                warningBanner.classList.add('visible');
            } else if (isWrongLoco) {
                warningBanner.textContent = 'Wrong Loco';
                warningBanner.title = 'Wrong Loco Reported';
                warningBanner.classList.add('visible', 'is-text');
            }
        }

        const trainColor = getTrainColor(data.TRAIN_SUB_TYPE);
        document.querySelector('.panel-title-bar').style.backgroundColor = trainColor;
        document.querySelector('.panel-title-bar').style.background = `linear-gradient(135deg, ${trainColor}, ${newShade(trainColor, -30)})`;

        // Apply marker color to the route summary (source/destination) containers
        try {
            const routeSrcEl = document.getElementById('train-src-code');
            const routeDstEl = document.getElementById('train-dst-code');
            const routeNamesEls = document.querySelectorAll('#route-summary .route-names > div');
            const routeGrad = `linear-gradient(135deg, ${trainColor}, ${newShade(trainColor, -20)})`;
            if (routeSrcEl) {
                routeSrcEl.style.background = routeGrad;
                routeSrcEl.style.color = '#000000';
                routeSrcEl.style.border = 'none';
            }
            if (routeDstEl) {
                routeDstEl.style.background = routeGrad;
                routeDstEl.style.color = '#000000';
                routeDstEl.style.border = 'none';
            }
            if (routeNamesEls && routeNamesEls.length) {
                routeNamesEls.forEach(el => {
                    // station names: use black text for consistency
                    el.style.color = '#000000';
                });
            }
        } catch (e) { console.warn('Failed to apply route summary color', e); }

        // Also style the train-master load/rake element with the train color for visual parity
        try {
            const loadRakeEl = document.getElementById('tm-load-rake');
            if (loadRakeEl) {
                loadRakeEl.style.background = `linear-gradient(135deg, ${trainColor}, ${newShade(trainColor, -20)})`;
                loadRakeEl.style.color = '#000000';
                loadRakeEl.style.border = 'none';
            }
        } catch (e) { console.warn('Failed to apply color to tm-load-rake', e); }

        if (fanMessageBar) fanMessageBar.style.color = trainColor;
        
        const visualsContainer = document.getElementById('panel-visuals-container');
        const trainNo = isValid(data.Train_no) ? data.Train_no : null;

    // Persist train color for minimized panel
    try { document.getElementById('train-panel').dataset.trainColor = trainColor; } catch(e) {}

        if (marker && !isSameTrain) { // Only fetch image if it's a new marker click
            visualsContainer.style.backgroundImage = `url('https://via.placeholder.com/400x180/e9ecef/6c757d/?text=Loading...')`;
            if (trainNo) {
                fetch(`https://railjournal.in/gallery/random_image.php/${trainNo}`)
                    .then(response => response.ok ? response.json() : Promise.reject(response))
                    .then(imageData => {
                        if (imageData && imageData.url) {
                            const fullImageUrl = `https://railjournal.in${imageData.url.replace(/\\/g, '')}`;
                            visualsContainer.style.backgroundImage = `url('${fullImageUrl}')`;
                        } else {
                             visualsContainer.style.backgroundImage = `url('https://via.placeholder.com/400x180/e9ecef/6c757d/?text=No+Image')`;
                        }
                    })
                    .catch(error => {
                        console.error('Failed to fetch image:', error);
                        visualsContainer.style.backgroundImage = `url('https://via.placeholder.com/400x180/e9ecef/6c757d/?text=Error')`;
                    });
            } else {
                visualsContainer.style.backgroundImage = `url('https://via.placeholder.com/400x180/e9ecef/6c757d/?text=No+Train')`;
            }
        }
        
        const speedometerSection = document.querySelector('.speedometer-section');
        if (data.Speed === "NA") {
            if (speedometerSection) speedometerSection.style.display = 'none';
            currentBaseSpeed = 0;
        } else {
            if (speedometerSection) speedometerSection.style.display = 'flex';
            currentBaseSpeed = parseFloat(data.Speed) || 0;
        }
        fluctuateAndDraw();
        speedFluctuationIntervalId = setInterval(fluctuateAndDraw, 1000);
        
        setElementText(document.getElementById('details-train-name'), data.TRAIN_NAME);
        setElementText(document.getElementById('details-start-date'), data.Start_date);
        setElementText(document.getElementById('details-train-type'), data.TRAIN_SUB_TYPE);

        setElementText(document.getElementById('modal-loco-number'), data.LocoNumber);
        setElementText(document.getElementById('modal-loco-type'), data.Type);
        setElementText(document.getElementById('modal-loco-shed'), data.Base_shed);
        setElementText(document.getElementById('modal-loco-railway'), data.Owning_rly);
        
                // Store train context on the panel DOM element so other handlers (like Share) can use it
                try {
                        panel.dataset.trainNo = trainNo || '';
                        panel.dataset.startDate = convertShortDateToYYYYMMDD(data.Start_date) || '';
                } catch (e) {
                        // ignore if dataset cannot be set
                        console.warn('Could not persist train context on panel', e);
                }

                if (!panel.classList.contains('visible')) {
                    panel.classList.add('visible');
                }
    }
    
    function calculateBearing(lat1, lon1, lat2, lon2) {
        const toRadians = (deg) => deg * Math.PI / 180;
        const toDegrees = (rad) => rad * 180 / Math.PI;
        const y = Math.sin(toRadians(lon2 - lon1)) * Math.cos(toRadians(lat2));
        const x = Math.cos(toRadians(lat1)) * Math.sin(toRadians(lat2)) -
                  Math.sin(toRadians(lat1)) * Math.cos(toRadians(lat2)) * Math.cos(toRadians(lon2 - lon1));
        let brng = toDegrees(Math.atan2(y, x));
        return (brng + 360) % 360;
    }
    
    // Helper function to create darker shades for gradients
    function newShade(hexColor, magnitude) {
        hexColor = hexColor.replace(`#`, ``);
        if (hexColor.length === 6) {
            const decimalColor = parseInt(hexColor, 16);
            let r = (decimalColor >> 16) + magnitude;
            r > 255 && (r = 255);
            r < 0 && (r = 0);
            let g = (decimalColor & 0x0000ff) + magnitude;
            g > 255 && (g = 255);
            g < 0 && (g = 0);
            let b = ((decimalColor >> 8) & 0x00ff) + magnitude;
            b > 255 && (b = 255);
            b < 0 && (b = 0);
            return `#${(g | (b << 8) | (r << 16)).toString(16)}`;
        } else {
            return hexColor;
        }
    }

    function createAllMarkers(trainData) {
        // Group trains by location to handle overlaps
        const locationGroups = new Map();
        trainData.forEach(train => {
            const lat = parseFloat(train.latitude);
            const lon = parseFloat(train.longitude);
            if (isNaN(lat) || isNaN(lon)) return;

            // Group by coordinates with 5 decimal places precision
            const key = `${lat.toFixed(5)},${lon.toFixed(5)}`;
            if (!locationGroups.has(key)) {
                locationGroups.set(key, []);
            }
            locationGroups.get(key).push(train);
        });

        allMarkers.length = 0;

        // Iterate through each group of trains
        locationGroups.forEach(group => {
            const groupSize = group.length;
            const isOverlapping = groupSize > 1;

            group.forEach((train, index) => {
                let lat = parseFloat(train.latitude);
                let lon = parseFloat(train.longitude);

                // If multiple trains are at the same location, apply a small horizontal offset
                if (isOverlapping) {
                    const offsetDistance = 0.00012; // Small degree offset
                    const totalWidth = (groupSize - 1) * offsetDistance;
                    lon += (index * offsetDistance) - (totalWidth / 2);
                }

                const prevLat = parseFloat(train.prev_lat);
                const prevLon = parseFloat(train.prev_lan);
                let bearing = 0;
                if (!isNaN(prevLat) && !isNaN(prevLon) && (prevLat !== lat || prevLon !== lon)) {
                    bearing = calculateBearing(prevLat, prevLon, lat, lon);
                }

                const trainColor = getTrainColor(train.TRAIN_SUB_TYPE);
                const encodedColor = encodeURIComponent(trainColor);
                const trainIconUrl = `data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='${encodedColor}' stroke='%23000000' stroke-width='1'%3e%3cpath d='M12 2 L2 22 L12 17 L22 22 Z' /%3e%3c/svg%3e`;


                const rotatedIcon = L.divIcon({
                    html: `<img src="${trainIconUrl}" class="train-icon-image" style="transform: rotate(${bearing}deg);">`,
                    className: 'leaflet-div-icon-transparent',
                    iconSize: [24, 24],
                    iconAnchor: [12, 12]
                });

                const marker = L.marker([lat, lon], {
                    icon: rotatedIcon
                });
                
                marker.trainData = train;

                marker.on('click', () => showLocoPanel(train, marker));
                
                allMarkers.push(marker);
            });
        });
        
        renderVisibleMarkers();
    }

    function renderVisibleMarkers() {
        // If we're following a train, keep other markers hidden
        if (isFollowing) {
            individualMarkersLayerGroup.clearLayers();
            return;
        }
        individualMarkersLayerGroup.clearLayers();
        const bounds = map.getBounds();
        
        const visibleMarkers = allMarkers
            .filter(marker => bounds.contains(marker.getLatLng()))
            .slice(0, 185);

        visibleMarkers.forEach(marker => {
            // Set correct opacity based on current filters before adding to layer
            if (filtersApplied) {
                const trainData = marker.trainData;
                if (trainData && trainData.TRAIN_SUB_TYPE) {
                    const trainTypes = trainData.TRAIN_SUB_TYPE.split(',').map(t => t.trim());
                    let shouldShow = false;
                    for (const type of trainTypes) {
                        if (activeFilters.has(type)) {
                            shouldShow = true;
                            break;
                        }
                    }
                    marker.setOpacity(shouldShow ? 1 : 0);
                } else {
                    // Only show trains with null TRAIN_SUB_TYPE when filters are applied AND all filters are selected
                    const allFiltersSelected = document.querySelectorAll('.filter-type:checked').length === document.querySelectorAll('.filter-type').length;
                    marker.setOpacity(allFiltersSelected ? 1 : 0);
                }
            } else {
                // When no filters applied, show all trains except null TRAIN_SUB_TYPE
                const trainData = marker.trainData;
                if (!trainData || !trainData.TRAIN_SUB_TYPE) {
                    marker.setOpacity(0); // Hide null TRAIN_SUB_TYPE trains
                } else {
                    marker.setOpacity(1);
                }
            }
            individualMarkersLayerGroup.addLayer(marker);
        });
    }
    async function fetchNearbyData() {
        // Only refresh nearby data if a train panel is currently open
        const panel = document.getElementById('train-panel');
        if (!panel || !panel.classList.contains('visible') || !panel.dataset.trainNo) {
            return; // No panel open or no train selected
        }

        const trainNo = panel.dataset.trainNo;
        const startDate = panel.dataset.startDate;

        if (!trainNo || !startDate) {
            return; // Missing required data
        }

        try {
            const nearbyApiDate = startDate;
            const response = await fetch(`fetch_nearby.php?train_no=${trainNo}&date=${nearbyApiDate}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const nearbyData = await response.json();

            // Check if panel is still showing the same train before updating
            const currentPanel = document.getElementById('train-panel');
            if (currentPanel && currentPanel.dataset.trainNo === trainNo && currentPanel.dataset.startDate === startDate) {
                renderNearbyTrains(nearbyData, trainNo, nearbyApiDate);
            }
        } catch (error) {
            console.error("Failed to refresh nearby data:", error);
        }
    }

    // Placeholder; real implementation assigned after filters initialize
    let updateMarkerVisibility = function() {};

    async function fetchData() {
        const clockElement = document.getElementById('clock');
        if (clockElement) clockElement.classList.add('clock-refreshing');
        try {
            const response = await fetch('fetch_new.php');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();
            if (result.success && Array.isArray(result.data)) {
                locoData = result.data;
                createAllMarkers(result.data);
                
                // Apply current filters to newly loaded markers
                updateMarkerVisibility();

                if (currentlySelectedLocoId) {
                    const updatedData = locoData.find(train => train.LocoNumber === currentlySelectedLocoId);
                    if (updatedData) {
                        // Only reopen panel if it's not already open for this train
                        const panel = document.getElementById('train-panel');
                        if (!panel || !panel.classList.contains('visible') || panel.dataset.trainNo !== String(updatedData.Train_no)) {
                            showLocoPanel(updatedData, null); 
                        }
                    } else {
                        closeTrainPanel();
                    }
                }
            }
        } catch (error) {
            console.error("Failed to fetch train data:", error);
        } finally {
            setTimeout(() => {
                if (clockElement) clockElement.classList.remove('clock-refreshing');
            }, 500);
        }
    }

    async function fetchAndPlotMajorStations() {
        try {
            const response = await fetch('fetch_major_stn.php');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();
            if (result.ok && Array.isArray(result.rows)) {
                stationMarkers.length = 0;
                stationMarkersLayerGroup.clearLayers();
                result.rows.forEach(station => {
                    const lat = parseFloat(station.lat);
                    const lon = parseFloat(station.lon);

                    if (!isNaN(lat) && !isNaN(lon)) {
                        const stationMarker = L.circleMarker([lat, lon], {
                            radius: 4,
                            color: 'rgba(0, 0, 0, 0.6)',
                            fillColor: 'rgba(108, 117, 125, 0.7)',
                            fillOpacity: 0.7,
                            weight: 1
                        });
                        
                        stationMarker.on('click', () => {
                            showStationPanel(station.Code, station.Name);
                        });

                        stationMarker.bindTooltip(`${station.Name} (${station.Code})`, {
                            direction: 'right',
                            offset: [8, 0],
                            interactive: true,
                            className: 'station-tooltip'
                        });

                        stationMarker.on('tooltipopen', function(e) {
                            const tooltipEl = e.tooltip.getElement();
                            if (tooltipEl && !tooltipEl.classList.contains('click-handler-added')) {
                                tooltipEl.addEventListener('click', () => {
                                    showStationPanel(station.Code, station.Name);
                                });
                                tooltipEl.classList.add('click-handler-added');
                            }
                        });
                        
                        stationMarkersLayerGroup.addLayer(stationMarker);
                        stationMarkers.push(stationMarker);
                    }
                });
                updateStationLabels();
            }
        } catch (error) {
            console.error("Failed to fetch major stations data:", error);
        }
    }

    function updateStationLabels() {
        const bounds = map.getBounds();
        const visibleStations = stationMarkers.filter(marker => {
            return bounds.contains(marker.getLatLng());
        });

        // First, close tooltips for stations that are no longer visible
        const visibleSet = new Set(visibleStations);
        stationMarkers.forEach(marker => {
            if (!visibleSet.has(marker) && marker.isTooltipOpen()) {
                marker.closeTooltip();
            }
        });

        // Then, decide whether to open or close tooltips for visible stations
        if (visibleStations.length > 0 && visibleStations.length <= 3) {
            visibleStations.forEach(marker => {
                if (!marker.isTooltipOpen()) {
                    marker.openTooltip();
                }
            });
        } else {
            visibleStations.forEach(marker => {
                if (marker.isTooltipOpen()) {
                    marker.closeTooltip();
                }
            });
        }
        
        // Clear the opening flag after a delay to allow animations to complete
        setTimeout(() => { isPanelOpening = false; }, 500);
    }

    function closeTrainPanel() {
        const panel = document.getElementById('train-panel');
        if(speedFluctuationIntervalId) clearInterval(speedFluctuationIntervalId);
        speedFluctuationIntervalId = null;
        panel.classList.remove('visible');
        currentlySelectedLocoId = null;
        isPanelOpening = false; // Clear opening flag
        document.title = 'RailRadar: Live Train Running Status, Where is My Train';
    }

    function closeAnalyticsPanel() {
        document.getElementById('analytics-panel')?.classList.remove('visible');
        document.getElementById('analytics-icon')?.classList.remove('active');
    }

    function closeStationPanel() {
        const panel = document.getElementById('station-panel');
        if (panel) {
            panel.classList.remove('visible');
        }
    }

    async function showStationPanel(stationCode, stationName) {
        if (typeof window.__closeForumFeedPanel === 'function') {
            window.__closeForumFeedPanel();
        }

        if (typeof window.__closeNotificationsPanel === 'function') {
            window.__closeNotificationsPanel();
        }

        closeTrainPanel();

        const panel = document.getElementById('station-panel');
        const titleElement = document.getElementById('station-panel-title');
        const contentElement = document.getElementById('station-board-content');

        if (!panel || !titleElement || !contentElement) {
            console.error('Station panel elements not found');
            return;
        }

        titleElement.textContent = `Live Board: ${stationName} (${stationCode})`;
        contentElement.innerHTML = '<div class="loader" style="margin: 20px auto;"></div>';
        panel.classList.add('visible');

        try {
            const response = await fetch(`./fetch_trains_at_stn.php??stn=${stationCode}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            renderStationBoard(data);
        } catch (error) {
            console.error('Failed to fetch station board data:', error);
            if (contentElement) {
                contentElement.innerHTML = `<p style="text-align:center; padding: 15px;">Could not load live data for this station.</p>`;
            }
        }
    }

    function parseDelayString(delayString) {
        if (!delayString || typeof delayString !== 'string') return 0;
        if (delayString.toLowerCase().includes('on time')) return 0;

        let totalMinutes = 0;
        const hourMatch = delayString.match(/(\d+)\s*hr/);
        const minMatch = delayString.match(/(\d+)\s*min/);

        if (hourMatch) {
            totalMinutes += parseInt(hourMatch[1], 10) * 60;
        }
        if (minMatch) {
            totalMinutes += parseInt(minMatch[1], 10);
        }
        return totalMinutes / 60; // Return hours
    }

    // Parse a recvDatetime string like 'YYYY-MM-DD HH:mm:ss' which is in IST,
    // return a JS Date corresponding to that instant.
    function parseISTDateTime(istString) {
        if (!istString || typeof istString !== 'string') return null;
        // Expect 'YYYY-MM-DD HH:mm:ss'
        const m = istString.trim().match(/(\d{4})-(\d{2})-(\d{2})\s+(\d{2}):(\d{2}):(\d{2})/);
        if (!m) return null;
        const y = parseInt(m[1], 10);
        const mo = parseInt(m[2], 10) - 1;
        const d = parseInt(m[3], 10);
        const hh = parseInt(m[4], 10);
        const mm = parseInt(m[5], 10);
        const ss = parseInt(m[6], 10);
        const IST_OFFSET_MS = (5.5 * 3600 * 1000);
        // Date.UTC gives ms for that wall time as if in UTC, so subtract IST offset to get correct UTC instant
        const utcTs = Date.UTC(y, mo, d, hh, mm, ss) - IST_OFFSET_MS;
        return new Date(utcTs);
    }

    // Parse an ETA string (commonly 'HH:MM' or 'HH:MM D Mmm YY' or 'HH:MM D Mmm')
    // and return a JS Date (UTC instant) corresponding to that ETA in IST.
    function parseEtaToUtcDate(etaStr, referenceDate = new Date()) {
        if (!etaStr || typeof etaStr !== 'string') return null;
        // Extract time
        const timeMatch = etaStr.match(/(\d{1,2}):(\d{2})/);
        if (!timeMatch) return null;
        const hh = parseInt(timeMatch[1], 10);
        const mm = parseInt(timeMatch[2], 10);

        // Try to extract day and month
        const monthNames = {Jan:0,Feb:1,Mar:2,Apr:3,May:4,Jun:5,Jul:6,Aug:7,Sep:8,Oct:9,Nov:10,Dec:11};
        const dateMatch = etaStr.match(/(\d{1,2})\s*[-\/]?\s*([A-Za-z]{3,})\s*(\d{2,4})?/);

        let y = referenceDate.getFullYear();
        let mo = referenceDate.getMonth();
        let d = referenceDate.getDate();

        if (dateMatch) {
            d = parseInt(dateMatch[1], 10);
            const mname = dateMatch[2].slice(0,3);
            if (monthNames.hasOwnProperty(mname)) mo = monthNames[mname];
            if (dateMatch[3]) {
                const yearStr = dateMatch[3];
                y = yearStr.length === 2 ? (2000 + parseInt(yearStr,10)) : parseInt(yearStr,10);
            }
        }

        // Build UTC timestamp for the IST wall time: Date.UTC(...) - IST_OFFSET
        const IST_OFFSET_MS = (5.5 * 3600 * 1000);
        let utcTs = Date.UTC(y, mo, d, hh, mm, 0) - IST_OFFSET_MS;

        // If only time was provided (no day/month) and the resulting instant is earlier than now,
        // assume the ETA refers to the next day.
        const nowUtc = Date.now();
        if (!dateMatch) {
            if (utcTs <= nowUtc - 60000) { // more than a minute in past
                utcTs += 24 * 3600 * 1000; // add one day
            }
        }

        return new Date(utcTs);
    }

    function formatDurationMs(ms) {
        if (!ms || ms <= 0) return null;
        const totalMinutes = Math.floor(ms / (1000 * 60));
        const hours = Math.floor(totalMinutes / 60);
        const mins = totalMinutes % 60;
        let parts = [];
        if (hours > 0) parts.push(`${hours} hr`);
        if (mins > 0) parts.push(`${mins} min`);
        return parts.join(' ');
    }

    function formatTimeAgo(date) {
        if (!date) return '';
        const diffMs = Date.now() - date.getTime();
        if (diffMs < 0) return 'in the future';
        const secs = Math.floor(diffMs / 1000);
        const mins = Math.floor(secs / 60);
        const hours = Math.floor(mins / 60);
        const days = Math.floor(hours / 24);
        if (days > 0) return `${days}d ${hours % 24}h ${mins % 60}m ago`;
        if (hours > 0) return `${hours}h ${mins % 60}m ago`;
        if (mins > 0) return `${mins}m ${secs % 60}s ago`;
        return `${secs}s ago`;
    }

    function formatDateTimeIST(date) {
        if (!date) return '';
        // Convert date to IST string
        // Compute IST timestamp by adding IST offset
        const IST_OFFSET_MS = (5.5 * 3600 * 1000);
        const istTs = date.getTime() + IST_OFFSET_MS;
        const d = new Date(istTs);
        const pad = (n) => String(n).padStart(2, '0');
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return `${d.getUTCDate()} ${months[d.getUTCMonth()]} ${d.getUTCFullYear()} ${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:${pad(d.getUTCSeconds())} IST`;
    }

    // Haversine distance in meters
    function haversineDist(lat1, lon1, lat2, lon2) {
        const R = 6371000; // meters
        const toRad = (d) => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    // Animate trajectory points paced by speed (pt.locoSpeed in km/h). token may be set cancelled=true to abort.
    async function animateTrajectory(points, token) {
        if (!Array.isArray(points) || points.length === 0) return;
        const latlngs = [];
        let prevLat = null, prevLon = null, prevSpeed = null;
    // create a single live polyline and progressively add to it
    const livePolyline = L.polyline([], { color: '#007bff', weight: 3, opacity: 0.95 }).addTo(followTrajectoryLayer);
    const followView = true; // keep map view following the latest point

        // init global animation state
    followAnimationState.livePolyline = livePolyline;
    followAnimationState.points = points;
    followAnimationState.currentIndex = -1;
    followAnimationState.token = token;
    followAnimationState.isPlaying = true;
    followAnimationState.skipRequested = false;

        // Zoom in at the start of drawing: find first valid point and flyTo it with a closer zoom
        try {
            let firstValidIndex = -1;
            for (let k = 0; k < points.length; k++) {
                const ptk = points[k];
                const latk = Number(ptk.latitude);
                const lonk = Number(ptk.longitude);
                if (!isNaN(latk) && !isNaN(lonk)) { firstValidIndex = k; break; }
            }
            if (firstValidIndex >= 0) {
                const fp = points[firstValidIndex];
                const fLat = Number(fp.latitude);
                const fLon = Number(fp.longitude);
                // choose a target zoom: increase current zoom by 2 but clamp between 12 and 17
                const currentZoom = (map && typeof map.getZoom === 'function') ? map.getZoom() : 10;
                const targetZoom = Math.min(Math.max(currentZoom + 2, 12), 17);
                // Use flyTo for a smooth zoom-in effect
                try { map.flyTo([fLat, fLon], targetZoom, { animate: true, duration: 0.9 }); } catch (e) { map.setView([fLat, fLon], targetZoom); }
            }
        } catch (e) {
            // ignore flyTo errors
        }
        for (let i = 0; i < points.length; i++) {
            if (token && token.cancelled) return;
            const pt = points[i];

            // Coerce numeric values (API may return strings)
            const lat = Number(pt.latitude);
            const lon = Number(pt.longitude);
            if (isNaN(lat) || isNaN(lon)) {
                console.warn('Skipping point with invalid coords', pt);
                continue;
            }

            latlngs.push([lat, lon]);

            // draw marker for this point
            const marker = L.circleMarker([lat, lon], {
                radius: i === points.length - 1 ? 6 : 4,
                color: i === points.length - 1 ? '#ff3b30' : '#007bff',
                weight: 1,
                fillOpacity: 0.95
            });

            // prepare popup
            try {
                const recvDate = parseISTDateTime(pt.recvDatetime);
                const ago = recvDate ? formatTimeAgo(recvDate) : '';
                const speedDisplay = pt.locoSpeed != null ? String(pt.locoSpeed) : '-';
                const popupHtml = `<div class="traj-popup"><div class="speed">Speed: <strong>${speedDisplay} km/h</strong></div>
                    <div class="station">Station: <strong>${pt.stationCode || '-'}</strong></div>
                    <div><small>${ago}</small></div></div>`;
                marker.bindPopup(popupHtml);
            } catch (e) {
                marker.bindPopup(`<div class="traj-popup">${pt.stationCode || ''}</div>`);
            }

            followTrajectoryLayer.addLayer(marker);

            // keep reference so skip can open all remaining popups
            if (!followAnimationState.registeredMarkers) followAnimationState.registeredMarkers = [];
            followAnimationState.registeredMarkers.push(marker);

            // If we have a previous point, compute distance and determine pause. Append a segment to the live polyline.
            if (prevLat !== null && prevLon !== null) {
                const dist = haversineDist(prevLat, prevLon, lat, lon); // meters
                const speedKmph = Number(prevSpeed) || 40; // fallback speed
                const speedMs = (speedKmph * 1000) / 3600; // m/s
                // compute time based on speed but reduce min/max to speed up drawing
                let timeMs = speedMs > 0 ? (dist / speedMs) * 1000 : 400;
                // clamp tighter for snappier drawing
                timeMs = Math.min(Math.max(timeMs, 80), 1200); // between 80ms and 1.2s

                livePolyline.addLatLng([lat, lon]);
                // open popup for the current marker
                try { marker.openPopup(); followAnimationState.lastOpenedMarker = marker; } catch(e) {}

                // pan or set view to the latest point so map stays 'stuck' to trajectory
                if (followView) {
                    try { map.panTo([lat, lon], { animate: true, duration: Math.min(0.8, timeMs/1000) }); } catch (e) { map.setView([lat, lon]); }
                }

                // wait for timeMs before continuing (but break into smaller chunks to be more responsive to cancellation)
                const step = 80; // ms
                let waited = 0;
                while (waited < timeMs) {
                    if (token && token.cancelled) return;
                    if (followAnimationState.skipRequested) {
                        // complete immediately: add remaining points and break
                        for (let j = i + 1; j < points.length; j++) {
                            const pj = points[j];
                            const latj = Number(pj.latitude);
                            const lonj = Number(pj.longitude);
                            if (isNaN(latj) || isNaN(lonj)) continue;
                            livePolyline.addLatLng([latj, lonj]);
                            const mk = L.circleMarker([latj, lonj], { radius: j === points.length - 1 ? 6 : 4, color: '#007bff', weight:1, fillOpacity:0.95 });
                            followTrajectoryLayer.addLayer(mk);
                            if (!followAnimationState.registeredMarkers) followAnimationState.registeredMarkers = [];
                            followAnimationState.registeredMarkers.push(mk);
                        }
                        followAnimationState.currentIndex = points.length - 1;
                        followAnimationState.isPlaying = false;
                        followAnimationState.skipRequested = false;
                        break;
                    }
                    const next = Math.min(step, timeMs - waited);
                    // eslint-disable-next-line no-await-in-loop
                    await new Promise(r => setTimeout(r, next));
                    waited += next;
                }
                if (!followAnimationState.isPlaying) break;
            } else {
                // first point: ensure polyline has it and optionally pan
                livePolyline.addLatLng([lat, lon]);
                if (followView) { try { map.panTo([lat, lon], { animate: false }); } catch (e) { map.setView([lat, lon]); } }
                // tiny pause so user sees the start
                await new Promise(r => setTimeout(r, 60));
            }

            // update current index
            followAnimationState.currentIndex = i;

            prevLat = lat;
            prevLon = lon;
            prevSpeed = pt.locoSpeed;
        }

        // optional: zoom to full trajectory
    // After animation completes (or was cancelled), ensure the map bounds cover the whole trajectory
        if (latlngs.length >= 2) {
            try {
                const bounds = L.latLngBounds(latlngs);
                map.fitBounds(bounds.pad ? bounds.pad(0.1) : bounds, { maxZoom: 15 });
            } catch (e) {
                try { map.fitBounds(L.latLngBounds(latlngs)); } catch (err) { /* ignore */ }
            }
        } else if (latlngs.length === 1) {
            map.setView(latlngs[0], 13);
        }

        // mark ended
        followAnimationState.isPlaying = false;
        // visually disable/hide the skip button so it doesn't remain active
        try {
            const skipBtn = document.getElementById('skip-animation-btn');
            if (skipBtn) {
                skipBtn.disabled = true;
                skipBtn.style.opacity = '0.6';
                skipBtn.style.pointerEvents = 'none';
                // update label to indicate skipped
                const iconHtml = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 3v18l14-9L5 3z" fill="#007bff"/></svg>`;
                try { skipBtn.innerHTML = `${iconHtml}<span style="font-weight:600;">Skipped</span>`; } catch (e) {}
            }
        } catch (e) {}
    }

    function skipAnimation() {
        if (!followAnimationState) return;
        console.log('skipAnimation requested', followAnimationState.currentIndex, followAnimationState.points?.length);
        followAnimationState.skipRequested = true;

        // If there are remaining points that haven't been added as markers/polyline, add markers for them
        const pts = Array.isArray(followAnimationState.points) ? followAnimationState.points : [];
        const startIdx = Math.max(0, (typeof followAnimationState.currentIndex === 'number' ? followAnimationState.currentIndex + 1 : 0));
        let newLatLngs = [];
        if (pts.length > 0) {
            // ensure a drawing pane exists so skipped markers are above other layers
            try {
                if (map && typeof map.getPane === 'function' && !map.getPane('followPane')) {
                    map.createPane('followPane');
                    map.getPane('followPane').style.zIndex = 650; // above most overlays
                }
            } catch (e) {}
            for (let j = startIdx; j < pts.length; j++) {
                const pj = pts[j];
                const latj = Number(pj.latitude);
                const lonj = Number(pj.longitude);
                if (isNaN(latj) || isNaN(lonj)) continue;
                try {
                    const mk = L.circleMarker([latj, lonj], { radius: j === pts.length - 1 ? 6 : 4, color: '#007bff', fillColor: '#007bff', pane: (map.getPane('followPane') ? 'followPane' : undefined), weight:1, fillOpacity:0.95, interactive: true });
                    try {
                        const recvDate = parseISTDateTime(pj.recvDatetime);
                        const ago = recvDate ? formatTimeAgo(recvDate) : '';
                        const speedDisplay = pj.locoSpeed != null ? String(pj.locoSpeed) : '-';
                        const popupHtml = `<div class="traj-popup"><div class="speed">Speed: <strong>${speedDisplay} km/h</strong></div><div class="station">Station: <strong>${pj.stationCode || '-'}</strong></div><div><small>${ago}</small></div></div>`;
                        mk.bindPopup(popupHtml);
                    } catch (e) {}
                    followTrajectoryLayer.addLayer(mk);
                    try { mk.bringToFront(); } catch (e) {}
                    console.log('skipAnimation added marker', j, latj, lonj);
                    if (!followAnimationState.registeredMarkers) followAnimationState.registeredMarkers = [];
                    followAnimationState.registeredMarkers.push(mk);
                    newLatLngs.push([latj, lonj]);
                } catch (e) {
                    console.warn('skipAnimation: failed to add remaining point', pj, e);
                }
            }

            // draw small polylines between consecutive remaining points only (don't connect to the already-drawn polyline)
            for (let k = 0; k < newLatLngs.length - 1; k++) {
                try {
                    const seg = L.polyline([newLatLngs[k], newLatLngs[k+1]], { color: '#007bff', weight: 3, opacity: 0.9 });
                    followTrajectoryLayer.addLayer(seg);
                } catch (e) {
                    console.warn('skipAnimation: failed to draw segment', e);
                }
            }
        }

        // Do not auto-open popups; keep markers clickable. (Optionally open last marker popup)
        try {
            if (followAnimationState.registeredMarkers && followAnimationState.registeredMarkers.length) {
                const last = followAnimationState.registeredMarkers[followAnimationState.registeredMarkers.length - 1];
                // Optionally open the last marker's popup to show endpoint
                try { last.openPopup(); } catch (e) {}
            }
        } catch (e) {}

        // Fit bounds to include both the existing live polyline and the newly added markers
        try {
            const allLatLngs = [];
            if (followAnimationState.livePolyline) {
                const existing = followAnimationState.livePolyline.getLatLngs() || [];
                existing.forEach(ll => allLatLngs.push(ll));
            }
            if (followAnimationState.registeredMarkers && followAnimationState.registeredMarkers.length) {
                followAnimationState.registeredMarkers.forEach(m => {
                    try { allLatLngs.push(m.getLatLng()); m.bringToFront(); } catch (e) {}
                });
            }
            // also include any newLatLngs we recorded
            if (typeof newLatLngs !== 'undefined' && newLatLngs.length) {
                newLatLngs.forEach(ll => allLatLngs.push(L.latLng(ll[0], ll[1])));
            }

            if (allLatLngs.length) {
                const b = L.latLngBounds(allLatLngs);
                map.fitBounds(b.pad ? b.pad(0.1) : b, { maxZoom: 15 });
            }
        } catch (e) { console.warn('skipAnimation fitBounds failed', e); }

        followAnimationState.isPlaying = false;
    }

    function renderStationBoard(data) {
        const contentElement = document.getElementById('station-board-content');
        if (!contentElement || !data || !Array.isArray(data.live) || data.live.length === 0) {
            if(contentElement) contentElement.innerHTML = `<p style="text-align:center; padding: 15px;">No live train data available for this station.</p>`;
            return;
        }

        const getStatusClass = (status) => {
            if (!status) return '';
            const lowerStatus = status.toLowerCase();
            if (lowerStatus.includes(':') || lowerStatus.includes('late')) {
                return 'status-delayed';
            }
            if (lowerStatus === 'on time') {
                return 'status-ontime';
            }
            if (lowerStatus === 'arrived' || lowerStatus === 'departed') {
                return 'status-arrived-departed';
            }
            return '';
        };

        const liveData = data.live;
        const headers = ["Train", "Expected", "Current Status", "PF"];

        let tableHTML = '<table class="station-board-table"><thead><tr>';
        headers.forEach(header => {
            tableHTML += `<th>${header}</th>`;
        });
        tableHTML += '</tr></thead><tbody>';

        liveData.forEach(item => {
            const status = item.Current || '-';
            const statusClass = getStatusClass(status);

            tableHTML += '<tr>';
            tableHTML += `<td>${item.Train || '-'}</td>`;
            tableHTML += `<td>${item.Expected || '-'}</td>`;
            tableHTML += `<td class="${statusClass}">${status}</td>`;
            tableHTML += `<td>${item.PF || '-'}</td>`;
            tableHTML += '</tr>';
        });

        tableHTML += '</tbody></table>';
        contentElement.innerHTML = tableHTML;
    }
    
    function updateClock() { 
        const now = new Date(); 
        const clockElement = document.getElementById('clock');
        if(clockElement) clockElement.textContent = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`;
    }

    // Filter functionality - global variables
    let activeFilters = new Set(); // Store active filter types
    let filtersApplied = false; // Track if user has applied filters
    
    window.railForumSession = window.railForumSession || <?php echo json_encode([
        'isSignedIn' => (bool) $forumCurrentUser,
        'csrfToken' => $forumCsrfToken,
        'username' => $forumCurrentUser ? $forumCurrentUser['username'] : null,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

    const forumSession = window.railForumSession;

    document.addEventListener('DOMContentLoaded', () => {

        const suggestor = document.getElementById('search-suggestor');
        const searchIconForSuggestor = document.getElementById('search-icon');

        if (suggestor && searchIconForSuggestor && !localStorage.getItem('railradar_search_suggestor_seen')) {
            const isMobile = window.innerWidth <= 768;

            // Use a timeout to ensure the layout is stable
            setTimeout(() => {
                const iconRect = searchIconForSuggestor.getBoundingClientRect();
                
                if (isMobile) {
                    suggestor.classList.add('mobile');
                    suggestor.style.left = `${iconRect.left + (iconRect.width / 2)}px`;
                    suggestor.style.bottom = `${window.innerHeight - iconRect.top}px`;
                    suggestor.style.transform = 'translateX(-50%)';
                    suggestor.style.transformOrigin = 'bottom center';
                } else {
                    suggestor.classList.add('desktop');
                    suggestor.style.top = `${iconRect.top + (iconRect.height / 2)}px`;
                    suggestor.style.left = `${iconRect.right + 12}px`;
                    suggestor.style.transform = 'translateY(-50%)';
                    suggestor.style.transformOrigin = 'left center';
                }
                
                // Show the suggestor
                setTimeout(() => suggestor.classList.add('visible'), 50);

                // Hide the suggestor after 3 seconds
                setTimeout(() => {
                    suggestor.classList.add('fade-out');
                    setTimeout(() => {
                        suggestor.style.display = 'none';
                    }, 400); // matches transition duration
                }, 3000);

                localStorage.setItem('railradar_search_suggestor_seen', 'true');
            }, 200); // Delay to allow rendering
        }

        fetchData();
        fetchAndPlotMajorStations();
        fetchAndRenderAnalytics();
        setInterval(fetchData, 15000);
        setInterval(fetchNearbyData, 15000); // Refresh nearby data every 15 seconds when panel is open
        // Analytics data is now cached until page refresh

        updateClock();
        setInterval(updateClock, 1000);

        map.on('moveend', renderVisibleMarkers);
        map.on('zoomend moveend', updateStationLabels);

        // --- Forum Feed Panel Logic ---
        const feedIcon = document.getElementById('feed-icon');
        const feedPanel = document.getElementById('feed-panel');
        const feedCloseBtn = document.getElementById('feed-panel-close');
        const feedList = document.getElementById('feed-list');
        const feedLoadingIndicator = document.getElementById('feed-loading');
        const feedEmptyState = document.getElementById('feed-empty');
        const feedErrorState = document.getElementById('feed-error');
        const feedLoadMoreBtn = document.getElementById('feed-load-more');
    const notificationsIcon = document.getElementById('notifications-icon');
    const notificationsPanel = document.getElementById('notifications-panel');
    const notificationsCloseBtn = document.getElementById('notifications-panel-close');
    const notificationsRefreshBtn = document.getElementById('notifications-refresh');
    const notificationsList = document.getElementById('notifications-list');
    const notificationsLoadingIndicator = document.getElementById('notifications-loading');
    const notificationsErrorState = document.getElementById('notifications-error');
    const notificationsEmptyState = document.getElementById('notifications-empty');
    const notificationsBadge = document.getElementById('notifications-badge');
        const feedSortButtons = document.querySelectorAll('[data-feed-sort]');
        const feedCreateButton = document.getElementById('feed-create-button');
        const feedSignInButton = document.getElementById('feed-sign-in-button');
        const feedCreateOverlay = document.getElementById('feed-create-overlay');
        const feedCreateForm = document.getElementById('feed-create-form');
        const feedCreateCloseBtn = document.getElementById('feed-create-close');
        const feedCreateCancelBtn = document.getElementById('feed-create-cancel');
        const feedCreateError = document.getElementById('feed-create-error');
        const feedCreateSubmit = document.getElementById('feed-create-submit');
        const feedCreateTitleInput = document.getElementById('feed-create-title');
        const feedCreateContentInput = document.getElementById('feed-create-content');
        const feedFlairTrainInput = document.getElementById('feed-create-trainno');
        const feedFlairLocoInput = document.getElementById('feed-create-locono');
        const feedFlairStationInput = document.getElementById('feed-create-station');
        const feedSelectedFlairsContainer = document.getElementById('feed-selected-flairs');
        const feedSelectedFlairs = {
            train: null,
            loco: null,
            station: null
        };
        const feedAutoDetectedFlairs = {
            train: null,
            loco: null,
            station: null
        };
        const feedInlineFlairCache = {
            train: Object.create(null),
            loco: Object.create(null),
            station: Object.create(null)
        };
        let feedFlairDetectionTimer = null;
        let feedFlairDetectionRequestId = 0;
    let notificationsInitialized = false;
    let notificationsIsLoading = false;

        if (feedSelectedFlairsContainer) {
            feedSelectedFlairsContainer.hidden = true;
        }
        const forumAuthOverlay = document.getElementById('forum-auth-overlay');
        const forumAuthForm = document.getElementById('forum-auth-form');
        const forumAuthIdentifier = document.getElementById('forum-auth-identifier');
        const forumAuthPassword = document.getElementById('forum-auth-password');
        const forumAuthRemember = document.getElementById('forum-auth-remember');
        const forumAuthError = document.getElementById('forum-auth-error');
        const forumAuthSubtitle = document.getElementById('forum-auth-subtitle');
        const forumAuthCloseBtn = document.getElementById('forum-auth-close');
        const forumAuthSubmit = document.getElementById('forum-auth-submit');

        let feedPage = 1;
        let feedSort = 'hot';
        let feedHasMore = true;
        let feedIsLoading = false;
        let feedInitialized = false;
    const feedPostState = new Map();
    const feedVoteInFlight = new Set();

        function getForumSession() {
            return window.railForumSession || forumSession || {};
        }

        function openForumAuthModal(actionLabel = '') {
            if (!forumAuthOverlay) {
                showMessageModal('Sign in required', "You're not signed in. Please sign in to continue.", 'Close');
                return;
            }

            if (forumAuthSubtitle) {
                forumAuthSubtitle.textContent = actionLabel
                    ? `Sign in to ${actionLabel}.`
                    : 'Sign in to continue.';
            }

            forumAuthOverlay.hidden = false;
            requestAnimationFrame(() => {
                forumAuthOverlay.classList.add('visible');
            });

            if (forumAuthError) {
                forumAuthError.hidden = true;
                forumAuthError.textContent = '';
            }

            if (forumAuthIdentifier) {
                setTimeout(() => {
                    try { forumAuthIdentifier.focus(); } catch (e) {}
                }, 160);
            }
        }

        function closeForumAuthModal() {
            if (!forumAuthOverlay) {
                return;
            }
            forumAuthOverlay.classList.remove('visible');
            setTimeout(() => {
                forumAuthOverlay.hidden = true;
            }, 220);
        }

        function requireForumSignIn(actionLabel = 'perform this action') {
            const session = getForumSession();
            if (!session.isSignedIn) {
                openForumAuthModal(actionLabel);
                const prompt = actionLabel ? `Sign in to ${actionLabel}.` : 'Sign in to continue.';
                showForumAuthError(prompt);
                return false;
            }
            if (!session.csrfToken) {
                openForumAuthModal(actionLabel);
                const prompt = actionLabel ? `Your session has expired. Sign in again to ${actionLabel}.` : 'Your session has expired. Please sign in again.';
                showForumAuthError(prompt);
                return false;
            }
            return true;
        }

        function showForumAuthError(message) {
            if (forumAuthError) {
                forumAuthError.textContent = message;
                forumAuthError.hidden = false;
            } else {
                showMessageModal('Sign in failed', message, 'Close');
            }
        }

        function openFeedCreateModal() {
            if (!feedCreateOverlay) {
                return;
            }

            if (!requireForumSignIn('create a post')) {
                return;
            }

            if (feedCreateError) {
                feedCreateError.hidden = true;
                feedCreateError.textContent = '';
            }

            // Auto-populate flairs from current train if panel is open
            try {
                const trainPanel = document.getElementById('train-panel');
                if (trainPanel && trainPanel.classList.contains('visible')) {
                    // Get train number from panel title
                    const trainNoElement = document.getElementById('panel-title-full');
                    if (trainNoElement && trainNoElement.textContent) {
                        const trainNoMatch = trainNoElement.textContent.match(/(\d{5})/);
                        if (trainNoMatch && trainNoMatch[1]) {
                            const trainNoInput = document.getElementById('feed-create-trainno');
                            if (trainNoInput) {
                                trainNoInput.value = trainNoMatch[1];
                            }
                        }
                    }

                    // Get loco number if available (from global currentlySelectedLocoId)
                    if (typeof currentlySelectedLocoId !== 'undefined' && currentlySelectedLocoId) {
                        const locoNoInput = document.getElementById('feed-create-locono');
                        if (locoNoInput) {
                            locoNoInput.value = currentlySelectedLocoId;
                        }
                    }

                    // Get station code from last reported location if available
                    const lastLocationElement = document.getElementById('status-last-location');
                    if (lastLocationElement && lastLocationElement.textContent) {
                        const stationMatch = lastLocationElement.textContent.match(/\(([A-Z]{2,5})\)/);
                        if (stationMatch && stationMatch[1]) {
                            const stationInput = document.getElementById('feed-create-station');
                            if (stationInput) {
                                stationInput.value = stationMatch[1];
                            }
                        }
                    }
                }
            } catch (e) {
                console.warn('Failed to auto-populate flairs:', e);
            }

            seedFeedFlairsFromInputs();
            handleFeedAutoDetectionInput();

            feedCreateOverlay.hidden = false;
            requestAnimationFrame(() => {
                feedCreateOverlay.classList.add('visible');
            });

            if (feedCreateTitleInput) {
                setTimeout(() => {
                    try { feedCreateTitleInput.focus(); } catch (e) {}
                }, 180);
            }
        }

        function closeFeedCreateModal() {
            if (!feedCreateOverlay) {
                return;
            }

            feedCreateOverlay.classList.remove('visible');
            setTimeout(() => {
                feedCreateOverlay.hidden = true;
                // Clear the form when closing
                if (feedCreateForm) {
                    try {
                        feedCreateForm.reset();
                    } catch (e) {
                        console.warn('Failed to reset form:', e);
                    }
                    clearFeedSelectedFlairs();
                    ['train', 'loco', 'station'].forEach(type => {
                        feedAutoDetectedFlairs[type] = null;
                    });
                    if (feedFlairDetectionTimer) {
                        clearTimeout(feedFlairDetectionTimer);
                        feedFlairDetectionTimer = null;
                    }
                    feedFlairDetectionRequestId += 1;
                }
            }, 220);

            if (feedCreateError) {
                feedCreateError.hidden = true;
                feedCreateError.textContent = '';
            }
        }

            function updateNotificationBadge(count) {
                if (!notificationsBadge) {
                    return;
                }

                if (typeof count !== 'number' || count <= 0) {
                    notificationsBadge.textContent = '';
                    notificationsBadge.hidden = true;
                    return;
                }

                notificationsBadge.textContent = count > 99 ? '99+' : String(count);
                notificationsBadge.hidden = false;
            }

            function clearNotificationsStates() {
                if (notificationsErrorState) {
                    notificationsErrorState.hidden = true;
                }
                if (notificationsEmptyState) {
                    notificationsEmptyState.hidden = true;
                }
            }

            function setNotificationsLoading(isLoading) {
                notificationsIsLoading = isLoading;
                if (notificationsLoadingIndicator) {
                    notificationsLoadingIndicator.hidden = !isLoading;
                }
                if (notificationsRefreshBtn) {
                    notificationsRefreshBtn.disabled = isLoading;
                }
            }

            function resolveNotificationLink(raw) {
                if (!raw) {
                    return null;
                }

                const url = String(raw).trim();
                if (!url) {
                    return null;
                }

                if (/^https?:\/\//i.test(url)) {
                    return url;
                }
                if (url.startsWith('/')) {
                    return url;
                }
                return `Forum/${url.replace(/^\.\/+/, '')}`;
            }

            function renderNotifications(items) {
                if (!notificationsList) {
                    return;
                }

                notificationsList.innerHTML = '';

                if (!Array.isArray(items) || items.length === 0) {
                    if (notificationsEmptyState) {
                        notificationsEmptyState.hidden = false;
                    }
                    return;
                }

                items.forEach(item => {
                    const container = document.createElement('article');
                    container.className = 'notifications-item';
                    if (!item.is_read) {
                        container.classList.add('is-unread');
                    }

                    const title = document.createElement('h4');
                    title.className = 'notifications-item-title';
                    title.textContent = item.title || 'Notification';
                    container.appendChild(title);

                    if (item.message) {
                        const message = document.createElement('p');
                        message.className = 'notifications-item-message';
                        message.textContent = item.message;
                        container.appendChild(message);
                    }

                    const footer = document.createElement('div');
                    footer.className = 'notifications-item-footer';

                    const time = document.createElement('span');
                    time.textContent = item.time_ago || 'Just now';
                    footer.appendChild(time);

                    const linkUrl = resolveNotificationLink(item.link_url);
                    if (linkUrl) {
                        const link = document.createElement('a');
                        link.className = 'notifications-link';
                        link.href = linkUrl;
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.innerHTML = 'Open<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h10v10"></path><path d="M7 17 17 7"></path></svg>';
                        footer.appendChild(link);
                    }

                    container.appendChild(footer);
                    notificationsList.appendChild(container);
                });
            }

            function markNotificationsAsRead() {
                const session = getForumSession();
                if (!session.isSignedIn || !session.csrfToken) {
                    return;
                }

                const formData = new FormData();
                formData.set('ajax', '1');
                formData.set('action', 'mark_notifications_read');
                formData.set('csrf_token', session.csrfToken);

                fetch('Forum/index.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                }).then(() => {
                    updateNotificationBadge(0);
                }).catch(error => {
                    console.warn('Failed to mark notifications as read:', error);
                });
            }

            function loadNotifications(markAsRead = false) {
                const session = getForumSession();
                if (!session.isSignedIn) {
                    openForumAuthModal('view notifications');
                    return;
                }
                if (!session.csrfToken) {
                    openForumAuthModal('view notifications');
                    return;
                }
                if (!notificationsPanel || notificationsIsLoading) {
                    return;
                }

                setNotificationsLoading(true);
                clearNotificationsStates();

                if (notificationsList) {
                    notificationsList.innerHTML = '';
                }

                const formData = new FormData();
                formData.set('ajax', '1');
                formData.set('action', 'fetch_notifications');
                formData.set('csrf_token', session.csrfToken);
                formData.set('limit', '25');

                fetch('Forum/index.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                    .then(response => response.json())
                    .then(data => {
                        if (!data || !data.success) {
                            throw new Error(data && data.message ? data.message : 'Failed to load notifications');
                        }

                        renderNotifications(data.notifications || []);
                        updateNotificationBadge(typeof data.unread === 'number' ? data.unread : 0);

                        if (markAsRead && data.unread > 0) {
                            markNotificationsAsRead();
                        }
                    })
                    .catch(error => {
                        console.error('Notifications error:', error);
                        if (notificationsErrorState) {
                            notificationsErrorState.hidden = false;
                            notificationsErrorState.textContent = 'Unable to load notifications right now. Please try again shortly.';
                        }
                    })
                    .finally(() => {
                        setNotificationsLoading(false);
                    });
            }

            function closeNotificationsPanel() {
                if (!notificationsPanel) {
                    return;
                }
                notificationsPanel.classList.remove('visible');
                if (notificationsIcon) {
                    notificationsIcon.classList.remove('active');
                }
            }

            function openNotificationsPanel() {
                if (!notificationsPanel) {
                    return;
                }

                notificationsPanel.classList.add('visible');
                if (notificationsIcon) {
                    notificationsIcon.classList.add('active');
                }

                closeFeedPanel();
                closeTrainPanel();
                closeStationPanel();
                closeAnalyticsPanel();

                loadNotifications(true);
                notificationsInitialized = true;
            }

            function refreshNotificationBadge() {
                if (!notificationsBadge) {
                    return;
                }

                const session = getForumSession();
                if (!session.isSignedIn || !session.csrfToken) {
                    notificationsBadge.textContent = '';
                    notificationsBadge.hidden = true;
                    return;
                }

                const formData = new FormData();
                formData.set('ajax', '1');
                formData.set('action', 'fetch_notifications');
                formData.set('csrf_token', session.csrfToken);
                formData.set('limit', '1');

                fetch('Forum/index.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data && data.success && typeof data.unread === 'number') {
                            updateNotificationBadge(data.unread);
                        }
                    })
                    .catch(() => {
                        /* ignore badge refresh errors */
                    });
            }

            window.__openNotificationsPanel = openNotificationsPanel;
            window.__closeNotificationsPanel = closeNotificationsPanel;
            window.__refreshNotificationBadge = refreshNotificationBadge;

        function sanitizeFeedLocoNumber(value) {
            return String(value == null ? '' : value)
                .replace(/\D/g, '')
                .slice(0, 5);
        }

        function getFeedFlairTypeByInputId(inputId) {
            if (inputId === 'feed-create-trainno') return 'train';
            if (inputId === 'feed-create-locono') return 'loco';
            if (inputId === 'feed-create-station') return 'station';
            return null;
        }

        function renderFeedSelectedFlairs() {
            if (!feedSelectedFlairsContainer) {
                return;
            }

            feedSelectedFlairsContainer.innerHTML = '';

            const orderedFlairs = [
                ['train', feedSelectedFlairs.train],
                ['loco', feedSelectedFlairs.loco],
                ['station', feedSelectedFlairs.station]
            ];

            let hasFlair = false;

            orderedFlairs.forEach(([type, flair]) => {
                if (!flair) {
                    return;
                }

                hasFlair = true;

                const flairEl = document.createElement('div');
                flairEl.className = 'selected-flair';

                let icon = '🚂';
                let text = '';

                if (type === 'train') {
                    text = flair.train_number || flair.selectedValue || '';
                } else if (type === 'loco') {
                    const locoNumber = flair.loco_no || flair.selectedValue || '';
                    const metaParts = [];
                    if (flair.type) metaParts.push(flair.type);
                    if (flair.base_shed) metaParts.push(flair.base_shed);
                    const metaSummary = metaParts.join(' • ');
                    if (locoNumber && metaSummary) {
                        text = `${locoNumber} • ${metaSummary}`;
                    } else if (locoNumber) {
                        text = locoNumber;
                    } else if (metaSummary) {
                        text = metaSummary;
                    } else {
                        text = 'Details unavailable';
                    }
                } else if (type === 'station') {
                    icon = '🚉';
                    const code = flair.code || flair.selectedValue || '';
                    const stationName = flair.name ? ` • ${flair.name}` : '';
                    text = code ? `${code}${stationName}` : (flair.name || '');
                }

                const safeText = escapeHtml(text || '');
                flairEl.innerHTML = `${icon} ${safeText}<button type="button" data-feed-flair="${type}" aria-label="Remove ${type} flair">×</button>`;
                feedSelectedFlairsContainer.appendChild(flairEl);
            });

            feedSelectedFlairsContainer.hidden = !hasFlair;

            if (!hasFlair) {
                return;
            }

            feedSelectedFlairsContainer
                .querySelectorAll('button[data-feed-flair]')
                .forEach(button => {
                    button.addEventListener('click', () => {
                        const type = button.getAttribute('data-feed-flair');
                        if (!type) {
                            return;
                        }
                        if (type === 'train' && feedFlairTrainInput) {
                            feedFlairTrainInput.value = '';
                        }
                        if (type === 'loco' && feedFlairLocoInput) {
                            feedFlairLocoInput.value = '';
                        }
                        if (type === 'station' && feedFlairStationInput) {
                            feedFlairStationInput.value = '';
                        }
                        if (type === 'train' || type === 'loco' || type === 'station') {
                            feedSelectedFlairs[type] = null;
                        }
                        renderFeedSelectedFlairs();
                    });
                });
        }

        function updateFeedSelectedFlair(inputId, item) {
            const type = getFeedFlairTypeByInputId(inputId);
            if (!type) {
                return;
            }

            if (type === 'train') {
                const trainNumber = String(item.train_number || item.TRAIN_NUMBER || item.selectedValue || '').trim();
                feedSelectedFlairs.train = trainNumber ? {
                    train_number: trainNumber,
                    train_name: item.train_name || item.TRAIN_NAME || ''
                } : null;
            } else if (type === 'loco') {
                const locoNumber = sanitizeFeedLocoNumber(item.loco_no || item.LOCO_NO || item.selectedValue || item.display || '');
                feedSelectedFlairs.loco = locoNumber ? {
                    loco_no: locoNumber,
                    type: item.type || item.loco_class || null,
                    base_shed: item.base_shed || null
                } : null;
            } else if (type === 'station') {
                const stationCode = String(item.code || item.Code || item.selectedValue || '').toUpperCase();
                feedSelectedFlairs.station = stationCode ? {
                    code: stationCode,
                    name: item.name || item.Name || ''
                } : null;
            }

            if (type === 'train' && feedFlairTrainInput) {
                feedFlairTrainInput.value = feedSelectedFlairs.train ? feedSelectedFlairs.train.train_number : '';
            }
            if (type === 'loco' && feedFlairLocoInput) {
                feedFlairLocoInput.value = feedSelectedFlairs.loco ? feedSelectedFlairs.loco.loco_no : '';
            }
            if (type === 'station' && feedFlairStationInput) {
                feedFlairStationInput.value = feedSelectedFlairs.station ? feedSelectedFlairs.station.code : '';
            }

            renderFeedSelectedFlairs();
        }

        function removeFeedSelectedFlairByInputId(inputId) {
            const type = getFeedFlairTypeByInputId(inputId);
            if (!type) {
                return;
            }
            if (type === 'train' || type === 'loco' || type === 'station') {
                feedSelectedFlairs[type] = null;
            }
            renderFeedSelectedFlairs();
        }

        function clearFeedSelectedFlairs() {
            feedSelectedFlairs.train = null;
            feedSelectedFlairs.loco = null;
            feedSelectedFlairs.station = null;
            renderFeedSelectedFlairs();
        }

        function seedFeedFlairsFromInputs() {
            if (feedFlairTrainInput) {
                const trainValue = feedFlairTrainInput.value.trim();
                feedSelectedFlairs.train = trainValue ? { train_number: trainValue } : null;
                if (feedSelectedFlairs.train) {
                    feedFlairTrainInput.value = feedSelectedFlairs.train.train_number;
                }
            }

            if (feedFlairLocoInput) {
                const locoValue = sanitizeFeedLocoNumber(feedFlairLocoInput.value.trim());
                feedSelectedFlairs.loco = locoValue ? { loco_no: locoValue } : null;
                if (feedSelectedFlairs.loco) {
                    feedFlairLocoInput.value = feedSelectedFlairs.loco.loco_no;
                }
            }

            if (feedFlairStationInput) {
                const stationValue = String(feedFlairStationInput.value.trim()).toUpperCase();
                feedSelectedFlairs.station = stationValue ? { code: stationValue, name: '' } : null;
                if (feedSelectedFlairs.station) {
                    feedFlairStationInput.value = feedSelectedFlairs.station.code;
                }
            }

            renderFeedSelectedFlairs();
        }

        function getFeedAutoKey(type, payload) {
            if (!payload) return null;
            if (type === 'train') {
                return String(payload.train_number || payload.TRAIN_NUMBER || payload.selectedValue || '').trim();
            }
            if (type === 'loco') {
                return sanitizeFeedLocoNumber(payload.loco_no || payload.LOCO_NO || payload.selectedValue || '');
            }
            if (type === 'station') {
                return String(payload.code || payload.Code || payload.selectedValue || '').toUpperCase();
            }
            return null;
        }

        function handleFeedAutoDetectionInput() {
            if (feedFlairDetectionTimer) {
                clearTimeout(feedFlairDetectionTimer);
            }

            feedFlairDetectionTimer = setTimeout(() => {
                const combinedText = [
                    feedCreateTitleInput ? feedCreateTitleInput.value : '',
                    feedCreateContentInput ? feedCreateContentInput.value : ''
                ].join(' ').trim();

                feedFlairDetectionRequestId += 1;
                const requestId = feedFlairDetectionRequestId;

                if (!combinedText) {
                    // Clear previously auto-detected flairs if user removes references
                    ['train', 'loco', 'station'].forEach(type => {
                        const autoKey = feedAutoDetectedFlairs[type];
                        if (!autoKey) {
                            return;
                        }
                        const current = feedSelectedFlairs[type];
                        const currentKey = getFeedAutoKey(type, current);
                        if (current && currentKey === autoKey) {
                            feedSelectedFlairs[type] = null;
                            if (type === 'train' && feedFlairTrainInput) {
                                feedFlairTrainInput.value = '';
                            }
                            if (type === 'loco' && feedFlairLocoInput) {
                                feedFlairLocoInput.value = '';
                            }
                            if (type === 'station' && feedFlairStationInput) {
                                feedFlairStationInput.value = '';
                            }
                        }
                        feedAutoDetectedFlairs[type] = null;
                    });
                    renderFeedSelectedFlairs();
                    return;
                }

                runFeedAutoFlairDetection(combinedText, requestId)
                    .catch(error => {
                        console.warn('Auto flair detection failed:', error);
                    });
            }, 320);
        }

        async function runFeedAutoFlairDetection(text, requestId) {
            const numericMatches = text.match(/\b\d{5}\b/g) || [];
            const uniqueNumbers = Array.from(new Set(numericMatches.map(value => value.padStart(5, '0')))).slice(0, 6);
            const wordMatches = text.match(/\b[\p{L}\d]{2,5}\b/gu) || [];
            const stationCandidates = [];
            const seenStationTokens = new Set();
            for (const rawWord of wordMatches) {
                const token = rawWord.trim();
                if (!token) {
                    continue;
                }
                const hasLetter = /[A-Za-z]/.test(token);
                if (!hasLetter) {
                    continue;
                }
                if (token !== token.toUpperCase()) {
                    continue; // only accept already-uppercase words
                }
                const upperToken = token.toUpperCase();
                if (seenStationTokens.has(upperToken)) {
                    continue;
                }
                seenStationTokens.add(upperToken);
                stationCandidates.push(upperToken);
                if (stationCandidates.length >= 8) {
                    break;
                }
            }

            const autoAssignments = { train: null, loco: null, station: null };
            const detectedKeys = { train: null, loco: null, station: null };

            for (const number of uniqueNumbers) {
                if (requestId !== feedFlairDetectionRequestId) {
                    return;
                }

                if (!detectedKeys.train) {
                    detectedKeys.train = number;
                }
                if (!detectedKeys.loco) {
                    detectedKeys.loco = number;
                }

                if (!autoAssignments.train) {
                    const currentTrain = feedSelectedFlairs.train ? feedSelectedFlairs.train.train_number : null;
                    if (currentTrain === number) {
                        autoAssignments.train = Object.assign({}, feedSelectedFlairs.train, { selectedValue: number });
                        detectedKeys.loco = null;
                        continue;
                    }

                    if (currentTrain !== number) {
                        const trainMeta = await fetchFeedInlineFlairMeta('train', number);
                        if (requestId !== feedFlairDetectionRequestId) {
                            return;
                        }
                        if (trainMeta) {
                            autoAssignments.train = {
                                train_number: trainMeta.train_number || trainMeta.TRAIN_NUMBER || number,
                                train_name: trainMeta.train_name || trainMeta.TRAIN_NAME || '',
                                selectedValue: number
                            };
                            detectedKeys.loco = null;
                            // Prefer train match over loco for the same number
                            continue;
                        }
                    }
                }

                if (!autoAssignments.loco) {
                    const currentLoco = feedSelectedFlairs.loco ? feedSelectedFlairs.loco.loco_no : null;
                    if (currentLoco === number) {
                        autoAssignments.loco = Object.assign({}, feedSelectedFlairs.loco, { selectedValue: number });
                        continue;
                    }

                    if (currentLoco !== number) {
                        const locoMeta = await fetchFeedInlineFlairMeta('loco', number);
                        if (requestId !== feedFlairDetectionRequestId) {
                            return;
                        }
                        if (locoMeta) {
                            autoAssignments.loco = {
                                loco_no: sanitizeFeedLocoNumber(locoMeta.loco_no || locoMeta.LOCO_NO || number),
                                type: locoMeta.type || locoMeta.loco_class || null,
                                base_shed: locoMeta.base_shed || null,
                                selectedValue: number
                            };
                        }
                    }
                }
            }

            for (const code of stationCandidates) {
                if (requestId !== feedFlairDetectionRequestId) {
                    return;
                }

                const normalizedCode = code.toUpperCase();
                if (!detectedKeys.station) {
                    detectedKeys.station = normalizedCode;
                }
                const currentStation = feedSelectedFlairs.station ? (feedSelectedFlairs.station.code || '').toUpperCase() : null;
                if (autoAssignments.station) {
                    continue;
                }

                if (currentStation === normalizedCode) {
                    autoAssignments.station = Object.assign({}, feedSelectedFlairs.station, { selectedValue: normalizedCode });
                    continue;
                }

                const stationMeta = await fetchFeedInlineFlairMeta('station', normalizedCode);
                if (requestId !== feedFlairDetectionRequestId) {
                    return;
                }
                if (stationMeta) {
                    autoAssignments.station = {
                        code: (stationMeta.code || stationMeta.Code || normalizedCode).toUpperCase(),
                        name: stationMeta.name || stationMeta.Name || '',
                        selectedValue: normalizedCode
                    };
                    break;
                }
            }

            const assignmentsInPriorityOrder = [
                ['train', 'feed-create-trainno'],
                ['loco', 'feed-create-locono'],
                ['station', 'feed-create-station']
            ];

            assignmentsInPriorityOrder.forEach(([type, inputId]) => {
                const assignment = autoAssignments[type];
                if (!assignment) {
                    return;
                }

                const autoKey = getFeedAutoKey(type, assignment);
                feedAutoDetectedFlairs[type] = autoKey;

                if (type === 'train') {
                    updateFeedSelectedFlair(inputId, assignment);
                } else if (type === 'loco') {
                    updateFeedSelectedFlair(inputId, assignment);
                } else if (type === 'station') {
                    updateFeedSelectedFlair(inputId, assignment);
                }
            });

            assignmentsInPriorityOrder.forEach(([type]) => {
                if (autoAssignments[type]) {
                    return;
                }

                const currentAutoKey = feedAutoDetectedFlairs[type];
                const detectedKey = detectedKeys[type];
                if (detectedKey && currentAutoKey === detectedKey) {
                    return; // token still present, leave existing selection as-is
                }

                if (!currentAutoKey) {
                    return;
                }

                const currentFlair = feedSelectedFlairs[type];
                const currentFlairKey = getFeedAutoKey(type, currentFlair);
                if (currentFlair && currentFlairKey === currentAutoKey) {
                    feedSelectedFlairs[type] = null;
                    if (type === 'train' && feedFlairTrainInput) {
                        feedFlairTrainInput.value = '';
                    }
                    if (type === 'loco' && feedFlairLocoInput) {
                        feedFlairLocoInput.value = '';
                    }
                    if (type === 'station' && feedFlairStationInput) {
                        feedFlairStationInput.value = '';
                    }
                }

                feedAutoDetectedFlairs[type] = null;
                renderFeedSelectedFlairs();
            });
        }

        async function fetchFeedInlineFlairMeta(type, rawValue) {
            const cacheBucket = feedInlineFlairCache[type];
            if (!cacheBucket) {
                return null;
            }

            let normalizedValue = '';
            if (type === 'train') {
                normalizedValue = String(rawValue == null ? '' : rawValue).trim();
                if (!normalizedValue) {
                    return null;
                }
                normalizedValue = normalizedValue.padStart(5, '0');
            } else if (type === 'loco') {
                normalizedValue = sanitizeFeedLocoNumber(rawValue);
                if (!normalizedValue) {
                    return null;
                }
            } else if (type === 'station') {
                normalizedValue = String(rawValue == null ? '' : rawValue).toUpperCase();
                if (!normalizedValue) {
                    return null;
                }
            } else {
                return null;
            }

            if (Object.prototype.hasOwnProperty.call(cacheBucket, normalizedValue)) {
                return cacheBucket[normalizedValue];
            }

            let endpoint = '';
            if (type === 'train') {
                endpoint = 'Forum/train_search.php';
            } else if (type === 'loco') {
                endpoint = 'Forum/loco_search.php';
            } else if (type === 'station') {
                endpoint = 'Forum/station_search.php';
            }

            if (!endpoint) {
                cacheBucket[normalizedValue] = null;
                return null;
            }

            try {
                const response = await fetch(`${endpoint}?q=${encodeURIComponent(normalizedValue)}`);
                if (!response.ok) {
                    cacheBucket[normalizedValue] = null;
                    return null;
                }

                const data = await response.json();
                if (!Array.isArray(data) || data.length === 0) {
                    cacheBucket[normalizedValue] = null;
                    return null;
                }

                let meta = null;
                if (type === 'train') {
                    meta = data.find(item => String(item.train_number || item.TRAIN_NUMBER || '').padStart(5, '0') === normalizedValue) || data[0] || null;
                } else if (type === 'loco') {
                    meta = data.find(item => sanitizeFeedLocoNumber(item.loco_no || item.LOCO_NO || item.display || '') === normalizedValue) || data[0] || null;
                } else if (type === 'station') {
                    meta = data.find(item => String(item.code || item.Code || '').toUpperCase() === normalizedValue) || data[0] || null;
                }

                cacheBucket[normalizedValue] = meta || null;
                return cacheBucket[normalizedValue];
            } catch (error) {
                cacheBucket[normalizedValue] = null;
                return null;
            }
        }

        if (feedCreateTitleInput) {
            feedCreateTitleInput.addEventListener('input', handleFeedAutoDetectionInput);
        }

        if (feedCreateContentInput) {
            feedCreateContentInput.addEventListener('input', handleFeedAutoDetectionInput);
        }

        if (forumAuthCloseBtn) {
            forumAuthCloseBtn.addEventListener('click', () => {
                closeForumAuthModal();
            });
        }

        if (forumAuthOverlay) {
            forumAuthOverlay.addEventListener('click', event => {
                if (event.target === forumAuthOverlay) {
                    closeForumAuthModal();
                }
            });
        }

        if (feedCreateOverlay) {
            feedCreateOverlay.addEventListener('click', event => {
                if (event.target === feedCreateOverlay) {
                    closeFeedCreateModal();
                }
            });
        }

        if (feedCreateCloseBtn) {
            feedCreateCloseBtn.addEventListener('click', () => {
                closeFeedCreateModal();
            });
        }

        if (feedCreateCancelBtn) {
            feedCreateCancelBtn.addEventListener('click', () => {
                closeFeedCreateModal();
            });
        }

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                if (forumAuthOverlay && forumAuthOverlay.classList.contains('visible')) {
                    closeForumAuthModal();
                }
                if (feedCreateOverlay && feedCreateOverlay.classList.contains('visible')) {
                    closeFeedCreateModal();
                }
            }
        });

        if (feedSignInButton) {
            feedSignInButton.addEventListener('click', () => {
                openForumAuthModal('join the conversation');
            });
        }

        if (feedCreateButton) {
            feedCreateButton.addEventListener('click', () => {
                openFeedCreateModal();
            });
        }

        if (forumAuthForm) {
            forumAuthForm.addEventListener('submit', event => {
                event.preventDefault();

                const identifier = forumAuthIdentifier ? forumAuthIdentifier.value.trim() : '';
                const password = forumAuthPassword ? forumAuthPassword.value : '';
                const remember = forumAuthRemember ? forumAuthRemember.checked : false;

                if (!identifier || !password) {
                    showForumAuthError('Please provide both your email or username and password.');
                    return;
                }

                if (forumAuthError) {
                    forumAuthError.hidden = true;
                    forumAuthError.textContent = '';
                }

                if (forumAuthSubmit) {
                    if (!forumAuthSubmit.dataset.originalLabel) {
                        forumAuthSubmit.dataset.originalLabel = forumAuthSubmit.textContent;
                    }
                    forumAuthSubmit.disabled = true;
                    forumAuthSubmit.textContent = 'Signing in...';
                }

                const params = new URLSearchParams();
                params.set('identifier', identifier);
                params.set('password', password);
                if (remember) {
                    params.set('remember_me', '1');
                }
                params.set('ajax', '1');

                fetch('Forum/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params,
                    credentials: 'same-origin'
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`Sign in failed with status ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data && data.success) {
                            if (forumAuthSubmit) {
                                forumAuthSubmit.textContent = 'Signed in!';
                            }
                            // Reload to ensure session state and tokens update everywhere.
                            window.location.reload();
                            return;
                        }

                        const message = data && data.message ? data.message : 'Unable to sign in right now. Please try again.';
                        if (data && data.redirect) {
                            window.location.href = data.redirect;
                            return;
                        }
                        showForumAuthError(message);
                    })
                    .catch(error => {
                        console.error('Forum sign-in error:', error);
                        showForumAuthError('We could not reach the forum right now. Please try again in a moment.');
                    })
                    .finally(() => {
                        if (forumAuthSubmit) {
                            forumAuthSubmit.disabled = false;
                            forumAuthSubmit.textContent = forumAuthSubmit.dataset.originalLabel || 'Sign in';
                        }
                    });
            });
        }

        if (feedCreateForm) {
            feedCreateForm.addEventListener('reset', () => {
                clearFeedSelectedFlairs();
            });

            feedCreateForm.addEventListener('submit', event => {
                event.preventDefault();

                if (!requireForumSignIn('create a post')) {
                    return;
                }

                const session = getForumSession();
                if (!session.csrfToken) {
                    openForumAuthModal('create a post');
                    return;
                }

                if (feedCreateError) {
                    feedCreateError.hidden = true;
                    feedCreateError.textContent = '';
                }

                if (feedCreateSubmit) {
                    if (!feedCreateSubmit.dataset.originalLabel) {
                        feedCreateSubmit.dataset.originalLabel = feedCreateSubmit.textContent;
                    }
                    feedCreateSubmit.disabled = true;
                    feedCreateSubmit.textContent = 'Posting...';
                }

                const formData = new FormData(feedCreateForm);
                formData.set('ajax', '1');
                formData.set('action', 'create_post');
                formData.set('csrf_token', session.csrfToken || '');
                formData.set('create_post', '1');

                fetch('Forum/index.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`Create post failed with status ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (!data || !data.success) {
                            const message = data && data.message ? data.message : 'Unable to publish your post right now.';
                            if (feedCreateError) {
                                feedCreateError.textContent = message;
                                feedCreateError.hidden = false;
                            } else {
                                showMessageModal('Post not published', message, 'Close');
                            }
                            if (data && data.requiresAuth) {
                                window.railForumSession.isSignedIn = false;
                                if (typeof window.__refreshNotificationBadge === 'function') {
                                    window.__refreshNotificationBadge();
                                }
                                openForumAuthModal('create a post');
                            }
                            return;
                        }

                        if (feedCreateForm) {
                            feedCreateForm.reset();
                        }

                        closeFeedCreateModal();
                        showMessageModal('Post Published', 'Your post is live on RailJournal.', 'Nice!');
                        loadFeed(true);
                    })
                    .catch(error => {
                        console.error('Forum create post error:', error);
                        const message = 'We could not publish your post right now. Please try again shortly.';
                        if (feedCreateError) {
                            feedCreateError.textContent = message;
                            feedCreateError.hidden = false;
                        } else {
                            showMessageModal('Post not published', message, 'Close');
                        }
                    })
                    .finally(() => {
                        if (feedCreateSubmit) {
                            feedCreateSubmit.disabled = false;
                            feedCreateSubmit.textContent = feedCreateSubmit.dataset.originalLabel || 'Post';
                        }
                    });
            });
        }

        // Setup autocomplete for flair inputs - exact forum implementation
        function setupFeedAutocomplete(inputId, suggestionsId, searchUrl, formatResult, resolveValue = null) {
            const input = document.getElementById(inputId);
            const suggestions = document.getElementById(suggestionsId);
            let selectedIndex = -1;
            let debounceTimer;

            if (!input || !suggestions) return;

            input.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                const query = this.value.trim();

                if (query.length < 1) {
                    suggestions.style.display = 'none';
                    suggestions.hidden = true;
                    removeFeedSelectedFlairByInputId(inputId);
                    return;
                }

                debounceTimer = setTimeout(() => {
                    fetch('Forum/' + searchUrl + '?q=' + encodeURIComponent(query))
                        .then(response => response.json())
                        .then(data => {
                            suggestions.innerHTML = '';
                            selectedIndex = -1;

                            if (Array.isArray(data) && data.length > 0) {
                                data.forEach(item => {
                                    const div = document.createElement('div');
                                    div.className = 'feed-create-suggestion-item suggestion-item';
                                    div.innerHTML = formatResult(item);
                                    div.addEventListener('click', () => {
                                        const resolvedValue = resolveValue
                                            ? resolveValue(item)
                                            : (item.display || item.train_number || item.code || item.Code || item.loco_no || '');
                                        const selectionPayload = Object.assign({}, item, {
                                            selectedValue: resolvedValue || ''
                                        });
                                        updateFeedSelectedFlair(inputId, selectionPayload);
                                        suggestions.style.display = 'none';
                                        suggestions.hidden = true;
                                    });
                                    suggestions.appendChild(div);
                                });
                                suggestions.style.display = 'block';
                                suggestions.hidden = false;
                            } else {
                                suggestions.style.display = 'none';
                                suggestions.hidden = true;
                            }
                        })
                        .catch(error => {
                            console.warn('Autocomplete fetch failed:', inputId, error);
                            suggestions.innerHTML = '';
                            selectedIndex = -1;
                            suggestions.style.display = 'none';
                            suggestions.hidden = true;
                        });
                }, 300);
            });

            input.addEventListener('keydown', function(e) {
                const items = suggestions.querySelectorAll('.feed-create-suggestion-item');
                if (items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                    updateSelection(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = Math.max(selectedIndex - 1, -1);
                    updateSelection(items);
                } else if (e.key === 'Enter' && selectedIndex >= 0) {
                    e.preventDefault();
                    items[selectedIndex].click();
                } else if (e.key === 'Escape') {
                    suggestions.style.display = 'none';
                    suggestions.hidden = true;
                    selectedIndex = -1;
                }
            });

            input.addEventListener('blur', function() {
                setTimeout(() => {
                    suggestions.style.display = 'none';
                    suggestions.hidden = true;
                    selectedIndex = -1;
                }, 200);
            });

            function updateSelection(items) {
                items.forEach((item, index) => {
                    item.classList.toggle('selected', index === selectedIndex);
                });
            }
        }

        // Setup autocomplete for each flair field - exact forum setup
        setupFeedAutocomplete(
            'feed-create-trainno',
            'feed-train-suggestions',
            'train_search.php',
            item => `
                <div class="train-number">${escapeHtml(item.train_number || '')}</div>
                <div class="train-name">${escapeHtml(item.train_name || '')}</div>
            `
        );

        setupFeedAutocomplete(
            'feed-create-locono',
            'feed-loco-suggestions',
            'loco_search.php',
            item => {
                const metaParts = [];
                if (item.type) metaParts.push(item.type);
                if (item.base_shed) metaParts.push(item.base_shed);
                const metaText = metaParts.length ? metaParts.join(' • ') : 'Details unavailable';
                return `
                    <div class="loco-display">${escapeHtml(item.loco_no || '')}</div>
                    <div class="loco-meta">${escapeHtml(metaText)}</div>
                `;
            },
            item => String(item.loco_no || '').replace(/\D/g, '').slice(0, 5)
        );

        setupFeedAutocomplete(
            'feed-create-station',
            'feed-station-suggestions',
            'station_search.php',
            item => `
                <div class="station-code">${escapeHtml((item.code || item.Code || '').toUpperCase())}</div>
                <div class="station-name">${escapeHtml(item.name || item.Name || '')}</div>
            `,
            item => (item.code || item.Code || '').toUpperCase()
        );

        function updateFeedSortButtons(activeSort) {
            feedSortButtons.forEach(button => {
                const isActive = button.dataset.feedSort === activeSort;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        }

        function closeFeedPanel() {
            if (!feedPanel) {
                return;
            }
            feedPanel.classList.remove('visible');
            if (feedIcon) {
                feedIcon.classList.remove('active');
            }
        }

        function openFeedPanel(forceReload = false) {
            if (!feedPanel) {
                return;
            }
            feedPanel.classList.add('visible');
            if (feedIcon) {
                feedIcon.classList.add('active');
            }

            closeNotificationsPanel();
            closeTrainPanel();
            closeStationPanel();
            closeAnalyticsPanel();

            if (!feedInitialized || forceReload) {
                loadFeed(true);
                feedInitialized = true;
            }
        }

        function setFeedLoading(isLoading) {
            feedIsLoading = isLoading;
            if (feedLoadingIndicator) {
                feedLoadingIndicator.hidden = !isLoading;
            }
            if (feedLoadMoreBtn) {
                feedLoadMoreBtn.disabled = isLoading;
            }
        }

        function clearFeedMessages() {
            if (feedEmptyState) {
                feedEmptyState.hidden = true;
            }
            if (feedErrorState) {
                feedErrorState.hidden = true;
            }
        }

        const escapeHtml = (function() {
            if (typeof window.escapeHtml === 'function') {
                try {
                    return window.escapeHtml.bind(window);
                } catch (e) {
                    return window.escapeHtml;
                }
            }
            return function(value) {
                const stringValue = value == null ? '' : String(value);
                return stringValue
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            };
        })();

        if (typeof window.escapeHtml !== 'function') {
            window.escapeHtml = escapeHtml;
        }

        function resolveFeedMediaUrl(mediaItem) {
            if (!mediaItem) {
                return null;
            }

            const raw = String(mediaItem.url || mediaItem.path || mediaItem.file_path || '').trim();
            if (!raw) {
                return null;
            }

            if (/^https?:\/\//i.test(raw)) {
                return raw;
            }

            let normalized = raw.replace(/^\.\/+/, '').replace(/^\/+/, '');
            if (!normalized.startsWith('Forum/')) {
                normalized = `Forum/${normalized}`;
            }
            return normalized;
        }

        function renderFeedPosts(posts, append = true) {
            if (!feedList) {
                return;
            }

            if (!append) {
                feedList.innerHTML = '';
                feedPostState.clear();
            }

            posts.forEach(post => {
                const postId = Number(post.id ?? post.post_id ?? null);
                if (!Number.isFinite(postId) || postId <= 0) {
                    return;
                }

                const card = document.createElement('article');
                card.className = 'feed-card';
                card.dataset.feedPostId = String(postId);
                if (post.permalink) {
                    card.dataset.feedPermalink = post.permalink;
                } else if (post.link_url) {
                    card.dataset.feedPermalink = post.link_url;
                }

                const header = document.createElement('div');
                header.className = 'feed-card-header';

                if (post.flair) {
                    const flair = document.createElement('span');
                    flair.className = 'feed-card-flair';
                    flair.textContent = post.flair;
                    header.appendChild(flair);
                }

                const meta = document.createElement('span');
                meta.className = 'feed-card-meta';
                const metaParts = [`u/${post.username || 'unknown'}`];
                if (post.time_ago) {
                    metaParts.push(post.time_ago);
                }
                meta.textContent = metaParts.join(' • ');
                header.appendChild(meta);

                if (Array.isArray(post.media) && post.media.length > 0) {
                    const mediaBadge = document.createElement('span');
                    mediaBadge.className = 'feed-media-indicator';
                    mediaBadge.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>' + escapeHtml(String(post.media.length));
                    header.appendChild(mediaBadge);
                }

                const title = document.createElement('h3');
                title.className = 'feed-card-title';
                title.textContent = post.title || 'Untitled';

                const snippet = document.createElement('p');
                snippet.className = 'feed-card-snippet';
                snippet.textContent = post.content_preview || '';

                const mediaItems = Array.isArray(post.media)
                    ? post.media.filter(item => resolveFeedMediaUrl(item))
                    : [];

                let mediaContainer = null;
                if (mediaItems.length > 0) {
                    mediaContainer = document.createElement('div');
                    mediaContainer.className = 'feed-card-media';
                    if (mediaItems.length === 1) {
                        mediaContainer.classList.add('feed-card-media-single');
                    }

                    const previewLimit = Math.min(mediaItems.length, 4);
                    for (let index = 0; index < previewLimit; index += 1) {
                        const mediaItem = mediaItems[index];
                        const mediaUrl = resolveFeedMediaUrl(mediaItem);
                        if (!mediaUrl) {
                            continue;
                        }

                        const anchor = document.createElement('a');
                        anchor.href = mediaUrl;
                        anchor.target = '_blank';
                        anchor.rel = 'noopener';

                        const image = document.createElement('img');
                        image.src = mediaUrl;
                        image.loading = 'lazy';
                        image.decoding = 'async';
                        const baseAlt = mediaItem && mediaItem.name
                            ? String(mediaItem.name)
                            : `Post media ${index + 1}`;
                        image.alt = baseAlt;
                        image.onerror = () => {
                            anchor.remove();
                            if (mediaContainer && mediaContainer.children.length === 0) {
                                mediaContainer.remove();
                            }
                        };

                        anchor.appendChild(image);

                        if (index === previewLimit - 1 && mediaItems.length > previewLimit) {
                            const overlay = document.createElement('span');
                            overlay.className = 'feed-card-media-more';
                            overlay.textContent = `+${mediaItems.length - previewLimit}`;
                            anchor.appendChild(overlay);
                        }

                        mediaContainer.appendChild(anchor);
                    }

                    if (!mediaContainer.childElementCount) {
                        mediaContainer = null;
                    }
                }

                const footer = document.createElement('div');
                footer.className = 'feed-card-footer';

                const actions = document.createElement('div');
                actions.className = 'feed-card-actions';

                const upvoteBtn = document.createElement('button');
                upvoteBtn.type = 'button';
                upvoteBtn.className = 'feed-action-button feed-action-upvote';
                upvoteBtn.dataset.postId = String(postId);
                upvoteBtn.dataset.voteValue = '1';
                upvoteBtn.setAttribute('aria-label', `Upvote ${post.title || 'this post'}`);
                upvoteBtn.title = 'Upvote';
                upvoteBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 15l7-7 7 7"></path></svg><span class="feed-action-count"></span>';
                upvoteBtn.addEventListener('click', handleFeedVoteButtonClick);
                actions.appendChild(upvoteBtn);

                const downvoteBtn = document.createElement('button');
                downvoteBtn.type = 'button';
                downvoteBtn.className = 'feed-action-button feed-action-downvote';
                downvoteBtn.dataset.postId = String(postId);
                downvoteBtn.dataset.voteValue = '-1';
                downvoteBtn.setAttribute('aria-label', `Downvote ${post.title || 'this post'}`);
                downvoteBtn.title = 'Downvote';
                downvoteBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 9-7 7-7-7"></path></svg>';
                downvoteBtn.addEventListener('click', handleFeedVoteButtonClick);
                actions.appendChild(downvoteBtn);

                const commentBtn = document.createElement('button');
                commentBtn.type = 'button';
                commentBtn.className = 'feed-action-button feed-action-comment';
                commentBtn.dataset.postId = String(postId);
                commentBtn.setAttribute('aria-label', `View comments for ${post.title || 'this post'}`);
                commentBtn.title = 'View comments';
                commentBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg><span class="feed-action-count"></span>';
                commentBtn.addEventListener('click', handleFeedCommentButtonClick);
                actions.appendChild(commentBtn);

                if (post.link_url) {
                    const linkBadge = document.createElement('span');
                    linkBadge.className = 'feed-card-chip';
                    linkBadge.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>Link';
                    actions.appendChild(linkBadge);
                }

                footer.appendChild(actions);

                const openLink = document.createElement('a');
                openLink.className = 'feed-card-link';
                openLink.href = post.permalink || post.link_url || '#';
                openLink.target = '_blank';
                openLink.rel = 'noopener';
                openLink.innerHTML = 'Open thread<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h10v10"></path><path d="M7 17 17 7"></path></svg>';
                footer.appendChild(openLink);

                card.appendChild(header);
                card.appendChild(title);
                if (post.content_preview) {
                    card.appendChild(snippet);
                }
                if (mediaContainer) {
                    card.appendChild(mediaContainer);
                }
                card.appendChild(footer);

                feedList.appendChild(card);

                const rawScore = Number(post.score);
                const rawComments = Number(post.comment_count);
                const rawUserVote = Number(post.user_vote);
                const normalizedState = {
                    score: Number.isFinite(rawScore) ? rawScore : 0,
                    commentCount: Number.isFinite(rawComments) ? rawComments : 0,
                    userVote: rawUserVote === 1 || rawUserVote === -1 ? rawUserVote : 0
                };

                feedPostState.set(postId, normalizedState);
                updateFeedCardVisual(postId);
            });
        }

        function updateFeedCardVisual(postId) {
            if (!feedList) {
                return;
            }

            const state = feedPostState.get(postId);
            if (!state) {
                return;
            }

            const card = feedList.querySelector(`[data-feed-post-id="${postId}"]`);
            if (!card) {
                return;
            }

            const upvoteBtn = card.querySelector('.feed-action-upvote');
            if (upvoteBtn) {
                const isActive = state.userVote === 1;
                upvoteBtn.classList.toggle('is-active', isActive);
                upvoteBtn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                const countEl = upvoteBtn.querySelector('.feed-action-count');
                if (countEl) {
                    countEl.textContent = Number.isFinite(state.score) ? state.score : 0;
                }
            }

            const downvoteBtn = card.querySelector('.feed-action-downvote');
            if (downvoteBtn) {
                const isActive = state.userVote === -1;
                downvoteBtn.classList.toggle('is-active', isActive);
                downvoteBtn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            }

            const commentBtn = card.querySelector('.feed-action-comment');
            if (commentBtn) {
                const countEl = commentBtn.querySelector('.feed-action-count');
                if (countEl) {
                    countEl.textContent = Number.isFinite(state.commentCount) ? state.commentCount : 0;
                }
            }
        }

        function handleFeedVoteButtonClick(event) {
            const button = event.currentTarget;
            if (!button) {
                return;
            }

            const postId = Number(button.dataset.postId);
            if (!Number.isFinite(postId) || postId <= 0) {
                return;
            }

            if (!requireForumSignIn('vote on posts')) {
                return;
            }

            const voteValue = Number(button.dataset.voteValue);
            if (voteValue !== 1 && voteValue !== -1) {
                return;
            }

            const state = feedPostState.get(postId);
            if (!state) {
                return;
            }

            if (feedVoteInFlight.has(postId)) {
                return;
            }

            const session = getForumSession();
            const previousVote = Number(state.userVote || 0);
            const isRemoving = previousVote === voteValue;
            const resultingVote = isRemoving ? 0 : voteValue;

            const params = new URLSearchParams({
                ajax: '1',
                action: 'vote',
                type: 'post',
                id: String(postId),
                vote: String(voteValue),
                csrf_token: session.csrfToken || ''
            });

            feedVoteInFlight.add(postId);
            button.classList.add('is-busy');

            fetch('Forum/index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params,
                credentials: 'same-origin'
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Vote request failed with status ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data || !data.success) {
                        const message = data && data.message ? data.message : "We couldn't process that vote right now.";
                        if (typeof message === 'string' && message.toLowerCase().includes('login')) {
                            window.railForumSession.isSignedIn = false;
                            if (typeof window.__refreshNotificationBadge === 'function') {
                                window.__refreshNotificationBadge();
                            }
                            openForumAuthModal('vote on posts');
                        } else {
                            showMessageModal('Vote Failed', message, 'Close');
                        }
                        return;
                    }

                    state.score = Number(state.score || 0) + (resultingVote - previousVote);
                    state.userVote = resultingVote;
                    updateFeedCardVisual(postId);
                })
                .catch(error => {
                    console.error('Forum vote error:', error);
                    showMessageModal('Vote Failed', 'Unable to reach the forum right now. Please try again shortly.', 'Close');
                })
                .finally(() => {
                    feedVoteInFlight.delete(postId);
                    button.classList.remove('is-busy');
                });
        }

        function handleFeedCommentButtonClick(event) {
            const button = event.currentTarget;
            if (!button) {
                return;
            }

            const postId = Number(button.dataset.postId);
            if (!Number.isFinite(postId) || postId <= 0) {
                return;
            }

            if (!requireForumSignIn('comment on posts')) {
                return;
            }

            const card = feedList ? feedList.querySelector(`[data-feed-post-id="${postId}"]`) : null;
            const permalink = card && card.dataset.feedPermalink ? card.dataset.feedPermalink : null;

            if (permalink) {
                window.open(permalink, '_blank', 'noopener');
            } else {
                window.open('Forum/', '_blank', 'noopener');
            }
        }

        function loadFeed(reset = false) {
            if (!feedPanel || feedIsLoading || !feedList) {
                return;
            }

            if (reset) {
                feedPage = 1;
                feedHasMore = true;
                feedList.innerHTML = '';
                feedPostState.clear();
                clearFeedMessages();
                if (feedLoadMoreBtn) {
                    feedLoadMoreBtn.hidden = true;
                }
            }

            if (!feedHasMore && !reset) {
                return;
            }

            setFeedLoading(true);
            clearFeedMessages();

            const endpoint = `fetch_forum_feed.php?page=${feedPage}&sort=${encodeURIComponent(feedSort)}`;

            fetch(endpoint, { credentials: 'same-origin' })
                .then(response => response.json())
                .then(data => {
                    if (!data || !data.success) {
                        throw new Error(data && data.message ? data.message : 'Failed to load forum feed');
                    }

                    const posts = Array.isArray(data.posts) ? data.posts : [];
                    renderFeedPosts(posts, !reset);

                    if (feedList.children.length === 0) {
                        if (feedEmptyState) {
                            feedEmptyState.hidden = false;
                        }
                    }

                    feedHasMore = Boolean(data.has_more);
                    feedPage = data.has_more && data.next_page ? data.next_page : feedPage + 1;

                    if (feedLoadMoreBtn) {
                        feedLoadMoreBtn.hidden = !feedHasMore;
                    }
                })
                .catch(error => {
                    console.error('Forum feed error:', error);
                    if (feedErrorState) {
                        feedErrorState.hidden = false;
                        feedErrorState.textContent = 'Unable to load the forum feed right now. Please try again shortly.';
                    }
                })
                .finally(() => {
                    setFeedLoading(false);
                });
        }

        feedSortButtons.forEach(button => {
            button.addEventListener('click', () => {
                const selectedSort = button.dataset.feedSort || 'hot';
                if (selectedSort === feedSort) {
                    return;
                }
                feedSort = selectedSort;
                updateFeedSortButtons(feedSort);
                loadFeed(true);
            });
        });

        updateFeedSortButtons(feedSort);

        if (feedIcon) {
            feedIcon.addEventListener('click', () => {
                if (!feedPanel) {
                    return;
                }
                const isOpen = feedPanel.classList.contains('visible');
                if (isOpen) {
                    closeFeedPanel();
                } else {
                    openFeedPanel();
                }
            });
        }

        if (feedCloseBtn) {
            feedCloseBtn.addEventListener('click', () => {
                closeFeedPanel();
            });
        }

        if (feedLoadMoreBtn) {
            feedLoadMoreBtn.addEventListener('click', () => {
                loadFeed(false);
            });
        }

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && feedPanel && feedPanel.classList.contains('visible')) {
                closeFeedPanel();
            }
        });

        // Expose feed close helper so other modules can dismiss it when opening their panels.
        window.__closeForumFeedPanel = closeFeedPanel;
        
        // --- Realtime Railways Panel Logic ---
        const analyticsIcon = document.getElementById('analytics-icon');
        const analyticsPanel = document.getElementById('analytics-panel');
        const analyticsPanelClose = document.getElementById('analytics-panel-close');
        
        if (analyticsIcon) {
            analyticsIcon.addEventListener('click', () => {
                const isActive = analyticsPanel.classList.toggle('visible');
                analyticsIcon.classList.toggle('active', isActive);
                if (isActive) {
                    closeFeedPanel();
                    closeTrainPanel();
                    closeStationPanel();
                    closeNotificationsPanel();
                }
            });
        }
        if (analyticsPanelClose) {
            analyticsPanelClose.addEventListener('click', closeAnalyticsPanel);
        }

        // --- Nearby Train Click Handler ---
        const nearbyTabContainer = document.getElementById('tab-details');
        
        function handleNearbyTrainClick(event) {
            const popup = event.target.closest('.nearby-train-popup');
            if (!popup) return;

            const trainNo = popup.dataset.trainNo;
            const startDate = popup.dataset.startDate; // YYYY-MM-DD format

            if (!trainNo || !startDate) return;

            const formattedStartDate = convertInputDate(startDate); // Convert to "d Mmm yy"

            const targetTrainData = locoData.find(train =>
                train.Train_no === trainNo && train.Start_date === formattedStartDate
            );

            if (targetTrainData) {
                const targetMarker = allMarkers.find(m => m.trainData.LocoNumber === targetTrainData.LocoNumber);
                map.setView([targetTrainData.latitude, targetTrainData.longitude], 14, { animate: true });
                // A short delay to allow the map to pan before the panel opens
                setTimeout(() => {
                    showLocoPanel(targetTrainData, targetMarker || null);
                }, 500);
            } else {
                showMessageModal('Train Not Found', `Train ${trainNo} could not be found on the map currently. It might be outside the active area.`, 'OK');
            }
        }

        if (nearbyTabContainer) {
            nearbyTabContainer.addEventListener('click', handleNearbyTrainClick);
        }

        // Tab switching logic
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabPanes = document.querySelectorAll('.tab-pane');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                tabButtons.forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');

                const tabId = button.getAttribute('data-tab');
                
                // Ensure that clicking the tab always triggers auto-scroll even if the
                // panel was previously marked as user-scrolled. This flag is short-lived.
                try {
                    const panelEl = button.closest('.train-panel');
                    if (panelEl) {
                        panelEl.dataset.forceAutoScroll = 'true';
                        setTimeout(() => { try { delete panelEl.dataset.forceAutoScroll; } catch (e) {} }, 1200);
                        // For the route tab (Track Train), enable persistent auto-scroll
                        if (tabId === 'route') {
                            panelEl.dataset.routeAutoScrollEnabled = 'true';
                        } else {
                            // Disable route auto-scroll when switching away from route tab
                            delete panelEl.dataset.routeAutoScrollEnabled;
                        }
                    }
                } catch (e) {}
                // Activate the corresponding tab pane immediately so its content is rendered
                // and measurable before we attempt to auto-scroll to the current station.
                // tab panes already activated above before measuring content

                let targetElementId = null;
                if (tabId === 'route') {
                    targetElementId = 'current-station-row';
                } else if (tabId === 'details') {
                    targetElementId = 'nearby-current-station-row';
                } else if (tabId === 'status') {
                    // For About tab, scroll to top
                    const scrollContainer = button.closest('.train-panel').querySelector('.panel-tab-content');
                    if (scrollContainer) {
                        try {
                            const panelForScroll = button.closest('.train-panel');
                            if (panelForScroll) {
                                panelForScroll.dataset.programmaticScroll = 'true';
                                setTimeout(() => { try { delete panelForScroll.dataset.programmaticScroll; } catch (e) {} }, 1000);
                            }
                        } catch (e) {}
                        scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                }

                if (targetElementId) {
                    const scrollContainer = button.closest('.train-panel').querySelector('.panel-tab-content');
                    // If user has manually scrolled this container, do not auto-scroll to current station.
                    try {
                        const panelEl = button.closest('.train-panel');
                        if (panelEl && panelEl.dataset.userScrolled === 'true' && panelEl.dataset.forceAutoScroll !== 'true' && panelEl.dataset.routeAutoScrollEnabled !== 'true') {
                            // skip auto-scroll if user interacted (unless explicitly forced for new train or route tab is active)
                            // still activate tab panes below
                        } else {
                            // Use a timeout to allow the tab content to render before trying to find the element
                            setTimeout(() => {
                                // Prefer finding the target element within the specific tab pane
                                const tabPaneEl = button.closest('.train-panel').querySelector(`#tab-${tabId}`);
                                const currentStationElement = tabPaneEl ? tabPaneEl.querySelector(`#${targetElementId}`) : document.getElementById(targetElementId);
                                if (scrollContainer && currentStationElement) {
                                    const containerRect = scrollContainer.getBoundingClientRect();
                                    const elementRect = currentStationElement.getBoundingClientRect();
                                    const offset = elementRect.top - containerRect.top;
                                    // Scroll to center the element
                                    const desiredScrollTop = scrollContainer.scrollTop + offset - (containerRect.height / 2) + (elementRect.height / 2);

                                    // Mark this panel as performing a programmatic scroll so the
                                    // scroll listener doesn't mistake it for a user interaction.
                                    try {
                                        const panelForScroll = button.closest('.train-panel');
                                        if (panelForScroll) {
                                            panelForScroll.dataset.programmaticScroll = 'true';
                                            setTimeout(() => { try { delete panelForScroll.dataset.programmaticScroll; } catch (e) {} }, 1000);
                                        }
                                    } catch (e) {}

                                    scrollContainer.scrollTo({ top: desiredScrollTop, behavior: 'smooth' });
                                }
                            }, 100);
                        }
                    // end else
                    } catch (err) {
                        // If something goes wrong during auto-scroll calculations, log and continue without interrupting UI
                        console.error('Auto-scroll error:', err);
                    }
                }

                tabPanes.forEach(pane => {
                    if (pane.id === `tab-${tabId}`) {
                        pane.classList.add('active');
                    } else {
                        pane.classList.remove('active');
                    }
                });
            });
        });
        
        // Detect manual scrolling in panel tab content to prevent auto-scroll from overwriting user position
        document.querySelectorAll('.train-panel .panel-tab-content').forEach(container => {
            let scrollTimer = null;
            container.addEventListener('scroll', () => {
                const panelEl = container.closest('.train-panel');
                if (!panelEl) return;
                // If we're in the middle of a programmatic scroll, ignore this event.
                if (panelEl.dataset.programmaticScroll === 'true') return;
                panelEl.dataset.userScrolled = 'true';
                // Disable persistent route auto-scroll when user manually scrolls
                delete panelEl.dataset.routeAutoScrollEnabled;
                // reset the flag after some idle time (e.g., 30s) so auto-scroll can resume later
                if (scrollTimer) clearTimeout(scrollTimer);
                scrollTimer = setTimeout(() => { panelEl.dataset.userScrolled = 'false'; }, 30000);
            }, { passive: true });
        });
        
        document.getElementById('panel-close').onclick = closeTrainPanel;
        document.getElementById('station-panel-close').onclick = closeStationPanel;

        // --- Sidebar and Search Modal Logic ---
        const searchIcon = document.getElementById('search-icon');
        const searchModal = document.getElementById('search-modal');
        const searchModalClose = document.getElementById('search-modal-close');

        function setDefaultStartDate() {
            const dateInput = document.getElementById('start-date-input');
            if (!dateInput) return;

            // Simulate IST (UTC+5.5)
            const now = new Date();
            const istOffset = 5.5 * 60 * 60 * 1000;
            const istDate = new Date(now.getTime() + istOffset);

            const istHour = istDate.getUTCHours();
            let targetDate = istDate;
            
            // If time is between 12:00 AM and 6:59 AM IST, set to yesterday
            if (istHour >= 0 && istHour < 7) {
                targetDate.setUTCDate(targetDate.getUTCDate() - 1);
            }
            
            const year = targetDate.getUTCFullYear();
            const month = String(targetDate.getUTCMonth() + 1).padStart(2, '0');
            const day = String(targetDate.getUTCDate()).padStart(2, '0');

            dateInput.value = `${year}-${month}-${day}`;
        }

        function openSearchModal() {
            closeNotificationsPanel();
            if (searchModal) {
                searchModal.classList.add('visible');
                setDefaultStartDate(); // Set date when modal opens
                // Reset form state
                const trainNumberInput = document.getElementById('train-number-input');
                const suggestionsContainer = document.getElementById('suggestions-container');
                const searchError = document.getElementById('search-error');
                if(trainNumberInput) trainNumberInput.value = '';
                if(suggestionsContainer) suggestionsContainer.style.display = 'none';
                if(searchError) searchError.style.display = 'none';
            }
        }

        function closeSearchModal() {
            if (searchModal) searchModal.classList.remove('visible');
        }

        function openFiltersModal() {
            closeNotificationsPanel();
            if (filtersModal) {
                filtersModal.classList.add('visible');
            }
        }

        function closeFiltersModal() {
            if (filtersModal) filtersModal.classList.remove('visible');
        }

        if(searchIcon) searchIcon.addEventListener('click', openSearchModal);
        if(searchModalClose) searchModalClose.addEventListener('click', closeSearchModal);

        if (notificationsIcon) {
            notificationsIcon.addEventListener('click', event => {
                event.preventDefault();

                const session = getForumSession();
                if (!session.isSignedIn) {
                    openForumAuthModal('view notifications');
                    return;
                }

                const isOpen = notificationsPanel && notificationsPanel.classList.contains('visible');
                if (isOpen) {
                    closeNotificationsPanel();
                } else {
                    openNotificationsPanel();
                }
            });
        }

        if (notificationsCloseBtn) {
            notificationsCloseBtn.addEventListener('click', () => {
                closeNotificationsPanel();
            });
        }

        if (notificationsRefreshBtn) {
            notificationsRefreshBtn.addEventListener('click', () => {
                const shouldMarkRead = Boolean(notificationsPanel && notificationsPanel.classList.contains('visible'));
                loadNotifications(shouldMarkRead);
            });
        }

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && notificationsPanel && notificationsPanel.classList.contains('visible')) {
                closeNotificationsPanel();
            }
        });

        const initialForumSession = getForumSession();
        if (initialForumSession.isSignedIn) {
            refreshNotificationBadge();
        } else if (notificationsBadge) {
            notificationsBadge.textContent = '';
            notificationsBadge.hidden = true;
        }

        // Filters modal event listeners
        const filtersIcon = document.getElementById('filters-icon');
        const filtersModal = document.getElementById('filters-modal');
        const filtersModalClose = document.getElementById('filters-modal-close');
        const applyFiltersBtn = document.getElementById('apply-filters-btn');
        const resetFiltersBtn = document.getElementById('reset-filters-btn');
        const filterAllCheckbox = document.getElementById('filter-all');

        if(filtersIcon) filtersIcon.addEventListener('click', openFiltersModal);
        if(filtersModalClose) filtersModalClose.addEventListener('click', closeFiltersModal);

        // Close filters modal if user clicks on the background overlay
        if (filtersModal) {
            filtersModal.addEventListener('click', (event) => {
                if (event.target === filtersModal) {
                    closeFiltersModal();
                }
            });
        }

        // Filter functionality
        // let activeFilters = new Set(); // Store active filter types - moved to global scope

    updateMarkerVisibility = function updateMarkerVisibility() {
            if (!individualMarkersLayerGroup) {
                console.log('No individualMarkersLayerGroup');
                return;
            }

            if (!filtersApplied) {
                console.log('No filters applied, showing all markers except null TRAIN_SUB_TYPE');
                individualMarkersLayerGroup.eachLayer(marker => {
                    const trainData = marker.trainData;
                    if (!trainData || !trainData.TRAIN_SUB_TYPE) {
                        marker.setOpacity(0); // Hide null TRAIN_SUB_TYPE trains
                    } else {
                        marker.setOpacity(1);
                    }
                });
                return;
            }

            console.log('Updating marker visibility, active filters:', Array.from(activeFilters));
            let visibleCount = 0;
            let hiddenCount = 0;

            individualMarkersLayerGroup.eachLayer(marker => {
                const trainData = marker.trainData;
                if (!trainData) {
                    console.log('Marker has no trainData');
                    marker.setOpacity(1);
                    visibleCount++;
                    return;
                }

                const trainType = trainData.TRAIN_SUB_TYPE;
                if (!trainType) {
                    // Only show trains with null TRAIN_SUB_TYPE when filters are applied AND all filters are selected
                    const allFiltersSelected = document.querySelectorAll('.filter-type:checked').length === document.querySelectorAll('.filter-type').length;
                    marker.setOpacity(filtersApplied && allFiltersSelected ? 1 : 0);
                    if (filtersApplied && allFiltersSelected) visibleCount++; else hiddenCount++;
                    return;
                }

                // Check if this train type matches any active filter
                const trainTypes = trainType.split(',').map(t => t.trim());
                let shouldShow = false;
                for (const type of trainTypes) {
                    if (activeFilters.has(type)) {
                        shouldShow = true;
                        break;
                    }
                }

                marker.setOpacity(shouldShow ? 1 : 0);
                if (shouldShow) visibleCount++; else hiddenCount++;
            });
            
            console.log(`Markers updated: ${visibleCount} visible, ${hiddenCount} hidden`);
    };

        function applyFilters() {
            activeFilters.clear();
            
            const filterCheckboxes = document.querySelectorAll('.filter-type:checked');
            if (filterCheckboxes.length === 0) {
                // If no checkboxes are checked, hide all markers
                console.log('No filters selected, hiding all markers');
                filtersApplied = true;
            } else {
                filterCheckboxes.forEach(checkbox => {
                    const types = checkbox.getAttribute('data-types').split(',');
                    types.forEach(type => activeFilters.add(type.trim()));
                });
                console.log('Applied filters:', Array.from(activeFilters));
                filtersApplied = true;
            }

            updateMarkerVisibility();
            closeFiltersModal();
        }

        function resetFilters() {
            // Reset all checkboxes to checked
            document.querySelectorAll('.filter-type').forEach(checkbox => {
                checkbox.checked = true;
            });
            filterAllCheckbox.checked = true;
            
            // Add all available types to active filters
            activeFilters.clear();
            const allTypes = ['RAJ', 'DRNT', 'SHT', 'JSH', 'VNDB', 'TEJ', 'UDAY', 'MAMN', 'DDCK', 'GBR', 'AMTB', 'HMSF', 'VNDM', 'SUF', 'MEX', 'MXMU', 'MXDU', 'ANTY', 'CLON', 'RTOD', 'TOD', 'TODU', 'PUJA', 'SUMR', 'PILT', 'EXRH', 'PPSP', 'PAS', 'PLOW', 'MEMU', 'DMU', 'EMU', 'MMTS', 'SUB', 'RPCG'];
            allTypes.forEach(type => activeFilters.add(type));

            filtersApplied = false; // Reset to show all markers
            updateMarkerVisibility();
        }

        // Handle "All Trains" checkbox
        if (filterAllCheckbox) {
            filterAllCheckbox.addEventListener('change', (e) => {
                const isChecked = e.target.checked;
                document.querySelectorAll('.filter-type').forEach(checkbox => {
                    checkbox.checked = isChecked;
                });
            });
        }

        // Handle individual filter checkboxes
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('filter-type')) {
                const allChecked = document.querySelectorAll('.filter-type:checked').length === document.querySelectorAll('.filter-type').length;
                filterAllCheckbox.checked = allChecked;
            }
        });

        if(applyFiltersBtn) applyFiltersBtn.addEventListener('click', applyFilters);
        if(resetFiltersBtn) resetFiltersBtn.addEventListener('click', resetFilters);

        // Initialize with all filters active
        // function initializeFilters() { ... } - removed, using filtersApplied flag instead
        
        // Call initializeFilters when DOM is ready
        // initializeFilters(); - removed

        // Close modal if user clicks on the background overlay
        if (searchModal) {
            searchModal.addEventListener('click', (event) => {
                if (event.target === searchModal) {
                    closeSearchModal();
                }
            });
        }
        
        const searchForm = document.getElementById('train-search-form');
        const trainNumberInput = document.getElementById('train-number-input');
        const suggestionsContainer = document.getElementById('suggestions-container');
        const searchError = document.getElementById('search-error');

        // --- Search Suggestions Logic ---
        async function fetchTrainSuggestions(query) {
            if (query.length < 2) {
                return [];
            }
            try {
                // Fetch suggestions from the live API
                const response = await fetch(`fetch_train_number_suggestion.php?query=${encodeURIComponent(query)}`);
                if (!response.ok) {
                    console.error('Network response was not ok for train suggestions.');
                    return [];
                }
                const data = await response.json();
                // Return suggestions if the API call was successful and data is in the expected format
                if (data.ok && Array.isArray(data.suggestions)) {
                    return data.suggestions;
                }
                return [];
            } catch (error) {
                console.error('Error fetching train suggestions:', error);
                return [];
            }
        }

        function renderSuggestions(suggestions) {
            if (!suggestionsContainer) return;
            suggestionsContainer.innerHTML = '';
            if (suggestions.length === 0) {
                suggestionsContainer.style.display = 'none';
                return;
            }

            suggestions.forEach(suggestion => {
                const item = document.createElement('div');
                item.className = 'suggestion-item';
                item.innerHTML = `<span class="number">${suggestion.number}</span> <span class="name">${suggestion.name}</span>`;
                item.addEventListener('click', () => {
                    if (trainNumberInput) trainNumberInput.value = suggestion.number;
                    suggestionsContainer.style.display = 'none';
                });
                suggestionsContainer.appendChild(item);
            });
            suggestionsContainer.style.display = 'block';
        }

        if (trainNumberInput) {
            trainNumberInput.addEventListener('input', async () => {
                const query = trainNumberInput.value;
                if (query.length > 1) { // Start suggesting after 2 characters
                    const suggestions = await fetchTrainSuggestions(query);
                    renderSuggestions(suggestions);
                } else {
                    if (suggestionsContainer) suggestionsContainer.style.display = 'none';
                }
            });
        }
        document.addEventListener('click', (e) => {
            if (suggestionsContainer && trainNumberInput && !trainNumberInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                suggestionsContainer.style.display = 'none';
            }
        });


        if (searchForm) {
            searchForm.addEventListener('submit', (event) => {
                event.preventDefault();
                if(searchError) {
                    searchError.style.display = 'none';
                    searchError.textContent = '';
                }

                const trainNumber = trainNumberInput ? trainNumberInput.value.trim() : '';
                const startDateValue = document.getElementById('start-date-input').value;
                
                if (!/^\d{1,5}$/.test(trainNumber)) {
                    if(searchError) {
                        searchError.textContent = 'Please enter a valid train number (up to 5 digits).';
                        searchError.style.display = 'block';
                    }
                    return;
                }

                let finalMatch = null;

                // 1. Search by Train Number (with date filter if provided)
                const potentialTrainMatches = locoData.filter(train => train.Train_no === trainNumber);
                if (potentialTrainMatches.length > 0) {
                    if (startDateValue) {
                        const formattedDate = convertInputDate(startDateValue);
                        finalMatch = potentialTrainMatches.find(train => train.Start_date === formattedDate);
                    } else {
                        finalMatch = potentialTrainMatches[0]; // Default to first one found
                    }
                }

                // 2. If no match by train number, fallback to Loco Number search
                if (!finalMatch) {
                    finalMatch = locoData.find(train => String(train.LocoNumber) === trainNumber);
                }
                
                // 3. Process the final result
                if (finalMatch) {
                    const foundMarker = allMarkers.find(m => m.trainData && m.trainData.LocoNumber === finalMatch.LocoNumber);
                    closeSearchModal();
                    map.setView([finalMatch.latitude, finalMatch.longitude], 14, { animate: true });
                    setTimeout(() => { showLocoPanel(finalMatch, foundMarker || null); }, 500);
                } else {
                    if(searchError) {
                        searchError.textContent = 'Train not found for the specified date, or not currently running on the map.';
                        searchError.style.display = 'block';
                    }
                }
            });
        }
        // --- End of Sidebar and Search Modal Logic ---

        // --- Loco Info Modal and More Options Logic ---
        const moreOptionsBtn = document.getElementById('loco-info-menu-btn');
        const moreOptionsDropdown = document.getElementById('more-options-dropdown');
        const openLocoInfoBtn = document.getElementById('open-loco-info-btn');
        const locoInfoModal = document.getElementById('loco-info-modal');
        const locoInfoModalClose = document.getElementById('loco-info-modal-close');
        const locoStartDateInput = document.getElementById('loco-start-date-input');
        const locoTrainNoInput = document.getElementById('loco-train-no-input');
        const locoDateSubmitBtn = document.getElementById('loco-date-submit-btn');

        if (moreOptionsBtn) {
            moreOptionsBtn.addEventListener('click', (event) => {
                event.stopPropagation(); // Prevent the window click from closing it immediately
                if (moreOptionsDropdown) moreOptionsDropdown.classList.toggle('visible');
            });
        }
        
        if (openLocoInfoBtn) {
            openLocoInfoBtn.addEventListener('click', () => {
                if (locoInfoModal) locoInfoModal.classList.add('visible');
                if (moreOptionsDropdown) moreOptionsDropdown.classList.remove('visible');
                // Pre-fill the inputs with current train data if available
                const panel = document.getElementById('train-panel');
                if (panel && panel.dataset.startDate && locoStartDateInput) {
                    locoStartDateInput.value = panel.dataset.startDate;
                }
                if (panel && panel.dataset.trainNo && locoTrainNoInput) {
                    locoTrainNoInput.value = panel.dataset.trainNo;
                }
                // Update date display
                const dateDisplay = document.getElementById('loco-info-date-display');
                if (dateDisplay && panel && panel.dataset.startDate && panel.dataset.trainNo) {
                    const currentDate = panel.dataset.startDate;
                    const currentTrainNo = panel.dataset.trainNo;
                    const formattedDate = new Date(currentDate).toLocaleDateString('en-IN', {
                        day: 'numeric',
                        month: 'short',
                        year: 'numeric'
                    });
                    dateDisplay.textContent = `Data for: Train ${currentTrainNo} - ${formattedDate}`;
                }
            });
        }

        if(locoInfoModalClose) {
            locoInfoModalClose.addEventListener('click', () => {
                if(locoInfoModal) locoInfoModal.classList.remove('visible');
            });
        }

        if(locoDateSubmitBtn) {
            locoDateSubmitBtn.addEventListener('click', async () => {
                const newDate = locoStartDateInput ? locoStartDateInput.value : '';
                const newTrainNo = locoTrainNoInput ? locoTrainNoInput.value.trim() : '';

                if (!newTrainNo && !newDate) {
                    alert('Please enter a train number or select a date');
                    return;
                }

                if (!newTrainNo) {
                    alert('Please enter a train number');
                    return;
                }

                // Show loading state
                locoDateSubmitBtn.disabled = true;
                locoDateSubmitBtn.textContent = 'Loading...';

                try {
                    // Make API call to fetch locomotive details
                    const response = await fetch(`fetch_loco_details.php?trainNo=${newTrainNo}&date=${newDate}`);
                    const data = await response.json();

                    const panel = document.getElementById('train-panel');

                    if (data.ok && data.rows && data.rows.length > 0) {
                        // Extract unique locomotive numbers and their details
                        const locoDetails = {};
                        data.rows.forEach(row => {
                            if (row.loco_no) {
                                locoDetails[row.loco_no] = {
                                    type: row.type || 'Unknown',
                                    base_shed: row.base_shed || 'Unknown',
                                    owning_rly: row.owning_rly || 'Unknown'
                                };
                            }
                        });

                        // If no detailed info available, try to get from existing modal data
                        const existingType = document.getElementById('modal-loco-type').textContent;
                        const existingShed = document.getElementById('modal-loco-shed').textContent;
                        const existingRailway = document.getElementById('modal-loco-railway').textContent;

                        // Get unique loco numbers
                        const uniqueLocoNos = Object.keys(locoDetails);
                        const locoNumbers = uniqueLocoNos.join(', ');

                        // Update modal with new locomotive information
                        setElementText(document.getElementById('modal-loco-number'), locoNumbers);

                        // Update date display
                        const dateDisplay = document.getElementById('loco-info-date-display');
                        if (dateDisplay) {
                            let displayText = `Train ${newTrainNo}`;
                            if (newDate) {
                                const formattedDate = new Date(newDate).toLocaleDateString('en-IN', {
                                    day: 'numeric',
                                    month: 'short',
                                    year: 'numeric'
                                });
                                displayText += ` - ${formattedDate}`;
                            }
                            dateDisplay.textContent = `Data for: ${displayText}`;
                        }

                        // For multiple locos, show combined info or primary loco info
                        if (uniqueLocoNos.length === 1) {
                            const locoNo = uniqueLocoNos[0];
                            const details = locoDetails[locoNo];
                            setElementText(document.getElementById('modal-loco-type'), details.type !== 'Unknown' ? details.type : (existingType !== '-' ? existingType : 'Unknown'));
                            setElementText(document.getElementById('modal-loco-shed'), details.base_shed !== 'Unknown' ? details.base_shed : (existingShed !== '-' ? existingShed : 'Unknown'));
                            setElementText(document.getElementById('modal-loco-railway'), details.owning_rly !== 'Unknown' ? details.owning_rly : (existingRailway !== '-' ? existingRailway : 'Unknown'));
                        } else {
                            // For multiple locos, show combined info or primary loco info
                            const types = uniqueLocoNos.map(loco => locoDetails[loco].type).filter(type => type !== 'Unknown');
                            const sheds = uniqueLocoNos.map(loco => locoDetails[loco].base_shed).filter(shed => shed !== 'Unknown');
                            const railways = uniqueLocoNos.map(loco => locoDetails[loco].owning_rly).filter(rly => rly !== 'Unknown');

                            setElementText(document.getElementById('modal-loco-type'), types.length > 0 ? [...new Set(types)].join(', ') : (existingType !== '-' ? existingType : 'Multiple'));
                            setElementText(document.getElementById('modal-loco-shed'), sheds.length > 0 ? [...new Set(sheds)].join(', ') : (existingShed !== '-' ? existingShed : 'Multiple'));
                            setElementText(document.getElementById('modal-loco-railway'), railways.length > 0 ? [...new Set(railways)].join(', ') : (existingRailway !== '-' ? existingRailway : 'Multiple'));
                        }

                        // Update panel dataset with new data
                        panel.dataset.startDate = newDate;
                        panel.dataset.trainNo = newTrainNo;

                        // Keep modal open to show updated info
                        // Modal stays open so user can see the updated locomotive information
                    } else {
                        // No locomotive data found - set all fields to "-"
                        setElementText(document.getElementById('modal-loco-number'), '-');
                        setElementText(document.getElementById('modal-loco-type'), '-');
                        setElementText(document.getElementById('modal-loco-shed'), '-');
                        setElementText(document.getElementById('modal-loco-railway'), '-');

                        // Update date display even when no data is found
                        const dateDisplay = document.getElementById('loco-info-date-display');
                        if (dateDisplay) {
                            let displayText = `Train ${newTrainNo}`;
                            if (newDate) {
                                const formattedDate = new Date(newDate).toLocaleDateString('en-IN', {
                                    day: 'numeric',
                                    month: 'short',
                                    year: 'numeric'
                                });
                                displayText += ` - ${formattedDate}`;
                            }
                            dateDisplay.textContent = `Data for: ${displayText}`;
                        }

                        // Update panel dataset with new data
                        panel.dataset.startDate = newDate;
                        panel.dataset.trainNo = newTrainNo;
                    }
                } catch (error) {
                    console.error('Error fetching locomotive details:', error);
                    alert('Error fetching locomotive details. Please try again.');
                } finally {
                    // Reset button state
                    locoDateSubmitBtn.disabled = false;
                    locoDateSubmitBtn.textContent = 'Update Train Data';
                }
            });
        }
        if(locoInfoModal) {
            locoInfoModal.addEventListener('click', (e) => {
                if(e.target === locoInfoModal) {
                    locoInfoModal.classList.remove('visible');
                }
            });
        }

        // Close dropdown when clicking outside
        window.addEventListener('click', (e) => {
            if (moreOptionsDropdown && moreOptionsDropdown.classList.contains('visible')) {
                const container = moreOptionsBtn.parentElement;
                if (container && !container.contains(e.target)) {
                    moreOptionsDropdown.classList.remove('visible');
                }
            }
        });
        // --- End of Loco Info Modal and More Options Logic ---

        // --- Footer Logic ---
        const appFooter = document.getElementById('app-footer');
        // Use matchMedia to check the screen width against the CSS breakpoint
        if (appFooter && window.matchMedia('(min-width: 768px)').matches) {
            setTimeout(() => {
                appFooter.style.transition = 'opacity 0.5s ease';
                appFooter.style.opacity = '0';
                setTimeout(() => {
                    appFooter.style.display = 'none';
                }, 500); // Wait for fade out to complete
            }, 5000); // 5 seconds
        }
    });
    
    
    const infoModal = document.getElementById('info-modal');
    // Ensure the close button reliably hides the modal via onclick assignment (avoids multiple listeners)
    const infoModalCloseBtn = document.getElementById('info-modal-close-button');
    if (infoModalCloseBtn) infoModalCloseBtn.onclick = () => { setElementDisplay(infoModal, false); };

    function showMessageModal(title, message, buttonText) {
        if(!infoModal) return;
        const h3 = infoModal.querySelector('h3');
        const p = infoModal.querySelector('p');
        const button = infoModal.querySelector('button');
        if(h3) h3.textContent = title;
        if(p) p.textContent = message;
        if(button) {
            button.textContent = buttonText || 'OK';
            // Assign onclick directly so Close works even if other listeners were added elsewhere
            button.onclick = () => { setElementDisplay(infoModal, false); };
        }
        setElementDisplay(infoModal, true);
    }

    // Show a message modal that runs a callback when the main button is clicked.
    // The callback receives the button element so callers can disable it or change text.
    function showMessageModalWithAction(title, message, buttonText, onAction) {
        if (!infoModal) return;
        const h3 = infoModal.querySelector('h3');
        const p = infoModal.querySelector('p');
        const button = infoModal.querySelector('button');
        if (h3) h3.textContent = title;
        if (p) p.textContent = message;
        if (button) {
            button.textContent = buttonText || 'OK';
            // Assign onclick so it's the single active handler and won't accumulate
            button.onclick = function () {
                // hide modal first
                setElementDisplay(infoModal, false);
                try {
                    if (typeof onAction === 'function') onAction(button);
                } catch (err) {
                    console.error('Error in modal action callback', err);
                }
            };

            // Populate route summary (source/destination) using available profile/master data
            try {
                const srcCode = data.TRAIN_SRC || data.Source || '-';
                const dstCode = data.TRAIN_DSTN || data.Destination || '-';
                const srcName = data.TRAIN_SRC_NAME || data.SourceName || data.SourceNameFull || '-';
                const dstName = data.TRAIN_DSTN_NAME || data.DestinationName || data.DestinationNameFull || '-';
                setElementText(document.getElementById('train-src-code'), srcCode);
                setElementText(document.getElementById('train-dst-code'), dstCode);
                setElementText(document.getElementById('train-src-name'), srcName);
                setElementText(document.getElementById('train-dst-name'), dstName);
            } catch (e) { console.warn('Could not populate route summary', e); }
        }
        setElementDisplay(infoModal, true);
    }

    // Follow Train button: hit fetch_follow_train.php with train_no and start_date every click
    (function attachShareTrainHandler(){
        const shareBtn = document.getElementById('share-train-btn');
        if (!shareBtn) return;

        let isRequestInProgress = false;

        shareBtn.addEventListener('click', (e) => {
            e.preventDefault();
            // Find the train context from the panel dataset if available
            const panel = document.getElementById('train-panel');
            let trainNo = null;
            let startDate = null;

            if (panel) {
                trainNo = panel.dataset.trainNo || null;
                startDate = panel.dataset.startDate || null;
            }

            // Fallback: try to read from visible details fields
            if (!trainNo) {
                const tn = document.getElementById('details-train-name')?.textContent || null;
                // tn may contain name not number, so try elements that may contain number
                const possible = document.querySelector('[data-train-no]');
                if (possible) trainNo = possible.dataset.trainNo || trainNo;
            }
            if (!startDate) {
                startDate = document.getElementById('details-start-date')?.textContent || null;
                // try to convert short date to yyyy-mm-dd if needed
                if (startDate && startDate.match(/^\d{1,2} [A-Za-z]{3} \d{2}$/)) {
                    startDate = convertShortDateToYYYYMMDD(startDate);
                }
            }

            if (!trainNo || !startDate) {
                console.warn('Follow Train: missing train_no or start_date', {trainNo, startDate});
                showMessageModal('Follow Train', 'Train information is not available to follow right now.', 'Close');
                return;
            }

            // Prevent double clicks creating parallel requests
            if (isRequestInProgress) return;
            isRequestInProgress = true;

            // Visual feedback
            const originalText = shareBtn.textContent;
            shareBtn.textContent = 'Following...';
            shareBtn.disabled = true;

            // Prepare abort controller for cancellation
            const controller = new AbortController();
            const { signal } = controller;

            const url = `fetch_follow_train.php?train_no=${encodeURIComponent(trainNo)}&start_date=${encodeURIComponent(startDate)}`;

            // Show loading overlay while trajectory loads
            const followOverlay = document.getElementById('follow-overlay');
            if (followOverlay) {
                followOverlay.classList.add('visible');
                // Clicking on overlay cancels the request
                followOverlay.onclick = (ev) => {
                    // only cancel when clicking outside the loader
                    if (ev.target === followOverlay) {
                        controller.abort();
                        hideUndoSnackbar();
                        if (followOverlay) followOverlay.classList.remove('visible');
                        shareBtn.textContent = originalText;
                        shareBtn.disabled = false;
                        isRequestInProgress = false;
                    }
                };
            }

            fetch(url, { method: 'GET', credentials: 'same-origin', signal })
                .then(resp => {
                    if (!resp.ok) throw new Error('Network response was not ok: ' + resp.status);
                    return resp.json();
                })
                .then(apiResp => {
                    console.log('fetch_follow_train response', apiResp);

                    // Validate response
                    if (!apiResp || !apiResp.ok || !Array.isArray(apiResp.data) || apiResp.data.length === 0) {
                        showMessageModal('Follow Train', 'No follow data returned by the server for this train.', 'Close');
                        return;
                    }

                    // Close the panel immediately and prepare to follow
                    const panel = document.getElementById('train-panel');
                    if (panel) panel.classList.remove('visible');

                    try {
                        // Mark that we're following so render routines don't re-add markers
                        isFollowing = true;

                        // Hide other markers by removing them from the individualMarkersLayerGroup and saving them
                        savedOtherMarkers = [];
                        individualMarkersLayerGroup.eachLayer(layer => {
                            savedOtherMarkers.push(layer);
                        });
                        // Clear the layer of individual markers
                        individualMarkersLayerGroup.clearLayers();

                        // Clear previous trajectory
                        followTrajectoryLayer.clearLayers();

                        // Sort data oldest -> newest by recvDatetime
                        const points = apiResp.data.slice().sort((a,b) => new Date(a.recvDatetime) - new Date(b.recvDatetime));

                        // Start animation token
                        trajectoryAnimationToken.cancelled = false;

                        // Save points into followAnimationState so Stop/Skip are available even before drawing starts
                        followAnimationState.points = points;
                        followAnimationState.currentIndex = 0;
                        followAnimationState.registeredMarkers = [];
                        followAnimationState.livePolyline = null;
                        followAnimationState.token = trajectoryAnimationToken;

                        // Set following flag and minimize panel so the user sees controls
                        isFollowing = true;
                        minimizeTrainPanel();

                        // Show an explicit modal and wait for user to start the drawing.
                        showMessageModalWithAction(
                            'Follow Train',
                            'The train trajectory is now displayed on the map. Use Stop Following to exit follow mode. Click Start Drawing to begin the animated playback.',
                            'Start Drawing',
                            (btn) => {
                                // disable the button immediately to prevent double-start
                                try { btn.disabled = true; btn.textContent = 'Starting...'; } catch(e){}
                                (async () => {
                                    try {
                                        await animateTrajectory(points, trajectoryAnimationToken);
                                        if (!(trajectoryAnimationToken && trajectoryAnimationToken.cancelled)) {
                                            // After a successful animation, ensure minimize remains
                                            isFollowing = true;
                                            minimizeTrainPanel();
                                        }
                                    } catch (e) {
                                        console.error('Trajectory animation error', e);
                                    }
                                })();
                            }
                        );
                    } catch (err) {
                        console.error('Error drawing trajectory', err);
                        showMessageModal('Follow Train', 'Failed to draw the train trajectory. Try again.', 'Close');
                    }
                })
                .catch(err => {
                    if (err.name === 'AbortError') {
                        console.log('Follow request aborted');
                        showMessageModal('Follow Train', 'Follow cancelled.', 'Close');
                    } else {
                        console.error('Error sending follow train request', err);
                        showMessageModal('Follow Train', 'Failed to send follow request. Please try again.', 'Close');
                    }
                })
                .finally(() => {
                    isRequestInProgress = false;
                    shareBtn.textContent = originalText;
                    shareBtn.disabled = false;
                    if (followOverlay) followOverlay.classList.remove('visible');
                });
        });
    })();

    // Track Locomotive button handler
    (function attachTrackLocomotiveHandler(){
        const trackLocomotiveBtn = document.getElementById('track-locomotive-btn');
        if (!trackLocomotiveBtn) return;

        trackLocomotiveBtn.addEventListener('click', (e) => {
            e.preventDefault();
            
            // Hide the dropdown menu
            const moreOptionsDropdown = document.getElementById('more-options-dropdown');
            if (moreOptionsDropdown) moreOptionsDropdown.classList.remove('visible');
            
            // Simple confirmation message for locomotive tracking
            showMessageModal('Track Locomotive', 'Locomotive tracking has been activated for the current train.', 'Close');
        });
    })();

    // Analytics panel functions
    function parseDelayToMinutes(delayString) {
        if (!delayString || typeof delayString !== 'string') return 0;

        // Parse strings like "87 hr 51 min", "50 hr", "36 hr 28 min"
        const hrMatch = delayString.match(/(\d+)\s*hr/i);
        const minMatch = delayString.match(/(\d+)\s*min/i);

        let totalMinutes = 0;
        if (hrMatch) {
            totalMinutes += parseInt(hrMatch[1], 10) * 60;
        }
        if (minMatch) {
            totalMinutes += parseInt(minMatch[1], 10);
        }

        return totalMinutes;
    }

    function closeAnalyticsPanel() {
        const panel = document.getElementById('analytics-panel');
        if (panel) {
            panel.classList.remove('visible');
        }
    }

    // Analytics data cache
    let analyticsDataCache = null;
    let analyticsDataTimestamp = null;
    const ANALYTICS_CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

    function fetchAndRenderAnalytics() {
        // Check if we have valid cached data
        if (analyticsDataCache && analyticsDataTimestamp && 
            (Date.now() - analyticsDataTimestamp) < ANALYTICS_CACHE_DURATION) {
            // Use cached data
            renderAnalyticsFromData(analyticsDataCache);
            return;
        }

        // Show loading spinners
        const busiestContainer = document.getElementById('busiest-sections-list');
        const delayedContainer = document.getElementById('most-delayed-list');

        if (busiestContainer) {
            busiestContainer.innerHTML = '<div class="loader" style="margin: 20px auto;"></div>';
        }
        if (delayedContainer) {
            delayedContainer.innerHTML = '<div class="loader" style="margin: 20px auto;"></div>';
        }

        fetch('fetch_analytics.php')
            .then(response => response.json())
            .then(data => {
                // Cache the data
                analyticsDataCache = data;
                analyticsDataTimestamp = Date.now();
                
                renderAnalyticsFromData(data);
            })
            .catch(error => {
                console.error('Error fetching analytics data:', error);
                // Hide loading spinners and show error message
                if (busiestContainer) {
                    busiestContainer.innerHTML = '<div style="text-align: center; color: var(--text-secondary); padding: 20px;">Failed to load data</div>';
                }
                if (delayedContainer) {
                    delayedContainer.innerHTML = '<div style="text-align: center; color: var(--text-secondary); padding: 20px;">Failed to load data</div>';
                }
            });
    }

    function renderAnalyticsFromData(data) {
        if (data.busiest_sections) {
            renderBusiestSectionsChart(data.busiest_sections);
        }
        if (data.most_delayed_trains) {
            renderMostDelayedTrainsChart(data.most_delayed_trains);
        }
    }

    function renderBusiestSectionsChart(sections) {
        const container = document.getElementById('busiest-sections-list');
        if (!container) return;

        // Clear loading content and add canvas
        container.innerHTML = '<canvas id="busiest-sections-chart" width="400" height="300" style="max-height: 300px; width: 100%;"></canvas>';

        const ctx = document.getElementById('busiest-sections-chart');
        if (!ctx) return;

        // Ensure canvas has proper dimensions
        ctx.width = ctx.offsetWidth || 400;
        ctx.height = ctx.offsetHeight || 300;

        // Small delay to ensure DOM is updated
        setTimeout(() => {
            // Destroy existing chart
            if (busiestSectionsChart) {
                busiestSectionsChart.destroy();
            }

        const labels = sections.map(section => section.major_section);
        const data = sections.map(section => section.occurrences);
        
        busiestSectionsChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data, // Use occurrence counts as labels for y-axis
                datasets: [{
                    label: 'Number of Trains',
                    data: data, // Use occurrence counts as data for bar lengths
                    backgroundColor: 'rgba(0, 123, 255, 0.6)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 1,
                    // Add data labels inside bars
                    datalabels: {
                        anchor: 'center',
                        align: 'center',
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 11
                        },
                        formatter: function(value, context) {
                            return sections[context.dataIndex].major_section;
                        }
                    }
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    datalabels: {
                        display: true
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        ticks: {
                            font: {
                                size: 12
                            },
                            callback: function(value, index) {
                                return data[index];
                            }
                        }
                    }
                }
            }
        });
        }, 100); // Small delay to ensure DOM is updated
    }

    function renderMostDelayedTrainsChart(trains) {
        const container = document.getElementById('most-delayed-list');
        if (!container) return;

        // Clear loading content and add canvas
        container.innerHTML = '<canvas id="most-delayed-trains-chart" width="400" height="300" style="max-height: 300px; width: 100%;"></canvas>';

        const ctx = document.getElementById('most-delayed-trains-chart');
        if (!ctx) return;

        // Ensure canvas has proper dimensions
        ctx.width = ctx.offsetWidth || 400;
        ctx.height = ctx.offsetHeight || 300;

        // Small delay to ensure DOM is updated
        setTimeout(() => {
            // Destroy existing chart
            if (mostDelayedTrainsChart) {
                mostDelayedTrainsChart.destroy();
            }

        const labels = trains.map(train => `${train.train_no} ${train.train_name}`);
        const data = trains.map(train => parseDelayToMinutes(train.avg_delay));
        
        mostDelayedTrainsChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data, // Use delay minutes as labels for y-axis
                datasets: [{
                    label: 'Delay (minutes)',
                    data: data, // Use delay minutes as data for bar lengths
                    backgroundColor: 'rgba(220, 53, 69, 0.6)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1,
                    // Add data labels inside bars
                    datalabels: {
                        anchor: 'center',
                        align: 'center',
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 10
                        },
                        formatter: function(value, context) {
                            return labels[context.dataIndex];
                        }
                    }
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    datalabels: {
                        display: true
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        ticks: {
                            display: false
                        }
                    }
                }
            }
        });
        }, 100); // Small delay to ensure DOM is updated
    }

    // Analytics panel event listeners
    document.addEventListener('DOMContentLoaded', function() {
        const analyticsIcon = document.getElementById('analytics-icon');
        const analyticsPanelClose = document.getElementById('analytics-panel-close');

        if (analyticsIcon) {
            analyticsIcon.addEventListener('click', function() {
                const panel = document.getElementById('analytics-panel');
                if (panel) {
                    panel.classList.add('visible');
                    // Render cached data when panel opens (no API call)
                    if (analyticsDataCache) {
                        renderAnalyticsFromData(analyticsDataCache);
                    } else {
                        // Only fetch if no cached data exists
                        fetchAndRenderAnalytics();
                    }
                }
            });
        }

        if (analyticsPanelClose) {
            analyticsPanelClose.addEventListener('click', closeAnalyticsPanel);
        }
    });

  </script>
    <div class="feed-create-overlay" id="feed-create-overlay" hidden>
        <div class="feed-create-dialog" role="dialog" aria-modal="true" aria-labelledby="feed-create-title-heading">
            <div class="feed-create-header">
                <div>
                    <h2 class="feed-create-title" id="feed-create-title-heading">Create a Post</h2>
                    <p class="feed-create-subtitle">Share updates with the RailJournal community.</p>
                </div>
                <button type="button" class="feed-create-close" id="feed-create-close" aria-label="Close create post dialog">×</button>
            </div>
            <form class="feed-create-form" id="feed-create-form" enctype="multipart/form-data" novalidate>
                <div class="feed-create-field">
                    <label for="feed-create-title">Title *</label>
                    <input type="text" id="feed-create-title" name="title" class="feed-create-input" maxlength="300" required placeholder="Write the Title of the message">
                </div>
                <div class="feed-create-field">
                    <label for="feed-create-content">Post details</label>
                    <textarea id="feed-create-content" name="content" class="feed-create-textarea" placeholder="Anything more that you want to talk about"></textarea>
                </div>
                <div class="feed-create-field">
                    <label>Flairs (optional)</label>
                    <div class="feed-create-meta-grid">
                        <div class="feed-create-autocomplete">
                            <input type="text" id="feed-create-trainno" name="flair_trainno" class="feed-create-input" placeholder="Train number" autocomplete="off">
                            <div class="feed-create-suggestions suggestions" id="feed-train-suggestions"></div>
                        </div>
                        <div class="feed-create-autocomplete">
                            <input type="text" id="feed-create-locono" name="flair_locono" class="feed-create-input" placeholder="Loco number" autocomplete="off">
                            <div class="feed-create-suggestions suggestions" id="feed-loco-suggestions"></div>
                        </div>
                        <div class="feed-create-autocomplete">
                            <input type="text" id="feed-create-station" name="flair_stationcode" class="feed-create-input" placeholder="Station code" autocomplete="off">
                            <div class="feed-create-suggestions suggestions" id="feed-station-suggestions"></div>
                        </div>
                    </div>
                    <div class="selected-flairs" id="feed-selected-flairs"></div>
                    <p class="feed-create-tip">Add train, loco or station tags so others can find your update quickly.</p>
                </div>
                <div class="feed-create-field feed-create-attachment">
                    <label for="feed-create-media">Upload images (optional)</label>
                    <input type="file" id="feed-create-media" name="media[]" accept="image/jpeg,image/jpg,image/png,image/webp,image/heic,image/heif" multiple>
                </div>
                <div class="feed-create-error" id="feed-create-error" hidden></div>
                <div class="feed-create-footer">
                    <button type="button" class="feed-header-button outline" id="feed-create-cancel">Cancel</button>
                    <button type="submit" class="feed-header-button primary" id="feed-create-submit">Post</button>
                </div>
            </form>
        </div>
    </div>

    <div class="forum-auth-overlay" id="forum-auth-overlay" hidden>
        <div class="forum-auth-dialog" role="dialog" aria-modal="true" aria-labelledby="forum-auth-title">
            <button type="button" class="forum-auth-close" id="forum-auth-close" aria-label="Close sign-in dialog">×</button>
            <h2 class="forum-auth-title" id="forum-auth-title">Sign in to RailJournal</h2>
            <p class="forum-auth-subtitle" id="forum-auth-subtitle">Sign in to continue.</p>
            <form class="forum-auth-form" id="forum-auth-form" novalidate>
                <div class="forum-auth-field">
                    <label for="forum-auth-identifier">Email or username</label>
                    <input type="text" class="forum-auth-input" id="forum-auth-identifier" name="identifier" autocomplete="username" required>
                </div>
                <div class="forum-auth-field">
                    <label for="forum-auth-password">Password</label>
                    <input type="password" class="forum-auth-input" id="forum-auth-password" name="password" autocomplete="current-password" required>
                </div>
                <div class="forum-auth-row">
                    <label class="forum-auth-remember" for="forum-auth-remember">
                        <input type="checkbox" id="forum-auth-remember" name="remember_me" value="1">
                        <span>Remember me</span>
                    </label>
                    <a class="forum-auth-forgot" href="Forum/forgot.php" target="_blank" rel="noopener">Forgot password?</a>
                </div>
                <div class="forum-auth-error" id="forum-auth-error" role="alert" hidden></div>
                <button type="submit" class="forum-auth-submit" id="forum-auth-submit">Sign in</button>
            </form>
            <div class="forum-auth-footer">
                <span>New to RailJournal?</span>
                <a href="Forum/signup.php" target="_blank" rel="noopener">Create an account</a>
            </div>
        </div>
    </div>

    <div class="follow-overlay" id="follow-overlay" aria-hidden="true">
        <svg class="loader-svg" viewBox="0 0 100 100" aria-hidden="true">
            <circle cx="50" cy="50" r="40"></circle>
            <circle class="spin" cx="50" cy="50" r="40" stroke-dasharray="62.8 188.4"></circle>
        </svg>
    </div>
</body>
</html>


