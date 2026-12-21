@extends('layouts.app')

@section('content')
<div class="container" style="padding-top: 36px; padding-bottom: 72px;">
    <!-- Breadcrumbs -->
    <div class="breadcrumb-trail" style="margin-bottom: 20px;">
        <a href="{{ route('home') }}">Home</a>
        <span class="bc-sep">/</span>
        <span>Sakhi Sevak Plus Membership</span>
    </div>

    <!-- Header Banner -->
    <div class="section-center-head" style="margin-bottom: 48px;">
        <div class="plus-gold-pill">
            <span>👑</span> SAKHI SEVAK PLUS HOME CARE CLUB
        </div>
        <h1 class="plus-main-title">Save Up to 20% on Every Home Service</h1>
        <p class="plus-main-sub">
            Join thousands of smart homeowners across SaatKrupa who enjoy fixed discounts, zero cancellation charges, and priority technician arrival.
        </p>
    </div>

    <!-- Tier Comparison Cards -->
    <div class="plus-plans-grid" style="margin-bottom: 60px;">
        @foreach($plans as $plan)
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
                        Save {{ number_format($plan->discount_percentage, 0) }}% on all bookings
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
                            <a href="{{ route('services') }}" class="btn-join-plus">Explore Services</a>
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

    <!-- Membership FAQs -->
    <div class="faq-card-container">
        <h3 class="faq-card-title">Frequently Asked Questions</h3>
        
        <div class="faq-items-list">
            <div class="faq-single-item">
                <h4 class="faq-q">How is the discount applied to my bookings?</h4>
                <p class="faq-a">
                    The discount is calculated dynamically and deducted instantly at checkout on every eligible service booking. You do not need to enter any promo code.
                </p>
            </div>

            <div class="faq-single-item">
                <h4 class="faq-q">What does Priority Technician Dispatch mean?</h4>
                <p class="faq-a">
                    Your service requests are pushed directly to the top of our verified technician dispatch queue in SaatKrupa, ensuring acceptance within 15 minutes.
                </p>
            </div>

            <div class="faq-single-item">
                <h4 class="faq-q">Can I upgrade to a higher tier later?</h4>
                <p class="faq-a">
                    Yes! You can upgrade from Silver to Gold or Platinum at any point from your Customer Dashboard. The new perks take effect immediately.
                </p>
            </div>

            <div class="faq-single-item">
                <h4 class="faq-q">How do refunds work if I need to cancel?</h4>
                <p class="faq-a">
                    As a Sakhi Sevak Plus member, you enjoy zero cancellation fees on services cancelled prior to technician work start. Your payment is instantly refunded to your in-app wallet or original payment gateway.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
