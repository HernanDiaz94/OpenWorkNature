<?php
session_start();
if (empty($_SESSION['contact_csrf_token'])) {
    $_SESSION['contact_csrf_token'] = bin2hex(random_bytes(32));
}

$contactAlertClass = '';
$contactAlertMessage = '';
$allowedAlertClasses = ['success', 'danger', 'warning', 'info'];

if (isset($_GET['c'], $_GET['m'])) {
    $rawClass = base64_decode((string) $_GET['c'], true);
    $rawMessage = base64_decode((string) $_GET['m'], true);

    if ($rawClass !== false && $rawMessage !== false) {
        $rawClass = strtolower(trim($rawClass));
        $rawMessage = trim($rawMessage);

        if (in_array($rawClass, $allowedAlertClasses, true) && $rawMessage !== '') {
            $contactAlertClass = $rawClass;
            $contactAlertMessage = $rawMessage;
        }
    }
}
?>
<!doctype html>
<html class="no-js" lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Contacto | OWN Consultoría en Catamarca</title>
    <meta name="description" content="Contactate con OWN Consultoría en Catamarca: consultas técnicas, presupuestos y propuestas de servicios ambientales y análisis químicos en el NOA.">
    <link rel="canonical" href="https://www.ownconsultoria.com/contacto.php">
    <meta property="og:site_name" content="OWN Consultoría">
    <meta property="og:locale" content="es_AR">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Contacto | OWN Consultoría en Catamarca">
    <meta property="og:description" content="Contactate con OWN Consultoría en Catamarca: consultas técnicas, presupuestos y propuestas de servicios ambientales y análisis químicos en el NOA.">
    <meta property="og:url" content="https://www.ownconsultoria.com/contacto.php">
    <meta property="og:image" content="https://www.ownconsultoria.com/assets/img/logo/Logo.png">
    <meta property="og:image:width" content="534">
    <meta property="og:image:height" content="291">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Contacto | OWN Consultoría en Catamarca">
    <meta name="twitter:description" content="Contactate con OWN Consultoría en Catamarca: consultas técnicas, presupuestos y propuestas de servicios ambientales y análisis químicos en el NOA.">
    <meta name="twitter:image" content="https://www.ownconsultoria.com/assets/img/logo/Logo.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="manifest" href="site.webmanifest">
	<link rel="shortcut icon" type="image/x-icon" href="assets/img/favicon.ico">
	<link rel="apple-touch-icon" href="assets/img/icons/icon-192.png">
	<meta name="theme-color" content="#1f3f6e">
    <!-- Place favicon.ico in the root directory -->

   <!-- CSS here -->
   <link rel="stylesheet" href="assets/css/bootstrap.min.css">
   <link rel="stylesheet" href="assets/css/slicknav.css">
   <link rel="stylesheet" href="assets/css/animate.min.css">
   <link rel="stylesheet" href="assets/css/fontawesome-all.min.css">
   <link rel="stylesheet" href="assets/css/themify-icons.css">
   <link rel="stylesheet" href="assets/css/fonts-poppins.css">
   <link rel="stylesheet" href="assets/css/style.css">
   <link rel="stylesheet" href="assets/css/own.css?v=<?= filemtime(__DIR__ . '/assets/css/own.css') ?>">
   <link rel="stylesheet" href="assets/css/responsive.css">
</head>

<body>
    
    <!-- Preloader Start -->
    <div id="preloader-active">
        <div class="preloader d-flex align-items-center justify-content-center">
            <div class="preloader-inner position-relative">
                <div class="preloader-circle"></div>
                <div class="preloader-img pere-text">
                    <img src="assets/img/logo/Logo.png" alt="" width="534" height="291" decoding="async">
                </div>
            </div>
        </div>
    </div>
    <!-- Preloader Start -->

    <header>
        <?php include "menu.php" ?>

    </header>

    <main>
    <!-- Slider Area Start-->
		<div class="haveAproject2 mb-5">
            <div class="container">
                <div class="row d-flex justify-content-center">
                    <div class="col-lg-8">
                        <div class="section-tittle text-center">
                            <span class="section-kicker">Hablemos</span>
							<h1>Contactate</h1>
                            <p>Estamos listos para asesorarte y responder tu consulta.</p>
						</div>
                    </div>
                </div>
            </div>
        </div>
    <!-- Slider Area End-->

    <!-- ================ contact section start -->
    <section class="contact-section">
          <div class="container">
                <div class="row">
                    <div class="col-12">
                        <h2 class="contact-title">Ponerse en contacto</h2>
                    </div>
                    <div class="col-lg-6">
					<?php if ($contactAlertMessage !== ''): ?>
					<div class="alert alert-<?php echo htmlspecialchars($contactAlertClass, ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show" role="alert">
					  <?php echo htmlspecialchars($contactAlertMessage, ENT_QUOTES, 'UTF-8'); ?>
					  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					  </button>
					</div>
					<?php endif; ?>
					<div id="contactAlert" class="mb-4" role="status" aria-live="polite"></div>
