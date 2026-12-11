<style>
    .inv { padding-bottom: 28px; }
    .inv.inv-list { padding-bottom: 52px; }
    .inv .spacer { flex: 1; }

    /* pencarian + filter */
    .inv-search { display: flex; gap: 8px; margin-bottom: 10px; }
    .inv-search-box { position: relative; flex: 1; }
    .inv-search-box > svg {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: var(--muted); pointer-events: none;
    }
    .inv-search-box input {
        width: 100%; padding: 11px 34px 11px 36px;
        border: 1px solid var(--line); border-radius: 12px; background: #fff;
        color: var(--ink); font: inherit; font-size: 11.5px; outline: none;
    }
    .inv-search-box input:focus {
        border-color: var(--green700); box-shadow: 0 0 0 3px rgba(46, 125, 91, .12);
    }
    .inv-clear {
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        display: grid; place-items: center; width: 20px; height: 20px;
        border-radius: 50%; background: var(--green50); color: var(--green700);
        font-size: 14px; font-weight: 700; line-height: 1;
    }
    .inv-filter {
        display: grid; place-items: center; width: 42px; height: 42px;
        flex: 0 0 auto; border: 1px solid var(--line); border-radius: 12px;
        background: #fff; color: var(--muted);
    }
    .inv-filter.on { background: var(--green900); border-color: var(--green900); color: #fff; }
    .inv-filter svg { width: 17px; height: 17px; }
    .inv-chips { margin-bottom: 12px; }
    .inv-group-title {
        margin: 0 0 9px; font-size: 13px; font-weight: 800;
        letter-spacing: -0.2px;
    }

    /* kartu item */
    .inv-card {
        margin-bottom: 12px; padding: 14px; background: #fff;
        border: 1px solid var(--line); border-radius: 16px;
    }
    .inv-card-top { display: flex; align-items: center; gap: 10px; color: inherit; }
    .inv-main { flex: 1; min-width: 0; }
    .inv-name { font-size: 12.5px; font-weight: 800; line-height: 1.35; }
    .inv-cat {
        display: flex; align-items: center; gap: 6px; margin-top: 1px;
        font-size: 9.5px; color: var(--muted);
    }
    .inv-stats {
        display: flex; margin-top: 12px; overflow: hidden;
        border: 1px solid var(--line); border-radius: 10px;
    }
    .inv-stat { flex: 1; min-width: 0; padding: 7px 11px; }
    .inv-stat + .inv-stat { border-left: 1px solid var(--line); }
    .inv-stat span { display: block; font-size: 9px; color: var(--muted); }
    .inv-stat b { display: block; font-size: 11.5px; font-weight: 800; }
    .inv-card > .btn { margin-top: 10px; }

    .cat-nutrisi { background: #eaf1fe; color: #3a6fd8; }
    .cat-benih { background: #e3f1e7; color: #2e7d5b; }
    .cat-media { background: #fff4e2; color: #d98a1f; }
    .cat-alat { background: #f0ebff; color: #7a5af8; }
    .cat-instalasi { background: #fbecea; color: #c94f45; }

    /* pager */
    .inv-pager {
        display: flex; justify-content: space-between; align-items: center;
        gap: 8px; margin-top: 12px;
    }
    .inv-pager span { font-size: 10.5px; color: var(--muted); }

    /* detail */
    .inv-hero {
        padding: 16px; margin-bottom: 12px; border-radius: 18px;
        background: linear-gradient(135deg, var(--green900), var(--green700));
        color: #fff;
    }
    .inv-hero-top { display: flex; align-items: center; gap: 10px; }
    .inv-hero-ico {
        display: grid; place-items: center; width: 38px; height: 38px;
        border-radius: 12px; background: rgba(255, 255, 255, .14);
    }
    .inv-hero-ico svg { width: 20px; height: 20px; }
    .inv-hero-cat { font-size: 9.5px; color: rgba(255, 255, 255, .7); }
    .inv-hero h2 { margin: 1px 0 0; font-size: 15px; font-weight: 800; }
    .inv-hero-stock { display: flex; align-items: baseline; gap: 5px; margin-top: 14px; }
    .inv-hero-stock b { font-size: 30px; line-height: 1; font-weight: 800; letter-spacing: -1px; }
    .inv-hero-stock span { font-size: 11px; color: rgba(255, 255, 255, .75); }
    .inv-hero .progress { background: rgba(255, 255, 255, .2); margin-top: 8px; }
    .inv-hero .progress > i { background: var(--lime); }
    .inv-hero-meta { margin-top: 6px; font-size: 9.5px; color: rgba(255, 255, 255, .7); }

    .inv-detail { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px; }
    .inv-detail > div {
        padding: 10px 12px; background: #fff;
        border: 1px solid var(--line); border-radius: 12px;
    }
    .inv-detail span { display: block; font-size: 9px; color: var(--muted); }
    .inv-detail b { font-size: 11.5px; font-weight: 800; }
    .inv-actions { display: flex; gap: 8px; margin-bottom: 16px; }
    .inv-actions .btn { flex: 1; }
    .inv-log-qty { font-size: 11px; font-weight: 800; white-space: nowrap; }
    .inv-log-qty.in { color: var(--green600); }
    .inv-log-qty.out { color: var(--amber); }

    /* edit stok */
    .inv-edit-head {
        padding: 14px 16px; margin-bottom: 12px; background: #fff;
        border: 1px solid var(--line); border-radius: 14px;
    }
    .inv-edit-head h2 { margin: 0; font-size: 14px; font-weight: 800; }
    .inv-edit-head p { margin: 2px 0 0; font-size: 10.5px; color: var(--muted); }
    .inv-tabs {
        display: flex; gap: 4px; padding: 4px; margin-bottom: 12px;
        background: #fff; border: 1px solid var(--line); border-radius: 12px;
    }
    .inv-tabs a {
        flex: 1; padding: 9px 6px; border-radius: 9px; text-align: center;
        font-size: 11px; font-weight: 700; color: var(--muted);
    }
    .inv-tabs a.on { background: var(--green900); color: #fff; }
    .inv-stock-info { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px; }
    .inv-stock-info > div {
        padding: 10px 12px; background: #fff;
        border: 1px solid var(--line); border-radius: 12px;
    }
    .inv-stock-info span { display: block; font-size: 9px; color: var(--muted); }
    .inv-stock-info b { font-size: 12px; font-weight: 800; }
    .inv-form-title { margin: 2px 0 10px; font-size: 11.5px; font-weight: 800; }
    .inv-prefix { position: relative; }
    .inv-prefix > span {
        position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
        font-size: 12px; font-weight: 700; color: var(--muted); pointer-events: none;
    }
    .inv-prefix input { padding-left: 38px; }

    /* info & integrasi */
    .inv-info {
        display: flex; gap: 9px; align-items: flex-start; padding: 13px;
        margin-bottom: 12px; background: var(--green50);
        border: 1px solid var(--green100); border-radius: 14px;
    }
    .inv-info > svg { width: 16px; height: 16px; flex: 0 0 auto; margin-top: 1px; color: var(--green700); }
    .inv-info b { display: block; font-size: 11.5px; font-weight: 800; color: var(--green900); }
    .inv-info p { margin: 2px 0 0; font-size: 10px; line-height: 1.45; color: var(--muted); }

    .inv-form-head { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 14px; }
    .inv-form-head h2 { margin: 0; font-size: 14px; font-weight: 800; letter-spacing: -0.2px; }
    .inv-form-head .soft-icon { margin-left: auto; width: 32px; height: 32px; }

    .inv-integration {
        display: flex; align-items: flex-start; gap: 9px; padding: 12px;
        margin-top: 12px; background: #fff; border: 1px solid var(--line); border-radius: 14px;
    }
    .inv-integration .soft-icon { width: 32px; height: 32px; }
    .inv-integration b { display: block; font-size: 11.5px; font-weight: 800; }
    .inv-integration p { margin: 1px 0 0; font-size: 9.5px; line-height: 1.5; color: var(--muted); }

    /* terakhir disimpan */
    .inv-last-head {
        display: flex; align-items: center; justify-content: space-between;
        gap: 8px; margin: 16px 2px 7px;
        font-size: 9px; font-weight: 800; letter-spacing: .4px;
        text-transform: uppercase; color: var(--muted);
    }
    .inv-sync {
        display: inline-flex; align-items: center; gap: 5px;
        font-size: 9px; font-weight: 600; letter-spacing: 0;
        text-transform: none; color: var(--muted);
    }
    .inv-sync i { width: 6px; height: 6px; border-radius: 50%; background: var(--green600); }
    .inv-last-card {
        display: flex; align-items: center; gap: 10px; padding: 11px 12px;
        background: #fff; border: 1px solid var(--line); border-radius: 12px;
    }
    .inv-last-card .txt { flex: 1; min-width: 0; }
    .inv-last-card b { display: block; font-size: 11.5px; font-weight: 800; }
    .inv-last-card small { display: block; font-size: 9.5px; color: var(--muted); }
    .inv-last-empty { text-align: center; font-size: 10px; color: var(--muted); }

    /* laporan mingguan (Figma 641-124) */
    .inv-report { margin: -8px 6px 0; }
    .rpt-head {
        display: flex; align-items: flex-start; gap: 12px;
        margin-bottom: 16px;
    }
    .rpt-head-icon {
        display: grid; place-items: center; flex: 0 0 auto;
        width: 40px; height: 40px; border-radius: 12px;
        background: #e8f3e9; color: #0b4633;
    }
    .rpt-head-icon svg { width: 22px; height: 22px; }
    .rpt-head h2 {
        margin: 0; font-size: 20px; line-height: 25px;
        font-weight: 700; letter-spacing: -.2px; color: #0b4633;
    }
    .rpt-head p {
        margin: 2px 0 0; max-width: 270px;
        font-size: 12px; line-height: 16.5px; color: #688277;
    }

    .rpt-period { margin: 0 auto 21px; width: fit-content; }
    .rpt-period summary {
        display: flex; align-items: center; gap: 8px;
        padding: 9px 17px; border-radius: 999px;
        background: #d9ecd9; border: 1px solid rgba(197, 222, 197, .6);
        font-size: 12px; line-height: 16px; font-weight: 600;
        color: #0b4633; cursor: pointer; list-style: none;
    }
    .rpt-period summary::-webkit-details-marker { display: none; }
    .rpt-period summary > svg { width: 16px; height: 16px; color: #0b4633; }
    .rpt-period summary .chev {
        width: 14px; height: 14px; color: #0b4633;
        transform: rotate(90deg); transition: transform .15s;
    }
    .rpt-period[open] summary .chev { transform: rotate(-90deg); }
    .rpt-period .inv-range { margin-top: 10px; }
    .inv-range { display: flex; gap: 8px; margin-bottom: 10px; }
    .inv-range .field { flex: 1; margin: 0; }
    .inv-range .btn { align-self: flex-end; }
    .inv-range input { padding: 9px 10px; font-size: 10.5px; }

    .rpt-toggle {
        display: flex; justify-content: center; gap: 26px;
        margin-bottom: 25px;
    }
    .rpt-toggle a {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 8px 16px; border-radius: 999px;
        background: #d9d9d9; color: #171d19;
        font-size: 12px; line-height: 16px; font-weight: 600;
        letter-spacing: .24px;
    }
    .rpt-toggle a.on { background: #1b4d3e; color: #fff; }

    .rpt-total {
        display: flex; flex-direction: column; justify-content: center;
        min-height: 98px; padding: 17px; margin-bottom: 8px; border-radius: 16px;
        background: #fff; border: 1px solid #ecfdf5;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .05);
    }
    .rpt-total small { font-size: 12px; line-height: 16px; color: #4b5563; }
    .rpt-total-value {
        display: flex; align-items: baseline; gap: 4px; margin-top: 2px;
        color: #0b4633; letter-spacing: -.6px;
    }
    .rpt-total-value b { font-size: 24px; line-height: 32px; font-weight: 700; }
    .rpt-total-value span { font-size: 20px; line-height: 28px; font-weight: 700; }

    .rpt-section {
        display: flex; align-items: center; gap: 8px;
        padding-top: 4px; margin-bottom: 12px;
    }
    .rpt-section svg { width: 20px; height: 20px; color: #0b4633; }
    .rpt-section h3 {
        margin: 0; font-size: 16px; line-height: 24px;
        font-weight: 700; color: #0b4633;
    }

    .rpt-list {
        padding: 11px; border-radius: 16px;
        background: #fff; border: 1px solid #ecfdf5;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .05);
    }
    .rpt-row {
        display: flex; align-items: center; justify-content: space-between;
        gap: 12px; padding: 12px;
    }
    .rpt-row + .rpt-row { border-top: 1px solid rgba(236, 253, 245, .7); }
    .rpt-name {
        font-size: 12px; line-height: 16px; font-weight: 600;
        color: #1f2937;
    }
    .rpt-qty { display: flex; align-items: center; gap: 8.3px; }
    .rpt-qty b {
        font-size: 14px; line-height: 20px; font-weight: 700;
        color: #0b4633;
    }
    .rpt-qty em {
        font-style: normal; font-size: 12px; line-height: 16px;
        font-weight: 500; color: #6b7280;
    }
</style>
