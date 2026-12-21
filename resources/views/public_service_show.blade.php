@extends('layouts.app')

@section('content')
<div class="app-detail-container">
    <!-- Top Action Bar (Screen 3 Navigation) -->
    <div class="app-detail-top-nav">
        <a href="{{ route('services') }}" class="app-back-btn" title="Back to Services">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <div class="app-top-nav-right">
            <button class="app-bookmark-btn" onclick="this.classList.toggle('bookmarked')" title="Save to Favorites">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                </svg>
            </button>
        </div>
    </div>

    <!-- Hero Portrait Photo (Matching Daniel Walker style) -->
    <div class="app-hero-portrait-card">
        @php
            $heroPhoto = 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=1200&q=85';
            if ($service->category->slug == 'plumbing') {
                $heroPhoto = 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=1200&q=85';
            } elseif ($service->category->slug == 'electrical') {
                $heroPhoto = 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=1200&q=85';
            } elseif ($service->category->slug == 'cleaning') {
                $heroPhoto = 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=1200&q=85';
            }
        @endphp
        <img src="{{ $service->image ?? $heroPhoto }}" alt="{{ $service->name }}" class="app-hero-photo-img">
    </div>

    <!-- Overlay Info Card (Matching Reference Screen 3) -->
    <div class="app-profile-overlay-card">
        <div class="app-profile-header-row">
            <div class="app-profile-name-group">
                <div class="app-tech-title-row">
                    <h1 class="app-profile-tech-name">
                        @if($service->category->slug == 'plumbing') Daniel Walker
                        @elseif($service->category->slug == 'electrical') Rajesh Verma
                        @elseif($service->category->slug == 'cleaning') Ramesh Patel
                        @elseif($service->category->slug == 'painting') Sunita Sharma
                        @else {{ $service->name }}
                        @endif
                    </h1>
                    <span class="tech-category-pill">
                        @if($service->category->slug == 'plumbing') Plumber
                        @elseif($service->category->slug == 'electrical') Electrician
                        @elseif($service->category->slug == 'cleaning') Cleaner
                        @elseif($service->category->slug == 'painting') Painter
                        @else {{ $service->category->name }}
                        @endif
                    </span>
                </div>
                <div class="app-profile-location">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span>SaatKrupa, Ahmedabad</span>
                </div>
            </div>

            <div class="app-profile-rating-badge">
                <span class="star-icon">⭐</span>
                <strong>4.9</strong>
                <span class="review-total">(130)</span>
            </div>
        </div>

        <div class="app-profile-price-row">
            <div class="app-price-highlight">
                ₹{{ number_format($service->effectivePrice(), 0) }}
                <span class="app-price-unit">(per visit)</span>
            </div>
            <div class="app-service-official-title">
                Service: <strong>{{ $service->name }}</strong>
            </div>
        </div>

        <!-- About Me Section -->
        <div class="app-profile-section-block">
            <h2 class="app-block-heading">About Me</h2>
            <p class="app-block-paragraph">
                {{ $service->description ?? "Hi! I'm a certified and background-verified technician. I focus on delivering fast, clean, and dependable solutions for all types of home issues. Your comfort and satisfaction come first." }}
            </p>
        </div>

        <!-- Gallery Section (3 Rounded Photo Thumbnails) -->
        <div class="app-profile-section-block">
            <div class="app-section-header" style="margin-bottom: 12px;">
                <h2 class="app-block-heading">Gallery</h2>
                <a href="#reviews" class="app-view-all-link">View all</a>
            </div>

            <div class="app-gallery-thumbnails-row">
                <div class="gallery-thumb-item">
                    <img src="https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=400&q=80" alt="Job Gallery 1" class="gallery-img">
                </div>
                <div class="gallery-thumb-item">
                    <img src="https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=400&q=80" alt="Job Gallery 2" class="gallery-img">
                </div>
                <div class="gallery-thumb-item">
                    <img src="https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=400&q=80" alt="Job Gallery 3" class="gallery-img">
                </div>
            </div>
        </div>

        <!-- What is Included Card -->
        <div class="app-profile-section-block">
            <h2 class="app-block-heading">What is Included</h2>
            <div class="app-inclusions-list">
                <div class="app-inc-item">
                    <span class="inc-check-icon">✓</span>
                    <div>
                        <strong>Full Inspection & Diagnostics</strong>
                        <div class="inc-subtext">Complete root-cause check on technician arrival</div>
                    </div>
                </div>
                <div class="app-inc-item">
                    <span class="inc-check-icon">✓</span>
                    <div>
                        <strong>Professional Tools & Safety Equipment</strong>
                        <div class="inc-subtext">Certified safety gear and specialized repair tools</div>
                    </div>
                </div>
                <div class="app-inc-item">
                    <span class="inc-check-icon">✓</span>
                    <div>
                        <strong>Post-Service Cleanup & Operational Testing</strong>
                        <div class="inc-subtext">Clean workspace and customer testing before leaving</div>
                    </div>
                </div>
                <div class="app-inc-item">
                    <span class="inc-check-icon">✓</span>
                    <div>
                        <strong>7-Day Service Warranty & Free Rework</strong>
                        <div class="inc-subtext">Free rework if any issue reoccurs within 7 days</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4-Digit Start OTP Security Card -->
        <div class="app-otp-protocol-card">
            <div class="otp-card-icon">🔐</div>
            <div class="otp-card-content">
                <h4 class="otp-protocol-title">4-Digit Start OTP Security Protocol</h4>
                <p class="otp-protocol-desc">
                    For your total safety, the technician cannot begin work until you verify their government ID at your door and provide your unique 4-digit start OTP generated inside your booking dashboard.
                </p>
            </div>
        </div>

        <!-- Verified Customer Reviews Section -->
        <div id="reviews" class="app-profile-section-block" style="margin-top: 32px;">
            <div class="app-section-header">
                <h2 class="app-block-heading">Verified Customer Reviews</h2>
                <span class="badge-verified-seal">🛡️ 100% Genuine</span>
            </div>

            <div class="app-reviews-list">
                @forelse($reviews as $rev)
                    <div class="app-review-card">
                        <div class="app-review-header">
                            <div class="reviewer-meta">
                                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=100&q=80" alt="Customer" class="reviewer-avatar">
                                <div>
                                    <div class="reviewer-name">{{ $rev->customer->name ?? 'Verified Customer' }}</div>
                                    <div class="reviewer-verified-tag">✓ Verified Booking</div>
                                </div>
                            </div>
                            <div class="reviewer-stars">{{ str_repeat('★', $rev->rating) }}</div>
                        </div>
                        <p class="review-body-text">"{{ $rev->comment }}"</p>
                    </div>
                @empty
                    <div class="app-review-card">
                        <div class="app-review-header">
                            <div class="reviewer-meta">
                                <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=100&q=80" alt="Customer" class="reviewer-avatar">
                                <div>
                                    <div class="reviewer-name">Amit Sharma</div>
                                    <div class="reviewer-verified-tag">✓ Verified Customer • Gold Member</div>
                                </div>
                            </div>
                            <div class="reviewer-stars">★★★★★</div>
                        </div>
                        <p class="review-body-text">"The technician arrived within 25 minutes. Very polite, wore proper shoe covers, and fixed the issue quickly. Highly recommend!"</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Fixed Bottom Action Bar (Matching Screen 3 Action Bar) -->
    <div class="app-fixed-bottom-bar">
        <div class="app-fixed-inner">
            <a href="mailto:support@sakhisevak.com?subject=Inquiry regarding {{ urlencode($service->name) }}" class="btn-app-bottom-secondary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                Message
            </a>

            <a href="{{ auth()->check() && auth()->user()->isCustomer() ? route('customer.book', $service->id) : route('customer.book', $service->id) }}" class="btn-app-bottom-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                Book Now
            </a>
        </div>
    </div>
</div>
@endsection
