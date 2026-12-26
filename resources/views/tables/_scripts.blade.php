<script>
(function () {
    var qs = function (sel, root) { return (root || document).querySelector(sel); };
    var qsa = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    var currentPlant = null;
    var currentSemai = null;

    function openSheet(id) {
        qsa('.sheet.open').forEach(function (s) { s.classList.remove('open'); });
        qsa('.scrim.open').forEach(function (s) { s.classList.remove('open'); });
        var sheet = document.getElementById(id);
        if (!sheet) return;
        sheet.classList.add('open');
        sheet.scrollTop = 0;
        var scrim = qs('.scrim');
        if (scrim) scrim.classList.add('open');
    }

    function closeSheets() {
        qsa('.sheet.open').forEach(function (s) { s.classList.remove('open'); });
        qsa('.scrim.open').forEach(function (s) { s.classList.remove('open'); });
    }

    function barisLabel(d) {
        return d.barisdari === d.barissampai ? d.barisdari : d.barisdari + '–' + d.barissampai;
    }

    /* ---------------- detail tanaman ---------------- */

    function fillDetail(d) {
        currentPlant = d;
        qs('#detail-nama').textContent = d.nama;
        qs('#detail-qty').textContent = d.jumlah + ' lubang · ' + d.meja + ' baris ' + barisLabel(d);
        var pill = qs('#detail-pill');
        pill.textContent = d.zonaPpm + ' PPM';
        pill.className = 'pill ' + (d.zona === 'pembesaran' ? 'green' : 'line');
        qs('#detail-batch').textContent = d.batch + ' · semai ' + d.batchTanggal;
        qs('#detail-umur').textContent = d.umur + ' hari dari semai';
        qs('#detail-zona').textContent = d.zonaLabel;
        qs('#detail-jalur').textContent = d.jalurLabel + (d.bisaPindah === '1' ? ' · bisa dipindah' : '');
        qs('#detail-delete-form').action = d.deleteUrl;
    }

    function fillEditPlant(d) {
        currentPlant = d;
        qs('#editplant-nama').textContent = d.nama;
        var tag = qs('#editplant-zona');
        tag.textContent = d.zonaPpm + ' PPM';
        tag.className = 'zone-tag ' + (d.zona === 'pembesaran' ? 'zt-1250' : 'zt-750');
        qs('#editplant-form').action = d.updateUrl;
        qs('#editplant-meja').value = d.mejaId;
        qs('#editplant-dari').value = d.barisdari;
        qs('#editplant-sampai').value = d.barissampai;
        qs('#editplant-jumlah').value = d.jumlah;
    }

    function fillPindah(d) {
        currentPlant = d;
        qs('#pindah-nama').textContent = d.nama;
        qs('#pindah-qty').textContent = d.jumlah + ' tanaman · ' + d.meja + ' baris ' + barisLabel(d);
        qs('#pindah-batch').textContent = d.batch;
        qs('#pindah-form').action = d.moveUrl;
        var input = qs('#pindah-jumlah');
        input.value = d.jumlah;
        input.max = d.jumlah;
    }

    /* ---------------- semai ---------------- */

    function fillSemai(d) {
        currentSemai = d;
        qs('#semai-nama').textContent = d.nama;
        qs('#semai-qty').textContent = d.butir + ' butir disemai' + (d.tempat ? ' · ' + d.tempat : '');
        qs('#semai-batch').textContent = d.batch;
        qs('#semai-butir').textContent = d.butir + ' butir';
        qs('#semai-ditanam').textContent = d.ditanam + ' lubang';
        qs('#semai-gagal').textContent = d.gagal + ' butir';
        qs('#semai-sisa').textContent = d.sisa + ' butir';
        qs('#semai-form').action = d.updateUrl;

        var min = Number(d.ditanam) + Number(d.gagal);
        var input = qs('#semai-input-butir');
        input.value = d.butir;
        input.min = Math.max(1, min);
        qs('#semai-input-tempat').value = d.tempat || '';

        qs('#semai-hint').textContent = min > 0
            ? 'Minimal ' + min + ' butir karena sudah ada yang ditanam/gagal. Ubah jumlah → stok benih dikoreksi selisihnya.'
            : 'Ubah jumlah butir → stok benih dikoreksi selisihnya + log audit.';
        updateSemaiStockNote();

        var delForm = qs('#semai-delete-form');
        if (Number(d.ditanam) === 0) {
            delForm.style.display = '';
            delForm.action = d.deleteUrl;
        } else {
            delForm.style.display = 'none';
        }
    }

    function fillTanam(d) {
        currentSemai = d;
        qs('#tanam-nama').textContent = d.nama;
        qs('#tanam-qty').textContent = d.butir + ' butir disemai' + (d.tempat ? ' · ' + d.tempat : '') + ' · sisa ' + d.sisa;
        qs('#tanam-form').action = d.tanamUrl;
        qs('#tanam-title').textContent = d.jalur === 'langsung_1250'
            ? 'Tanam ke Meja Pembesaran'
            : 'Tanam ke Meja Awal';

        var info = d.jalur === 'langsung_1250'
            ? ' Langsung masuk Meja Pembesaran · 1.250 PPM.'
            : d.jalur === 'tetap_750'
                ? ' Tetap di Meja Awal · 750 PPM (tanpa pindah).'
                : ' Masuk Meja Awal · 750 PPM, lalu bisa dipindah ke 1.250 PPM.';
        qs('#tanam-tujuan').textContent = info;

        var input = qs('#tanam-hidup');
        input.max = d.sisa;
        input.value = d.sisa;
        qs('#tanam-selesai').checked = true;
        computeTanam();
    }

    function computeTanam() {
        if (!currentSemai) return;
        var sisa = Number(currentSemai.sisa);
        var input = qs('#tanam-hidup');
        var hidup = parseInt(input.value, 10);
        if (isNaN(hidup) || hidup < 0) hidup = 0;
        if (hidup > sisa) { hidup = sisa; input.value = sisa; }
        var selesai = qs('#tanam-selesai').checked;
        var gagal = selesai ? Math.max(0, sisa - hidup) : 0;
        qs('#tanam-sum-hidup').textContent = hidup + ' lubang';
        qs('#tanam-sum-gagal').textContent = gagal + ' butir';
        qs('#tanam-note').textContent = selesai
            ? 'Selisih ' + sisa + ' − ' + hidup + ' otomatis dicatat gagal semai; stok benih tidak kembali.'
            : 'Sisa ' + (sisa - hidup) + ' butir tetap di Semai (belum ditandai gagal).';
    }

    /* ---------------- event ---------------- */

    document.addEventListener('click', function (e) {
        var openBtn = e.target.closest('[data-open]');
        if (openBtn) {
            e.preventDefault();
            e.stopPropagation();
            var id = openBtn.dataset.open;
            var row = openBtn.closest('.plant-row');
            if (row) {
                if (id === 'sheet-tanam') fillTanam(row.dataset);
                if (id === 'sheet-pindah') fillPindah(row.dataset);
                if (id === 'sheet-editplant') fillEditPlant(row.dataset);
            }
            openSheet(id);
            return;
        }

        if (e.target.closest('[data-close]')) {
            closeSheets();
            return;
        }

        var rowClicked = e.target.closest('.plant-row');
        if (rowClicked && !e.target.closest('button, a, form, input, select, textarea, label')) {
            if (rowClicked.dataset.rowKind === 'plant') {
                fillDetail(rowClicked.dataset);
                openSheet('sheet-detail');
            } else if (rowClicked.dataset.rowKind === 'semai') {
                fillSemai(rowClicked.dataset);
                openSheet('sheet-semai');
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeSheets();

        if ((e.key === 'Enter' || e.key === ' ') && e.target.classList && e.target.classList.contains('plant-row')) {
            e.preventDefault();
            e.target.click();
        }
    });

    var editBtn = qs('#btn-edit-plant');
    if (editBtn) {
        editBtn.addEventListener('click', function () {
            if (!currentPlant) return;
            fillEditPlant(currentPlant);
            openSheet('sheet-editplant');
        });
    }

    var hidupInput = qs('#tanam-hidup');
    if (hidupInput) {
        hidupInput.addEventListener('input', computeTanam);
        qs('#tanam-selesai').addEventListener('change', computeTanam);
    }

    /* ---------------- tambah batch: baris semai dinamis ---------------- */

    var itemIndex = 0;
    var itemsBox = qs('#tambah-items');
    var tpl = qs('#tpl-semai-item');

    function updateStockNote(scope) {
        if (!scope) return;
        var select = qs('select[name="plant_id"], select[name$="[plant_id]"]', scope);
        var note = qs('.semai-stock-note', scope);
        if (!select || !note) return;
        if (!select.value) {
            note.textContent = '';
            note.className = 'semai-stock-note';
            return;
        }
        var opt = select.options[select.selectedIndex];
        var stok = parseInt(opt.dataset.stok || '0', 10);
        if (isNaN(stok)) stok = 0;
        var qtyInput = qs('input[name="jumlah_butir"], input[name$="[jumlah_butir]"]', scope);
        var qty = qtyInput ? parseInt(qtyInput.value || '0', 10) : 0;
        if (isNaN(qty)) qty = 0;
        var nama = opt.dataset.nama || opt.textContent.trim();
        if (stok <= 0) {
            note.textContent = 'Stok benih ' + nama + ' habis / belum tersedia — tidak bisa menyimpan.';
            note.className = 'semai-stock-note warn';
        } else if (qty > stok) {
            note.textContent = 'Butir melebihi stok ' + nama + ' (sisa ' + stok + ' butir) — tidak bisa menyimpan.';
            note.className = 'semai-stock-note warn';
        } else {
            note.textContent = 'Stok ' + nama + ': ' + stok + ' butir';
            note.className = 'semai-stock-note';
        }
    }

    function stockFormError(form) {
        var selects = qsa('select[name="plant_id"], select[name$="[plant_id]"]', form);
        if (!selects.length) return '';
        var needed = {};
        var meta = {};
        for (var i = 0; i < selects.length; i++) {
            var select = selects[i];
            var scope = select.closest('.semai-item-row') || form;
            var qtyInput = qs('input[name="jumlah_butir"], input[name$="[jumlah_butir]"]', scope);
            if (!select.value) return 'Pilih jenis tanaman.';
            var qty = parseInt(qtyInput ? qtyInput.value : '0', 10);
            if (isNaN(qty) || qty < 1) return 'Jumlah butir disemai minimal 1.';
            var opt = select.options[select.selectedIndex];
            if (!meta[select.value]) {
                meta[select.value] = {
                    nama: opt.dataset.nama || opt.textContent.trim(),
                    stok: parseInt(opt.dataset.stok || '0', 10) || 0
                };
            }
            needed[select.value] = (needed[select.value] || 0) + qty;
        }
        for (var id in needed) {
            if (!Object.prototype.hasOwnProperty.call(needed, id)) continue;
            var info = meta[id];
            if (info.stok <= 0) {
                return 'Stok benih ' + info.nama + ' habis / belum tersedia. Tidak bisa menyimpan semai.';
            }
            if (needed[id] > info.stok) {
                return 'Stok benih ' + info.nama + ' tidak cukup. Sisa ' + info.stok + ' butir, dibutuhkan ' + needed[id] + ' butir. Tidak bisa menyimpan semai.';
            }
        }
        return '';
    }

    qsa('form.js-stock-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var err = stockFormError(form);
            if (err) {
                e.preventDefault();
                alert(err);
                return;
            }
            if (!window.confirm(form.dataset.confirm || 'Simpan data?')) {
                e.preventDefault();
            }
        });
    });

    document.addEventListener('input', function (e) {
        var scope = e.target.closest('.semai-item-row, .inline-add');
        if (scope) updateStockNote(scope);
    });
    document.addEventListener('change', function (e) {
        var scope = e.target.closest('.semai-item-row, .inline-add');
        if (scope) updateStockNote(scope);
    });

    function addItemRow() {
        if (!itemsBox || !tpl) return;
        var wrap = document.createElement('div');
        wrap.innerHTML = tpl.innerHTML.replace(/__IDX__/g, String(itemIndex++)).trim();
        var row = wrap.firstElementChild;
        if (!row) return;
        itemsBox.appendChild(row);
        updateStockNote(row);
        var rm = row.querySelector('.remove-item');
        if (rm) {
            rm.addEventListener('click', function () {
                if (itemsBox.querySelectorAll('.semai-item-row').length <= 1) {
                    rm.closest('.semai-item-row').querySelectorAll('select, input').forEach(function (el) {
                        if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = '';
                    });
                    updateStockNote(row);
                    return;
                }
                row.remove();
            });
        }
    }

    var addItemBtn = qs('#btn-add-item');
    if (addItemBtn) addItemBtn.addEventListener('click', addItemRow);
    addItemRow();

    /* ---------------- toggle tambah semai di edit batch ---------------- */

    qsa('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var el = document.getElementById(btn.dataset.toggle);
            if (el) el.classList.toggle('open');
        });
    });

    /* ---------------- konfirmasi sebelum simpan / aksi penting ---------------- */

    function guardSubmit(formId, messageFn) {
        var form = document.getElementById(formId);
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var message = messageFn();
            if (!message) return;
            if (window.confirm(message)) {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }

    guardSubmit('editplant-form', function () {
        if (!currentPlant) return 'Simpan perubahan data tanaman? Stok benih tidak berubah.';
        var jumlah = qs('#editplant-jumlah').value;
        var mejaSel = qs('#editplant-meja');
        var meja = mejaSel.options[mejaSel.selectedIndex] ? mejaSel.options[mejaSel.selectedIndex].text : '';
        var dari = qs('#editplant-dari').value;
        var sampai = qs('#editplant-sampai').value;
        var baris = dari === sampai ? 'baris ' + dari : 'baris ' + dari + '–' + sampai;
        return 'Simpan perubahan ' + currentPlant.nama + ' menjadi ' + jumlah + ' lubang di ' + meja + ' ' + baris + '? Stok benih tidak berubah.';
    });

    guardSubmit('pindah-form', function () {
        if (!currentPlant) return 'Pindahkan tanaman ke Meja Pembesaran?';
        var jumlah = Number(qs('#pindah-jumlah').value);
        var mejaSel = qs('#pindah-form select[name="planting_table_id"]');
        var meja = mejaSel.options[mejaSel.selectedIndex] ? mejaSel.options[mejaSel.selectedIndex].text : '';
        var dari = qs('#pindah-dari').value;
        var sampai = qs('#pindah-sampai').value;
        var baris = dari === sampai ? 'baris ' + dari : 'baris ' + dari + '–' + sampai;
        var sisa = Number(currentPlant.jumlah) - jumlah;
        return 'Pindahkan ' + jumlah + ' tanaman ' + currentPlant.nama + ' ke ' + meja + ' ' + baris + ' (1.250 PPM)?' +
            (sisa > 0 ? ' ' + sisa + ' tanaman sisanya tetap di Meja Awal 750 PPM.' : '') +
            ' Usia tetap ikut batch ' + currentPlant.batch + '; stok benih tidak berubah.';
    });

    function semaiStockError() {
        if (!currentSemai) return '';
        var baru = Number(qs('#semai-input-butir').value);
        var lama = Number(currentSemai.butir);
        var selisih = baru - lama;
        if (selisih <= 0) return '';
        var stok = Number(currentSemai.stok || 0);
        if (stok <= 0) {
            return 'Stok benih ' + currentSemai.nama + ' habis / belum tersedia. Tidak bisa menyimpan semai.';
        }
        if (stok < selisih) {
            return 'Stok benih ' + currentSemai.nama + ' tidak cukup. Sisa ' + stok + ' butir, dibutuhkan ' + selisih + ' butir. Tidak bisa menyimpan semai.';
        }
        return '';
    }

    function updateSemaiStockNote() {
        var note = qs('#semai-stock-note');
        if (!note || !currentSemai) return;
        var err = semaiStockError();
        if (err) {
            note.textContent = err;
            note.className = 'semai-stock-note warn';
            return;
        }
        var stok = Number(currentSemai.stok || 0);
        note.textContent = 'Stok ' + currentSemai.nama + ': ' + stok + ' butir';
        note.className = 'semai-stock-note';
    }

    var semaiButirInput = qs('#semai-input-butir');
    if (semaiButirInput) semaiButirInput.addEventListener('input', updateSemaiStockNote);

    guardSubmit('semai-form', function () {
        if (!currentSemai) return 'Simpan perubahan semai? Stok benih dikoreksi selisihnya.';
        var baru = Number(qs('#semai-input-butir').value);
        var lama = Number(currentSemai.butir);
        var selisih = baru - lama;
        var stokErr = semaiStockError();
        if (stokErr) {
            updateSemaiStockNote();
            alert(stokErr);
            return false;
        }
        var dampak = selisih === 0
            ? 'Jumlah butir tidak berubah, stok benih tetap.'
            : selisih > 0
                ? 'Stok benih akan dipotong ' + selisih + ' butir.'
                : 'Stok benih akan dikembalikan ' + Math.abs(selisih) + ' butir.';
        return 'Ubah semai ' + currentSemai.nama + ' dari ' + lama + ' butir menjadi ' + baru + ' butir? ' + dampak;
    });

    guardSubmit('tanam-form', function () {
        if (!currentSemai) return 'Tanam ke meja? Stok benih tidak dipotong lagi.';
        var sisa = Number(currentSemai.sisa);
        var hidup = parseInt(qs('#tanam-hidup').value, 10);
        if (isNaN(hidup) || hidup < 0) hidup = 0;
        if (hidup > sisa) hidup = sisa;
        var selesai = qs('#tanam-selesai').checked;
        var gagal = selesai ? Math.max(0, sisa - hidup) : 0;
        var mejaSel = qs('#tanam-form select[name="planting_table_id"]');
        var meja = mejaSel.options[mejaSel.selectedIndex] ? mejaSel.options[mejaSel.selectedIndex].text : '';
        var dari = qs('#tanam-form select[name="baris_dari"]').value;
        var sampai = qs('#tanam-form select[name="baris_sampai"]').value;
        var baris = dari === sampai ? 'baris ' + dari : 'baris ' + dari + '–' + sampai;
        if (hidup === 0) {
            return 'Tandai sisa ' + sisa + ' butir semai ' + currentSemai.nama + ' sebagai gagal semai? Stok benih tidak kembali.';
        }
        return 'Tanam ' + currentSemai.nama + ' ' + hidup + ' lubang di ' + meja + ' ' + baris + '?' +
            (gagal > 0 ? ' ' + gagal + ' butir sisanya dicatat gagal semai dan stok benih tidak kembali.' : '') +
            ' Stok benih tidak dipotong lagi.';
    });
})();
</script>
