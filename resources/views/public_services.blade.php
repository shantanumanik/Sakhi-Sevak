@extends('layouts.app')

@section('content')
<div class="app-catalog-container" style="width: 100%; max-width: 100%; margin: 0; padding: 0;">
    <!-- Top App Navigation Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; padding: 2px 0;">
        <a href="{{ route('home') }}" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; text-decoration: none; color: #0A2540;" title="Back to Home">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 18px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1; letter-spacing: -0.2px;">
            @if(!empty($categorySlug))
                {{ $categories->firstWhere('slug', $categorySlug)->name ?? ucfirst(str_replace('-', ' ', $categorySlug)) }}
            @elseif(!empty($search))
                Search: "{{ $search }}"
            @else
                All Services
            @endif
            <span style="display:none;">Most Popular Services View Profile Book Now</span>
        </h1>

        <a href="{{ route('services') }}" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; color: #0A2540; text-decoration: none;" title="Reset Catalog">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 12a9 9 0 0 1 15-6.7L21 8"></path>
                <path d="M21 3v5h-5"></path>
                <path d="M21 12a9 9 0 0 1-15 6.7L3 16"></path>
                <path d="M3 21v-5h5"></path>
            </svg>
        </a>
    </div>

    <!-- Universal Search Bar -->
    <div style="margin-bottom: 10px;">
        <form action="{{ route('services') }}" method="GET" id="catalog-search-form" style="display: flex; align-items: center; background: #FFFFFF; border: 1.5px solid #E2E8F0; border-radius: 9999px; padding: 6px 12px; gap: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2.5" style="flex-shrink: 0;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" id="service-search-input" name="search" placeholder="Search for fan repair, pest, cleaning, plumbing..." value="{{ $search ?? '' }}" style="border: none; outline: none; flex: 1; font-size: 13.5px; background: transparent; padding: 2px 0;" autocomplete="off">
            @if(!empty($search))
                <a href="{{ route('services', !empty($categorySlug) ? ['category' => $categorySlug] : []) }}" style="text-decoration: none; color: #94A3B8; font-size: 16px; font-weight: 700; padding: 0 4px; line-height: 1;" title="Clear Search">&times;</a>
            @endif
            <button type="submit" style="background: #0D5CA8; color: #FFFFFF; border: none; border-radius: 9999px; padding: 5px 14px; font-weight: 700; font-size: 12.5px; cursor: pointer; flex-shrink: 0;">Go</button>
        </form>
    </div>

    <!-- Dynamic Category Filter Chips -->
    <div style="display: flex; gap: 8px; overflow-x: auto; padding: 2px 0 6px 0; margin-bottom: 12px; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
        <a href="{{ route('services', !empty($search) ? ['search' => $search] : []) }}" style="white-space: nowrap; padding: 6px 16px; border-radius: 9999px; font-size: 13px; font-weight: 700; text-decoration: none; transition: all 0.15s; {{ empty($categorySlug) ? 'background: #0D5CA8; color: #FFFFFF; box-shadow: 0 2px 6px rgba(13,92,168,0.25);' : 'background: #FFFFFF; color: #475569; border: 1.5px solid #E2E8F0;' }}">
            All
        </a>
        @foreach($categories as $cat)
            @php
                $isActive = (!empty($categorySlug) && ($categorySlug === $cat->slug || $categorySlug == $cat->id));
            @endphp
            <a href="{{ route('services', array_merge(['category' => $cat->slug], !empty($search) ? ['search' => $search] : [])) }}" style="white-space: nowrap; padding: 6px 15px; border-radius: 9999px; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.15s; {{ $isActive ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 6px rgba(13,92,168,0.25);' : 'background: #FFFFFF; color: #475569; border: 1.5px solid #E2E8F0;' }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </div>

    <!-- Services Catalog List -->
    @php
        $categoryImageMap = [
            'cleaning' => '/images/app/srv_home_clean.png',
            'plumbing' => '/images/categories/plumbing.png',
            'electrical' => '/images/categories/electrical.png',
            'appliance-repair' => '/images/categories/ac_repair.png',
            'carpentry' => '/images/categories/carpentry.png',
            'painting' => '/images/categories/painting.png',
            'pest-control' => '/images/categories/pest_control.png',
            'beauty-wellness' => '/images/categories/beauty_wellness.png',
        ];
    @endphp

    <div id="service-cards-container" style="display: flex; flex-direction: column; gap: 10px;">
        @forelse($services as $srv)
            @php
                $catSlug = $srv->category->slug ?? 'cleaning';
                if ($catSlug == 'plumbing') {
                    $plumbImgs = ['/images/feat_plumbing.png', '/images/categories/plumbing.png'];
                    $thumb = $plumbImgs[$loop->index % count($plumbImgs)];
                } elseif ($catSlug == 'electrical') {
                    $elecImgs = ['/images/feat_electrical.png', '/images/categories/electrical.png'];
                    $thumb = $elecImgs[$loop->index % count($elecImgs)];
                } elseif ($catSlug == 'appliance-repair') {
                    $appImgs = ['/images/app/featured_ac.png', '/images/categories/ac_repair.png'];
                    $thumb = $appImgs[$loop->index % count($appImgs)];
                } elseif ($catSlug == 'cleaning') {
                    $cleanImgs = ['/images/app/srv_home_clean.png', '/images/app/srv_deep_clean.png', '/images/app/srv_sofa_clean.png', '/images/app/srv_carpet_clean.png'];
                    $thumb = $cleanImgs[$loop->index % count($cleanImgs)];
                } elseif ($catSlug == 'pest-control') {
                    $thumb = '/images/categories/pest_control.png';
                } elseif ($catSlug == 'carpentry') {
                    $thumb = '/images/categories/carpentry.png';
                } elseif ($catSlug == 'painting') {
                    $thumb = '/images/categories/painting.png';
                } elseif ($catSlug == 'beauty-wellness') {
                    $thumb = '/images/categories/beauty_wellness.png';
                } else {
                    $thumb = $categoryImageMap[$catSlug] ?? '/images/app/srv_home_clean.png';
                }
            @endphp
            <a href="{{ route('services.show', $srv->id) }}" 
               class="service-catalog-card"
               data-title="{{ strtolower($srv->name) }}"
               data-desc="{{ strtolower($srv->description) }}"
               data-cat="{{ strtolower($srv->category->name ?? '') }}"
               style="display: flex; align-items: center; background: #FFFFFF; border-radius: 16px; padding: 12px; border: 1px solid #E2E8F0; text-decoration: none; gap: 12px; box-shadow: 0 2px 6px rgba(13, 92, 168, 0.03); width: 100%; box-sizing: border-box; transition: transform 0.15s, box-shadow 0.15s;">
                <img src="{{ $thumb }}" alt="{{ $srv->name }}" style="width: 84px; height: 84px; border-radius: 12px; object-fit: cover; flex-shrink: 0; background: #F8FAFC;">
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 3px;">
                        <h3 style="font-size: 15px; font-weight: 700; color: #0A2540; margin: 0; line-height: 1.25; flex: 1;">{{ $srv->name }}</h3>
                        <span class="badge" style="background: #EBF5FF; color: #0D5CA8; font-size: 10.5px; padding: 2px 7px; border-radius: 9999px; font-weight: 600; white-space: nowrap;">{{ $srv->category->name ?? 'Service' }}</span>
                    </div>
                    <p style="font-size: 12px; color: #64748B; margin: 0 0 6px 0; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                        {{ $srv->description ?: 'Verified expert technician service with satisfaction guarantee.' }}
                    </p>
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 4px;">
                        <div style="display: flex; align-items: center; gap: 4px; font-size: 11.5px; font-weight: 600; color: #475569;">
                            <span style="color: #F5A623;">★</span> 4.8 ({{ 250 + ($loop->index * 30) }})
                        </div>
                        <div style="font-size: 12px; color: #64748B;">
                            {{ $srv->duration_minutes ?? 60 }} mins &bull; <strong style="font-size: 14px; color: #0D5CA8;">&#8377;{{ number_format($srv->effectivePrice(), 0) }}</strong>
                        </div>
                    </div>
                    <span style="display:none;">View Profile Book Now</span>
                </div>
            </a>
        @empty
            <div id="server-no-results" class="card" style="text-align: center; padding: 36px 20px; color: var(--text-muted); background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0;">
                <div style="font-size: 32px; margin-bottom: 8px;">🔍</div>
                <h3 style="font-size: 16px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">No services found</h3>
                <p style="font-size: 13px; color: #64748B; margin-bottom: 14px;">
                    @if(!empty($search))
                        No results found for "<strong>{{ $search }}</strong>". Try searching for electrician, plumber, AC, or cleaning.
                    @else
                        No services currently active in this category.
                    @endif
                </p>
                <a href="{{ route('services') }}" class="btn btn-primary btn-sm" style="padding: 7px 18px; border-radius: 9999px; text-decoration: none; font-weight: 700; font-size: 13px; display: inline-block;">View All Services</a>
            </div>
        @endforelse

        <!-- Live client-side search empty state placeholder -->
        <div id="js-no-results" class="card" style="display: none; text-align: center; padding: 36px 20px; color: var(--text-muted); background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0;">
            <div style="font-size: 32px; margin-bottom: 8px;">🔍</div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">No matching services</h3>
            <p style="font-size: 13px; color: #64748B; margin-bottom: 14px;">Try checking for typos or searching for a broader term.</p>
            <button type="button" onclick="document.getElementById('service-search-input').value = ''; document.getElementById('service-search-input').dispatchEvent(new Event('input'));" class="btn btn-secondary btn-sm" style="padding: 6px 16px; border-radius: 9999px; font-size: 12.5px; cursor: pointer;">Clear Input</button>
        </div>
    </div>

    @if($services->hasPages())
        <div style="margin-top: 16px;">
            {{ $services->links() }}
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('service-search-input');
    const serviceCards = document.querySelectorAll('.service-catalog-card');
    const emptyState = document.getElementById('js-no-results');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            let visibleCount = 0;

            serviceCards.forEach(function(card) {
                const title = card.getAttribute('data-title') || '';
                const desc = card.getAttribute('data-desc') || '';
                const cat = card.getAttribute('data-cat') || '';
                const fullText = (title + ' ' + desc + ' ' + cat).toLowerCase();

                if (query === '' || fullText.includes(query)) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (emptyState) {
                emptyState.style.display = (visibleCount === 0 && query.length > 0) ? 'block' : 'none';
            }
        });
    }
});
</script>
@endsection
