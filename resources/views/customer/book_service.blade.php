@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto; padding: 12px 14px 105px 14px; box-sizing: border-box;">
    <!-- Top App Navigation Header (Matching Screen 5) -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding: 4px 0;">
        <a href="{{ route('services') }}" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; text-decoration: none; color: #0A2540;" title="Back">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 19px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1;">
            {{ $service->name ?? 'Home Cleaning' }}
        </h1>

        <div style="width: 36px;"></div> <!-- Spacer -->
    </div>

    <!-- Hero Image with Floating Rating & Price Pill (Matching Screen 5) -->
    <div style="position: relative; width: 100%; border-radius: 20px; overflow: hidden; margin-bottom: 22px; box-shadow: 0 4px 16px rgba(0,0,0,0.06);">
        <img src="/images/app/book_hero.png" alt="{{ $service->name ?? 'Home Cleaning' }}" style="width: 100%; height: 210px; object-fit: cover; display: block;">
        
        <!-- Floating Rating & Price Badge on top right -->
        <div style="position: absolute; top: 12px; right: 12px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(8px); padding: 6px 14px; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: right;">
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 11.5px; font-weight: 700; color: #1E293B;">
                <span style="color: #F5A623;">★</span> 4.7 <span style="font-weight: 500; color: #64748B;">(1.2k reviews)</span>
            </div>
            <div style="font-size: 13.5px; font-weight: 800; color: #0D5CA8; margin-top: 2px;">
                &#8377;{{ number_format($totalAmount ?? 499, 0) }} <span style="font-size: 11px; font-weight: 500; color: #64748B;">onwards</span>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div style="background: #FEF2F2; border: 1.5px solid #FCA5A5; color: #991B1B; padding: 12px 16px; border-radius: 14px; margin-bottom: 18px; font-size: 13px;">
            <div style="font-weight: 700; margin-bottom: 4px;">⚠️ Please check the following:</div>
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('customer.book.store') }}" method="POST" id="booking-form">
        @csrf
        <input type="hidden" name="service_id" value="{{ $service->id }}">
        <input type="hidden" name="payment_mode" value="online">
        <input type="hidden" name="scheduled_date" id="selected-date-input" value="{{ old('scheduled_date', $bookingDraft['scheduled_date'] ?? now()->addDay()->format('Y-m-d')) }}">
        <input type="hidden" name="scheduled_time" id="selected-time-input" value="{{ old('scheduled_time', $bookingDraft['scheduled_time'] ?? '10:00:00') }}">
        <input type="hidden" name="city" value="{{ old('city', $bookingDraft['city'] ?? (!empty($user->city) ? $user->city : 'Ahmedabad')) }}">
        <input type="hidden" name="state" value="{{ old('state', $bookingDraft['state'] ?? (!empty($user->state) ? $user->state : 'Gujarat')) }}">
        <input type="hidden" name="pincode" value="{{ old('pincode', $bookingDraft['pincode'] ?? (!empty($user->pincode) ? $user->pincode : '380015')) }}">

        <!-- 1. Select Date (Calendar Grid Matching Screen 5) -->
        <div style="margin-bottom: 22px;">
            <h3 style="font-size: 15.5px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Select Date</h3>
            
            <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                <!-- Month Navigator -->
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <button type="button" style="background: none; border: none; font-size: 16px; color: #0A2540; cursor: pointer; padding: 4px 8px;">&lsaquo;</button>
                    <span style="font-size: 14.5px; font-weight: 700; color: #0A2540;">{{ now()->format('F Y') }}</span>
                    <button type="button" style="background: none; border: none; font-size: 16px; color: #0A2540; cursor: pointer; padding: 4px 8px;">&rsaquo;</button>
                </div>

                <!-- Days of week -->
                <div style="display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 11px; font-weight: 600; color: #94A3B8; margin-bottom: 8px;">
                    <div>Sun</div>
                    <div>Mon</div>
                    <div>Tue</div>
                    <div>Wed</div>
                    <div>Thu</div>
                    <div>Fri</div>
                    <div>Sat</div>
                </div>

                <!-- Calendar Days Grid (Matching Screen 5) -->
                @php
                    $cur = now();
                    $y = $cur->year;
                    $m = $cur->month;
                    $firstDay = $cur->copy()->startOfMonth();
                    $daysInMonth = $cur->copy()->endOfMonth()->day;
                    $blankPrefix = $firstDay->dayOfWeek; // 0 for Sun
                    $todayDay = $cur->day;
                    $selDate = old('scheduled_date', $bookingDraft['scheduled_date'] ?? $cur->copy()->addDay()->format('Y-m-d'));
                    $selTime = old('scheduled_time', $bookingDraft['scheduled_time'] ?? '10:00:00');
                @endphp

                <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px 2px; text-align: center;">
                    @for($i = 0; $i < $blankPrefix; $i++)
                        <div style="height: 34px;"></div>
                    @endfor

                    @for($d = 1; $d <= $daysInMonth; $d++)
                        @php
                            $dStr = sprintf('%04d-%02d-%02d', $y, $m, $d);
                            $isPast = ($d < $todayDay);
                            $isActive = ($dStr === $selDate);
                        @endphp
                        @if($isPast)
                            <div class="cal-day disabled" style="display: flex; align-items: center; justify-content: center; height: 34px; border-radius: 50%; font-size: 13px; font-weight: 500; color: #CBD5E1; cursor: not-allowed; pointer-events: none;">
                                {{ $d }}
                            </div>
                        @else
                            <div onclick="selectDate(this, '{{ $dStr }}')" class="cal-day {{ $isActive ? 'active' : '' }}" style="display: flex; align-items: center; justify-content: center; height: 34px; border-radius: 50%; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.15s; {{ $isActive ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700;' : 'color: #334155;' }}">
                                {{ $d }}
                            </div>
                        @endif
                    @endfor
                </div>
            </div>
        </div>

        <!-- 2. Available Time Slots (Matching Screen 5) -->
        <div style="margin-bottom: 22px;">
            <h3 style="font-size: 15.5px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Available Time Slots</h3>
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                @php
                    $slots = [
                        ['t' => '09:00:00', 'l' => '09:00 AM'],
                        ['t' => '10:00:00', 'l' => '10:00 AM'],
                        ['t' => '11:00:00', 'l' => '11:00 AM'],
                        ['t' => '12:00:00', 'l' => '12:00 PM'],
                        ['t' => '14:00:00', 'l' => '02:00 PM'],
                        ['t' => '16:00:00', 'l' => '04:00 PM'],
                    ];
                @endphp

                @foreach($slots as $slot)
                    @php $isSlotActive = ($slot['t'] === $selTime); @endphp
                    <div onclick="selectSlot(this, '{{ $slot['t'] }}')" class="slot-pill {{ $isSlotActive ? 'active' : '' }}" style="text-align: center; padding: 10px 4px; border-radius: 9999px; font-size: 12.5px; font-weight: 600; cursor: pointer; transition: all 0.15s; {{ $isSlotActive ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700;' : 'background: #FFFFFF; color: #475569; border: 1.5px solid #E2E8F0;' }}">
                        {{ $slot['l'] }}
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 3. Address (Matching Screen 5) -->
        <div style="margin-bottom: 28px;">
            <h3 style="font-size: 15.5px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Address</h3>
            
            <div style="position: relative; display: flex; align-items: center; background: #FFFFFF; border: 1.5px solid #E2E8F0; border-radius: 16px; padding: 12px 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                <span style="font-size: 16px; color: #0D5CA8; margin-right: 10px;">📍</span>
                <input type="text" name="address" value="{{ old('address', $bookingDraft['address'] ?? ($user->address ?? 'A-302, Shree Residency, Vijay Nagar, Ahmedabad - 380015')) }}" placeholder="Enter your address" required style="width: 100%; border: none; outline: none; font-size: 13.5px; font-family: inherit; color: #1E293B; font-weight: 500;">
            </div>
        </div>

        <!-- Bottom Action: Continue (Full width yellow pill button matching Screen 5) -->
        <button type="submit" style="display: block; width: 100%; padding: 15px 20px; background: #F5A623; color: #0A2540; font-size: 16px; font-weight: 800; border: none; border-radius: 9999px; cursor: pointer; box-shadow: 0 4px 14px rgba(245, 166, 35, 0.35); transition: transform 0.15s;">
            Continue
        </button>
    </form>
</div>

<script>
    function selectDate(el, dateVal) {
        document.querySelectorAll('.cal-day:not(.disabled)').forEach(d => {
            d.style.background = 'transparent';
            d.style.color = '#334155';
            d.style.fontWeight = '600';
        });
        el.style.background = '#0D5CA8';
        el.style.color = '#FFFFFF';
        el.style.fontWeight = '700';
        document.getElementById('selected-date-input').value = dateVal;
    }

    function selectSlot(el, timeVal) {
        document.querySelectorAll('.slot-pill').forEach(s => {
            s.style.background = '#FFFFFF';
            s.style.color = '#475569';
            s.style.border = '1.5px solid #E2E8F0';
            s.style.fontWeight = '600';
        });
        el.style.background = '#0D5CA8';
        el.style.color = '#FFFFFF';
        el.style.border = 'none';
        el.style.fontWeight = '700';
        document.getElementById('selected-time-input').value = timeVal;
    }
</script>
@endsection
