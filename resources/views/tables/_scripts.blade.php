<script>
(function () {
    var qs = function (sel, root) { return (root || document).querySelector(sel); };
    var qsa = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    var currentPlant = null;
    var currentSemai = null;
    var LUBANG_PER_BARIS = 40;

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

    function opsiMeja(select) {
        return select && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
    }

    function daftarTerisi(opt) {
        if (!opt) return [];
        try {
            var data = JSON.parse(opt.dataset.terisi || '[]');
            return Array.isArray(data) ? data : [];
        } catch (err) {
            return [];
        }
    }

    function penghuniBaris(opt, baris, ignoreId) {
        var list = daftarTerisi(opt);
        for (var i = 0; i < list.length; i++) {
            var p = list[i];
            if (ignoreId && String(p.id) === String(ignoreId)) continue;
            if (Number(p.dari) <= baris && Number(p.sampai) >= baris) return p;
        }
        return null;
    }

    function pilihBarisKosong(select, min) {
        if (!select) return;
        var current = select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
        if (current && !current.disabled && Number(current.value) >= min) return;
        var free = Array.prototype.slice.call(select.options).filter(function (o) {
            return !o.disabled && Number(o.value) >= min;
        })[0];
        if (free) {
            select.value = free.value;
            return;
        }
        var any = Array.prototype.slice.call(select.options).filter(function (o) { return !o.disabled; })[0];
        if (any) select.value = any.value;
        else select.selectedIndex = -1;
    }

    function refreshBaris(mejaSelect, dariSelect, sampaiSelect, ignoreId, hintEl) {
        var opt = opsiMeja(mejaSelect);
        var occupied = [];
        for (var r = 1; r <= 8; r++) {
            if (opt && penghuniBaris(opt, r, ignoreId)) occupied.push(r);
        }
        [dariSelect, sampaiSelect].forEach(function (sel) {
            if (!sel) return;
            Array.prototype.forEach.call(sel.options, function (o) {
                var num = Number(o.value);
                var p = opt ? penghuniBaris(opt, num, ignoreId) : null;
                o.disabled = !!p;
                o.textContent = 'Baris ' + num + (p ? ' (terisi: ' + p.nama + ')' : '');
            });
        });
        pilihBarisKosong(dariSelect, 1);
        var min = dariSelect && dariSelect.selectedIndex >= 0 ? Number(dariSelect.value) : 1;
        pilihBarisKosong(sampaiSelect, min);
        if (hintEl) {
            if (!opt) {
                hintEl.textContent = 'Pilih meja dulu. 1 baris = ' + LUBANG_PER_BARIS + ' lubang.';
            } else if (occupied.length >= 8) {
                hintEl.textContent = 'Semua baris meja ini sudah terisi. Pilih meja lain atau panen/hapus tanaman dulu.';
            } else if (occupied.length > 0) {
                hintEl.textContent = 'Baris terisi: ' + occupied.join(', ') + '. Pilih baris yang kosong. 1 baris = ' + LUBANG_PER_BARIS + ' lubang.';
            } else {
                hintEl.textContent = 'Semua baris kosong. 1 baris = ' + LUBANG_PER_BARIS + ' lubang, maksimal 1 tanaman aktif per baris.';
            }
        }
    }

    function kapasitasBaris(dari, sampai) {
        if (isNaN(dari) || isNaN(sampai) || dari < 1 || sampai < dari) return 0;
        return (sampai - dari + 1) * LUBANG_PER_BARIS;
    }

    function kapasitasTerpilih(form) {
        var dariSel = qs('select[name="baris_dari"]', form);
        var sampaiSel = qs('select[name="baris_sampai"]', form);
        if (!dariSel || !sampaiSel || dariSel.selectedIndex < 0 || sampaiSel.selectedIndex < 0) return 0;
        return kapasitasBaris(Number(dariSel.value), Number(sampaiSel.value));
    }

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

    function filterMejaByZona(select, zona) {
        if (!select) return false;
        var firstMatch = null;
        qsa('option', select).forEach(function (opt) {
            var match = opt.dataset.zona === zona;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstMatch) firstMatch = opt;
        });
        var current = select.options[select.selectedIndex];
        if (!current || current.disabled) {
            if (firstMatch) select.value = firstMatch.value;
            else select.selectedIndex = -1;
        }
        return !!firstMatch;
    }

    function syncEditPlantMax(bump) {
        var input = qs('#editplant-jumlah');
        if (!input) return;
        var kap = kapasitasTerpilih(qs('#editplant-form'));
        if (kap <= 0) return;
        input.max = kap;
        if (bump) input.value = kap;
        else if (Number(input.value) > kap) input.value = kap;
    }

    function fillEditPlant(d) {
        currentPlant = d;
        qs('#editplant-nama').textContent = d.nama;
        var tag = qs('#editplant-zona');
        tag.textContent = d.zonaPpm + ' PPM';
        tag.className = 'zone-tag ' + (d.zona === 'pembesaran' ? 'zt-1250' : 'zt-750');
        qs('#editplant-form').action = d.updateUrl;
        var mejaSel = qs('#editplant-meja');
        filterMejaByZona(mejaSel, d.zona);
        mejaSel.value = d.mejaId;
        refreshBaris(
            mejaSel,
            qs('#editplant-dari'),
            qs('#editplant-sampai'),
            d.id,
            qs('#editplant-baris-hint')
        );
        qs('#editplant-dari').value = d.barisdari;
        qs('#editplant-sampai').value = d.barissampai;
        syncEditPlantMax(false);
        qs('#editplant-jumlah').value = d.jumlah;
    }

    function syncPindahMax(bump) {
        var input = qs('#pindah-jumlah');
        if (!input || !currentPlant) return;
        var kap = kapasitasTerpilih(qs('#pindah-form'));
        if (kap <= 0) return;
        var batas = Math.min(Number(currentPlant.jumlah), kap);
        input.max = batas;
        if (bump) input.value = batas;
        else if (Number(input.value) > batas) input.value = batas;
    }

    function fillPindah(d) {
        currentPlant = d;
        qs('#pindah-nama').textContent = d.nama;
        qs('#pindah-qty').textContent = d.jumlah + ' tanaman · ' + d.meja + ' baris ' + barisLabel(d);
        qs('#pindah-batch').textContent = d.batch;
        qs('#pindah-form').action = d.moveUrl;
        var mejaSel = qs('#pindah-form select[name="planting_table_id"]');
        filterMejaByZona(mejaSel, 'pembesaran');
        refreshBaris(
            mejaSel,
            qs('#pindah-dari'),
            qs('#pindah-sampai'),
            null,
            qs('#pindah-baris-hint')
        );
        qs('#pindah-jumlah').value = d.jumlah;
        syncPindahMax(false);
    }

    function fillSemai(d) {
        currentSemai = d;
        var gram = Number(d.gram || GRAM_PER_SEMAI);
        qs('#semai-nama').textContent = d.nama;
        qs('#semai-qty').textContent = d.butir + ' butir disemai · ' + fmtGram(gram) + ' gram' + (d.tempat ? ' · ' + d.tempat : '');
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
        qs('#semai-input-gram').value = gram;
        qs('#semai-input-tempat').value = d.tempat || '';

        qs('#semai-hint').textContent = min > 0
            ? 'Minimal ' + min + ' butir karena sudah ada yang ditanam/gagal. Ubah jumlah → stok tetap; ubah gram → stok dikoreksi selisihnya.'
            : 'Ubah jumlah butir → stok tetap; ubah gram dipakai → stok dikoreksi selisihnya + log audit.';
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

        var targetZona = d.jalur === 'langsung_1250' ? 'pembesaran' : 'awal';
        var mejaSel = qs('#tanam-form select[name="planting_table_id"]');
        var adaMeja = filterMejaByZona(mejaSel, targetZona);
        refreshBaris(
            mejaSel,
            qs('#tanam-form select[name="baris_dari"]'),
            qs('#tanam-form select[name="baris_sampai"]'),
            null,
            qs('#tanam-baris-hint')
        );
        var info = d.jalur === 'langsung_1250'
            ? ' Langsung masuk Meja Pembesaran · 1.250 PPM.'
            : d.jalur === 'tetap_750'
                ? ' Tetap di Meja Awal · 750 PPM (tanpa pindah).'
                : ' Masuk Meja Awal · 750 PPM, lalu bisa dipindah ke 1.250 PPM.';
        if (!adaMeja) {
            info += ' Belum ada meja ' + (targetZona === 'pembesaran' ? '1.250' : '750') + ' PPM — tambah meja dulu lewat tombol Meja.';
        }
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
        var kap = kapasitasTerpilih(qs('#tanam-form'));
        var batas = kap > 0 ? Math.min(sisa, kap) : sisa;
        input.max = batas;
        var hidup = parseInt(input.value, 10);
        if (isNaN(hidup) || hidup < 0) hidup = 0;
        if (hidup > batas) { hidup = batas; input.value = batas; }
        var selesai = qs('#tanam-selesai').checked;
        var gagal = selesai ? Math.max(0, sisa - hidup) : 0;
        var infoKap = kap > 0 && kap < sisa
            ? ' Kapasitas baris terpilih ' + kap + ' lubang (' + LUBANG_PER_BARIS + '/baris), sisa ' + (sisa - batas) + ' butir belum tertampung.'
            : '';
        qs('#tanam-sum-hidup').textContent = hidup + ' lubang';
        qs('#tanam-sum-gagal').textContent = gagal + ' butir';
        qs('#tanam-note').textContent = (selesai
            ? 'Selisih ' + sisa + ' − ' + hidup + ' otomatis dicatat gagal semai; stok benih tidak kembali.'
            : 'Sisa ' + (sisa - hidup) + ' butir tetap di Semai (belum ditandai gagal).') + infoKap;
    }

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

    var tanamForm = qs('#tanam-form');
    if (tanamForm) {
        ['planting_table_id', 'baris_dari', 'baris_sampai'].forEach(function (name) {
            var el = qs('select[name="' + name + '"]', tanamForm);
            if (!el) return;
            el.addEventListener('change', function () {
                var input = qs('#tanam-hidup');
                var wasMax = input.value !== '' && Number(input.value) === Number(input.max);
                refreshBaris(
                    qs('select[name="planting_table_id"]', tanamForm),
                    qs('select[name="baris_dari"]', tanamForm),
                    qs('select[name="baris_sampai"]', tanamForm),
                    null,
                    qs('#tanam-baris-hint')
                );
                if (currentSemai) {
                    if (wasMax) input.value = currentSemai.sisa;
                    computeTanam();
                }
            });
        });
    }

    var pindahForm = qs('#pindah-form');
    if (pindahForm) {
        ['planting_table_id', 'baris_dari', 'baris_sampai'].forEach(function (name) {
            var el = qs('select[name="' + name + '"]', pindahForm);
            if (!el) return;
            el.addEventListener('change', function () {
                var input = qs('#pindah-jumlah');
                var wasMax = input.value !== '' && Number(input.value) === Number(input.max);
                refreshBaris(
                    qs('select[name="planting_table_id"]', pindahForm),
                    qs('select[name="baris_dari"]', pindahForm),
                    qs('select[name="baris_sampai"]', pindahForm),
                    null,
                    qs('#pindah-baris-hint')
                );
                if (currentPlant) syncPindahMax(wasMax);
            });
        });
    }

    var editplantForm = qs('#editplant-form');
    if (editplantForm) {
        ['planting_table_id', 'baris_dari', 'baris_sampai'].forEach(function (name) {
            var el = qs('select[name="' + name + '"]', editplantForm);
            if (!el) return;
            el.addEventListener('change', function () {
                var input = qs('#editplant-jumlah');
                var wasMax = input.value !== '' && Number(input.value) === Number(input.max);
                refreshBaris(
                    qs('select[name="planting_table_id"]', editplantForm),
                    qs('select[name="baris_dari"]', editplantForm),
                    qs('select[name="baris_sampai"]', editplantForm),
                    currentPlant ? currentPlant.id : null,
                    qs('#editplant-baris-hint')
                );
                syncEditPlantMax(wasMax);
            });
        });
    }

    var itemIndex = 0;
    var itemsBox = qs('#tambah-items');
    var tpl = qs('#tpl-semai-item');

    var GRAM_PER_SEMAI = 0.25;

    function fmtGram(value) {
        var number = Math.round(Number(value) * 100) / 100;
        return String(number).replace('.', ',');
    }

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
        var stok = parseFloat(opt.dataset.stok || '0');
        if (isNaN(stok)) stok = 0;
        var nama = opt.dataset.nama || opt.textContent.trim();
        var gramInput = qs('input[name="gram_dipakai"], input[name$="[gram_dipakai]"]', scope);
        var gram = gramInput ? parseFloat(gramInput.value || '0') : GRAM_PER_SEMAI;
        if (isNaN(gram) || gram < 0.01) {
            note.textContent = 'Pemakaian benih minimal 0,01 gram.';
            note.className = 'semai-stock-note warn';
            return;
        }
        if (stok < gram - 0.00001) {
            note.textContent = 'Stok benih ' + nama + ' tidak cukup (sisa ' + fmtGram(stok) + ' gram; entri ini butuh ' + fmtGram(gram) + ' gram) - tidak bisa menyimpan.';
            note.className = 'semai-stock-note warn';
        } else {
            note.textContent = 'Stok ' + nama + ': ' + fmtGram(stok) + ' gram; entri ini pakai ' + fmtGram(gram) + ' gram (sisa ' + fmtGram(stok - gram) + ' gram).';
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
            var gramInput = qs('input[name="gram_dipakai"], input[name$="[gram_dipakai]"]', scope);
            var gram = gramInput ? parseFloat(gramInput.value || '0') : GRAM_PER_SEMAI;
            if (isNaN(gram) || gram < 0.01) return 'Pemakaian benih minimal 0,01 gram.';
            if (gram > 100000) return 'Pemakaian benih maksimal 100.000 gram.';
            var opt = select.options[select.selectedIndex];
            if (!meta[select.value]) {
                meta[select.value] = {
                    nama: opt.dataset.nama || opt.textContent.trim(),
                    stok: parseFloat(opt.dataset.stok || '0') || 0
                };
            }
            needed[select.value] = Math.round(((needed[select.value] || 0) + gram) * 100) / 100;
        }
        for (var id in needed) {
            if (!Object.prototype.hasOwnProperty.call(needed, id)) continue;
            var info = meta[id];
            if (info.stok <= 0) {
                return 'Stok benih ' + info.nama + ' habis / belum tersedia. Tidak bisa menyimpan semai.';
            }
            if (needed[id] > info.stok + 0.00001) {
                return 'Stok benih ' + info.nama + ' tidak cukup. Sisa ' + fmtGram(info.stok) + ' gram, dibutuhkan ' + fmtGram(needed[id]) + ' gram. Tidak bisa menyimpan semai.';
            }
        }
        return '';
    }

    qsa('form.js-stock-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var err = stockFormError(form);
            if (err) {
                if (window.appAlert) window.appAlert(err); else alert(err);
                return;
            }
            var message = form.dataset.confirm || 'Simpan data?';
            window.appConfirm(message).then(function (ok) {
                if (ok) HTMLFormElement.prototype.submit.call(form);
            });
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

    qsa('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var el = document.getElementById(btn.dataset.toggle);
            if (el) el.classList.toggle('open');
        });
    });

    function guardSubmit(formId, messageFn) {
        var form = document.getElementById(formId);
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var message = messageFn();
            if (!message) return;
            window.appConfirm(message).then(function (ok) {
                if (ok) HTMLFormElement.prototype.submit.call(form);
            });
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
        var gramInput = qs('#semai-input-gram');
        var newGram = gramInput ? parseFloat(gramInput.value || '0') : 0;
        if (isNaN(newGram) || newGram < 0.01) return 'Pemakaian benih minimal 0,01 gram.';
        var oldGram = Number(currentSemai.gram || GRAM_PER_SEMAI);
        var delta = Math.round((newGram - oldGram) * 100) / 100;
        if (delta > 0) {
            var stok = Number(currentSemai.stok || 0);
            if (stok + 0.00001 < delta) {
                return 'Stok benih ' + currentSemai.nama + ' tidak cukup. Sisa ' + fmtGram(stok) + ' gram, tambahan yang dibutuhkan ' + fmtGram(delta) + ' gram. Tidak bisa menyimpan semai.';
            }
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
        var oldGram = Number(currentSemai.gram || GRAM_PER_SEMAI);
        var gramInput = qs('#semai-input-gram');
        var newGram = gramInput ? Number(gramInput.value || GRAM_PER_SEMAI) : oldGram;
        note.textContent = 'Stok ' + currentSemai.nama + ': ' + fmtGram(stok) + ' gram. Pemakaian entri ini ' + fmtGram(newGram) + ' gram (sebelumnya ' + fmtGram(oldGram) + ' gram).';
        note.className = 'semai-stock-note';
    }

    var semaiButirInput = qs('#semai-input-butir');
    if (semaiButirInput) semaiButirInput.addEventListener('input', updateSemaiStockNote);
    var semaiGramInput = qs('#semai-input-gram');
    if (semaiGramInput) semaiGramInput.addEventListener('input', updateSemaiStockNote);

    guardSubmit('semai-form', function () {
        if (!currentSemai) return 'Simpan perubahan semai?';
        var stokErr = semaiStockError();
        if (stokErr) {
            updateSemaiStockNote();
            if (window.appAlert) window.appAlert(stokErr); else alert(stokErr);
            return false;
        }
        var baru = Number(qs('#semai-input-butir').value);
        var lama = Number(currentSemai.butir);
        var oldGram = Number(currentSemai.gram || GRAM_PER_SEMAI);
        var newGram = Number(qs('#semai-input-gram').value);
        var deltaGram = Math.round((newGram - oldGram) * 100) / 100;
        var dampak = Math.abs(deltaGram) < 0.00001
            ? 'Stok benih tetap.'
            : deltaGram > 0
                ? 'Stok benih akan dipotong ' + fmtGram(deltaGram) + ' gram.'
                : 'Stok benih akan dikembalikan ' + fmtGram(Math.abs(deltaGram)) + ' gram.';
        return 'Ubah semai ' + currentSemai.nama + ' dari ' + lama + ' butir (' + fmtGram(oldGram) + ' gram) menjadi ' + baru + ' butir (' + fmtGram(newGram) + ' gram)? ' + dampak;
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
