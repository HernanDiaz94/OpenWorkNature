        <div class="footer-bottom-area footer-bg">
            <div class="container">
                <div class="footer-border">
                    <div class="row d-flex align-items-center">
                        <div class="col-xl-12">
                            <div class="footer-copy-right text-center">
                                <p>
                                    <a href="index.php" class="footer-logo-link"><img class="img-responsive" src="assets/img/logo/Logo.png" alt="OWN Consultoría" width="534" height="291" loading="lazy" decoding="async"></a>
                                    <span>Copyright &copy;<script>document.write(new Date().getFullYear());</script> <b>Todos los derechos reservados OWN</b></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Footer End-->
<!-- Respaldo del preloader: si main.js no llega a ocultarlo (un recurso colgado o jQuery sin cargar),
     la pagina no puede quedar tapada para siempre. -->
<script>
(function () {
    setTimeout(function () {
        var pre = document.getElementById('preloader-active');
        if (!pre) { return; }
        var est = window.getComputedStyle(pre);
        if (est.display === 'none' || est.visibility === 'hidden' || parseFloat(est.opacity) === 0) { return; }
        pre.style.transition = 'opacity .3s ease';
        pre.style.opacity = '0';
        document.body.style.overflow = 'visible';
        setTimeout(function () { if (pre.parentNode) { pre.parentNode.removeChild(pre); } }, 320);
    }, 3500);
})();
</script>