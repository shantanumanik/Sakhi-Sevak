<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Sakhi Sevak - Onboarding</title>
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
            background: #FAF8F3;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
            -webkit-user-select: none;
        }

        /* Outer Viewport */
        .startup-container {
            position: relative;
            width: 100%;
            height: 100%;
            max-width: 480px;
            background: #FAF8F3;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        }

        /* Top Skip Header */
        .top-skip-bar {
            position: absolute;
            top: 14px;
            right: 16px;
            z-index: 100;
        }

        .skip-pill {
            display: inline-flex;
            align-items: center;
            padding: 6px 14px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(10, 59, 101, 0.15);
            border-radius: 9999px;
            color: #0A3B65;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            transition: all 0.2s ease;
        }

        .skip-pill:hover, .skip-pill:active {
            background: #0A3B65;
            color: #FFFFFF;
            transform: scale(0.97);
        }

        /* Carousel Slides Track */
        .slides-viewport {
            flex: 1;
            width: 100%;
            height: 100%;
            overflow: hidden;
            position: relative;
        }

        .slides-track {
            display: flex;
            width: 300%;
            height: 100%;
            transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .slide-pane {
            width: 33.333333%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Proportional Artwork Frame */
        .slide-frame {
            position: relative;
            height: 100%;
            width: auto;
            max-width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .slide-img {
            height: 100%;
            width: auto;
            max-width: 100vw;
            object-fit: contain;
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

        /* Bottom swipe hint (subtle) */
        .swipe-indicator-bar {
            position: absolute;
            bottom: 6px;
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

            // Horizontal swipe detection (> 35px threshold)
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
