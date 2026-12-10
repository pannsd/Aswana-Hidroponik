{{-- Gaya modul Pesanan (mengikuti desain Figma) --}}
<style>
    /* ---------- Daftar pesanan ---------- */
    .ord { padding-bottom: 24px; }

    .ord-search { display: flex; gap: 8px; margin-bottom: 10px; }
    .ord-search-box { position: relative; flex: 1; }
    .ord-search-box > svg {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: var(--muted); pointer-events: none;
    }
    .ord-search-box input {
        width: 100%; padding: 11px 12px 11px 36px;
        border: 1px solid var(--line); border-radius: 12px; background: #fff;
        color: var(--ink); font: inherit; font-size: 11.5px; outline: none;
    }
    .ord-search-box input:focus {
        border-color: var(--green700); box-shadow: 0 0 0 3px rgba(46, 125, 91, .12);
    }
    .ord-filter {
        display: grid; place-items: center; width: 42px; height: 42px;
        flex: 0 0 auto; border: 1px solid var(--line); border-radius: 12px;
        background: #fff; color: var(--muted); cursor: pointer;
    }
    .ord-filter.on { background: var(--green900); border-color: var(--green900); color: #fff; }
    .ord-filter svg { width: 17px; height: 17px; }
    .ord-chips { margin-bottom: 14px; }
    .ord-chips .chip .count.bad { background: var(--red-soft); color: var(--red); }
    .ord-chips .chip.active .count.bad { background: rgba(255, 255, 255, .22); color: #fff; }

    /* laporan mingguan */
    .ord-report { margin: 2px 0 16px; }
    .ord-report-head { display: flex; align-items: flex-start; gap: 8px; }
    .ord-report-ico { flex: 0 0 auto; color: var(--green900); margin-top: 1px; }
    .ord-report-ico svg { width: 24px; height: 24px; }
    .ord-report h2 {
        margin: 0; font-size: 17px; font-weight: 800; letter-spacing: -0.4px;
        line-height: 1.15;
    }
    .ord-report p {
        margin: 3px 0 0; max-width: 225px;
        font-size: 10.5px; line-height: 1.45; color: var(--muted);
    }

    .ord-period {
        position: relative; display: flex; align-items: center; justify-content: center;
        gap: 6px; width: max-content; margin: 12px auto 14px; padding: 8px 13px;
        border: 1px solid var(--green100); border-radius: 999px;
        background: #eef6ec; color: var(--green900);
        font-size: 11px; font-weight: 700; cursor: pointer;
    }
    .ord-period svg { width: 14px; height: 14px; }
    .ord-period .ord-period-chev { transform: rotate(90deg); }
    .ord-period input[type="date"] {
        position: absolute; inset: 0; width: 100%; height: 100%;
        opacity: 0; cursor: pointer; border: 0;
    }

    .ord-metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .ord-metric {
        display: flex; flex-direction: column; min-height: 94px; padding: 12px;
        background: #fff; border: 1px solid var(--line); border-radius: 16px;
    }
    .ord-metric > span {
        font-size: 10.5px; font-weight: 600; line-height: 1.3; color: var(--muted);
    }
    .ord-metric b {
        margin-top: auto; font-size: 20px; font-weight: 800; letter-spacing: -0.6px;
        line-height: 1.1; color: var(--green900);
    }
    .ord-metric small { margin-top: 1px; font-size: 9.5px; font-weight: 600; color: var(--muted); }

    /* judul & filter daftar */
    .ord-list-head {
        display: flex; align-items: center; gap: 8px;
        margin: 4px 2px 10px;
    }
    .ord-list-title {
        display: flex; align-items: center; gap: 6px;
        font-size: 13px; font-weight: 800; letter-spacing: -0.2px;
    }
    .ord-list-title svg { width: 16px; height: 16px; color: var(--green900); }
    .ord-select { position: relative; margin-left: auto; }
    .ord-select select {
        appearance: none; padding: 6px 24px 6px 11px;
        border: 1px solid var(--line); border-radius: 999px; background: #fff;
        font: inherit; font-size: 9.5px; font-weight: 700; color: var(--ink);
        outline: none; cursor: pointer;
    }
    .ord-select > svg {
        position: absolute; right: 8px; top: 50%; transform: translateY(-50%) rotate(90deg);
        width: 11px; height: 11px; color: var(--muted); pointer-events: none;
    }

    /* kartu pesanan */
    .ord-card {
        display: grid; grid-template-columns: minmax(0, 1fr) auto 14px;
        gap: 2px 8px; align-items: start;
        margin-bottom: 10px; padding: 12px 12px 12px 14px;
        background: #fff; border: 1px solid var(--line); border-radius: 14px;
    }
    .ord-info { min-width: 0; }
    .ord-headline { display: flex; align-items: baseline; gap: 6px; min-width: 0; }
    .ord-code { flex: 0 0 auto; font-size: 11.5px; font-weight: 800; }
    .ord-name {
        overflow: hidden; font-size: 11.5px; font-weight: 800;
        white-space: nowrap; text-overflow: ellipsis;
    }
    .ord-items {
        margin-top: 2px; overflow: hidden;
        font-size: 9.8px; color: var(--muted);
        white-space: nowrap; text-overflow: ellipsis;
    }
    .ord-date {
        display: flex; align-items: center; gap: 4px; margin-top: 4px;
        font-size: 9.3px; color: var(--muted);
    }
    .ord-date svg { width: 10px; height: 10px; flex: 0 0 auto; }
    .ord-side { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; }
    .ord-price { font-size: 11.5px; font-weight: 800; white-space: nowrap; }
    .ord-status { margin: 0; }
    .ord-status select {
        appearance: none; padding: 4px 10px; border: 0; border-radius: 999px;
        font: inherit; font-size: 9px; font-weight: 800; cursor: pointer;
        text-align: center; outline: none;
    }
    .ord-badge-perlu_dipersiapkan { background: rgba(107, 127, 114, .14); color: #56695d; }
    .ord-badge-diproses { background: var(--blue-soft); color: var(--blue); }
    .ord-badge-selesai { background: rgba(46, 125, 91, .13); color: var(--green600); }
    .ord-badge-dibatalkan { background: var(--red-soft); color: var(--red); }
    .ord-chev {
        display: grid; place-items: center; align-self: center;
        width: 14px; height: 20px; color: var(--muted); cursor: pointer;
    }
    .ord-chev svg { width: 13px; height: 13px; }

    .ord-note {
        display: flex; align-items: flex-start; gap: 8px;
        margin-top: 12px; padding: 11px 12px;
        border: 1px solid var(--green100); border-radius: 12px; background: var(--green50);
    }
    .ord-note > svg { width: 15px; height: 15px; flex: 0 0 auto; margin-top: 1px; color: var(--green700); }
    .ord-note p { margin: 0; font-size: 9.8px; line-height: 1.5; color: var(--muted); }

    /* ---------- Form input pesanan ---------- */
    .ord-intro {
        margin-bottom: 14px; padding: 14px;
        border: 1px solid var(--green100); border-radius: 16px; background: #eef6ec;
    }
    .ord-intro b { display: block; font-size: 13px; font-weight: 800; color: var(--green900); }
    .ord-intro p { margin: 4px 0 0; font-size: 10.5px; line-height: 1.5; color: var(--muted); }

    .ord-form-head { display: flex; align-items: center; margin: 0 2px 10px; }
    .ord-form-head b { font-size: 13px; font-weight: 800; letter-spacing: -0.2px; }
    .ord-form-head span { margin-left: auto; font-size: 9.5px; color: var(--muted); }

    .ord-form .field { margin-bottom: 13px; }
    .label-row { display: flex; align-items: baseline; gap: 6px; margin-bottom: 6px; padding: 0 1px; }
    .label-row label { display: block; margin: 0; font-size: 11px; font-weight: 700; color: var(--ink); }
    .label-row .label-hint { margin-left: auto; font-size: 9.3px; color: var(--muted); }

    .ord-form .field input,
    .ord-form .field select {
        width: 100%; padding: 11px 13px;
        border: 1px solid var(--line); border-radius: 12px; background: #fff;
        color: var(--ink); font: inherit; font-size: 12px; outline: none;
        transition: border-color .15s, box-shadow .15s;
    }
    .ord-form .field input:focus,
    .ord-form .field select:focus {
        border-color: var(--green700); box-shadow: 0 0 0 3px rgba(46, 125, 91, .12);
    }
    .ord-form .field .hint { margin-top: 5px; font-size: 9.3px; color: var(--muted); }

    .ord-block {
        margin-bottom: 13px; padding: 12px;
        border: 1px solid var(--line); border-radius: 14px; background: #fff;
    }
    .ord-block-head { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
    .ord-block-head > span:first-child { font-size: 11px; font-weight: 800; }
    .ord-block-head .pill { margin-left: auto; }
    .ord-block-head .pill.green { background: #dcefd9; color: var(--green700); }

    .ord-row {
        display: grid; grid-template-columns: minmax(0, 1fr) 96px 26px;
        gap: 8px; align-items: end;
        padding: 9px 0; border-bottom: 1px solid var(--line);
    }
    .ord-col small {
        display: block; margin-bottom: 4px;
        font-size: 8.5px; font-weight: 600; color: var(--muted);
    }
    .ord-col select,
    .ord-col input {
        width: 100%; padding: 9px 10px;
        border: 1px solid var(--line); border-radius: 10px; background: #fff;
        color: var(--ink); font: inherit; font-size: 11px; outline: none;
    }
    .ord-col select:focus,
    .ord-col input:focus { border-color: var(--green700); }
    .ord-qty-wrap {
        display: flex; align-items: center; overflow: hidden;
        border: 1px solid var(--line); border-radius: 10px; background: #fff;
    }
    .ord-qty-wrap input { width: 100%; padding: 9px 8px; border: 0; border-radius: 0; }
    .ord-qty-wrap span { padding: 0 8px; font-size: 9.5px; font-weight: 600; color: var(--muted); }
    .ord-del {
        display: grid; place-items: center; width: 26px; height: 36px;
        border: 0; background: none; color: var(--red); cursor: pointer;
    }
    .ord-del svg { width: 15px; height: 15px; }
    .ord-del[disabled] { color: var(--line); cursor: not-allowed; }

    .ord-add {
        display: flex; align-items: center; justify-content: center; gap: 6px;
        width: 100%; margin-top: 10px; padding: 9px;
        border: 1px solid var(--line); border-radius: 10px; background: #fff;
        color: var(--green900); font: inherit; font-size: 10.5px; font-weight: 700;
        cursor: pointer;
    }
    .ord-add svg { width: 13px; height: 13px; }

    .ord-summary { margin-bottom: 13px; padding: 12px 14px; border-radius: 12px; background: #eef6ec; }
    .ord-summary > b { display: block; margin-bottom: 6px; font-size: 11px; font-weight: 800; }
    .ord-sum-row {
        display: flex; justify-content: space-between; gap: 10px;
        padding: 1.5px 0; font-size: 10px; color: var(--muted);
    }
    .ord-sum-row b { font-size: 10.5px; font-weight: 800; color: var(--green900); }

    .ord-prefix { position: relative; }
    .ord-prefix > span {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        font-size: 11px; font-weight: 700; color: var(--muted); pointer-events: none;
    }
    .ord-prefix input { padding-left: 34px !important; }

    .ord-datetime { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .ord-datetime .ord-input-icon { position: relative; }
    .ord-datetime .ord-input-icon > svg {
        position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
        width: 14px; height: 14px; color: var(--muted); pointer-events: none;
    }
    .ord-datetime .ord-input-icon input { padding-left: 32px; padding-right: 12px; font-size: 11px; }
    .ord-time { position: relative; }
    .ord-time input { padding-right: 36px !important; }
    .ord-time input[type="time"]::-webkit-calendar-picker-indicator { display: none; }
    .ord-time .ord-wib {
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        font-size: 8.5px; font-weight: 700; color: var(--muted); pointer-events: none;
    }

    .ord-statusbox {
        margin: 2px 0 14px; padding: 12px 13px;
        border: 1px solid var(--green100); border-radius: 14px; background: #eef6ec;
    }
    .ord-statusbox-head { display: flex; align-items: center; gap: 8px; }
    .ord-statusbox-head > span:first-child {
        font-size: 8.5px; font-weight: 800; letter-spacing: .45px; color: var(--muted);
    }
    .ord-statusbox-head .pill { margin-left: auto; background: #dcefd9; color: var(--green700); }
    .ord-statusbox p { margin: 8px 0 0; font-size: 9.8px; line-height: 1.5; color: var(--muted); }

    .ord-submit { width: 100%; padding: 13px; border-radius: 12px; font-size: 11.5px; }
</style>
