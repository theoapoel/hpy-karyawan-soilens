{{-- Dipasang sebelum CSS: kelas `js` (untuk animasi masuk) dan tema gelap tersimpan agar tidak berkedip --}}
<script>
    (function () {
        var d = document.documentElement;
        d.classList.add('js');
        try {
            var t = localStorage.getItem('hpy-karyawan-theme');
            if (t === 'dark' || (! t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                d.classList.add('dark');
            }
        } catch (e) {}
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@300..700&family=Geist+Mono:wght@400..600&display=swap" rel="stylesheet">
