{{-- Gaya modul Pesanan (mengikuti desain Figma) --}}
<style>
    /* ---------- Daftar pesanan ---------- */
    .ord { padding-bottom: 24px; }

    .ord-search {
        display: flex; align-items: center; min-height: 42px;
        padding-right: 6px;
        border: 1px solid rgba(6, 78, 59, .1); border-radius: 16px; background: #fff;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .05);
        margin-bottom: 10px;
    }
    .ord-search-box { position: relative; flex: 1; min-width: 0; }
    .ord-search-box > svg {
        position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: #94a3b8; pointer-events: none;
    }
    .ord-search-box input {
        width: 100%; padding: 12px 12px 12px 38px;
        border: 0; border-radius: 16px; background: transparent;
        color: var(--ink); font: inherit; font-size: 12px; outline: none;
    }
    .ord-search-box input::placeholder { color: #94a3b8; }
    .ord-search-box input:focus { border: 0; box-shadow: none; }
    .ord-filter {
        display: grid; place-items: center; width: 34px; height: 34px;
        flex: 0 0 auto; border: 0; border-radius: 10px;
        background: transparent; color: #94a3b8; cursor: pointer;
    }
    .ord-filter.on { background: transparent; border: 0; color: var(--green900); }
    .ord-filter svg { width: 17px; height: 17px; }
    .ord-chips { margin-bottom: 14px; }
    .ord-chips .chip .count.bad { background: var(--red-soft); color: var(--red); }
    .ord-chips .chip.active .count.bad { background: rgba(255, 255, 255, .22); color: #fff; }

    /* laporan mingguan */
    .ord-report { margin: 2px 0 14px; }
    .ord-report-head { display: flex; align-items: center; gap: 12px; }
    .ord-report-ico {
        display: grid; place-items: center; flex: 0 0 auto;
        width: 40px; height: 40px; color: #0b4633;
    }
    .ord-report-ico svg { width: 32px; height: 32px; }
    .ord-report h2 {
        margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -0.3px;
        line-height: 25px; color: #0b4633;
    }
    .ord-report p {
        margin: 3px 0 0; max-width: 270px;
        font-size: 12px; line-height: 16.5px; color: #688277;
    }

    .ord-period {
        position: relative; display: flex; align-items: center; justify-content: center;
        gap: 8px; width: max-content; margin: 12px auto 16px; padding: 9px 17px;
        border: 1px solid rgba(197, 222, 197, .6); border-radius: 999px;
        background: #d9ecd9; color: #0b4633;
        font-size: 12px; font-weight: 600; cursor: pointer;
    }
    .ord-period svg { width: 16px; height: 16px; }
    .ord-period .ord-period-chev { width: 14px; height: 14px; transform: rotate(90deg); }
    .ord-period input[type="date"] {
        position: absolute; inset: 0; width: 100%; height: 100%;
        opacity: 0; cursor: pointer; border: 0;
    }

    .ord-metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; align-items: start; }
    .ord-metric {
        display: flex; flex-direction: column; height: 96px; padding: 14px;
        background: #fff; border: 1px solid rgba(6, 78, 59, .1); border-radius: 16px;
    }
    .ord-metric + .ord-metric { height: 110px; }
    .ord-metric > span {
        max-width: 112px;
        font-size: 11px; font-weight: 500; line-height: 13.75px; color: #64748b;
    }
    .ord-metric + .ord-metric > span { max-width: 96px; }
    .ord-metric b {
        margin-top: auto; font-size: 20px; font-weight: 700; letter-spacing: -0.3px;
        line-height: 20px; color: #1b4d3e;
    }
    .ord-metric + .ord-metric b {
        margin-top: 17px; font-size: 15px; letter-spacing: -0.375px; line-height: 15px;
    }
    .ord-metric small { margin-top: 6px; font-size: 10px; font-weight: 500; line-height: 15px; color: #64748b; }

    /* judul & filter daftar */
    .ord-list-head {
        display: flex; align-items: center; gap: 8px;
        margin: 16px 2px 10px;
    }
    .ord-list-title {
        display: flex; align-items: center; gap: 6px;
        font-size: 14px; font-weight: 700; letter-spacing: -0.35px; color: #1b4d3e;
    }
    .ord-list-title svg { width: 15px; height: 15px; color: #1b4d3e; }
    .ord-select { position: relative; margin-left: auto; }
    .ord-select select {
        appearance: none; padding: 5px 26px 5px 11px;
        border: 1px solid rgba(226, 232, 240, .8); border-radius: 999px; background: #fff;
        font: inherit; font-size: 11px; font-weight: 500; color: #475569;
        outline: none; cursor: pointer;
    }
    .ord-select > svg {
        position: absolute; right: 9px; top: 50%; transform: translateY(-50%) rotate(90deg);
        width: 12px; height: 12px; color: #94a3b8; pointer-events: none;
    }

    /* kartu pesanan */
    .ord-card {
        display: grid; grid-template-columns: minmax(0, 1fr) auto 14px;
        gap: 2px 6px; align-items: center;
        margin-bottom: 8px; padding: 13px;
        background: #fff; border: 1px solid rgba(6, 78, 59, .1); border-radius: 12px;
    }
    .ord-info { min-width: 0; display: flex; flex-direction: column; gap: 2px; }
    .ord-headline { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .ord-code { flex: 0 0 auto; font-size: 12px; font-weight: 700; line-height: 16px; color: #1e293b; }
    .ord-name {
        overflow: hidden; font-size: 12px; font-weight: 600; line-height: 16px; color: #334155;
        white-space: nowrap; text-overflow: ellipsis;
    }
    .ord-items {
        overflow: hidden;
        font-size: 11px; line-height: 16.5px; color: #64748b;
        white-space: nowrap; text-overflow: ellipsis;
    }
    .ord-date {
        display: flex; align-items: center; gap: 4px; margin-top: 2px;
        font-size: 10px; line-height: 15px; color: #94a3b8;
    }
    .ord-date svg { width: 10px; height: 10px; flex: 0 0 auto; }
    .ord-side { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; }
    .ord-price { font-size: 12px; font-weight: 700; line-height: 16px; color: #1e293b; white-space: nowrap; }
    .ord-status { margin: 0; }
    .ord-status select {
        appearance: none; padding: 3px 9px 3px 20px;
        border: 1px solid transparent; border-radius: 999px;
        font: inherit; font-size: 10px; font-weight: 500; line-height: 15px;
        cursor: pointer; text-align: center; outline: none;
        background-repeat: no-repeat; background-position: 8px center; background-size: 6px 6px;
        background-image: radial-gradient(circle, currentColor 0 2.5px, transparent 3px);
    }
    .ord-badge-perlu_dipersiapkan { background-color: #f1f5f9; border-color: #e2e8f0; color: #475569; background-image: radial-gradient(circle, #94a3b8 0 2.5px, transparent 3px); }
    .ord-badge-diproses { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; background-image: radial-gradient(circle, #3b82f6 0 2.5px, transparent 3px); }
    .ord-badge-selesai { background-color: #ecfdf5; border-color: #a7f3d0; color: #047857; background-image: radial-gradient(circle, #10b981 0 2.5px, transparent 3px); }
    .ord-badge-dibatalkan { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; background-image: radial-gradient(circle, #ef4444 0 2.5px, transparent 3px); }
    .ord-chev {
        display: grid; place-items: center; align-self: center;
        width: 14px; height: 20px; color: #94a3b8; cursor: pointer;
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
        margin-bottom: 16px; padding: 17px;
        border: 1px solid #dcede2; border-radius: 16px; background: #eaf5ee;
    }
    .ord-intro b { display: block; font-size: 16px; font-weight: 700; line-height: 20px; color: #003926; }
    .ord-intro p { margin: 4px 0 0; font-size: 12px; line-height: 19.5px; color: #4b5563; }

    .ord-form-head { display: flex; align-items: center; margin: 0 2px 12px; }
    .ord-form-head b { font-size: 14px; font-weight: 700; letter-spacing: -0.2px; color: #111827; }
    .ord-form-head span { margin-left: auto; font-size: 11px; font-weight: 500; color: #9ca3af; }

    .ord-form .field { margin-bottom: 16px; }

    /* ringkasan error tetap terlihat walau form di-scroll ke bawah */
    .ord-err-sticky {
        /* bersisik di bawah toast error agar keduanya tak saling menutupi */
        position: sticky; top: 80px; z-index: 20;
        margin: -14px -14px 14px; padding: 11px 14px;
        background: #fbecea; border-bottom: 1px solid #f3d3cf; color: #9b2c2c;
        box-shadow: 0 6px 14px -8px rgba(155, 44, 44, .35);
    }
    .ord-err-head { display: flex; align-items: center; gap: 7px; font-size: 12px; }
    .ord-err-head svg { width: 15px; height: 15px; flex: 0 0 auto; }
    .ord-err-sticky ul {
        margin: 4px 0 0 22px; padding: 0;
        font-family: var(--font); font-size: 11px; font-weight: 400; line-height: 16px;
    }

    .label-row { display: flex; align-items: baseline; gap: 6px; margin-bottom: 4px; padding: 0 1px; }
    .label-row label { display: block; margin: 0; font-size: 12px; font-weight: 600; color: #1f2937; }
    .label-row .label-hint { margin-left: auto; font-size: 11px; color: #9ca3af; }

    .ord-form .field input,
    .ord-form .field select {
        width: 100%; padding: 11px 15px;
        border: 1px solid #e5e7eb; border-radius: 12px; background: #fafbf9;
        color: var(--ink); font: inherit; font-size: 12px; outline: none;
        transition: border-color .15s, box-shadow .15s;
    }
    .ord-form .field input:focus,
    .ord-form .field select:focus {
        border-color: var(--green700); box-shadow: 0 0 0 3px rgba(46, 125, 91, .12);
    }
    .ord-form .field .hint { margin-top: 4px; font-size: 10px; color: #9ca3af; }

    .ord-field-icon { position: relative; }
    .ord-field-icon > svg {
        position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: #9ca3af; pointer-events: none;
    }
    .ord-field-icon input { padding-left: 37px !important; }

    .ord-block {
        margin-bottom: 0; padding: 15px;
        border: 1px solid #72c08a; border-radius: 16px; background: #fff;
    }
    .ord-block-head { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
    .ord-block-head > span:first-child { font-size: 12px; font-weight: 700; color: #111827; }
    .ord-block-head .pill { margin-left: auto; }
    .ord-block-head .pill.green {
        padding: 2px 8px; background: #d8eadb; color: #1e5733;
        font-size: 10px; font-weight: 600;
    }

    .ord-row {
        display: grid; grid-template-columns: minmax(0, 1fr) 96px 26px;
        gap: 8px; align-items: end;
        padding: 9px 0; border-bottom: 1px solid #f3f4f6;
    }
    .ord-col small {
        display: block; margin-bottom: 4px;
        font-size: 9px; font-weight: 600; color: #9ca3af;
    }
    .ord-col select,
    .ord-col input {
        width: 100%; padding: 9px 10px;
        border: 1px solid #e5e7eb; border-radius: 10px; background: #fafbf9;
        color: var(--ink); font: inherit; font-size: 11px; outline: none;
    }
    .ord-col select:focus,
    .ord-col input:focus { border-color: var(--green700); }
    .ord-qty-wrap {
        display: flex; align-items: center; overflow: hidden;
        border: 1px solid #e5e7eb; border-radius: 10px; background: #fafbf9;
    }
    .ord-qty-wrap input { width: 100%; padding: 9px 8px; border: 0; border-radius: 0; background: transparent; }
    .ord-qty-wrap span { padding: 0 8px; font-size: 10px; font-weight: 600; color: #9ca3af; }
    .ord-del {
        display: grid; place-items: center; width: 26px; height: 36px;
        border: 0; background: none; color: var(--red); cursor: pointer;
    }
    .ord-del svg { width: 15px; height: 15px; }
    .ord-del[disabled] { color: #e5e7eb; cursor: not-allowed; }

    .ord-add {
        display: flex; align-items: center; justify-content: center; gap: 6px;
        width: 100%; margin-top: 12px; padding: 11px;
        border: 1px solid #2d7a4d; border-radius: 12px; background: #fff;
        color: #1e6b3f; font: inherit; font-size: 12px; font-weight: 600;
        cursor: pointer;
    }
    .ord-add svg { width: 16px; height: 16px; }

    .ord-summary { margin-bottom: 16px; padding: 13px; border-radius: 12px; background: #f5fbf4; }
    .ord-summary > b { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 700; color: #1f2937; }
    .ord-sum-row {
        display: flex; justify-content: space-between; gap: 10px;
        font-size: 12px; line-height: 16px; color: #4b5563;
    }
    .ord-sum-row + .ord-sum-row { margin-top: 6px; }
    .ord-sum-row b { font-size: 12px; font-weight: 700; color: #14532d; }

    .ord-prefix { position: relative; }
    .ord-prefix > span {
        position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
        font-size: 12px; font-weight: 600; color: #6b7280; pointer-events: none;
    }
    .ord-prefix input { padding-left: 40px !important; }

    .ord-datetime { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .ord-datetime .ord-input-icon { position: relative; }
    .ord-datetime .ord-input-icon > svg {
        position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: #6b7280; pointer-events: none;
    }
    .ord-datetime .ord-input-icon input {
        padding: 10px 12px 10px 37px; font-size: 12px; background: #fafbf9;
    }
    .ord-datetime input[type="date"]::-webkit-calendar-picker-indicator { display: none; }
    .ord-time { position: relative; }
    .ord-time input { padding-right: 40px !important; }
    .ord-time input[type="time"]::-webkit-calendar-picker-indicator { display: none; }
    .ord-time .ord-wib {
        position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
        font-size: 10px; font-weight: 500; color: #9ca3af; pointer-events: none;
    }

    .ord-statusbox {
        margin: 2px 0 16px; padding: 15px;
        border: 1px solid #dcede2; border-radius: 16px; background: #f5fbf4;
    }
    .ord-statusbox-head { display: flex; align-items: center; gap: 8px; }
    .ord-statusbox-head > span:first-child {
        font-size: 10px; font-weight: 700; letter-spacing: .25px; color: #374151;
        text-transform: uppercase;
    }
    .ord-status-pill {
        display: inline-flex; align-items: center; gap: 4px; margin-left: auto;
        padding: 2px 8px; border-radius: 999px;
        background: #d3e8d7; color: #1e5c32; font-size: 10px; font-weight: 600;
    }
    .ord-status-pill .dot { width: 6px; height: 6px; border-radius: 50%; background: #1e5c32; }
    .ord-statusbox p { margin: 8px 0 0; font-size: 11px; line-height: 15.5px; color: #4b5563; }

    .ord-submit {
        width: 100%; padding: 14px; border-radius: 12px;
        background: #003926; font-size: 12px; font-weight: 700;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .1), 0 2px 4px -2px rgba(0, 0, 0, .1);
    }
    .ord-submit[disabled] { opacity: .72; cursor: wait; }

    /* riwayat input hari ini */
    .ord-history {
        display: flex; flex-direction: column; gap: 12px;
        margin-top: 8px; padding-top: 9px; border-top: 1px solid #e5e7eb;
    }
    .ord-history-head { display: flex; align-items: center; gap: 6px; }
    .ord-history-head > svg { width: 16px; height: 16px; color: #4b5563; flex: 0 0 auto; }
    .ord-history-head b { font-size: 12px; font-weight: 700; color: #111827; }
    .ord-history-count {
        margin-left: auto; padding: 2px 8px; border-radius: 6px;
        background: #f3f4f6; color: #4b5563; font-size: 10px; font-weight: 500;
    }
    .ord-history-card {
        display: flex; align-items: center; gap: 10px;
        padding: 13px; background: #fff; border: 1px solid #f3f4f6; border-radius: 12px;
    }
    .ord-history-ico {
        display: grid; place-items: center; flex: 0 0 auto;
        width: 40px; height: 40px; border-radius: 12px; background: #eaf5ee; color: #1e5733;
    }
    .ord-history-ico svg { width: 20px; height: 20px; }
    .ord-history-info { flex: 1; min-width: 0; }
    .ord-history-info b {
        display: block; overflow: hidden;
        font-size: 12px; font-weight: 700; line-height: 16px; color: #1f2937;
        white-space: nowrap; text-overflow: ellipsis;
    }
    .ord-history-info small {
        display: block; margin-top: 2px;
        font-size: 10px; line-height: 15px; color: #6b7280;
    }
    .ord-history-badge {
        flex: 0 0 auto; padding: 2px 8px; border-radius: 6px;
        background: #e4f3e8; color: #196538; font-size: 10px; font-weight: 600;
    }

    /* ---------- Detail & aksi pesanan ---------- */
    .ord-badge {
        display: inline-flex; align-items: center;
        padding: 3px 9px 3px 20px;
        border: 1px solid transparent; border-radius: 999px;
        background-repeat: no-repeat; background-position: 8px center; background-size: 6px 6px;
        background-image: radial-gradient(circle, currentColor 0 2.5px, transparent 3px);
        font: inherit; font-size: 10px; font-weight: 500; line-height: 15px;
    }

    .ord-detail-card { grid-template-columns: minmax(0, 1fr) auto; padding: 16px; }
    .ord-detail-name {
        overflow: hidden; margin: 3px 0 1px;
        font-size: 17px; font-weight: 700; line-height: 22px; color: #0b2218;
        white-space: nowrap; text-overflow: ellipsis;
    }
    .ord-detail-meta {
        margin: 12px 0; padding: 13px;
        background: #fff; border: 1px solid rgba(6, 78, 59, .1); border-radius: 12px;
    }
    .ord-detail-meta > div {
        display: flex; align-items: baseline; justify-content: space-between; gap: 10px;
        font-size: 12px; line-height: 18px;
    }
    .ord-detail-meta > div + div { margin-top: 7px; padding-top: 7px; border-top: 1px solid #f3f4f6; }
    .ord-detail-meta span { color: #64748b; }
    .ord-detail-meta b { text-align: right; color: #1f2937; }
    .ord-detail-actions { display: flex; flex-direction: column; gap: 10px; }
    .ord-detail-actions form { margin: 0; }
    .ord-detail-cancel {
        width: 100%; padding: 11px; border: 1px solid #fecaca; border-radius: 12px;
        background: #fff; color: #b91c1c; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer;
    }
    .ord-detail-cancel[disabled] { opacity: .72; cursor: wait; }
    .ord-detail-back {
        text-align: center; color: #64748b; font-size: 11px; font-weight: 600;
    }

    .ord-actions {
        display: flex; align-items: center; gap: 14px;
        grid-column: 1 / -1; margin-top: 8px; padding-top: 8px;
        border-top: 1px solid #f3f4f6; font-size: 11px; font-weight: 600;
    }
    .ord-actions a { color: #157a42; }
    .ord-actions form { margin: 0; }
    .ord-actions button {
        padding: 0; border: 0; background: none;
        color: #b91c1c; font: inherit; font-size: 11px; font-weight: 600; cursor: pointer;
    }
</style>