<style>
  .et-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 18px; }
  .et-tabs a { padding: 8px 14px; border: 1px solid #ffffff24; border-radius: 99px; color: inherit; font-weight: 700; font-size: .86rem; text-decoration: none; }
  .et-tabs a:hover { border-color: #ffffff55; }
  .et-tabs a.is-active { background: #ffffff1f; border-color: #ffffff55; }
  .et-note { margin: 0 0 16px; padding: 12px 16px; border-radius: 14px; line-height: 1.5; }
  .et-note ul { margin: 6px 0 0; padding-inline-start: 18px; }
  .et-note-ok { border: 1px solid #38bdf866; background: #38bdf81a; color: #e0f6ff; }
  .et-note-bad { border: 1px solid #f8717180; background: #f871711f; color: #ffe1e1; }
  .et-note-warn { border: 1px solid #fbbf2480; background: #fbbf241a; color: #fff3d6; }
  .et-muted { color: #9fb0c4; }
  .et-small { font-size: .82rem; }

  /* Event list */
  .et-list { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
  .et-row { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) auto; align-items: center; gap: 14px 20px; padding: 16px 18px; border: 1px solid #ffffff1f; border-radius: 18px; background: #ffffff09; }
  .et-row h3 { margin: 0 0 4px; font-size: 1.1rem; }
  .et-row p { margin: 0; }
  .et-row .button-row form { margin: 0; }
  .et-state { display: inline-block; margin-inline-end: 8px; padding: 2px 9px; border-radius: 99px; font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; vertical-align: 2px; }
  .et-state-live { background: #22c55e; color: #052e14; }
  .et-state-scheduled { background: #38bdf8; color: #04121c; }
  .et-state-ended { background: #ffffff26; color: #e5e7eb; }
  .et-state-off { background: transparent; border: 1px solid #ffffff40; color: #cbd5e1; }
  .et-swatches { display: flex; gap: 4px; margin-top: 8px; }
  .et-swatches span { width: 18px; height: 18px; border: 1px solid #ffffff40; border-radius: 5px; }
  .et-empty { padding: 28px; border: 1px dashed #ffffff33; border-radius: 18px; text-align: center; }

  /* Form */
  .et-step { margin: 0 0 18px; padding: 20px; border: 1px solid #ffffff1f; border-radius: 22px; background: #ffffff08; }
  .et-step > h3 { display: flex; align-items: center; gap: 10px; margin: 0 0 4px; font-size: 1.2rem; }
  .et-step > h3 b { display: inline-grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; background: #ffffff1f; font-size: .85rem; }
  .et-step > p { margin: 0 0 16px; color: #9fb0c4; }
  .et-area { margin: 0 0 12px; border: 1px solid #ffffff1a; border-radius: 16px; background: #00000014; }
  .et-area > summary { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 13px 16px; cursor: pointer; font-weight: 800; list-style: none; }
  .et-area > summary::-webkit-details-marker { display: none; }
  .et-area > summary small { color: #9fb0c4; font-weight: 600; }
  .et-area[open] > summary { border-bottom: 1px solid #ffffff1a; }
  .et-area-body { padding: 14px 16px 4px; }
  .et-area-body > p { margin: 0 0 12px; color: #9fb0c4; font-size: .88rem; }
  .et-colors { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px 14px; margin-bottom: 14px; }
  .et-color label { display: block; margin-bottom: 5px; font-weight: 700; font-size: .82rem; }
  .et-color-row { display: flex; align-items: center; gap: 6px; }
  .et-color-row input[type="color"] { flex: none; width: 40px; height: 38px; padding: 2px; border: 1px solid #ffffff33; border-radius: 9px; background: transparent; cursor: pointer; }
  .et-color-row input[type="text"] { width: 100%; min-width: 0; padding: 8px 10px; border: 1px solid #ffffff2e; border-radius: 9px; background: #ffffff0f; color: inherit; font: 600 .88rem/1.2 ui-monospace, Consolas, monospace; text-transform: lowercase; }
  .et-color-row input[type="text"][aria-invalid="true"] { border-color: #f87171; }
  .et-color-row button { flex: none; padding: 7px 9px; border: 1px solid #ffffff2e; border-radius: 9px; background: transparent; color: #cbd5e1; font-size: .75rem; cursor: pointer; }
  .et-color small { display: block; margin-top: 4px; color: #9fb0c4; font-size: .74rem; }
  .et-images { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; margin-bottom: 14px; }
  .et-image { padding: 12px; border: 1px solid #ffffff1a; border-radius: 14px; }
  .et-image > label { display: block; margin-bottom: 4px; font-weight: 700; font-size: .85rem; }
  .et-image img { width: 100%; max-height: 150px; margin: 8px 0; border-radius: 10px; object-fit: contain; background: repeating-conic-gradient(#ffffff14 0 25%, transparent 0 50%) 0 0 / 16px 16px; }
  .et-image input[type="file"] { width: 100%; margin-top: 6px; font-size: .82rem; }
  .et-image .check-row { margin: 8px 0 0; font-size: .82rem; }
  .et-inline { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: end; margin: 6px 0 12px; }
  .et-inline .field { margin: 0; }
  .et-inline input[type="range"] { width: 180px; }
  .et-problems { margin: 0 0 16px; }
  .et-problems li { margin: 4px 0; }
  .et-problems .et-chip { display: inline-block; width: 14px; height: 14px; margin-inline-end: 3px; border: 1px solid #ffffff55; border-radius: 4px; vertical-align: -2px; }
  .et-sticky { position: sticky; bottom: 0; z-index: 3; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin: 0 -4px; padding: 12px 4px; background: linear-gradient(transparent, #050713 30%); }

  /* Preview */
  .et-preview-tools { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
  .et-device { display: inline-flex; overflow: hidden; border: 1px solid #ffffff33; border-radius: 99px; }
  .et-device button { padding: 7px 14px; border: 0; background: transparent; color: inherit; font-weight: 700; cursor: pointer; }
  .et-device button[aria-pressed="true"] { background: #ffffff26; }
  .et-frame-wrap { display: flex; justify-content: center; padding: 14px; border: 1px solid #ffffff1a; border-radius: 18px; background: #00000033; }
  .et-frame-wrap iframe { width: 100%; max-width: 1440px; height: 78vh; border: 0; border-radius: 10px; background: #fff; transition: max-width .3s ease; }
  .et-frame-wrap.is-mobile iframe { max-width: 390px; }

  @media (max-width: 860px) {
    .et-row { grid-template-columns: 1fr; }
  }
</style>
