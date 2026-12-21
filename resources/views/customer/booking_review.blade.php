@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto; padding: 12px 14px 105px 14px; box-sizing: border-box;">
    <!-- Top App Navigation Header (Matching Screen 9) -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding: 4px 0;">
        <a href="javascript:history.back()" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; text-decoration: none; color: #0A2540;" title="Back">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 19px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1;">
            Rate Your Experience
        </h1>

        <div style="width: 36px;"></div> <!-- Spacer -->
    </div>

    <!-- Technician Card (Matching Screen 9) -->
    <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 16px; margin-bottom: 24px; display: flex; align-items: center; gap: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
        <img src="{{ $technicianAvatar ?? '/images/app/rakesh_review_avatar.png' }}" alt="{{ $technicianName ?? 'Rakesh Kumar' }}" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid #E2E8F0;">
        <div>
            <h3 style="font-size: 16px; font-weight: 800; color: #0A2540; margin: 0 0 2px 0;">
                {{ $technicianName ?? 'Rakesh Kumar' }}
            </h3>
            <div style="font-size: 12.5px; color: #64748B; margin-bottom: 3px;">
                {{ $serviceName ?? 'Home Cleaning' }}
            </div>
            <div style="font-size: 11.5px; color: #94A3B8; font-weight: 500;">
                <span style="color: #F5A623;">★</span> {{ $dateTime ?? '14 Oct 2026, 10:00 AM' }}
            </div>
        </div>
    </div>

    <!-- 5 Star Interactive Rating (Matching Screen 9) -->
    <div style="text-align: center; margin-bottom: 24px;">
        <div style="display: flex; justify-content: center; gap: 12px; font-size: 34px; margin-bottom: 6px;">
            <span onclick="setRating(1)" class="star-icon" style="color: #F5A623; cursor: pointer;">★</span>
            <span onclick="setRating(2)" class="star-icon" style="color: #F5A623; cursor: pointer;">★</span>
            <span onclick="setRating(3)" class="star-icon" style="color: #F5A623; cursor: pointer;">★</span>
            <span onclick="setRating(4)" class="star-icon" style="color: #F5A623; cursor: pointer;">★</span>
            <span onclick="setRating(5)" class="star-icon" style="color: #CBD5E1; cursor: pointer;">☆</span>
        </div>
        <div id="rating-sentiment" style="font-size: 14px; font-weight: 700; color: #0D5CA8;">
            Good
        </div>
    </div>

    <!-- Review Form -->
    <form action="{{ ($booking && auth()->check()) ? route('customer.bookings.review', $booking->id) : route('bookings.demo_review') }}" method="POST">
        @csrf
        <input type="hidden" name="rating" id="rating-input" value="4">

        <!-- Textarea: Tell us about your experience (Matching Screen 9) -->
        <div style="margin-bottom: 22px;">
            <label style="display: block; font-size: 14px; font-weight: 700; color: #0A2540; margin-bottom: 8px;">
                Tell us about your experience
            </label>
            <div style="background: #FFFFFF; border: 1.5px solid #E2E8F0; border-radius: 16px; padding: 12px 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                <textarea name="comment" rows="4" maxlength="500" onkeyup="document.getElementById('char-count').innerText = this.value.length + '/500'" placeholder="Write your review here..." style="width: 100%; border: none; outline: none; font-size: 13.5px; font-family: inherit; color: #1E293B; resize: none; line-height: 1.45;">Very professional and on time. Did a great job!</textarea>
                <div style="text-align: right; font-size: 11px; color: #94A3B8; font-weight: 600;" id="char-count">
                    48/500
                </div>
            </div>
        </div>

        <!-- Add Photos (Optional) (Matching Screen 9) -->
        <div style="margin-bottom: 30px;">
            <label style="display: block; font-size: 14px; font-weight: 700; color: #0A2540; margin-bottom: 10px;">
                Add Photos <span style="font-size: 12px; font-weight: 500; color: #64748B;">(Optional)</span>
            </label>
            <div style="display: flex; gap: 12px; align-items: center;">
                <!-- Thumbnail 1 -->
                <div style="width: 68px; height: 68px; border-radius: 14px; overflow: hidden; border: 1.5px solid #E2E8F0;">
                    <img src="/images/app/srv_home_clean.png" alt="Service photo" style="width: 100%; height: 100%; object-fit: cover;">
                </div>

                <!-- Thumbnail 2 -->
                <div style="width: 68px; height: 68px; border-radius: 14px; overflow: hidden; border: 1.5px solid #E2E8F0;">
                    <img src="/images/app/srv_deep_clean.png" alt="Service photo" style="width: 100%; height: 100%; object-fit: cover;">
                </div>

                <!-- Add Button Box -->
                <div onclick="alert('Photo upload dialog')" style="width: 68px; height: 68px; border-radius: 14px; border: 1.5px dashed #CBD5E1; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #94A3B8; font-size: 24px; transition: border-color 0.15s; background: #F8FAFC;">
                    +
                </div>
            </div>
        </div>

        <!-- Bottom Action: Submit Review (Matching Screen 9) -->
        <button type="submit" style="display: block; width: 100%; padding: 15px 20px; background: #F5A623; color: #0A2540; font-size: 16px; font-weight: 800; border: none; border-radius: 9999px; cursor: pointer; box-shadow: 0 4px 14px rgba(245, 166, 35, 0.35); transition: transform 0.15s;">
            Submit Review
        </button>
    </form>
</div>

<script>
function setRating(val) {
    document.getElementById('rating-input').value = val;
    var stars = document.querySelectorAll('.star-icon');
    var sentiments = ['Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
    document.getElementById('rating-sentiment').innerText = sentiments[val - 1];

    stars.forEach((s, idx) => {
        if (idx < val) {
            s.style.color = '#F5A623';
            s.innerText = '★';
        } else {
            s.style.color = '#CBD5E1';
            s.innerText = '☆';
        }
    });
}
</script>
@endsection
