<div id="modal-report-admin" class="neu-modal-backdrop no-print" role="dialog" aria-modal="true" aria-labelledby="report-admin-title">
    <div class="neu-modal-dialog">
        <div class="flex-between mb-2">
            <h2 id="report-admin-title" style="font-size:1.35rem;margin:0;">Laporkan Kendala ke Admin Outlet</h2>
            <button type="button" class="neu-btn-icon" data-close-modal aria-label="Tutup modal">&times;</button>
        </div>
        <p class="text-secondary mb-3" style="font-size:0.86rem;">
            Laporan ini langsung masuk ke notifikasi Admin {{ $outlet->name ?? 'Outlet' }} untuk ditindaklanjuti.
        </p>

        <form method="POST" action="{{ route('panel.report-admin') }}">
            @csrf
            <div class="neu-field">
                <label class="neu-label" for="rep-adm-topic">Kategori laporan</label>
                <select id="rep-adm-topic" name="topic" class="neu-select" required>
                    <option value="Stok bahan menipis / habis">Stok bahan menipis / habis</option>
                    <option value="Kendala mesin cuci / pengering / setrika">Kendala mesin cuci / pengering / setrika</option>
                    <option value="Kendala armada / rute kurir">Kendala armada / rute kurir</option>
                    <option value="Kendala pesanan / pelanggan">Kendala pesanan / pelanggan</option>
                    <option value="Kebutuhan operasional lainnya">Kebutuhan operasional lainnya</option>
                </select>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="rep-adm-msg">Detail laporan untuk Admin</label>
                <textarea id="rep-adm-msg" name="message" rows="3" class="neu-textarea" placeholder="Jelaskan kendala, nomor tiket (jika ada), atau bahan yang dibutuhkan..." required minlength="5" maxlength="500"></textarea>
            </div>

            <div class="flex-gap mt-3">
                <button type="submit" class="neu-btn neu-btn-primary">Kirim ke Admin</button>
                <button type="button" class="neu-btn neu-btn-ghost" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>
