{{-- Pratinjau foto: klik foto yang punya atribut data-pratinjau untuk melihatnya besar --}}
<style>
    #modalPratinjau { z-index: 1070; }
    .modal-backdrop ~ .modal-backdrop { z-index: 1065; }
    #modalPratinjau .modal-content { background: #111; border: none; }
    #modalPratinjau .foto-besar { max-width: 100%; max-height: 78vh; object-fit: contain; display: block; margin: 0 auto; }
    #modalPratinjau .geser { position: absolute; top: 50%; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 50%; border: none; background: rgba(255,255,255,.15); color: #fff; font-size: 1.3rem; }
    #modalPratinjau .geser:hover { background: rgba(255,255,255,.3); }
    #modalPratinjau .geser.kiri { left: 12px; }
    #modalPratinjau .geser.kanan { right: 12px; }
    [data-pratinjau] { cursor: zoom-in; }
</style>

<div class="modal fade" id="modalPratinjau" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 py-2">
                <span class="text-white small text-truncate" id="judulPratinjau"></span>
                <span class="text-white-50 small ms-2" id="urutanPratinjau"></span>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body position-relative pt-0">
                <img src="" alt="" class="foto-besar" id="fotoPratinjau">
                <button type="button" class="geser kiri" id="pratinjauKiri" title="Sebelumnya"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="geser kanan" id="pratinjauKanan" title="Berikutnya"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        function mulai() {
            const semua = Array.from(document.querySelectorAll('[data-pratinjau]'));
            if (!semua.length) return;
            const elModal = document.getElementById('modalPratinjau');
            const modal = new bootstrap.Modal(elModal);
            const foto = document.getElementById('fotoPratinjau');
            let daftar = semua;
            let posisi = 0;

            function tampilkan(i) {
                posisi = (i + daftar.length) % daftar.length;
                const el = daftar[posisi];
                foto.src = el.dataset.pratinjau;
                foto.alt = el.dataset.judul || '';
                document.getElementById('judulPratinjau').textContent = el.dataset.judul || '';
                document.getElementById('urutanPratinjau').textContent = (posisi + 1) + ' / ' + daftar.length;
                const banyak = daftar.length > 1;
                document.getElementById('pratinjauKiri').style.display = banyak ? '' : 'none';
                document.getElementById('pratinjauKanan').style.display = banyak ? '' : 'none';
            }

            semua.forEach(function (el) {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    // Geser hanya di antara foto dalam kelompok yang sama (misalnya satu galeri)
                    const grup = el.dataset.grup;
                    daftar = grup ? semua.filter(x => x.dataset.grup === grup) : semua;
                    tampilkan(daftar.indexOf(el));
                    modal.show();
                });
            });
            document.getElementById('pratinjauKiri').addEventListener('click', () => tampilkan(posisi - 1));
            document.getElementById('pratinjauKanan').addEventListener('click', () => tampilkan(posisi + 1));
            document.addEventListener('keydown', function (e) {
                if (!elModal.classList.contains('show')) return;
                if (e.key === 'ArrowLeft') tampilkan(posisi - 1);
                if (e.key === 'ArrowRight') tampilkan(posisi + 1);
            });
            // Jika pratinjau dibuka dari dalam pop up lain, pop up itu tetap bisa digulir setelah pratinjau ditutup
            elModal.addEventListener('hidden.bs.modal', function () {
                if (document.querySelector('.modal.show')) document.body.classList.add('modal-open');
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', mulai);
        } else {
            mulai();
        }
    })();
</script>
