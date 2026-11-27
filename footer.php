        </main>

        <footer class="kaki">
            <div class="pembungkus">
                <?= e(setting('nama_pemda', '')) ?> - <?= e(setting('nama_instansi', '')) ?>
                &middot; Aplikasi Label Barang &copy; <?= date('Y') ?>
            </div>
        </footer>
    </div><!-- /utama -->
</div><!-- /tata-letak -->

<script>
// Buka/tutup sidebar di layar kecil
(function () {
    var sisi   = document.getElementById('sisi');
    var tirai  = document.getElementById('tirai');
    var tombol = document.getElementById('tombol-menu');

    function setel(buka) {
        sisi.classList.toggle('buka', buka);
        tirai.hidden = !buka;
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        document.body.classList.toggle('terkunci', buka);
    }

    tombol.addEventListener('click', function () {
        setel(!sisi.classList.contains('buka'));
    });
    tirai.addEventListener('click', function () { setel(false); });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { setel(false); }
    });

    // Kembali ke tampilan normal kalau layar dilebarkan
    window.addEventListener('resize', function () {
        if (window.innerWidth > 900) { setel(false); }
    });
})();
</script>

</body>
</html>