<form class="form-contact contact_form" id="contactForm" action="contact_process.php" method="post" novalidate>
						<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['contact_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
						<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
							<label for="own_hp">No completar</label>
							<input type="text" name="own_hp" id="own_hp" value="" tabindex="-1" autocomplete="off">
						</div>
						<div class="row">
							<div class="col-12">
								<div class="form-group">
									<label for="message">Mensaje</label>
									<textarea class="form-control w-100" name="message" id="message" cols="30" rows="9" required maxlength="5000" placeholder="Escriba su mensaje"></textarea>
								</div>
							</div>
							<div class="col-sm-6">
								<div class="form-group">
									<label for="name">Nombre</label>
									<input class="form-control valid" name="name" id="name" type="text" required maxlength="100" placeholder="Ingrese su nombre">
								</div>
							</div>
							<div class="col-sm-6">
								<div class="form-group">
									<label for="email">Email</label>
									<input class="form-control valid" name="email" id="email" type="email" required maxlength="254" placeholder="Ingrese su email">
								</div>
							</div>
							<div class="col-12">
								<div class="form-group">
									<label for="subject">Asunto</label>
									<input class="form-control" name="subject" id="subject" type="text" required maxlength="150" placeholder="Ingrese el asunto">
								</div>
							</div>
						</div>
						<button type="submit" id="contactSubmitBtn" class="button button-contactForm boxed-btn mb-30 mb-lg-0">Enviar</button>
					</form>
                    
                    </div>
                    <div class="col-lg-5 offset-lg-1">
                        <div class="media contact-info">
                            <span class="contact-info__icon"><i class="ti-home"></i></span>
                            <div class="media-body">
                                <h3>Catamarca, Argentina.</h3>
                                <p>San Fernando del Valle de Catamarca, CP 4700</p>
                            </div>
                        </div>
                        <div class="media contact-info">
                            <span class="contact-info__icon"><i class="ti-mobile"></i></span>
                            <div class="media-body">
                                <h3>+54 9 3834 543727</h3>
                                <!--<p>Lunes a Viernes 8am a 18pm</p>-->
                            </div>
                        </div>
                        <div class="media contact-info">
                            <span class="contact-info__icon"><i class="ti-email"></i></span>
                            <div class="media-body">
                                <h3>info@openwork-nature.com</h3>
                                <p>¡Envíenos su consulta en cualquier momento!</p>
								
                            </div>
							
                        </div>
						
						 <div class="media contact-info">
                            <span class="contact-info__icon"><i class="ti-email"></i></span>
                            <div class="media-body">
                                <h3>Linkedin OWN</h3>
                                <p> <a class="text-primary" href="https://www.linkedin.com/company/open-work-nature/" target="_blank" rel="noopener noreferrer">Seguinos</a></p>
                            </div>
                        </div>
                      					
                    </div>
                </div>
            </div>
        </section>
    <!-- ================ contact section end ================= -->

    </main>

    <footer>

<?php include "footer.php"?>

    </footer>

    <!-- JS here -->
	
		<!-- All JS Custom Plugins Link Here here -->
        <script src="./assets/js/vendor/modernizr-3.5.0.min.js"></script>
		
		<!-- Jquery, Popper, Bootstrap -->
		<script src="./assets/js/vendor/jquery-3.7.1.min.js"></script>
        <script src="./assets/js/popper.min.js"></script>
        <script src="./assets/js/bootstrap.min.js"></script>
	    <!-- Jquery Mobile Menu -->
        <script src="./assets/js/jquery.slicknav.min.js"></script>

		<!-- One Page, Animated-HeadLin -->
        <script src="./assets/js/wow.min.js"></script>
		<script src="./assets/js/animated.headline.js"></script>
		
		<!-- Scrollup, sticky -->
        <script src="./assets/js/jquery.scrollUp.min.js"></script>
		<script src="./assets/js/jquery.sticky.js"></script>

        <!-- contact js -->
        <script src="./assets/js/contact.js"></script>
               <script src="./assets/js/jquery.validate.min.js"></script>
                      
		<!-- Jquery Plugins, main Jquery -->	
        <script src="./assets/js/plugins.js"></script>
        <script src="./assets/js/main.js?v=<?= filemtime(__DIR__ . '/assets/js/main.js') ?>"></script>
        <script>
$(document).ready(function(){

	$('.ir-arriba').click(function(){
		$('body, html').animate({

		}, 300);
	});

	$(window).scroll(function(){
		if( $(this).scrollTop() > 0 ){
			$('.ir-arriba').slideDown(300);
		} else {
			$('.ir-arriba').slideUp(300);
		}
	});

	var form = document.getElementById('contactForm');
	var submitBtn = document.getElementById('contactSubmitBtn');
	if (form && submitBtn) {
		var tracked = false;
		form.addEventListener('submit', function () {
			if (tracked) return;
			tracked = true;
			try {
				var payload = new Blob(['event=submit_click'], { type: 'application/x-www-form-urlencoded' });
				if (navigator.sendBeacon) {
					navigator.sendBeacon('contact_track.php', payload);
				} else {
					fetch('contact_track.php', {
						method: 'POST',
						body: 'event=submit_click',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
						keepalive: true,
						credentials: 'same-origin'
					}).catch(function () {});
				}
			} catch (e) {}
		});
	}

});
</script>
    </body>
    
    </html>