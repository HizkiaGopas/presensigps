<script src="{{ asset('assets/js/lib/jquery-3.4.1.min.js') }}"></script>
<script src="{{ asset('assets/js/lib/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/lib/bootstrap.min.js') }}"></script>
<script type="module" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.esm.js"></script>
<script nomodule src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.js"></script>
<script src="{{ asset('assets/js/base.js') }}"></script>

<script>
    window.addEventListener('offline', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Koneksi Terputus',
                text: 'Perangkat Anda sedang offline. Presensi GPS dan Foto Selfie memerlukan koneksi internet aktif.',
                confirmButtonText: 'Mengerti'
            });
        }
    });
</script>
