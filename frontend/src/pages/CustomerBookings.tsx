import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { Booking } from '../types';

const DEFAULT_DEMO_BOOKINGS: Booking[] = [
  {
    id: 101,
    booking_reference: 'SS-BK-98214',
    service_id: 7,
    customer_id: 1,
    status: 'accepted',
    scheduled_date: new Date(Date.now() + 86400000).toISOString().split('T')[0],
    scheduled_time: '10:00:00',
    total_amount: 399,
    payment_mode: 'online',
    payment_status: 'paid',
    start_otp: '4821',
    address: 'A-302, Shree Residency, Vijay Nagar',
    city: 'Ahmedabad',
    service: {
      id: 7,
      name: 'Intense Bathroom Deep Cleaning',
      price: 399,
      image: '/images/app/srv_deep_clean.png',
      category: { name: 'Home Cleaning & Hygiene' },
    } as any,
    provider: {
      id: 3,
      name: 'Rakesh Kumar',
      phone: '+91 98765 43210',
    } as any,
  } as any,
  {
    id: 102,
    booking_reference: 'SS-BK-98102',
    service_id: 10,
    customer_id: 1,
    status: 'completed',
    scheduled_date: new Date(Date.now() - 86400000 * 3).toISOString().split('T')[0],
    scheduled_time: '14:30:00',
    total_amount: 499,
    payment_mode: 'wallet',
    payment_status: 'paid',
    address: 'A-302, Shree Residency, Vijay Nagar',
    city: 'Ahmedabad',
    service: {
      id: 10,
      name: 'AC Service & Repair',
      price: 499,
      image: '/images/app/featured_ac.png',
      category: { name: 'Appliance Repair & AC Service' },
    } as any,
    provider: {
      id: 2,
      name: 'Rajesh Verma',
      phone: '+91 98251 12345',
    } as any,
  } as any,
];

