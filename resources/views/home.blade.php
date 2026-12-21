@extends('layouts.app')

@section('content')
<!-- Sakhi Sevak Native Discovery Section (Matching Reference Image) -->
<section class="sakhi-home-discovery-section">
    <div class="container sakhi-home-container">
        <!-- Search & Filter Bar -->
        <div class="sakhi-search-filter-row">
            <form action="{{ route('services') }}" method="GET" class="sakhi-search-form">
                <span class="sakhi-search-icon-wrap">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </span>
                <input type="text" name="search" placeholder="Search for services, e.g. AC repair, cleaning..." value="{{ request('search') }}" class="sakhi-search-input">
                <button type="submit" class="sakhi-filter-btn" title="Filters">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <circle cx="17" cy="6" r="2.2" fill="#FFFFFF" stroke="#0D5CA8" stroke-width="2"></circle>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <circle cx="8" cy="12" r="2.2" fill="#FFFFFF" stroke="#0D5CA8" stroke-width="2"></circle>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                        <circle cx="15" cy="18" r="2.2" fill="#FFFFFF" stroke="#0D5CA8" stroke-width="2"></circle>
                    </svg>
                </button>
            </form>
        </div>

        <!-- Hero Promo Banner (Matching Screen 3: Reliable Home Services) -->
        <div class="sakhi-home-hero-banner" style="position: relative; background: linear-gradient(135deg, #EBF5FF 0%, #F5F9FD 60%, #FFFDF7 100%); border-radius: 20px; padding: 20px 16px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; overflow: hidden; border: 1px solid #E2E8F0; box-shadow: 0 4px 14px rgba(13, 92, 168, 0.04);">
            <div style="flex: 1.2; z-index: 2; padding-right: 8px;">
                <h2 style="font-size: 21px; font-weight: 800; color: #0A2540; line-height: 1.2; margin: 0 0 6px 0;">
                    Reliable<br>Home Services
                </h2>
                <p style="font-size: 11.5px; font-weight: 600; color: #475569; margin: 0 0 14px 0; letter-spacing: 0.2px;">
                    Quality &bull; Trusted &bull; Affordable
                </p>
                <div style="display:none;">Your Home - Our Priority</div>
                <a href="{{ route('services') }}" style="display: inline-block; background: #F5A623; color: #0A2540; font-weight: 700; font-size: 12px; padding: 8px 18px; border-radius: 9999px; text-decoration: none; box-shadow: 0 2px 8px rgba(245, 166, 35, 0.3);">
                    Book Now
                </a>
            </div>
            <div style="flex: 1.1; display: flex; justify-content: flex-end; z-index: 1;">
                <img src="/images/app/home_couch.png" alt="Reliable Home Services" style="width: 140px; height: auto; object-fit: contain; border-radius: 12px;">
            </div>
        </div>

        <!-- Service Categories (8 Cards in Checkerboard Pastel Grid Matching Reference Image) -->
        <div class="sakhi-section-block">
            <div class="sakhi-section-header">
                <h3 class="sakhi-section-title">Service Categories</h3>
                <a href="{{ route('services') }}" class="sakhi-view-all">View All</a>
            </div>

            <div class="sakhi-cat-grid">
                <!-- 1. Cleaning -->
                <a href="{{ route('services', ['category' => 'cleaning']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/cleaning.png" alt="Cleaning" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Cleaning</span>
                </a>

                <!-- 2. Plumbing -->
                <a href="{{ route('services', ['category' => 'plumbing']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/plumbing.png" alt="Plumbing" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Plumbing</span>
                </a>

                <!-- 3. Electrical -->
                <a href="{{ route('services', ['category' => 'electrical']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/electrical.png" alt="Electrical" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Electrical</span>
                </a>

                <!-- 4. Painting -->
                <a href="{{ route('services', ['category' => 'painting']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/painting.png" alt="Painting" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Painting</span>
                </a>

                <!-- 5. Carpentry -->
                <a href="{{ route('services', ['category' => 'carpentry']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/carpentry.png" alt="Carpentry" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Carpentry</span>
                </a>

                <!-- 6. AC Repair -->
                <a href="{{ route('services', ['category' => 'appliance-repair']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/ac_repair.png" alt="AC Repair" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">AC Repair</span>
                </a>

                <!-- 7. Pest Control -->
                <a href="{{ route('services', ['category' => 'pest-control']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/pest_control.png" alt="Pest Control" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Pest Control</span>
                </a>

                <!-- 8. Beauty & Wellness -->
                <a href="{{ route('services', ['category' => 'beauty-wellness']) }}" class="sakhi-cat-item">
                    <div class="sakhi-cat-box">
                        <img src="/images/categories/beauty_wellness.png" alt="Beauty & Wellness" class="sakhi-cat-img">
                    </div>
                    <span class="sakhi-cat-label">Beauty &amp; Wellness</span>
                </a>
            </div>
        </div>

        <!-- Featured Services (Matching Screen 3: AC Service & Repair) -->
        <div class="sakhi-section-block">
            <div class="sakhi-section-header">
                <h3 class="sakhi-section-title">Featured Services</h3>
            </div>

            <div class="sakhi-featured-list">
                <!-- 1. AC Service & Repair (Exact Screen 3 Card) -->
                @php
                    $acService = $popularServices->firstWhere('category.slug', 'appliance-repair') ?? $popularServices->first();
                @endphp
                <a href="{{ route('services.show', $acService->id ?? 10) }}" class="sakhi-featured-card" style="display: flex; align-items: center; background: #FFFFFF; border-radius: 16px; padding: 12px 14px; border: 1px solid #E2E8F0; text-decoration: none; gap: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                    <img src="/images/app/featured_ac.png" alt="AC Service & Repair" style="width: 76px; height: 52px; object-fit: contain; flex-shrink: 0;">
                    <div class="sakhi-featured-content" style="flex: 1;">
                        <h4 style="font-size: 14.5px; font-weight: 700; color: #0A2540; margin: 0 0 4px 0;">AC Service &amp; Repair</h4>
                        <div style="font-size: 12px; color: #64748B; font-weight: 500;">
                            Starting at <span style="font-weight: 700; color: #0D5CA8;">&#8377;499</span>
                        </div>
                    </div>
                    <div style="color: #64748B; font-size: 18px; font-weight: 400;">&rsaquo;</div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Desktop Showcase & Additional Features (Enhanced Urban Company Experience) -->
