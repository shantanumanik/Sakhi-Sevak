<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#FAF8F3">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>Sakhi Sevak - Trusted Home Services</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        html, body {
            width: 100%;
            height: 100%;
            height: 100dvh;
            margin: 0;
            padding: 0;
            background: #FAF8F3;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow: hidden;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            user-select: none;
            -webkit-user-select: none;
        }

        /* Fullscreen Native App Splash Screen Overlay */
        .app-splash-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            background: #FAF8F3;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: calc(env(safe-area-inset-top, 24px) + 30px) 24px calc(env(safe-area-inset-bottom, 20px) + 24px) 24px;
            opacity: 1;
            visibility: visible;
            transition: opacity 0.45s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.45s ease;
        }

        .app-splash-overlay.splash-fade-out {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .splash-center-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin-top: auto;
            margin-bottom: auto;
        }

        .splash-logo-container {
            position: relative;
            width: 108px;
            height: 108px;
            margin-bottom: 22px;
            animation: splashPulse 2s ease-in-out infinite;
        }

        @keyframes splashPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .splash-logo-svg {
            width: 100%;
            height: 100%;
            filter: drop-shadow(0 10px 24px rgba(13, 92, 168, 0.16));
        }

        .splash-brand-title {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }

        .splash-brand-title .sakhi {
            color: #0D5CA8;
        }

        .splash-brand-title .sevak {
            color: #F5A623;
        }

        .splash-tagline {
            font-size: 15px;
            font-weight: 600;
            color: #0A3B65;
            margin-bottom: 16px;
            opacity: 0.9;
        }

        .splash-badge-priority {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            background: rgba(13, 92, 168, 0.08);
            border: 1px solid rgba(13, 92, 168, 0.14);
            border-radius: 9999px;
            color: #0D5CA8;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 30px;
        }

        /* Sleek Modern Pulsing Dots (Native App Feel Loader) */
        .splash-loader-pulse {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .splash-dot {
            width: 10px;
            height: 10px;
            background: #0D5CA8;
            border-radius: 50%;
            animation: dotBounce 1.2s infinite ease-in-out both;
        }

        .splash-dot:nth-child(1) { animation-delay: -0.32s; }
        .splash-dot:nth-child(2) { animation-delay: -0.16s; background: #F5A623; }
        .splash-dot:nth-child(3) { animation-delay: 0s; }

        @keyframes dotBounce {
            0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
            40% { transform: scale(1.15); opacity: 1; }
        }

        .splash-bottom-watermark {
            font-size: 12px;
            font-weight: 600;
            color: #94A3B8;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        /* Edge-to-Edge Startup Viewport Container (100% Full Width and Height) */
        .startup-container {
            position: relative;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            max-width: 100%;
            margin: 0;
            padding: 0;
            background: #FAF8F3;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* Top Skip Header */
        .top-skip-bar {
            position: absolute;
            top: calc(env(safe-area-inset-top, 14px) + 12px);
            right: 18px;
            z-index: 100;
        }

        .skip-pill {
            display: inline-flex;
            align-items: center;
            padding: 7px 18px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(10, 59, 101, 0.15);
            border-radius: 9999px;
            color: #0A3B65;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
            transition: all 0.2s ease;
        }

        .skip-pill:hover, .skip-pill:active {
            background: #0A3B65;
            color: #FFFFFF;
            transform: scale(0.96);
        }

        /* Carousel Slides Track */
        .slides-viewport {
            flex: 1;
            width: 100%;
            height: 100%;
            overflow: hidden;
            position: relative;
            margin: 0;
            padding: 0;
        }

        .slides-track {
            display: flex;
            width: 300%;
            height: 100%;
            transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
            margin: 0;
            padding: 0;
        }

        .slide-pane {
            width: 33.333333%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            background: #FAF8F3;
            margin: 0;
            padding: 0;
        }

        /* 100% Full-Width & Full-Height Edge-to-Edge Frame */
        .slide-frame {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin: 0;
            padding: 0;
        }

        .slide-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center bottom;
            display: block;
            pointer-events: none;
        }

        /* Clickable Hotspots & Overlays */
        .hitbox {
            position: absolute;
            background: transparent;
            border: none;
            outline: none;
            cursor: pointer;
            border-radius: 9999px;
            transition: transform 0.15s ease, background 0.15s ease;
        }

        .hitbox:active {
            transform: scale(0.97);
            background: rgba(10, 59, 101, 0.12);
        }

        /* Slide 1 Hitboxes (Base 575x1024) */
        .s1-btn-next {
            top: 86.8%;
            left: 14.2%;
            width: 71.4%;
            height: 5.2%;
        }

        .s1-link-login {
            top: 93.6%;
            left: 28%;
            width: 44%;
            height: 3.8%;
            border-radius: 8px;
        }

        .s1-dot-1 {
            top: 83.5%;
            left: 42%;
            width: 4.8%;
            height: 2.8%;
        }

        .s1-dot-2 {
            top: 83.5%;
            left: 47.8%;
            width: 4.8%;
            height: 2.8%;
        }

        .s1-dot-3 {
            top: 83.5%;
            left: 53.6%;
            width: 4.8%;
            height: 2.8%;
        }

        /* Slide 2 Hitboxes (Base 472x1024) */
        .s2-btn-next {
            top: 83.6%;
            left: 9.0%;
            width: 82.0%;
            height: 5.0%;
        }

        .s2-link-login {
            top: 90.4%;
            left: 24%;
            width: 52%;
            height: 3.8%;
            border-radius: 8px;
        }

        .s2-dash-dot {
            top: 80.5%;
            left: 40%;
            width: 20%;
            height: 3.0%;
        }

        /* Slide 3 Hitboxes (Base 428x980) */
        .s3-btn-getstarted {
            top: 70.6%;
            left: 7.8%;
            width: 84.4%;
            height: 6.8%;
        }

        .s3-btn-google {
            top: 84.2%;
            left: 14.0%;
            width: 72.0%;
            height: 5.0%;
        }

        .s3-btn-apple {
            top: 89.8%;
            left: 14.0%;
            width: 72.0%;
            height: 5.0%;
        }

        .s3-link-login {
            top: 95.4%;
            left: 24%;
            width: 52%;
            height: 3.8%;
            border-radius: 8px;
        }

        .s3-dot-1 {
            top: 67.2%;
            left: 41.5%;
            width: 5.0%;
            height: 2.8%;
        }

        .s3-dot-2 {
            top: 67.2%;
            left: 47.5%;
            width: 5.0%;
            height: 2.8%;
        }

        .s3-dot-3 {
            top: 67.2%;
            left: 53.5%;
            width: 5.0%;
            height: 2.8%;
        }

        /* Bottom swipe hint */
        .swipe-indicator-bar {
            position: absolute;
            bottom: calc(env(safe-area-inset-bottom, 8px) + 2px);
            left: 50%;
            transform: translateX(-50%);
            width: 90px;
            height: 4px;
            background: rgba(0, 0, 0, 0.15);
            border-radius: 2px;
            pointer-events: none;
            z-index: 10;
        }
    </style>
</head>
<body>
    <!-- 1. FULLSCREEN NATIVE APP SPLASH SCREEN (Fades smoothly once page & image assets are ready) -->
    <div id="appSplashOverlay" class="app-splash-overlay">
        <div></div> <!-- Spacer -->

        <div class="splash-center-block">
            <div class="splash-logo-container">
                <svg class="splash-logo-svg" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
                    <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" stroke-width="4.5" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="splash-brand-title">
                <span class="sakhi">Sakhi</span><span class="sevak">Sevak</span>
            </div>
            <div class="splash-tagline">Trusted Home Services At Your Fingertips</div>
            <div class="splash-badge-priority">Your Home • Our Priority</div>

            <!-- Professional Native App Bouncing Pulse Loader -->
            <div class="splash-loader-pulse">
                <span class="splash-dot"></span>
                <span class="splash-dot"></span>
                <span class="splash-dot"></span>
            </div>
        </div>

        <div class="splash-bottom-watermark">SaatKrupa Technologies</div>
    </div>

    <!-- 2. FULLSCREEN EDGE-TO-EDGE ONBOARDING CAROUSEL -->
    <div class="startup-container" id="startupContainer">
        <!-- Top Skip Button -->
        <div class="top-skip-bar">
            <a href="{{ route('home') }}" class="skip-pill">Skip</a>
        </div>

        <!-- Slides Viewport -->
        <div class="slides-viewport" id="slidesViewport">
            <div class="slides-track" id="slidesTrack">
                
                <!-- SLIDE 1 -->
                <div class="slide-pane" id="slide0">
                    <div class="slide-frame">
                        <img src="/images/startup/s1_clean_bar.png" alt="Sakhi Sevak - Cleaning, Repair & Maintenance" class="slide-img">
                        <!-- Hitbox: Dots -->
                        <button type="button" class="hitbox s1-dot-1" onclick="goToSlide(0)" aria-label="Slide 1"></button>
                        <button type="button" class="hitbox s1-dot-2" onclick="goToSlide(1)" aria-label="Slide 2"></button>
                        <button type="button" class="hitbox s1-dot-3" onclick="goToSlide(2)" aria-label="Slide 3"></button>
                        <!-- Hitbox: Get Started Button -->
                        <button type="button" class="hitbox s1-btn-next" onclick="goToSlide(1)" aria-label="Get Started"></button>
                        <!-- Hitbox: Log In Link -->
                        <a href="{{ route('login') }}" class="hitbox s1-link-login" aria-label="Log In"></a>
                    </div>
                </div>

                <!-- SLIDE 2 -->
                <div class="slide-pane" id="slide1">
                    <div class="slide-frame">
                        <img src="/images/startup/s2_clean_bar.png" alt="Sakhi Sevak - Professional Service Experts" class="slide-img">
                        <!-- Hitbox: Accent Dash -->
                        <button type="button" class="hitbox s2-dash-dot" onclick="goToSlide(2)" aria-label="Next Slide"></button>
                        <!-- Hitbox: Get Started Button -->
                        <button type="button" class="hitbox s2-btn-next" onclick="goToSlide(2)" aria-label="Get Started"></button>
                        <!-- Hitbox: Log In Link -->
                        <a href="{{ route('login') }}" class="hitbox s2-link-login" aria-label="Log In"></a>
                    </div>
                </div>

                <!-- SLIDE 3 -->
                <div class="slide-pane" id="slide2">
                    <div class="slide-frame">
                        <img src="/images/startup/s3_clean_bar.png" alt="Sakhi Sevak - Your Home Our Priority" class="slide-img">
                        <!-- Hitbox: Dots -->
                        <button type="button" class="hitbox s3-dot-1" onclick="goToSlide(0)" aria-label="Slide 1"></button>
                        <button type="button" class="hitbox s3-dot-2" onclick="goToSlide(1)" aria-label="Slide 2"></button>
                        <button type="button" class="hitbox s3-dot-3" onclick="goToSlide(2)" aria-label="Slide 3"></button>
                        <!-- Hitbox: Get Started Button (Navigates to Home) -->
                        <a href="{{ route('home') }}" class="hitbox s3-btn-getstarted" aria-label="Get Started"></a>
                        <!-- Hitbox: Google Login -->
                        <a href="{{ route('home') }}" class="hitbox s3-btn-google" aria-label="Continue with Google"></a>
                        <!-- Hitbox: Apple Login -->
                        <a href="{{ route('home') }}" class="hitbox s3-btn-apple" aria-label="Continue with Apple"></a>
                        <!-- Hitbox: Log In Link -->
                        <a href="{{ route('login') }}" class="hitbox s3-link-login" aria-label="Log In"></a>
                    </div>
                </div>

            </div>
        </div>

        <!-- Subtle Mobile Bottom Bar -->
        <div class="swipe-indicator-bar"></div>
    </div>

    <script>
        // Smooth Splash Screen Transition
        function dismissSplash() {
            const splash = document.getElementById('appSplashOverlay');
            if (splash && !splash.classList.contains('splash-fade-out')) {
                splash.classList.add('splash-fade-out');
                setTimeout(() => {
                    splash.style.display = 'none';
                }, 500);
            }
        }

        // Preload primary slide image before transitioning
        const slideImg1 = new Image();
        slideImg1.src = '/images/startup/s1_clean_bar.png';

        window.addEventListener('load', function() {
            // Keep splash on screen for 1.2s so it feels intentional, polished and native
            setTimeout(dismissSplash, 1200);
        });

        // Fail-safe dismiss after 2.5s maximum
        setTimeout(dismissSplash, 2500);

        // Allow tapping splash to immediately dismiss
        const splashEl = document.getElementById('appSplashOverlay');
        if (splashEl) {
            splashEl.addEventListener('click', dismissSplash);
        }

        // Carousel Logic
        let currentSlide = 0;
        const totalSlides = 3;
        const track = document.getElementById('slidesTrack');
        const container = document.getElementById('startupContainer');

        function goToSlide(index) {
            if (index < 0) index = 0;
            if (index >= totalSlides) index = totalSlides - 1;
            currentSlide = index;
            track.style.transform = `translateX(-${(currentSlide * 100) / totalSlides}%)`;
        }

        function nextSlide() {
            if (currentSlide < totalSlides - 1) {
                goToSlide(currentSlide + 1);
            } else {
                window.location.href = "{{ route('home') }}";
            }
        }

        function prevSlide() {
            if (currentSlide > 0) {
                goToSlide(currentSlide - 1);
            }
        }

        // Touch Swipe Gestures
        let startX = 0;
        let startY = 0;
        let isSwiping = false;

        container.addEventListener('touchstart', function(e) {
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            isSwiping = true;
        }, { passive: true });

        container.addEventListener('touchend', function(e) {
            if (!isSwiping) return;
            const endX = e.changedTouches[0].clientX;
            const endY = e.changedTouches[0].clientY;
            const deltaX = endX - startX;
            const deltaY = endY - startY;

            if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > 35) {
                if (deltaX < 0) {
                    nextSlide();
                } else {
                    prevSlide();
                }
            }
            isSwiping = false;
        }, { passive: true });

        // Keyboard arrow navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowRight') nextSlide();
            if (e.key === 'ArrowLeft') prevSlide();
        });
    </script>
</body>
</html>
