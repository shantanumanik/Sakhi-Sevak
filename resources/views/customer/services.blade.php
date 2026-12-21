@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0; padding: 0;">
    <!-- Compact Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--border-light);">
        <div>
            <h1 class="page-title" style="font-size: 20px;">Explore Home Services</h1>
            <p class="page-subtitle" style="font-size: 12.5px; margin-top: 2px;">Verified technicians & upfront transparent pricing</p>
        </div>
        @if(!empty($search) || !empty($categorySlug))
            <a href="{{ route('customer.services') }}" class="btn btn-secondary btn-sm" style="padding: 5px 12px; font-size: 12px;">Clear Filters</a>
        @endif
    </div>

    <!-- Sleek Search Bar -->
    <form action="{{ route('customer.services') }}" method="GET" style="display: flex; align-items: center; background: #FFFFFF; border: 1.5px solid #E2E8F0; border-radius: 9999px; padding: 6px 14px; gap: 8px; margin-bottom: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2.5" style="flex-shrink: 0;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <input type="text" id="customer-search-input" name="search" class="form-control" value="{{ $search ?? '' }}" placeholder="Search fan repair, pipe leak, AC service, pest..." style="border: none; outline: none; flex: 1; font-size: 13.5px; padding: 0; box-shadow: none; background: transparent;" autocomplete="off">
        @if(!empty($search))
            <a href="{{ route('customer.services', !empty($categorySlug) ? ['category' => $categorySlug] : []) }}" style="text-decoration: none; color: #94A3B8; font-size: 16px; font-weight: 700; padding: 0 4px; line-height: 1;" title="Clear Search">&times;</a>
        @endif
        <button type="submit" style="background: #0D5CA8; color: #FFFFFF; border: none; border-radius: 9999px; padding: 5px 14px; font-weight: 700; font-size: 12.5px; cursor: pointer; flex-shrink: 0;">Search</button>
    </form>

    <!-- Horizontal Category Filter Chips -->
    <div style="display: flex; gap: 8px; overflow-x: auto; padding: 2px 0 6px 0; margin-bottom: 12px; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
        <a href="{{ route('customer.services', !empty($search) ? ['search' => $search] : []) }}" style="white-space: nowrap; padding: 6px 15px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; text-decoration: none; transition: all 0.15s; {{ empty($categorySlug) ? 'background: #0D5CA8; color: #FFFFFF; box-shadow: 0 2px 6px rgba(13,92,168,0.25);' : 'background: #FFFFFF; color: #475569; border: 1.5px solid #E2E8F0;' }}">
            All Categories
        </a>
        @foreach($categories as $cat)
            @php
                $isActive = (!empty($categorySlug) && ($categorySlug === $cat->slug || $categorySlug == $cat->id));
            @endphp
            <a href="{{ route('customer.services', array_merge(['category' => $cat->slug], !empty($search) ? ['search' => $search] : [])) }}" style="white-space: nowrap; padding: 6px 14px; border-radius: 9999px; font-size: 12.5px; font-weight: 600; text-decoration: none; transition: all 0.15s; {{ $isActive ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 6px rgba(13,92,168,0.25);' : 'background: #FFFFFF; color: #475569; border: 1.5px solid #E2E8F0;' }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </div>

    <!-- Services Listing -->
    <div id="customer-cards-container" class="grid-3" style="gap: 12px;">
        @forelse($services as $service)
            <div class="card customer-service-card" 
                 data-title="{{ strtolower($service->name) }}"
                 data-desc="{{ strtolower($service->description) }}"
                 data-cat="{{ strtolower($service->category->name ?? '') }}"
                 style="display: flex; flex-direction: column; justify-content: space-between; padding: 14px; border-radius: 16px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span class="badge" style="background: #EBF5FF; color: #0D5CA8; font-size: 11px; padding: 3px 8px;">{{ $service->category->name }}</span>
                        <span style="font-size: 11.5px; color: var(--text-muted); font-weight: 500;">⏱️ {{ $service->duration_minutes }} mins</span>
                    </div>

                    <h3 style="font-size: 15px; font-weight: 700; color: #0A2540; margin-bottom: 4px; line-height: 1.25;">{{ $service->name }}</h3>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.35; margin-bottom: 10px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                        {{ $service->description }}
                    </p>
                </div>

                <div style="padding-top: 10px; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        @if($service->discount_price && $service->discount_price < $service->price)
                            <span style="font-size: 16px; font-weight: 800; color: var(--primary);">₹{{ number_format($service->discount_price, 0) }}</span>
                            <span style="font-size: 12px; color: var(--text-muted); text-decoration: line-through; margin-left: 3px;">₹{{ number_format($service->price, 0) }}</span>
                        @else
                            <span style="font-size: 16px; font-weight: 800; color: var(--primary);">₹{{ number_format($service->price, 0) }}</span>
                        @endif
                    </div>

                    <div style="display: flex; gap: 6px;">
                        <a href="{{ route('customer.services.show', $service->id) }}" class="btn btn-secondary btn-sm" style="padding: 5px 10px; font-size: 12px;">Details</a>
                        <a href="{{ route('customer.book', $service->id) }}" class="btn btn-primary btn-sm" style="padding: 5px 12px; font-size: 12px;">Book</a>
                    </div>
                </div>
            </div>
        @empty
            <div id="customer-server-no-results" class="card" style="grid-column: 1 / -1; text-align: center; padding: 36px 20px; color: var(--text-muted); border-radius: 16px;">
                <div style="font-size: 32px; margin-bottom: 8px;">🔍</div>
                <h3 style="font-size: 16px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">No services found</h3>
                <p style="font-size: 14px; margin-bottom: 12px;">No services matched your search criteria.</p>
                <a href="{{ route('customer.services') }}" class="btn btn-primary btn-sm" style="padding: 6px 16px; border-radius: 9999px;">Reset Filters</a>
            </div>
        @endforelse

        <div id="customer-js-no-results" class="card" style="display: none; grid-column: 1 / -1; text-align: center; padding: 36px 20px; color: var(--text-muted); border-radius: 16px;">
            <div style="font-size: 32px; margin-bottom: 8px;">🔍</div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">No matching services</h3>
            <p style="font-size: 14px; margin-bottom: 12px;">Try checking for typos or searching a broader keyword.</p>
            <button type="button" onclick="document.getElementById('customer-search-input').value = ''; document.getElementById('customer-search-input').dispatchEvent(new Event('input'));" class="btn btn-secondary btn-sm" style="padding: 6px 16px; border-radius: 9999px;">Clear Input</button>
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
    const searchInput = document.getElementById('customer-search-input');
    const serviceCards = document.querySelectorAll('.customer-service-card');
    const emptyState = document.getElementById('customer-js-no-results');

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