<section class="desktop-only-showcase">
    <!-- Category Showcase Grid ("What are you looking for?") -->
    <div class="uc-section bg-white">
        <div class="container">
            <div class="section-title-wrap">
                <div class="section-title-left">
                    <span class="section-eyebrow">OUR SERVICE CATEGORIES</span>
                    <h2 class="section-headline">What service are you looking for today?</h2>
                    <p class="section-subtext">Select a specialized category to explore verified technicians and upfront pricing.</p>
                </div>
                <a href="{{ route('services') }}" class="btn-view-all">View All &rarr;</a>
            </div>

            <div class="uc-category-cards-grid">
                @foreach($categories as $cat)
                    <a href="{{ route('services', ['category' => $cat->slug]) }}" class="category-photo-card">
                        <div class="category-img-container">
                            <img src="{{ $cat->image ?? 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80' }}" alt="{{ $cat->name }}" class="category-photo">
                            <div class="category-photo-gradient"></div>
                            <div class="category-badge-chip">
                                @if($cat->slug == 'electrical')
                                    ⚡ Electrical
                                @elseif($cat->slug == 'plumbing')
                                    🔧 Plumbing
                                @elseif($cat->slug == 'cleaning')
                                    🧹 Cleaning
                                @elseif($cat->slug == 'appliance-repair')
                                    ❄️ AC & Appliances
                                @elseif($cat->slug == 'carpentry')
                                    🪚 Carpentry
                                @elseif($cat->slug == 'painting')
                                    🎨 Painting
                                @else
                                    🛠️ General
                                @endif
                            </div>
                        </div>
                        <div class="category-card-body">
                            <h3 class="category-card-title">{{ $cat->name }}</h3>
                            <p class="category-card-desc">{{ Str::limit($cat->description, 60) }}</p>
                            <div class="category-card-footer">
                                <span class="service-count-text">{{ $cat->services_count }} services available</span>
                                <span class="explore-arrow-circle">&rarr;</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- Most Booked / Trending Services Section -->
