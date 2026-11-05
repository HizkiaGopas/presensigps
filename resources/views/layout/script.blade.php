<!-- ///////////// Js Files ////////////////////  -->
<!-- Jquery -->
<script src="{{ asset('assets/js/lib/jquery-3.4.1.min.js') }}"></script>
<!-- Bootstrap-->
<script src="{{ asset('assets/js/lib/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/lib/bootstrap.min.js') }}"></script>
<!-- Ionicons -->
<script type="module" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.esm.js"></script>
<script nomodule src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.js"></script>
<!-- Owl Carousel -->
<script src="{{ asset('assets/js/plugins/owl-carousel/owl.carousel.min.js') }}"></script>
<!-- jQuery Circle Progress -->
<script src="{{ asset('assets/js/plugins/jquery-circle-progress/circle-progress.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/amcharts/core.js') }}"></script>
<script src="{{ asset('assets/js/plugins/amcharts/charts.js') }}"></script>
<script src="{{ asset('assets/js/plugins/amcharts/themes/animated.js') }}"></script>
<!-- Base Js File -->
<script src="{{ asset('assets/js/base.js') }}"></script>

<!-- PWA Service Worker & Network Listener -->
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('/sw.js').catch(function(err) {
                console.log('SW registration error:', err);
            });
        });
    }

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