export const CustomerBookings: React.FC = () => {
  const { user } = useAuth();
  const navigate = useNavigate();

  const [activeTab, setActiveTab] = useState<'all' | 'active' | 'completed' | 'cancelled'>('all');
  const [bookings, setBookings] = useState<Booking[]>(DEFAULT_DEMO_BOOKINGS);
  const [counts, setCounts] = useState<{ all: number; active: number; completed: number; cancelled: number }>({
    all: 2,
    active: 1,
    completed: 1,
    cancelled: 0,
  });
  const [loading, setLoading] = useState<boolean>(false);

  const fetchBookings = async () => {
    try {
      const res = await apiClient.get('/bookings', {
        params: { tab: activeTab },
      });
      if (res.data.bookings?.data && res.data.bookings.data.length > 0) {
        setBookings(res.data.bookings.data);
      }
      if (res.data.counts) {
        setCounts(res.data.counts);
      }
    } catch (err) {
      console.warn('Failed to load bookings from API, fallback data remains active:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (activeTab === 'active') {
      setBookings(DEFAULT_DEMO_BOOKINGS.filter((b) => b.status === 'accepted' || b.status === 'in_progress' || b.status === 'on_the_way'));
    } else if (activeTab === 'completed') {
      setBookings(DEFAULT_DEMO_BOOKINGS.filter((b) => b.status === 'completed'));
    } else if (activeTab === 'cancelled') {
      setBookings(DEFAULT_DEMO_BOOKINGS.filter((b) => b.status === 'cancelled'));
    } else {
      setBookings(DEFAULT_DEMO_BOOKINGS);
    }
    fetchBookings();
  }, [activeTab]);

  const getServiceThumbnail = (booking: Booking): string => {
    if (booking.service?.image) {
      return booking.service.image.startsWith('http')
        ? booking.service.image
        : booking.service.image.startsWith('/')
        ? booking.service.image
        : `/${booking.service.image}`;
    }
    const name = (booking.service?.name || '').toLowerCase();
    if (name.includes('plumb')) return '/images/feat_plumbing.png';
    if (name.includes('electr')) return '/images/feat_electrical.png';
    return '/images/feat_cleaning.png';
  };

  const getStatusMeta = (status: string) => {
    switch (status) {
      case 'completed':
        return { bg: '#DCFCE7', color: '#15803D', label: 'Completed', isActive: false };
      case 'cancelled':
      case 'refunded':
        return { bg: '#FEE2E2', color: '#B91C1C', label: 'Cancelled', isActive: false };
      case 'in_progress':
        return { bg: '#FEF3C7', color: '#B45309', label: 'In Progress', isActive: true };
      case 'on_the_way':
        return { bg: '#DBEAFE', color: '#1D4ED8', label: 'On The Way', isActive: true };
      case 'accepted':
        return { bg: '#E0E7FF', color: '#4338CA', label: 'Technician Assigned', isActive: true };
      default:
        return { bg: '#EFF6FF', color: '#0D5CA8', label: 'Order Placed', isActive: true };
    }
  };

  const formatScheduledDate = (dateStr: string) => {
    try {
      const d = new Date(dateStr);
      return d.toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
      });
    } catch {
      return dateStr;
    }
  };

  return (
    <div style={{ width: '100%', maxWidth: '100%', margin: '0 auto', padding: 'calc(env(safe-area-inset-top, 36px) + 14px) 16px 120px 16px', boxSizing: 'border-box' }} className="max-w-2xl">
      {/* Compact Page Header (Matching my_bookings.blade.php) */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
        <div>
          <h1 style={{ fontSize: '20px', fontWeight: 800, color: '#0A2540', margin: '0 0 2px 0', letterSpacing: '-0.2px' }}>
            My Bookings
          </h1>
          <p style={{ fontSize: '12.5px', color: '#64748B', margin: 0 }}>
            Track appointments, assigned technicians &amp; receipts
          </p>
        </div>
        <NavLink
          to="/services"
          style={{
            padding: '7px 15px',
            borderRadius: '9999px',
            fontSize: '12px',
            fontWeight: 700,
            whiteSpace: 'nowrap',
            boxShadow: '0 2px 6px rgba(13,92,168,0.25)',
            background: '#0D5CA8',
            color: '#FFFFFF',
            textDecoration: 'none',
            display: 'inline-block',
          }}
        >
          + Book New
        </NavLink>
      </div>

      {/* Non-Wrapping Horizontal Filter Tabs with Live Badges */}
      <div
        style={{
          display: 'flex',
          gap: '8px',
          overflowX: 'auto',
          padding: '2px 0 8px 0',
          marginBottom: '14px',
          WebkitOverflowScrolling: 'touch',
          scrollbarWidth: 'none',
        }}
      >
        <button
          onClick={() => setActiveTab('all')}
          style={{
            whiteSpace: 'nowrap',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            padding: '7px 14px',
            borderRadius: '9999px',
            fontSize: '12.5px',
            border: activeTab === 'all' ? 'none' : '1.5px solid #E2E8F0',
            background: activeTab === 'all' ? '#0D5CA8' : '#FFFFFF',
            color: activeTab === 'all' ? '#FFFFFF' : '#475569',
            fontWeight: activeTab === 'all' ? 700 : 600,
            boxShadow: activeTab === 'all' ? '0 2px 8px rgba(13,92,168,0.3)' : 'none',
            cursor: 'pointer',
          }}
        >
          <span>All</span>
          <span
            style={{
              fontSize: '11px',
              padding: '1px 6px',
              borderRadius: '9999px',
              background: activeTab === 'all' ? 'rgba(255,255,255,0.25)' : '#F1F5F9',
              color: activeTab === 'all' ? '#FFFFFF' : '#475569',
            }}
          >
            {counts.all}
          </span>
        </button>

        <button
          onClick={() => setActiveTab('active')}
          style={{
            whiteSpace: 'nowrap',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            padding: '7px 14px',
            borderRadius: '9999px',
            fontSize: '12.5px',
            border: activeTab === 'active' ? 'none' : '1.5px solid #E2E8F0',
            background: activeTab === 'active' ? '#0D5CA8' : '#FFFFFF',
            color: activeTab === 'active' ? '#FFFFFF' : '#475569',
            fontWeight: activeTab === 'active' ? 700 : 600,
            boxShadow: activeTab === 'active' ? '0 2px 8px rgba(13,92,168,0.3)' : 'none',
            cursor: 'pointer',
          }}
        >
          <span
            style={{
              display: 'inline-block',
              width: '7px',
              height: '7px',
              borderRadius: '50%',
              background: activeTab === 'active' ? '#6EE7B7' : '#10B981',
            }}
          />
          <span>Upcoming / Active</span>
          <span
            style={{
              fontSize: '11px',
              padding: '1px 6px',
              borderRadius: '9999px',
              background: activeTab === 'active' ? 'rgba(255,255,255,0.25)' : '#F1F5F9',
              color: activeTab === 'active' ? '#FFFFFF' : '#475569',
            }}
          >
            {counts.active}
          </span>
        </button>

        <button
          onClick={() => setActiveTab('completed')}
          style={{
            whiteSpace: 'nowrap',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            padding: '7px 14px',
            borderRadius: '9999px',
            fontSize: '12.5px',
            border: activeTab === 'completed' ? 'none' : '1.5px solid #E2E8F0',
            background: activeTab === 'completed' ? '#0D5CA8' : '#FFFFFF',
            color: activeTab === 'completed' ? '#FFFFFF' : '#475569',
            fontWeight: activeTab === 'completed' ? 700 : 600,
            boxShadow: activeTab === 'completed' ? '0 2px 8px rgba(13,92,168,0.3)' : 'none',
            cursor: 'pointer',
          }}
        >
          <span>Past / Completed</span>
          <span
            style={{
              fontSize: '11px',
              padding: '1px 6px',
              borderRadius: '9999px',
              background: activeTab === 'completed' ? 'rgba(255,255,255,0.25)' : '#F1F5F9',
              color: activeTab === 'completed' ? '#FFFFFF' : '#475569',
            }}
          >
            {counts.completed}
          </span>
        </button>

        <button
          onClick={() => setActiveTab('cancelled')}
          style={{
            whiteSpace: 'nowrap',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            padding: '7px 14px',
            borderRadius: '9999px',
            fontSize: '12.5px',
            border: activeTab === 'cancelled' ? 'none' : '1.5px solid #E2E8F0',
            background: activeTab === 'cancelled' ? '#0D5CA8' : '#FFFFFF',
            color: activeTab === 'cancelled' ? '#FFFFFF' : '#475569',
            fontWeight: activeTab === 'cancelled' ? 700 : 600,
            boxShadow: activeTab === 'cancelled' ? '0 2px 8px rgba(13,92,168,0.3)' : 'none',
            cursor: 'pointer',
          }}
        >
          <span>Cancelled</span>
          <span
            style={{
              fontSize: '11px',
              padding: '1px 6px',
              borderRadius: '9999px',
              background: activeTab === 'cancelled' ? 'rgba(255,255,255,0.25)' : '#F1F5F9',
              color: activeTab === 'cancelled' ? '#FFFFFF' : '#475569',
            }}
          >
            {counts.cancelled}
          </span>
        </button>
      </div>

      {/* Bookings Listing Container */}
      {loading ? (
        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '30vh', gap: '10px' }}>
          <div style={{ width: '32px', height: '32px', border: '3px solid #0D5CA8', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 0.8s linear infinite' }} />
          <p style={{ fontSize: '12.5px', color: '#64748B' }}>Loading your appointments...</p>
        </div>
      ) : bookings.length === 0 ? (
        <div
          style={{
            textAlign: 'center',
            padding: '44px 20px',
            background: '#FFFFFF',
            borderRadius: '18px',
            border: '1px solid #E2E8F0',
            marginTop: '8px',
          }}
        >
          <div
            style={{
              width: '58px',
              height: '58px',
              borderRadius: '50%',
              background: '#EFF6FF',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              margin: '0 auto 14px auto',
            }}
          >
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="3" ry="3"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
          </div>
          <h3 style={{ fontSize: '17px', fontWeight: 700, color: '#0A2540', marginBottom: '6px' }}>No bookings found</h3>
          <p style={{ fontSize: '13px', color: '#64748B', margin: '0 auto 16px auto', maxWidth: '280px', lineHeight: 1.4 }}>
            {activeTab === 'active'
              ? 'You have no active or upcoming service appointments scheduled right now.'
              : activeTab === 'completed'
              ? 'You have no completed service records in your account history yet.'
              : activeTab === 'cancelled'
              ? 'No cancelled bookings found.'
              : 'You have not booked any home services yet. Browse our verified technicians!'}
          </p>
          <button
            onClick={() => navigate('/services')}
            style={{
              padding: '8px 20px',
              borderRadius: '9999px',
              fontWeight: 700,
              fontSize: '12.5px',
              background: '#0D5CA8',
              color: '#FFFFFF',
              border: 'none',
              cursor: 'pointer',
            }}
          >
            Browse All Services
          </button>
        </div>
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          {bookings.map((booking) => {
            const meta = getStatusMeta(booking.status);
            const thumb = getServiceThumbnail(booking);

            return (
              <div
                key={booking.id}
                className="booking-tap-card"
                onClick={() => navigate(`/bookings/${booking.id}`)}
                style={{
                  background: '#FFFFFF',
                  borderRadius: '18px',
                  border: '1.5px solid #E2E8F0',
                  padding: '14px 15px',
                  boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
                  cursor: 'pointer',
                  transition: 'all 0.18s ease',
                  position: 'relative',
                }}
              >
                {/* Top Metadata Row: Status Badge & Total Amount */}
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '10px' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <span
                      style={{
                        background: meta.bg,
                        color: meta.color,
                        fontSize: '11px',
                        padding: '3px 9px',
                        borderRadius: '9999px',
                        fontWeight: 700,
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '5px',
                      }}
                    >
                      {meta.isActive && (
                        <span
                          style={{
                            display: 'inline-block',
                            width: '6px',
                            height: '6px',
                            borderRadius: '50%',
                            background: meta.color,
                          }}
                        />
                      )}
                      {meta.label}
                    </span>
                    <span style={{ fontSize: '11.5px', color: '#64748B', fontWeight: 600 }}>
                      #{booking.booking_number}
                    </span>
                    {booking.service_subscription_id && (
                      <span
                        style={{
                          background: '#ECFDF5',
                          color: '#065F46',
                          border: '1px solid #A7F3D0',
                          fontSize: '10px',
                          padding: '2px 7px',
                          borderRadius: '6px',
                          fontWeight: 700,
                          display: 'inline-flex',
                          alignItems: 'center',
                          gap: '3px',
                        }}
                      >
                        🔁 Visit {booking.visit_sequence ? `#${booking.visit_sequence}` : 'Recurring'}
                      </span>
                    )}
                  </div>
                  <div style={{ fontSize: '17px', fontWeight: 800, color: '#0A2540' }}>
                    ₹{Number(booking.total_amount).toFixed(2)}
                  </div>
                </div>

                {/* Middle Content: Service Image & Title */}
                <div style={{ display: 'flex', gap: '12px', alignItems: 'flex-start', marginBottom: '10px' }}>
                  <div
                    style={{
                      width: '58px',
                      height: '58px',
                      minWidth: '58px',
                      borderRadius: '12px',
                      overflow: 'hidden',
                      background: '#F1F5F9',
                      border: '1px solid #E2E8F0',
                    }}
                  >
                    <img
                      src={thumb}
                      alt={booking.service?.name || 'Service'}
                      style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                      onError={(e) => {
                        (e.currentTarget as HTMLImageElement).src = '/images/feat_cleaning.png';
                      }}
                    />
                  </div>
                  <div style={{ flex: 1, minWidth: 0 }}>
                    <div
                      style={{
                        fontSize: '11px',
                        fontWeight: 700,
                        color: '#0D5CA8',
                        textTransform: 'uppercase',
                        letterSpacing: '0.3px',
                        marginBottom: '2px',
                      }}
                    >
                      {booking.service?.category?.name || 'Home Cleaning & Hygiene'}
                    </div>
                    <h3
                      style={{
                        fontSize: '15px',
                        fontWeight: 700,
                        color: '#0A2540',
                        margin: '0 0 4px 0',
                        lineHeight: 1.3,
                        overflow: 'hidden',
                        textOverflow: 'ellipsis',
                        whiteSpace: 'nowrap',
                      }}
                    >
                      {booking.service?.name || 'Intense Bathroom Deep Cleaning'}
                    </h3>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', color: '#64748B' }}>
                      <span>🕒 {formatScheduledDate(booking.scheduled_at)}</span>
                    </div>
                  </div>
                </div>

                {/* Live Details Pill: OTP / Technician Info */}
                {booking.start_otp && ['accepted', 'on_the_way'].includes(booking.status) ? (
                  <div
                    style={{
                      background: '#F0FDF4',
                      border: '1px solid #BBF7D0',
                      borderRadius: '10px',
                      padding: '6px 10px',
                      marginBottom: '10px',
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                    }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '11.5px', color: '#166534', fontWeight: 600 }}>
                      <span>🔒 Start OTP:</span>
                      <span style={{ fontSize: '14px', fontWeight: 800, letterSpacing: '1.5px', color: '#15803D' }}>
                        {booking.start_otp}
                      </span>
                    </div>
                    <span style={{ fontSize: '10.5px', color: '#15803D', fontWeight: 500 }}>Share at arrival</span>
                  </div>
                ) : booking.provider ? (
                  <div
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      fontSize: '12px',
                      color: '#1E293B',
                      background: '#F8FAFC',
                      border: '1px solid #E2E8F0',
                      borderRadius: '10px',
                      padding: '6px 10px',
                      marginBottom: '10px',
                    }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                      <span>👷</span>
                      <span style={{ fontWeight: 600 }}>{booking.provider.name}</span>
                      <span style={{ color: '#10B981', fontSize: '11px' }}>(Verified)</span>
                    </div>
                    <span style={{ fontSize: '11px', color: '#0D5CA8', fontWeight: 600 }}>Assigned</span>
                  </div>
                ) : null}

                {/* Bottom Action Row */}
                <div
                  style={{
                    paddingTop: '10px',
                    borderTop: '1px solid #F1F5F9',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    gap: '8px',
                  }}
                >
                  <div>
                    {booking.payment_status === 'paid' || booking.payment_status === 'successful' ? (
                      <span
                        style={{
                          background: '#F0FDF4',
                          color: '#166534',
                          border: '1px solid #BBF7D0',
                          fontSize: '11px',
                          padding: '3px 8px',
                          borderRadius: '6px',
                          fontWeight: 600,
                          display: 'inline-flex',
                          alignItems: 'center',
                          gap: '4px',
                        }}
                      >
                        ✓ Paid ({booking.payment_mode === 'cash' ? 'Cash' : 'Online'})
                      </span>
                    ) : booking.payment_mode === 'cash' ? (
                      <span
                        style={{
                          background: '#F8FAFC',
                          color: '#475569',
                          border: '1px solid #E2E8F0',
                          fontSize: '11px',
                          padding: '3px 8px',
                          borderRadius: '6px',
                          fontWeight: 600,
                          display: 'inline-flex',
                          alignItems: 'center',
                          gap: '4px',
                        }}
                      >
                        💵 Cash on Delivery
                      </span>
                    ) : (
                      <span
                        style={{
                          background: '#FEF9C3',
                          color: '#854D0E',
                          border: '1px solid #FEF08A',
                          fontSize: '11px',
                          padding: '3px 8px',
                          borderRadius: '6px',
                          fontWeight: 600,
                          display: 'inline-flex',
                          alignItems: 'center',
                          gap: '4px',
                        }}
                      >
                        ⏳ Pending Payment
                      </span>
                    )}
                  </div>

                  {/* Right Actions */}
                  <div style={{ display: 'flex', gap: '6px' }} onClick={(e) => e.stopPropagation()}>
                    {booking.payment_mode === 'online' && booking.payment_status === 'pending' && booking.status !== 'cancelled' && (
                      <button
                        onClick={() => navigate(`/checkout/${booking.id}`)}
                        style={{
                          padding: '5px 12px',
                          fontSize: '11.5px',
                          borderRadius: '9999px',
                          fontWeight: 700,
                          boxShadow: '0 2px 6px rgba(13,92,168,0.25)',
                          background: '#0D5CA8',
                          color: '#FFFFFF',
                          border: 'none',
                          cursor: 'pointer',
                        }}
                      >
                        Pay Now
                      </button>
                    )}

                    {['on_the_way', 'in_progress'].includes(booking.status) && (
                      <button
                        onClick={() => navigate(`/bookings/${booking.id}/tracking`)}
                        style={{
                          padding: '5px 12px',
                          fontSize: '11.5px',
                          borderRadius: '9999px',
                          fontWeight: 600,
                          color: '#0D5CA8',
                          background: '#EFF6FF',
                          border: '1px solid #BFDBFE',
                          cursor: 'pointer',
                        }}
                      >
                        📍 Live Track
                      </button>
                    )}

                    <NavLink
                      to={`/bookings/${booking.id}`}
                      style={{
                        padding: '5px 12px',
                        fontSize: '11.5px',
                        borderRadius: '9999px',
                        fontWeight: 600,
                        color: '#475569',
                        background: '#FFFFFF',
                        border: '1.5px solid #E2E8F0',
                        textDecoration: 'none',
                        display: 'inline-block',
                      }}
                    >
                      Details &rarr;
                    </NavLink>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
};

export default CustomerBookings;
