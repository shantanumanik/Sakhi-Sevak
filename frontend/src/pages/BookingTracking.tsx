import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate, useParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { Booking } from '../types';
import { LiveTrackingMap } from '../components/map/LiveTrackingMap';
import { BookingChatModal } from '../components/chat/BookingChatModal';
import { BookingSosModal } from '../components/safety/BookingSosModal';
import { ArrowLeft, CheckCircle2, ChevronRight, Compass, KeyRound, MessageCircle, Navigation, Phone, ShieldAlert, XCircle } from 'lucide-react';

const steps = [
  { key: 'pending', label: 'Booking Placed', desc: 'Received & finding partner' },
  { key: 'accepted', label: 'Technician Assigned', desc: 'Partner confirmed job' },
  { key: 'on_the_way', label: 'On The Way', desc: 'Technician is en route' },
  { key: 'in_progress', label: 'Service In Progress', desc: 'Job started with OTP' },
  { key: 'completed', label: 'Job Completed', desc: 'Service finished' },
];

export const BookingTracking: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const [booking, setBooking] = useState<Booking | null>(null);
  const [telematics, setTelematics] = useState<any | null>(null);
  const [technician, setTechnician] = useState<any | null>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [isChatOpen, setIsChatOpen] = useState<boolean>(false);
  const [isSosOpen, setIsSosOpen] = useState<boolean>(false);
  const navigate = useNavigate();

  const fetchBooking = async () => {
    try {
      const res = await apiClient.get(`/bookings/${id}/tracking`);
      setBooking(res.data.booking);
      setTelematics(res.data.telematics);
      setTechnician(res.data.technician);
    } catch (err) {
      console.error('Failed to load tracking info:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchBooking();
    const interval = setInterval(fetchBooking, 10000);
    return () => clearInterval(interval);
  }, [id]);

  if (loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-3">
        <div className="w-8 h-8 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
        <p className="text-xs text-slate-400">Loading tracking telemetry...</p>
      </div>
    );
  }

  if (!booking) {
    return (
      <div className="container mx-auto px-4 py-12 text-center max-w-md">
        <h2 className="text-lg font-bold text-slate-800 mb-2">Booking not found</h2>
        <button onClick={() => navigate('/customer/bookings')} className="btn-primary text-xs py-2 px-4">
          My Bookings
        </button>
      </div>
    );
  }

  const getStepIndex = (status: string) => {
    switch (status) {
      case 'pending':
      case 'offer_sent':
        return 0;
      case 'accepted':
        return 1;
      case 'on_the_way':
        return 2;
      case 'in_progress':
        return 3;
      case 'completed':
        return 4;
      default:
        return 0;
    }
  };

  const currentStepIdx = getStepIndex(booking.status);
  const isCancelled = booking.status === 'cancelled' || booking.status === 'refunded';
  const technicianName = booking.provider?.name || 'Rakesh Kumar';
  const technicianRole = booking.service?.name ? `${booking.service.name} Specialist` : 'Cleaning Professional';

  return (
    <div
      className="w-full max-w-md mx-auto px-4 pb-28 pt-safe-screen"
      style={{ paddingTop: 'calc(env(safe-area-inset-top, 36px) + 14px)' }}
    >
      {/* Top App Navigation Header (Matching Screen 8) */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px', padding: '4px 0' }}>
        <button
          onClick={() => navigate('/customer/bookings')}
          style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', width: '36px', height: '36px', background: 'none', border: 'none', color: '#0A2540', cursor: 'pointer' }}
          title="Back"
        >
          <ArrowLeft size={20} />
        </button>

        <h1 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', margin: 0, textAlign: 'center', flex: 1 }}>
          Live Tracking
        </h1>

        <span style={{ fontSize: '11px', fontWeight: 800, color: '#0D5CA8' }}>
          #{booking.booking_number}
        </span>
      </div>

      {/* Technician Card (Matching Screen 8) */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1px solid #E2E8F0',
          padding: '14px 16px',
          marginBottom: '16px',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
          <img
            src={booking.provider?.avatar || '/images/app/rakesh_avatar.png'}
            alt={technicianName}
            style={{ width: '52px', height: '52px', borderRadius: '50%', objectFit: 'cover', border: '2px solid #E2E8F0' }}
          />
          <div>
            <h3 style={{ fontSize: '15px', fontWeight: 700, color: '#0A2540', margin: '0 0 2px 0' }}>
              {technicianName}
            </h3>
            <div style={{ fontSize: '12px', color: '#64748B', marginBottom: '3px' }}>
              {technicianRole}
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '11.5px', fontWeight: 600, color: '#475569' }}>
              <span style={{ color: '#F5A623' }}>★</span> 4.8 <span style={{ color: '#94A3B8' }}>(245 reviews)</span>
            </div>
          </div>
        </div>

        {/* Call & Chat Action Icons (Matching Screen 8) */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <a
            href={`tel:${booking.provider?.phone || '+919876543210'}`}
            style={{
              width: '38px',
              height: '38px',
              borderRadius: '50%',
              background: '#F0F7FF',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#0D5CA8',
              textDecoration: 'none',
            }}
            title="Call"
          >
            <Phone size={17} />
          </a>
          <button
            onClick={() => setIsChatOpen(true)}
            style={{
              width: '38px',
              height: '38px',
              borderRadius: '50%',
              background: '#F0F7FF',
              border: 'none',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#0D5CA8',
              cursor: 'pointer',
            }}
            title="Chat with Technician"
          >
            <MessageCircle size={17} />
          </button>
          <button
            onClick={() => setIsSosOpen(true)}
            style={{
              width: '38px',
              height: '38px',
              borderRadius: '50%',
              background: '#FEF2F2',
              border: '1.5px solid #FECACA',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#DC2626',
              cursor: 'pointer',
            }}
            title="Safety SOS"
          >
            <ShieldAlert size={17} />
          </button>
        </div>
      </div>

      {/* Live Interactive Map with Real-time GPS & Telematics (100% Free OpenStreetMap) */}
      <div style={{ marginBottom: '16px' }}>
        <LiveTrackingMap
          customerLat={Number(telematics?.customer_lat || booking.latitude || 23.0225)}
          customerLng={Number(telematics?.customer_lng || booking.longitude || 72.5714)}
          technicianLat={Number(telematics?.technician_lat || 23.0305)}
          technicianLng={Number(telematics?.technician_lng || 72.5178)}
          routeCoordinates={telematics?.route_coordinates || []}
          technicianName={technicianName}
          customerAddress={`${booking.address}, ${booking.city}`}
          distanceKm={telematics?.distance_km}
          distanceTravelledKm={telematics?.distance_travelled_km}
          etaMinutes={telematics?.eta_minutes}
          isEnRoute={booking.status === 'on_the_way'}
        />
      </div>

      {/* Start OTP Security Card */}
      {!isCancelled && booking.status !== 'completed' && booking.start_otp && (
        <div className="bg-gradient-to-r from-blue-600 to-indigo-700 text-white rounded-3xl p-5 shadow-lg mb-4 flex items-center justify-between">
          <div>
            <div className="flex items-center gap-1.5 text-xs font-bold text-blue-200 mb-1">
              <KeyRound size={14} className="text-amber-400" />
              <span>Job Start OTP</span>
            </div>
            <p className="text-[11px] text-blue-100 max-w-[200px]">
              Share this 4-digit code with your technician upon arrival
            </p>
          </div>
          <div className="bg-white/20 backdrop-blur-md px-4 py-2 rounded-2xl border border-white/30 text-center">
            <span className="font-mono text-2xl font-black tracking-widest text-white">
              {booking.start_otp}
            </span>
          </div>
        </div>
      )}

      {/* Cancelled Banner */}
      {isCancelled && (
        <div className="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-4 text-xs font-bold mb-4 flex items-center gap-2">
          <XCircle size={18} />
          <span>This booking has been cancelled ({booking.cancellation_reason || 'By customer'})</span>
        </div>
      )}

      {/* Job Progression Stepper */}
      <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm mb-4">
        <h2 className="text-sm font-black text-[#0A2540] mb-4">Job Progression</h2>
        <div>
          {steps.map((st, idx) => {
            const isDone = !isCancelled && idx <= currentStepIdx;
            const isCurrent = !isCancelled && idx === currentStepIdx;
            const isLast = idx === steps.length - 1;

            return (
              <div key={st.key} className="flex items-start gap-3.5">
                <div className="flex flex-col items-center">
                  <div
                    className={`w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 mt-0.5 transition-all ${
                      isDone
                        ? 'bg-[#0D5CA8] border-[#0D5CA8] ring-4 ring-blue-100'
                        : 'bg-white border-slate-300'
                    }`}
                  />
                  {!isLast && (
                    <div
                      className={`w-0.5 my-1.5 flex-1 min-h-[30px] ${
                        idx < currentStepIdx ? 'bg-[#0D5CA8]' : 'bg-slate-200'
                      }`}
                    />
                  )}
                </div>

                <div className={`flex-1 ${!isLast ? 'pb-3' : 'pb-0'}`}>
                  <div className="flex items-center justify-between">
                    <span
                      className={`text-xs font-bold ${
                        isCurrent ? 'text-[#0D5CA8]' : isDone ? 'text-slate-800' : 'text-slate-400'
                      }`}
                    >
                      {st.label}
                    </span>
                    {isDone && <CheckCircle2 size={14} className="text-[#10B981]" />}
                  </div>
                  <span className="text-[11px] text-slate-400 block mt-0.5">{st.desc}</span>
                </div>
              </div>
            );
          })}
        </div>
      </div>

      {/* Service Details Row Card (Matching Screen 8) */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '16px',
          border: '1px solid #E2E8F0',
          padding: '14px 16px',
          marginBottom: '16px',
        }}
      >
        <div style={{ fontSize: '11px', fontWeight: 700, color: '#0A2540', textTransform: 'uppercase', letterSpacing: '0.3px', marginBottom: '8px' }}>
          Service Details
        </div>
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <img
              src="/images/app/srv_home_clean.png"
              alt={booking.service?.name || 'Service'}
              style={{ width: '44px', height: '44px', borderRadius: '10px', objectFit: 'cover' }}
            />
            <div>
              <div style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540' }}>
                {booking.service?.name || 'Home Service'} &bull; &#8377;{booking.total_amount}
              </div>
              <div style={{ fontSize: '11.5px', color: '#64748B' }}>
                Started at {new Date(booking.scheduled_at).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })}
              </div>
            </div>
          </div>
          <ChevronRight size={18} className="text-slate-300" />
        </div>
      </div>

      {/* Bottom Action: Rate Experience / Complete */}
      <NavLink
        to={`/bookings/${booking.id}/review`}
        style={{
          display: 'block',
          width: '100%',
          padding: '14px 20px',
          background: '#0D5CA8',
          color: '#FFFFFF',
          fontSize: '14px',
          fontWeight: 700,
          textAlign: 'center',
          textDecoration: 'none',
          borderRadius: '9999px',
          boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
          boxSizing: 'border-box',
        }}
      >
        Complete Service &amp; Rate Experience &rarr;
      </NavLink>

      <BookingChatModal
        isOpen={isChatOpen}
        onClose={() => setIsChatOpen(false)}
        bookingId={booking.id}
        bookingNumber={booking.booking_number}
        partnerName={technicianName}
        partnerAvatar={booking.provider?.avatar}
        partnerPhone={booking.provider?.phone}
      />

      <BookingSosModal
        isOpen={isSosOpen}
        onClose={() => setIsSosOpen(false)}
        bookingId={booking.id}
        bookingNumber={booking.booking_number}
        userRole="customer"
      />
    </div>
  );
};