@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0; padding: 0 0 120px 0;">

    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; padding: 2px 0;">
        <div>
            <h1 class="page-title" style="font-size: 20px; font-weight: 800; color: #0A2540; margin: 0 0 2px 0; letter-spacing: -0.2px;">
                Manage Service Listings 🛠️
            </h1>
            <p class="page-subtitle" style="font-size: 12.5px; color: #64748B; margin: 0;">
                Configure the services you offer, set custom prices & manage availability
            </p>
        </div>
        <a href="{{ route('provider.dashboard') }}" class="btn btn-secondary btn-sm" style="border-radius: 9999px; font-size: 12px; font-weight: 600; padding: 6px 12px; white-space: nowrap;">
            &larr; Dashboard
        </a>
    </div>

    <!-- Live Stats Overview Grid -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 14px;">
        <div style="background: #FFFFFF; border-radius: 14px; border: 1.5px solid #E2E8F0; padding: 10px 12px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.02);">
            <div style="font-size: 20px; font-weight: 800; color: #0D5CA8;">{{ $stats['total_listed'] }}</div>
            <div style="font-size: 11px; font-weight: 600; color: #64748B; margin-top: 1px;">Total Listed</div>
        </div>
        <div style="background: #F0FDF4; border-radius: 14px; border: 1.5px solid #BBF7D0; padding: 10px 12px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.02);">
            <div style="font-size: 20px; font-weight: 800; color: #166534;">{{ $stats['active_count'] }}</div>
            <div style="font-size: 11px; font-weight: 600; color: #15803D; margin-top: 1px;">Active &amp; Ready</div>
        </div>
        <div style="background: #FFFBEB; border-radius: 14px; border: 1.5px solid #FDE68A; padding: 10px 12px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.02);">
            <div style="font-size: 20px; font-weight: 800; color: #B45309;">{{ $stats['inactive_count'] }}</div>
            <div style="font-size: 11px; font-weight: 600; color: #92400E; margin-top: 1px;">Paused</div>
        </div>
    </div>

    <!-- Non-Wrapping Filter Tabs -->
    <div style="display: flex; gap: 8px; overflow-x: auto; padding: 2px 0 8px 0; margin-bottom: 14px; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
        <a href="{{ route('provider.services', ['tab' => 'my_services', 'category' => $selectedCategory]) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'my_services' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>My Services</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'my_services' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $stats['total_listed'] }}
            </span>
        </a>

        <a href="{{ route('provider.services', ['tab' => 'active', 'category' => $selectedCategory]) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'active' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: {{ $tab === 'active' ? '#6EE7B7' : '#10B981' }};"></span>
            <span>Active</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'active' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $stats['active_count'] }}
            </span>
        </a>

        <a href="{{ route('provider.services', ['tab' => 'inactive', 'category' => $selectedCategory]) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'inactive' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>Paused</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'inactive' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $stats['inactive_count'] }}
            </span>
        </a>

        <a href="{{ route('provider.services', ['tab' => 'catalog']) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'catalog' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>+ Add from Catalog</span>
        </a>

        <a href="{{ route('provider.services', ['tab' => 'skills']) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'skills' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>⚙️ Category Skills</span>
        </a>
    </div>

    <!-- ============================================== -->
    <!-- TAB 1 & 2 & 3: MY SERVICES LISTING             -->
    <!-- ============================================== -->
    @if(in_array($tab, ['my_services', 'active', 'inactive']))

        <!-- Category Filter Sub-Pills -->
        <div style="display: flex; gap: 6px; overflow-x: auto; padding-bottom: 10px; margin-bottom: 6px; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
            <a href="{{ route('provider.services', ['tab' => $tab, 'category' => 'all']) }}" 
               style="white-space: nowrap; font-size: 11.5px; padding: 4px 11px; border-radius: 9999px; text-decoration: none; {{ $selectedCategory === 'all' ? 'background: #0A2540; color: #FFFFFF; font-weight: 700;' : 'background: #F1F5F9; color: #64748B; font-weight: 600;' }}">
                All Categories
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('provider.services', ['tab' => $tab, 'category' => $cat->slug]) }}" 
                   style="white-space: nowrap; font-size: 11.5px; padding: 4px 11px; border-radius: 9999px; text-decoration: none; {{ $selectedCategory === $cat->slug ? 'background: #0A2540; color: #FFFFFF; font-weight: 700;' : 'background: #F1F5F9; color: #64748B; font-weight: 600;' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        @if($listedServices->isEmpty())
            <div class="card" style="text-align: center; padding: 40px 20px; background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; margin-top: 8px;">
                <div style="font-size: 32px; margin-bottom: 8px;">🧰</div>
                <h3 style="font-size: 16px; font-weight: 700; color: #0A2540; margin-bottom: 4px;">No services in this section</h3>
                <p style="font-size: 13px; color: #64748B; margin: 0 auto 14px auto; max-width: 280px;">
                    Expand your business by adding services from our platform catalog.
                </p>
                <a href="{{ route('provider.services', ['tab' => 'catalog']) }}" class="btn btn-primary btn-sm" style="border-radius: 9999px; font-weight: 700; padding: 7px 16px;">
                    + Browse Platform Catalog
                </a>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 10px;">
                @foreach($listedServices as $ps)
                    @php
                        $service = $ps->service;
                        if (!$service) continue;

                        $serviceImg = asset('images/feat_cleaning.png');
                        if (!empty($service->image)) {
                            $serviceImg = asset($service->image);
                        } elseif (str_contains(strtolower($service->name), 'plumb')) {
                            $serviceImg = asset('images/feat_plumbing.png');
                        } elseif (str_contains(strtolower($service->name), 'electr')) {
                            $serviceImg = asset('images/feat_electrical.png');
                        }
                    @endphp

                    <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid {{ $ps->is_active ? '#E2E8F0' : '#FDE68A' }}; padding: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                        <!-- Service Top Row -->
                        <div style="display: flex; gap: 12px; align-items: flex-start; margin-bottom: 10px;">
                            <div style="width: 54px; height: 54px; min-width: 54px; border-radius: 12px; overflow: hidden; background: #F1F5F9; border: 1px solid #E2E8F0;">
                                <img src="{{ $serviceImg }}" alt="{{ $service->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px;">
                                    <span style="font-size: 10.5px; font-weight: 700; color: #0D5CA8; text-transform: uppercase; letter-spacing: 0.3px;">
                                        {{ $service->category->name ?? 'General' }}
                                    </span>
                                    @if($ps->is_active)
                                        <span style="background: #DCFCE7; color: #15803D; font-size: 10.5px; padding: 2px 8px; border-radius: 9999px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #15803D;"></span>
                                            Active
                                        </span>
                                    @else
                                        <span style="background: #FEF3C7; color: #92400E; font-size: 10.5px; padding: 2px 8px; border-radius: 9999px; font-weight: 700;">
                                            ⏸️ Paused
                                        </span>
                                    @endif
                                </div>
                                <h3 style="font-size: 14.5px; font-weight: 700; color: #0A2540; margin: 2px 0 3px 0; line-height: 1.25;">
                                    {{ $service->name }}
                                </h3>
                                <div style="font-size: 11.5px; color: #64748B;">
                                    Duration: ~{{ $service->duration_minutes }} mins • {{ $ps->experience_years ?? 3 }}+ yrs experience
                                </div>
                            </div>
                        </div>

                        <!-- Pricing & Rate Row -->
                        <div style="background: #F8FAFC; border-radius: 12px; padding: 8px 12px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span style="font-size: 11px; color: #64748B; display: block;">Your Rate</span>
                                <span style="font-size: 16px; font-weight: 800; color: #0A2540;">
                                    ₹{{ number_format($ps->effectivePrice(), 2) }}
                                </span>
                            </div>
                            <div style="text-align: right;">
                                <span style="font-size: 11px; color: #64748B; display: block;">Platform Standard</span>
                                <span style="font-size: 13px; font-weight: 600; color: #64748B;">
                                    ₹{{ number_format($service->effectivePrice(), 2) }}
                                </span>
                            </div>
                        </div>

                        <!-- Action Bar (Toggle, Quick Edit Price, Delete) -->
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-top: 8px; border-top: 1px solid #F1F5F9;">
                            <!-- Active/Pause Toggle Form -->
                            <form action="{{ route('provider.services.toggle', $service->id) }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" 
                                        class="btn btn-sm" 
                                        style="font-size: 11.5px; padding: 5px 12px; border-radius: 9999px; font-weight: 700; cursor: pointer; {{ $ps->is_active ? 'background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A;' : 'background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0;' }}">
                                    {{ $ps->is_active ? '⏸️ Pause Leads' : '▶️ Activate Service' }}
                                </button>
                            </form>

                            <div style="display: flex; gap: 6px;">
                                <!-- Edit Price Button (Toggles Inline Drawer) -->
                                <button type="button" 
                                        onclick="document.getElementById('edit-price-{{ $ps->id }}').style.display = document.getElementById('edit-price-{{ $ps->id }}').style.display === 'none' ? 'block' : 'none';" 
                                        class="btn btn-secondary btn-sm" 
                                        style="font-size: 11.5px; padding: 5px 10px; border-radius: 9999px; font-weight: 600;">
                                    ✏️ Edit Price
                                </button>

                                <!-- Remove Service Form -->
                                <form action="{{ route('provider.services.destroy', $service->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Remove {{ $service->name }} from your offered services?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="btn btn-secondary btn-sm" 
                                            style="font-size: 11.5px; padding: 5px 10px; border-radius: 9999px; font-weight: 600; color: #DC2626; border-color: #FECACA;">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Expandable Quick Edit Price Box -->
                        <div id="edit-price-{{ $ps->id }}" style="display: none; margin-top: 10px; padding: 12px; background: #F8FAFC; border-radius: 12px; border: 1px solid #E2E8F0;">
                            <form action="{{ route('provider.services.update_price', $service->id) }}" method="POST" style="margin: 0;">
                                @csrf
                                <div style="display: flex; gap: 8px; margin-bottom: 8px;">
                                    <div style="flex: 1;">
                                        <label style="font-size: 11px; font-weight: 700; color: #475569; display: block; margin-bottom: 3px;">Your Custom Price (₹)</label>
                                        <input type="number" step="1" name="custom_price" value="{{ $ps->custom_price ?? $service->effectivePrice() }}" class="form-control" style="font-size: 13px; border-radius: 8px; padding: 6px 10px;" required>
                                    </div>
                                    <div style="width: 100px;">
                                        <label style="font-size: 11px; font-weight: 700; color: #475569; display: block; margin-bottom: 3px;">Exp. (Years)</label>
                                        <input type="number" name="experience_years" value="{{ $ps->experience_years ?? 3 }}" class="form-control" style="font-size: 13px; border-radius: 8px; padding: 6px 10px;">
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: flex-end; gap: 6px;">
                                    <button type="button" onclick="document.getElementById('edit-price-{{ $ps->id }}').style.display='none';" class="btn btn-secondary btn-sm" style="font-size: 11.5px; border-radius: 8px;">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm" style="font-size: 11.5px; border-radius: 8px; font-weight: 700;">Save Rate</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    <!-- ============================================== -->
    <!-- TAB 4: ADD SERVICES FROM CATALOG               -->
    <!-- ============================================== -->
    @elseif($tab === 'catalog')
        <div style="margin-bottom: 12px;">
            <h2 style="font-size: 16px; font-weight: 800; color: #0A2540; margin: 0 0 2px 0;">Platform Catalog</h2>
            <p style="font-size: 12px; color: #64748B; margin: 0;">Select verified services from our directory to add to your business profile</p>
        </div>

        @foreach($categories as $category)
            @if($category->allServices->isNotEmpty())
                <div style="margin-bottom: 18px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; border-bottom: 1.5px solid #E2E8F0; padding-bottom: 4px;">
                        <h3 style="font-size: 14.5px; font-weight: 800; color: #0D5CA8; margin: 0;">
                            {{ $category->name }}
                        </h3>
                        <span style="font-size: 11px; color: #64748B;">{{ $category->allServices->count() }} services</span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach($category->allServices as $catalogService)
                            @php
                                $isAlreadyListed = in_array($catalogService->id, $listedServiceIds);
                                
                                $catImg = asset('images/feat_cleaning.png');
                                if (!empty($catalogService->image)) {
                                    $catImg = asset($catalogService->image);
                                } elseif (str_contains(strtolower($catalogService->name), 'plumb')) {
                                    $catImg = asset('images/feat_plumbing.png');
                                } elseif (str_contains(strtolower($catalogService->name), 'electr')) {
                                    $catImg = asset('images/feat_electrical.png');
                                }
                            @endphp

                            <div class="card" style="background: #FFFFFF; border-radius: 14px; border: 1px solid #E2E8F0; padding: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.02);">
                                <div style="display: flex; gap: 10px; align-items: flex-start;">
                                    <div style="width: 48px; height: 48px; min-width: 48px; border-radius: 10px; overflow: hidden; background: #F1F5F9; border: 1px solid #E2E8F0;">
                                        <img src="{{ $catImg }}" alt="{{ $catalogService->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px;">
                                            <h4 style="font-size: 13.5px; font-weight: 700; color: #0A2540; margin: 0;">
                                                {{ $catalogService->name }}
                                            </h4>
                                            <span style="font-size: 13.5px; font-weight: 800; color: #0D5CA8; white-space: nowrap;">
                                                ₹{{ number_format($catalogService->effectivePrice(), 2) }}
                                            </span>
                                        </div>
                                        <div style="font-size: 11px; color: #64748B; margin-top: 2px;">
                                            Standard: ~{{ $catalogService->duration_minutes }} mins
                                        </div>
                                    </div>
                                </div>

                                <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center;">
                                    @if($isAlreadyListed)
                                        <span style="background: #F0FDF4; color: #166534; font-size: 11.5px; padding: 3px 10px; border-radius: 9999px; font-weight: 700; border: 1px solid #BBF7D0;">
                                            ✓ Already in Your Listings
                                        </span>
                                    @else
                                        <form action="{{ route('provider.services.store') }}" method="POST" style="margin: 0; width: 100%; display: flex; gap: 6px; align-items: center;">
                                            @csrf
                                            <input type="hidden" name="service_id" value="{{ $catalogService->id }}">
                                            <input type="number" step="1" name="custom_price" value="{{ $catalogService->effectivePrice() }}" style="width: 85px; font-size: 12px; padding: 5px 8px; border-radius: 8px; border: 1px solid #CBD5E1;" placeholder="Rate (₹)" title="Your custom price">
                                            <button type="submit" class="btn btn-primary btn-sm" style="flex: 1; border-radius: 8px; font-size: 11.5px; font-weight: 700; padding: 6px 12px;">
                                                + Add to My Services
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

    <!-- ============================================== -->
    <!-- TAB 5: CATEGORY SKILLS & HOURLY RATE           -->
    <!-- ============================================== -->
    @elseif($tab === 'skills')
        <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px;">
            <h2 style="font-size: 16px; font-weight: 800; color: #0A2540; margin: 0 0 2px 0;">Specialized Categories &amp; Base Rate</h2>
            <p style="font-size: 12px; color: #64748B; margin: 0 0 16px 0;">
                Select all primary trades you specialize in to receive matched job lead offers
            </p>

            <form action="{{ route('provider.services.skills') }}" method="POST">
                @csrf
                <!-- Hourly Rate -->
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px; margin-bottom: 16px;">
                    <label style="font-size: 12.5px; font-weight: 700; color: #0A2540; display: block; margin-bottom: 4px;">
                        Standard Hourly Labor Rate (₹)
                    </label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="number" step="1" name="hourly_rate" value="{{ $user->hourly_rate ?? 300 }}" class="form-control" style="max-width: 150px; font-size: 14px; font-weight: 700; border-radius: 8px;" required>
                        <span style="font-size: 12px; color: #64748B;">/ hour (for custom inspection or extra work)</span>
                    </div>
                </div>

                <!-- Category Checkboxes -->
                <label style="font-size: 12.5px; font-weight: 700; color: #0A2540; display: block; margin-bottom: 8px;">
                    Select Your Service Categories:
                </label>
                <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 18px;">
                    @php
                        $userSkills = (array) ($user->skills ?? []);
                    @endphp
                    @foreach($categories as $category)
                        <label style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1.5px solid {{ in_array($category->slug, $userSkills) ? '#0D5CA8' : '#E2E8F0' }}; background: {{ in_array($category->slug, $userSkills) ? '#EFF6FF' : '#FFFFFF' }}; border-radius: 12px; cursor: pointer; transition: all 0.15s;">
                            <input type="checkbox" name="skills[]" value="{{ $category->slug }}" {{ in_array($category->slug, $userSkills) ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: #0D5CA8;">
                            <div style="flex: 1;">
                                <div style="font-size: 13.5px; font-weight: 700; color: #0A2540;">{{ $category->name }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $category->description ?? 'All services in '.$category->name }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; border-radius: 12px; padding: 11px; font-weight: 700; font-size: 14px;">
                    Save Category Preferences
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