<section class="uc-section bg-slate">
    <div class="container">
        <div class="section-title-wrap">
            <div class="section-title-left">
                <span class="section-eyebrow">TOP PICKS FOR YOUR HOME</span>
                <h2 class="section-headline">Most Booked Services</h2>
                <p class="section-subtext">Fixed pricing with transparent inclusions, backed by our 100% satisfaction guarantee.</p>
            </div>
            <a href="{{ route('services') }}" class="btn-view-all">View All &rarr;</a>
        </div>

        <div class="uc-services-catalog-grid">
            @foreach($popularServices as $service)
                <div class="service-product-card">
                    <div class="service-card-image-box">
                        <img src="{{ $service->image ?? 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=600&q=80' }}" alt="{{ $service->name }}" class="service-product-img">
                        <span class="service-category-tag">{{ $service->category->name }}</span>
                        @if($service->is_popular)
                            <span class="service-popular-tag">🔥 Most Booked</span>
                        @endif
                    </div>

                    <div class="service-product-body">
                        <h3 class="service-title-text">{{ $service->name }}</h3>
                        <p class="service-desc-text">{{ Str::limit($service->description, 85) }}</p>

                        <div class="service-chips-row">
                            <span class="chip-item">⏱️ {{ $service->duration_minutes }} mins</span>
                            <span class="chip-item">⭐ 4.9 (60+ reviews)</span>
                        </div>

                        <!-- Price Section -->
                        <div class="service-pricing-box">
                            <div class="standard-price-col">
                                <span class="price-type-label">Standard Rate</span>
                                <div class="price-value-row">
                                    @if($service->discount_price && $service->discount_price < $service->price)
                                        <span class="old-price">₹{{ number_format($service->price, 0) }}</span>
                                        <span class="curr-price">₹{{ number_format($service->discount_price, 0) }}</span>
                                    @else
                                        <span class="curr-price">₹{{ number_format($service->price, 0) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="plus-price-badge">
                                <span class="crown-mini">👑</span>
                                <div>
                                    <div class="plus-label">Plus Member</div>
                                    <div class="plus-amount">₹{{ number_format($service->effectivePrice() * 0.85, 0) }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Action Buttons -->
                        <div class="service-action-buttons">
                            <a href="{{ route('services.show', $service->id) }}" class="btn-details">Details</a>
                            @auth
                                @if(auth()->user()->isCustomer())
                                    <a href="{{ route('customer.book', $service->id) }}" class="btn-book-primary">Book Now &rarr;</a>
                                @else
                                    <a href="{{ route('services.show', $service->id) }}" class="btn-book-primary">View &rarr;</a>
                                @endif
                            @else
                                <a href="{{ route('customer.book', $service->id) }}" class="btn-book-primary">Book Now &rarr;</a>
                            @endauth
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- How Sakhi Sevak Works (3-Step Seamless Process) -->
<section id="how-it-works" class="uc-section bg-white">
    <div class="container">
        <div class="section-center-head">
            <span class="section-eyebrow">SIMPLE 3-STEP EXPERIENCE</span>
            <h2 class="section-headline">How Sakhi Sevak Works For You</h2>
            <p class="section-subtext">Effortless booking from your phone to verified technician at your doorstep.</p>
        </div>

        <div class="how-it-works-grid">
            <div class="step-card">
                <div class="step-num-badge">01</div>
                <div class="step-icon-wrap" style="background: #EFF6FF; color: #2563EB;">
                    📱
                </div>
                <h3 class="step-title">Select Service & View Upfront Price</h3>
                <p class="step-desc">
                    Browse 15+ verified home services. Pick your convenient date and time slot with fixed, transparent pricing.
                </p>
            </div>

            <div class="step-card">
                <div class="step-num-badge">02</div>
                <div class="step-icon-wrap" style="background: #FEF3C7; color: #D97706;">
                    🔐
                </div>
                <h3 class="step-title">Verified Pro Arrives with 4-Digit OTP</h3>
                <p class="step-desc">
                    A background-checked professional arrives at your door. Share your unique 4-digit code to start the service safely.
                </p>
            </div>

            <div class="step-card">
                <div class="step-num-badge">03</div>
                <div class="step-icon-wrap" style="background: #ECFDF5; color: #059669;">
                    💳
                </div>
                <h3 class="step-title">Pay Securely & 7-Day Guarantee</h3>
                <p class="step-desc">
                    Pay after satisfactory job completion via Razorpay, In-App Wallet, or Cash. Enjoy full 7-day service warranty.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Why SaatKrupa Chooses Sakhi Sevak vs. Local Market (Comparison Matrix) -->
<section id="safety" class="uc-section bg-slate">
    <div class="container">
        <div class="section-center-head">
            <span class="section-eyebrow">THE SAKHI SEVAK STANDARD</span>
            <h2 class="section-headline">Why Choose Sakhi Sevak</h2>
            <p class="section-subtext">How we deliver complete safety, transparency, and quality over unverified local contractors.</p>
        </div>

        <div class="comparison-table-card">
            <div class="comparison-header-row">
                <div class="comp-col-feature">Service Feature</div>
                <div class="comp-col-sakhisevak">
                    <span class="sakhisevak-brand-pill">⚡ Sakhi Sevak</span>
                </div>
                <div class="comp-col-local">Local Unverified Mechanics</div>
            </div>

            <div class="comp-row">
                <div class="comp-col-feature">
                    <strong>Technician Background Verification</strong>
                    <div class="comp-feature-sub">Government ID, police verification, and trade skill test</div>
                </div>
                <div class="comp-col-sakhisevak comp-check">
                    <span class="icon-check">✓</span> 100% Verified with Govt. KYC
                </div>
                <div class="comp-col-local comp-cross">
                    <span class="icon-cross">✕</span> No background check or ID verification
                </div>
            </div>

            <div class="comp-row">
                <div class="comp-col-feature">
                    <strong>Job Security & Safety</strong>
                    <div class="comp-feature-sub">Work authentication protocol at customer's home</div>
                </div>
                <div class="comp-col-sakhisevak comp-check">
                    <span class="icon-check">✓</span> Mandatory 4-Digit Start OTP
                </div>
                <div class="comp-col-local comp-cross">
                    <span class="icon-cross">✕</span> Zero arrival verification protocol
                </div>
            </div>

            <div class="comp-row">
                <div class="comp-col-feature">
                    <strong>Pricing & Rate Cards</strong>
                    <div class="comp-feature-sub">Standardized pricing vs. arbitrary on-spot bargaining</div>
                </div>
                <div class="comp-col-sakhisevak comp-check">
                    <span class="icon-check">✓</span> Fixed Upfront Pricing (No Surprise Fees)
                </div>
                <div class="comp-col-local comp-cross">
                    <span class="icon-cross">✕</span> Unpredictable pricing & hidden surcharges
                </div>
            </div>

            <div class="comp-row">
                <div class="comp-col-feature">
                    <strong>Post-Service Warranty & Refunds</strong>
                    <div class="comp-feature-sub">Customer protection on faulty repairs or damage</div>
                </div>
                <div class="comp-col-sakhisevak comp-check">
                    <span class="icon-check">✓</span> 7-Day Guarantee & Instant Refunds
                </div>
                <div class="comp-col-local comp-cross">
                    <span class="icon-cross">✕</span> No accountability once technician leaves
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Sakhi Sevak Plus Home Care Club Banner -->
<section class="uc-section uc-plus-luxury-section">
    <div class="container">
        <div class="plus-luxury-container">
            <div class="plus-luxury-header">
                <div class="plus-gold-crown">👑</div>
                <span class="plus-tag-pill">SAKHI SEVAK PLUS HOME CARE CLUB</span>
                <h2 class="plus-luxury-title">Save 10% to 20% on Every Single Home Service</h2>
                <p class="plus-luxury-sub">
                    Join SaatKrupa's VIP home care membership. Enjoy zero cancellation charges, priority technician dispatch within 30 minutes, and massive savings all year round.
                </p>
            </div>

            <div class="plus-plans-grid">
                @foreach($membershipPlans as $plan)
                    <div class="plan-card-luxury {{ $plan->badge == 'Gold' ? 'plan-gold-highlight' : '' }}">
                        @if($plan->badge == 'Gold')
                            <div class="popular-ribbon">⭐ MOST POPULAR</div>
                        @endif
                        
                        <div class="plan-tier-header">
                            <span class="tier-badge-label">{{ $plan->badge }}</span>
                            <h3 class="tier-name">{{ $plan->name }}</h3>
                        </div>

                        <div class="plan-pricing-area">
                            <div class="price-row">
                                <span class="curr-symbol">₹</span>
                                <span class="price-digits">{{ number_format($plan->price, 0) }}</span>
                                <span class="validity-text">/ {{ $plan->duration_days }} days</span>
                            </div>
                            <div class="plan-discount-banner">
                                Save {{ number_format($plan->discount_percentage, 0) }}% on every booking
                            </div>
                        </div>

                        <ul class="plan-perks-checklist">
                            @if(is_array($plan->perks))
                                @foreach($plan->perks as $perk)
                                    <li><span class="check-icon">✓</span> {{ $perk }}</li>
                                @endforeach
                            @endif
                        </ul>

                        <div class="plan-cta-wrap">
                            @auth
                                @if(auth()->user()->isCustomer())
                                    <a href="{{ route('payments.checkout', ['type' => 'membership', 'id' => $plan->id]) }}" class="btn-join-plus">
                                        {{ auth()->user()->membership_plan_id == $plan->id ? 'Current Active Plan' : 'Join ' . $plan->badge }}
                                    </a>
                                @else
                                    <a href="{{ route('memberships') }}" class="btn-join-plus">View Plan Details</a>
                                @endif
                            @else
                                <a href="{{ route('payments.checkout', ['type' => 'membership', 'id' => $plan->id]) }}" class="btn-join-plus">
                                    Get {{ $plan->badge }} Membership &rarr;
                                </a>
                            @endauth
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- Customer Reviews & Social Proof -->
<section class="uc-section bg-white">
    <div class="container">
        <div class="section-center-head">
            <span class="section-eyebrow">VERIFIED REVIEWS</span>
            <h2 class="section-headline">Loved by 1,000+ Households</h2>
            <p class="section-subtext">Real experiences from customers who booked our background-verified service professionals.</p>
        </div>

        <div class="uc-testimonials-grid">
            @forelse($reviews as $rev)
                <div class="testimonial-card">
                    <div class="test-stars">
                        @for($i = 1; $i <= 5; $i++)
                            <span>{{ $i <= $rev->rating ? '★' : '☆' }}</span>
                        @endfor
                    </div>
                    <p class="test-quote">"{{ $rev->comment }}"</p>
                    <div class="test-author-box">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80" alt="{{ $rev->customer->name ?? 'Customer' }}" class="author-photo">
                        <div>
                            <div class="author-fullname">{{ $rev->customer->name ?? 'Verified Customer' }}</div>
                            <div class="author-service-tag">
                                {{ $rev->booking->service->name ?? 'Home Service' }} • <span class="verified-tag">✓ Verified Customer</span>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="testimonial-card">
                    <div class="test-stars">★★★★★</div>
                    <p class="test-quote">"Rajesh was fantastic! Arrived in uniform within 25 minutes, verified the 4-digit OTP, replaced the capacitor and fan is running silent now."</p>
                    <div class="test-author-box">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80" alt="Amit Sharma" class="author-photo">
                        <div>
                            <div class="author-fullname">Amit Sharma</div>
                            <div class="author-service-tag">Ceiling Fan Repair • <span class="verified-tag">✓ Gold Member</span></div>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="test-stars">★★★★★</div>
                    <p class="test-quote">"The foam jet pressure cleaning completely revitalized my Daikin AC. Cooling temperature dropped to 18C in 5 minutes! Super impressed with Sakhi Sevak."</p>
                    <div class="test-author-box">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=120&q=80" alt="Vikram Joshi" class="author-photo">
                        <div>
                            <div class="author-fullname">Vikram Joshi</div>
                            <div class="author-service-tag">AC Foam Jet Service • <span class="verified-tag">✓ Platinum Member</span></div>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="test-stars">★★★★★</div>
                    <p class="test-quote">"Ramesh did an outstanding job scrubbing every single bathroom tile and removing severe hard water stains from our shower glass. Looks brand new!"</p>
                    <div class="test-author-box">
                        <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=120&q=80" alt="Pooja Patel" class="author-photo">
                        <div>
                            <div class="author-fullname">Pooja Patel</div>
                            <div class="author-service-tag">Bathroom Deep Cleaning • <span class="verified-tag">✓ Silver Member</span></div>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<!-- Partner Recruitment Banner (For Service Professionals) -->
<section id="partner-benefits" class="uc-section bg-slate">
    <div class="container">
        <div class="partner-recruitment-banner">
            <div class="partner-banner-content">
                <span class="partner-eyebrow">PARTNER WITH SAKHI SEVAK</span>
                <h2 class="partner-headline">Are You a Skilled Electrician, Plumber, or Technician?</h2>
                <p class="partner-subtext">
                    Join 150+ verified professionals. Receive daily customer bookings directly on your phone, enjoy guaranteed 85% payouts, and withdraw your earnings instantly to your bank account.
                </p>

                <div class="partner-highlights-grid">
                    <div class="highlight-item">
                        <span class="h-icon">💰</span>
                        <div>
                            <strong>Earn ₹30,000 to ₹50,000/mo</strong>
                            <div class="h-sub">Guaranteed 85% net payout on all jobs</div>
                        </div>
                    </div>
                    <div class="highlight-item">
                        <span class="h-icon">⚡</span>
                        <div>
                            <strong>15-Minute Fair Offer Dispatch</strong>
                            <div class="h-sub">Accept jobs nearest to your location</div>
                        </div>
                    </div>
                    <div class="highlight-item">
                        <span class="h-icon">👛</span>
                        <div>
                            <strong>Instant Wallet Payouts</strong>
                            <div class="h-sub">Direct credit upon job completion</div>
                        </div>
                    </div>
                    <div class="highlight-item">
                        <span class="h-icon">🛡️</span>
                        <div>
                            <strong>Zero On-boarding Fees</strong>
                            <div class="h-sub">Free registration & KYC verification</div>
                        </div>
                    </div>
                </div>

                <div class="partner-cta-row">
                    <a href="{{ route('register', ['role' => 'provider']) }}" class="btn-partner-register">
                        Register as Service Partner &rarr;
                    </a>
                    <a href="{{ route('login') }}" class="btn-partner-login">Partner Login</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
