<style>
    .nut { padding-bottom: 28px; }

    /* kartu stok A & B */
    .nut-stock { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px; }
    .nut-stock-card {
        padding: 12px; background: #fff; border: 1px solid var(--line);
        border-radius: 14px;
    }
    .nut-stock-top { display: flex; align-items: center; gap: 6px; }
    .nut-stock-top span { font-size: 9.5px; font-weight: 700; color: var(--muted); }
    .nut-stock-card b {
        display: block; margin-top: 4px;
        font-size: 20px; font-weight: 800; letter-spacing: -.6px;
    }
    .nut-stock-card b.low { color: var(--amber); }
    .nut-stock-card small { display: block; margin-top: 1px; font-size: 9px; color: var(--muted); }
    .nut-stock-card .progress { margin-top: 7px; }

    /* status sesi hari ini */
    .nut-tandon { margin-bottom: 10px; }
    .nut-tandon + .nut-tandon { border-top: 1px solid var(--line); }
    .nut-tandon-head {
        display: flex; align-items: center; gap: 8px;
        padding: 11px 12px 8px;
    }
    .nut-tandon-head b { font-size: 12px; font-weight: 800; }
    .nut-tandon-head small { display: block; font-size: 9px; color: var(--muted); }
    .nut-sessions { display: flex; gap: 6px; padding: 0 12px 11px; }
    .nut-session {
        flex: 1; display: flex; align-items: center; justify-content: space-between;
        gap: 5px; padding: 8px 9px; border-radius: 10px;
        border: 1px solid var(--line); background: #fff;
        font-size: 10px; font-weight: 700; color: var(--muted);
    }
    .nut-session svg { width: 13px; height: 13px; flex: 0 0 auto; }
    .nut-session.done {
        background: var(--green50); border-color: var(--green100);
        color: var(--green900);
    }
    .nut-session b { font-size: 10px; }
    .nut-session small { display: block; font-size: 8.5px; font-weight: 600; color: var(--muted); }
    .nut-session.done small { color: var(--green700); }

    /* filter & total */
    .nut-toolbar { display: flex; gap: 6px; margin: 14px 0 10px; overflow-x: auto; padding-bottom: 2px; }
    .nut-toolbar .chip { flex: 0 0 auto; }
    .nut-filter {
        display: flex; align-items: center; gap: 6px; margin-bottom: 10px;
    }
    .nut-filter select {
        flex: 1; padding: 8px 10px; font-size: 10.5px;
        border: 1px solid var(--line); border-radius: 10px; background: #fff;
    }
    .nut-total {
        display: flex; gap: 8px; margin-bottom: 12px;
    }
    .nut-total > div {
        flex: 1; padding: 10px 12px; background: #fff;
        border: 1px solid var(--line); border-radius: 12px;
    }
    .nut-total span { display: block; font-size: 9px; color: var(--muted); }
    .nut-total b { font-size: 13px; font-weight: 800; }
    .nut-total small { font-size: 9px; font-weight: 600; color: var(--muted); }

    /* riwayat */
    .nut-group-title {
        margin: 14px 2px 8px; font-size: 9px; font-weight: 800;
        letter-spacing: .4px; text-transform: uppercase; color: var(--muted);
    }
    .nut-log {
        padding: 12px; margin-bottom: 9px; background: #fff;
        border: 1px solid var(--line); border-radius: 14px;
    }
    .nut-log.void { background: #fbfbfa; }
    .nut-log-top { display: flex; align-items: flex-start; gap: 8px; }
    .nut-log-title { flex: 1; min-width: 0; }
    .nut-log-title b { display: block; font-size: 12px; font-weight: 800; }
    .nut-log-title small { display: block; margin-top: 1px; font-size: 9.5px; color: var(--muted); }
    .nut-log-qty { text-align: right; }
    .nut-log-qty b {
        display: block; font-size: 11px; font-weight: 800;
        white-space: nowrap; color: var(--green900);
    }
    .nut-log.void .nut-log-qty b { color: var(--muted); text-decoration: line-through; }
    .nut-log-qty small { font-size: 8.5px; color: var(--muted); }
    .nut-log-meta {
        display: flex; align-items: center; gap: 6px; margin-top: 8px;
        font-size: 9px; color: var(--muted);
    }
    .nut-log-meta svg { width: 12px; height: 12px; }
    .nut-log-actions { display: flex; gap: 6px; margin-top: 9px; }
    .nut-log-actions .btn { flex: 1; }
    .nut-log-actions form { flex: 1; display: flex; }
    .nut-log-actions .btn { width: 100%; }

    /* form */
    .nut-seg { display: flex; gap: 6px; }
    .nut-seg label {
        flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px;
        padding: 9px 6px; border: 1px solid var(--line); border-radius: 10px;
        background: #fff; font-size: 11px; font-weight: 600; color: var(--muted);
        cursor: pointer;
    }
    .nut-seg input { position: absolute; opacity: 0; pointer-events: none; }
    .nut-seg label.on,
    .nut-seg label:has(input:checked) {
        background: var(--green900); border-color: var(--green900); color: #fff;
    }
    .nut-seg svg { width: 14px; height: 14px; }
    .nut-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .nut-stock-hint {
        display: flex; gap: 8px; padding: 10px 12px; margin-bottom: 12px;
        background: var(--green50); border: 1px solid var(--green100); border-radius: 12px;
        font-size: 10px; color: var(--green900);
    }
    .nut-stock-hint svg { width: 15px; height: 15px; flex: 0 0 auto; margin-top: 1px; }
    .nut-stock-hint b { font-weight: 800; }
    .nut-today {
        margin: 8px 0 12px; padding: 10px 12px; background: #fff;
        border: 1px dashed var(--line); border-radius: 12px;
        font-size: 9.5px; line-height: 1.6; color: var(--muted);
    }
    .nut-today b { color: var(--ink); }
    /* info & judul form (gaya sama dengan halaman inventaris) */
    .inv-form-title { margin: 2px 0 10px; font-size: 11.5px; font-weight: 800; }
    .inv-info {
        display: flex; gap: 9px; align-items: flex-start; padding: 13px;
        margin-bottom: 12px; background: var(--green50);
        border: 1px solid var(--green100); border-radius: 14px;
    }
    .inv-info > svg { width: 16px; height: 16px; flex: 0 0 auto; margin-top: 1px; color: var(--green700); }
    .inv-info b { display: block; font-size: 11.5px; font-weight: 800; color: var(--green900); }
    .inv-info p { margin: 2px 0 0; font-size: 10px; line-height: 1.45; color: var(--muted); }

    .nut-readonly {
        display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;
    }
    .nut-readonly > div {
        padding: 10px 12px; background: #fff; border: 1px solid var(--line); border-radius: 12px;
    }
    .nut-readonly span { display: block; font-size: 9px; color: var(--muted); }
    .nut-readonly b { font-size: 11.5px; font-weight: 800; }

    .nut-locked-value {
        display: flex; align-items: center; gap: 7px; padding: 11px 12px;
        background: #fff; border: 1px solid var(--line); border-radius: 12px;
        font-size: 11.5px; font-weight: 700; color: var(--ink);
    }
    .nut-locked-value svg { width: 15px; height: 15px; flex: 0 0 auto; color: var(--green600); }
</style>
