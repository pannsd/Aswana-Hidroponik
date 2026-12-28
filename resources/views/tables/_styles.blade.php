<style>
    .zone-head { display: flex; align-items: center; gap: 6px; margin-bottom: 8px; }
    .zone-tag {
        padding: 3px 7px; border-radius: 999px; font-size: 9px; font-weight: 800;
        line-height: 1.2; white-space: nowrap; letter-spacing: .1px;
    }
    .zt-750 { background: #fff; color: var(--green900); border: 1px solid var(--green100); }
    .zt-1250 { background: var(--green900); color: #fff; }
    .zt-semai { background: var(--amber-soft); color: #7B4A0E; border: 1px solid #F0D2A2; }
    .zone-title {
        font-family: var(--font-headline, 'Poppins', sans-serif); font-size: 11px; font-weight: 700;
        letter-spacing: -.1px; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .zone-count { margin-left: auto; font-size: 9px; font-weight: 600; color: var(--muted); white-space: nowrap; }
    .plant-box + .plant-box { margin-top: 8px; }
    .plant-row .soft-icon { flex: 0 0 auto; display: grid; place-items: center; }
    .plant-qty { font-size: 10px !important; font-weight: 400; line-height: 1.35; }
    .plant-row-actions { gap: 10px; }
    .plant-row-actions .pindah { color: var(--amber); font-weight: 800; }
    .plant-row-actions button.panen,
    .plant-row-actions button.tanam { color: var(--green700); font-weight: 800; }
    .plant-row-actions button.hapus { color: var(--red); font-weight: 700; }
    .plant-row.tapable { cursor: pointer; }
    .plant-row.tapable:active { background: rgba(255, 255, 255, .6); }
    .ghost-empty { padding: 2px 0; font-size: 10px; font-weight: 500; line-height: 1.45; color: var(--muted); }
    .semai-done { margin-top: 7px; padding-top: 7px; border-top: 1px solid #DCEBDF; font-size: 9.5px; line-height: 1.45; color: var(--muted); }
    .semai-done b { color: var(--green700); font-weight: 700; }
    .batch-meta-line { font-size: 9.5px; color: var(--muted); margin-top: 3px; }
    .batch-note { margin-top: 6px; font-size: 9.5px; color: var(--muted); font-style: italic; }

    .history-card { margin-top: 10px; padding: 4px 12px; background: #fff; border: 1px solid var(--line); border-radius: 16px; }
    .history-row { display: flex; gap: 9px; padding: 10px 0; align-items: flex-start; }
    .history-row + .history-row { border-top: 1px solid var(--line); }
    .history-row .soft-icon { width: 28px; height: 28px; border-radius: 9px; flex: 0 0 auto; display: grid; place-items: center; }
    .history-meta { flex: 1; min-width: 0; }
    .history-meta b { display: block; font-size: 11px; font-weight: 700; color: var(--ink); }
    .history-meta small { display: block; margin-top: 2px; font-size: 9.5px; color: var(--muted); line-height: 1.4; }
    .history-row .pill { flex: 0 0 auto; font-size: 9px; }

    .scrim {
        position: absolute; inset: 0; z-index: 40; display: none;
        background: rgba(6, 26, 17, 0.48);
    }
    .sheet {
        position: absolute; left: 0; right: 0; bottom: 0; z-index: 50; display: none;
        max-height: 90%; overflow-y: auto;
        padding: 10px 16px 18px; background: #fff; border-radius: 22px 22px 0 0;
        box-shadow: 0 -18px 40px -18px rgba(8, 37, 26, .45);
    }
    .sheet.open { display: block; }
    .scrim.open { display: block; }
    .sheet-handle { width: 38px; height: 4px; margin: 0 auto 11px; border-radius: 999px; background: #D9E3DB; }
    .sheet-head { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
    .sheet-title {
        font-family: var(--font-headline, 'Poppins', sans-serif); font-size: 14.5px; font-weight: 700;
        letter-spacing: -.2px; color: var(--ink);
    }
    .sheet-close {
        display: grid; place-items: center; width: 28px; height: 28px; margin-left: auto; padding: 0;
        border: 0; border-radius: 50%; background: var(--green50); color: var(--muted);
        font-size: 11px; line-height: 1; cursor: pointer;
    }
    .sheet-plant {
        display: flex; align-items: center; gap: 9px; padding: 9px 10px; margin-bottom: 10px;
        background: var(--green50); border: 1px solid var(--green100); border-radius: 12px;
    }
    .sheet-plant .soft-icon {
        display: grid; place-items: center; width: 34px; height: 34px; flex: 0 0 auto;
        border-radius: 10px; background: #fff; color: var(--green700);
    }
    .sheet-plant .plant-name { font-size: 12.5px; font-weight: 800; color: var(--ink); line-height: 1.2; }
    .sheet-plant .plant-qty { font-size: 10px !important; color: var(--muted); }
    .sheet-plant .pill, .sheet-plant .zone-tag { margin-left: auto; flex: 0 0 auto; }

    .sheet-hint {
        padding: 8px 10px; margin-bottom: 11px; border-radius: 10px; font-size: 10px; line-height: 1.45;
        background: var(--green50); border: 1px dashed #B7D8C3; color: var(--green700);
    }
    .sheet-hint b { color: var(--green900); }
    .sheet-hint.amber { background: var(--amber-soft); border-color: #F0D2A2; color: #7B4A0E; }
    .sheet-hint.amber b { color: #5F3A0B; }
    .sheet .field { margin-bottom: 9px; }
    .sheet .field label { margin-bottom: 4px; font-size: 10px; }
    .sheet .field input, .sheet .field select, .sheet .field textarea { padding: 9px 11px; font-size: 11.5px; }
    .sheet .field .hint { margin-top: 4px; font-size: 9.5px; line-height: 1.4; }
    .sheet .form-grid { gap: 9px; }
    .sheet .form-grid-batch { margin-bottom: 9px; }
    .sheet .form-grid-batch > .field { margin-bottom: 0; }
    @media (max-width: 430px) {
        .sheet .form-grid-batch { grid-template-columns: 1fr; }
    }
    .sheet .input-icon > svg { width: 14px; height: 14px; left: 11px; }
    .sheet .field .input-icon input, .sheet .field .input-icon select { padding-left: 32px; }
    .sheet-section { display: flex; align-items: center; margin: 11px 0 5px; }
    .sheet-section b { font-family: var(--font-headline, 'Poppins', sans-serif); font-size: 11.5px; font-weight: 700; color: var(--ink); }
    .sheet-section small { margin-left: auto; font-size: 9.5px; font-weight: 600; color: var(--muted); }

    .fact-list { display: flex; flex-direction: column; gap: 0; margin-bottom: 12px; }
    .fact { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 7px 2px; font-size: 10.5px; }
    .fact + .fact { border-top: 1px solid var(--line); }
    .fact span { color: var(--muted); font-weight: 500; }
    .fact b { color: var(--ink); font-weight: 700; text-align: right; }

    .summary-pair { display: flex; gap: 8px; margin: 2px 0 10px; }
    .sum-box { flex: 1; padding: 8px 10px; border-radius: 10px; border: 1px solid var(--line); background: #F8FBF7; }
    .sum-box span { display: block; font-size: 9px; font-weight: 600; color: var(--muted); }
    .sum-box b { display: block; margin-top: 1px; font-size: 13px; font-weight: 800; color: var(--ink); }
    .sum-box.ok { background: var(--green50); border-color: var(--green100); }
    .sum-box.ok b { color: var(--green700); }
    .sum-box.bad { background: var(--amber-soft); border-color: #F0D2A2; }
    .sum-box.bad b { color: #8A5A1C; }

    .sheet-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-top: 12px; }
    .sheet-actions .btn { padding: 11px 12px; font-size: 11.5px; border-radius: 12px; }
    .sheet-actions .btn.full { grid-column: 1 / -1; }
    .sheet-note { margin-top: 9px; text-align: center; font-size: 9.5px; color: var(--muted); line-height: 1.4; }
    .sheet-note b { color: var(--ink); font-weight: 700; }

    .batch-list { padding: 3px 11px; background: var(--green50); border: 1px solid var(--green100); border-radius: 12px; }
    .bp-row { display: flex; align-items: center; gap: 8px; padding: 8px 0; }
    .bp-row + .bp-row { border-top: 1px solid #DCEBDF; }
    .bp-main { flex: 1; min-width: 0; }
    .bp-name { font-size: 11px; font-weight: 700; color: var(--ink); line-height: 1.2; }
    .bp-meta { margin-top: 2px; font-size: 9.5px; color: var(--muted); line-height: 1.3; }
    .bp-qty { font-size: 10px; font-weight: 700; color: var(--green700); white-space: nowrap; }
    .bp-del { padding: 0; border: 0; background: none; color: var(--red); font-family: inherit; font-size: 9.5px; font-weight: 700; cursor: pointer; }
    .add-plant {
        display: flex; align-items: center; justify-content: center; gap: 5px; width: 100%;
        margin-top: 7px; padding: 8px 10px; border: 1px dashed #A9CDB7; border-radius: 10px;
        background: #fff; color: var(--green700); font-family: inherit; font-size: 10px; font-weight: 700; cursor: pointer;
    }
    .add-plant svg { width: 12px; height: 12px; }
    .inline-add {
        display: none; margin-top: 8px; padding: 10px 11px 4px;
        background: #F8FBF7; border: 1px solid var(--line); border-radius: 12px;
    }
    .inline-add.open { display: block; }
    .inline-add .form-grid { gap: 8px; }

    .semai-item-row { display: grid; grid-template-columns: 1.3fr .7fr 1fr 1.3fr auto; gap: 6px; align-items: end; margin-bottom: 8px; }
    #sheet-pindah .input-suffix input { padding-right: 78px; }
    .semai-item-row .field { margin-bottom: 0; min-width: 0; }
    .semai-item-row .field label { white-space: nowrap; }
    .semai-item-row .field input, .semai-item-row .field select { height: 37px; padding: 0 8px; }
    .semai-stock-note {
        grid-column: 1 / -1; margin: -4px 0 2px; font-size: 9px; font-weight: 600;
        line-height: 1.35; color: var(--muted);
    }
    .semai-stock-note.warn { color: var(--red); }
    .inline-add .semai-stock-note { margin: 0 0 8px; }
    #sheet-semai .semai-stock-note { margin: 0 0 8px; }
    .semai-item-row .remove-item {
        display: grid; place-items: center; width: 34px; height: 37px; padding: 0; margin-top: 0;
        border: 1px solid #f3d3cf; border-radius: 10px; background: var(--red-soft); color: var(--red);
        font-size: 14px; line-height: 1; cursor: pointer;
    }
    .empty-state { padding: 22px 14px; text-align: center; background: #fff; border: 1px solid var(--line); border-radius: 16px; }
    .rules-box { border: 1px solid #F0D9B4; border-radius: 12px; overflow: hidden; }
    .rules-box > div { border-radius: 0 !important; }
    .empty-state b { display: block; font-size: 12.5px; color: var(--ink); }
    .empty-state p { margin: 4px 0 12px; font-size: 10.5px; color: var(--muted); line-height: 1.45; }
</style>
