import React, { useEffect, useState } from 'react';
import { NavLink, useParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { Booking } from '../types';
import { Check, MapPin } from 'lucide-react';

export const BookingConfirmed: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const [booking, setBooking] = useState<Booking | null>(null);
  const [, setLoading] = useState<boolean>(true);

  useEffect(() => {
    const fetchBooking = async () => {
      try {
        const res = await apiClient.get(`/bookings/${id}`);
        setBooking(res.data.booking);
      } catch (err) {
        console.error('Failed to load booking:', err);
      } finally {
        setLoading(false);
      }
    };

    fetchBooking();
  }, [id]);

  const serviceName = booking?.service?.name || 'Home Cleaning';
  const bookingNumber = booking?.booking_number || `#SS123456`;
  const address = booking?.address || 'A-302, Shree Residency, Vijay Nagar, Ahmedabad - 380015';
  const scheduledTime = booking?.scheduled_at
    ? new Date(booking.scheduled_at).toLocaleDateString('en-IN', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      })
    : '14 Oct 2026, 10:00 AM';

  return (
    <div className="w-full max-w-md mx-auto px-4 pt-[calc(env(safe-area-inset-top,12px)+16px)] pb-24 text-center">
      {/* Green Circle Check Badge with Confetti Particles (Matching 7_booking_confirmed.png) */}
      <div style={{ position: 'relative', width: '90px', height: '90px', margin: '0 auto 16px auto' }}>
        <div
          style={{
            width: '90px',
            height: '90px',
            borderRadius: '50%',
            background: '#22C55E',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            color: '#FFFFFF',
            boxShadow: '0 8px 24px rgba(34, 197, 94, 0.35)',
          }}
          className="animate-bounce"
        >
          <Check size={48} strokeWidth={3} />
        </div>
      </div>

      <h1 style={{ fontSize: '22px', fontWeight: 800, color: '#0A2540', margin: '0 0 6px 0' }}>
        Booking Confirmed!
      </h1>
      <p style={{ fontSize: '13px', color: '#64748B', margin: '0 0 24px 0' }}>
        Your service has been booked successfully.
      </p>

      {/* Booking Card (Matching 7_booking_confirmed.png) */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '20px',
          border: '1px solid #E2E8F0',
          padding: '18px 16px',
          boxShadow: '0 4px 14px rgba(0,0,0,0.03)',
          textAlign: 'left',
          marginBottom: '24px',
        }}
      >
        {/* Service Top Row */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '14px', marginBottom: '14px' }}>
          <img
            src="/images/app/confirmed_clean_thumb.png"
            alt={serviceName}
            style={{ width: '56px', height: '56px', borderRadius: '12px', objectFit: 'cover' }}
          />
          <div>
            <h3 style={{ fontSize: '15px', fontWeight: 700, color: '#0A2540', margin: '0 0 3px 0' }}>
              {serviceName}
            </h3>
            <div style={{ fontSize: '12px', color: '#64748B', fontWeight: 600 }}>
              2 hrs &bull; &#8377;{booking?.total_amount || 499}
            </div>
            <div style={{ fontSize: '11.5px', color: '#94A3B8', marginTop: '2px' }}>
              {scheduledTime}
            </div>
          </div>
        </div>

        {/* Service Address */}
        <div style={{ borderTop: '1px solid #F1F5F9', paddingTop: '12px', marginBottom: '12px' }}>
          <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px' }}>
            <MapPin size={16} className="text-[#0D5CA8] shrink-0 mt-0.5" />
            <div>
              <div style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '2px' }}>Service Address</div>
              <div style={{ fontSize: '12px', color: '#64748B', lineHeight: 1.4 }}>{address}</div>
            </div>
          </div>
        </div>

        {/* Booking ID Footer */}
        <div style={{ borderTop: '1px solid #F1F5F9', paddingTop: '12px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <span style={{ fontSize: '12px', color: '#64748B', fontWeight: 600 }}>Booking ID</span>
          <span style={{ fontSize: '13px', fontWeight: 800, color: '#0A2540' }}>{bookingNumber}</span>
        </div>
      </div>

      {/* Buttons (Matching 7_booking_confirmed.png) */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
        <NavLink
          to={`/bookings/${id}/tracking`}
          style={{
            display: 'block',
            width: '100%',
            padding: '14px',
            background: '#F5A623',
            color: '#0A2540',
            fontSize: '15px',
            fontWeight: 800,
            borderRadius: '9999px',
            textDecoration: 'none',
            boxShadow: '0 4px 14px rgba(245, 166, 35, 0.35)',
            boxSizing: 'border-box',
          }}
        >
          Track Booking
        </NavLink>

        <NavLink
          to="/customer/bookings"
          style={{
            display: 'block',
            width: '100%',
            padding: '13px',
            background: '#FFFFFF',
            color: '#0D5CA8',
            fontSize: '15px',
            fontWeight: 700,
            borderRadius: '9999px',
            border: '1.5px solid #0D5CA8',
            textDecoration: 'none',
            boxSizing: 'border-box',
          }}
        >
          View My Bookings
        </NavLink>
      </div>
    </div>
  );
};