import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { Booking } from '../types';
import { BookingChatModal } from '../components/chat/BookingChatModal';
import { BookingRescheduleModal } from '../components/booking/BookingRescheduleModal';
import { BeforeAfterPhotoGallery } from '../components/booking/BeforeAfterPhotoGallery';
import { BookingSosModal } from '../components/safety/BookingSosModal';

export const BookingDetails: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();

  const [booking, setBooking] = useState<Booking | null>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [cancelReason, setCancelReason] = useState<string>('');
  const [cancelling, setCancelling] = useState<boolean>(false);
  const [reviewRating, setReviewRating] = useState<number>(5);
  const [reviewComment, setReviewComment] = useState<string>('');
  const [submittingReview, setSubmittingReview] = useState<boolean>(false);
  const [respondingAddonId, setRespondingAddonId] = useState<number | null>(null);
  const [showWarrantyModal, setShowWarrantyModal] = useState<boolean>(false);
  const [revisitReason, setRevisitReason] = useState<string>('');
  const [claimingWarranty, setClaimingWarranty] = useState<boolean>(false);

  // Masked Privacy Call State
  const [showCallModal, setShowCallModal] = useState<boolean>(false);
  const [callSession, setCallSession] = useState<any | null>(null);
  const [calling, setCalling] = useState<boolean>(false);
  const [isChatOpen, setIsChatOpen] = useState<boolean>(false);
  const [showRescheduleModal, setShowRescheduleModal] = useState<boolean>(false);
  const [showSosModal, setShowSosModal] = useState<boolean>(false);

  // GST Invoice State
  const [showInvoiceModal, setShowInvoiceModal] = useState<boolean>(false);
  const [invoiceData, setInvoiceData] = useState<any | null>(null);
  const [loadingInvoice, setLoadingInvoice] = useState<boolean>(false);

  const handleInitiateCall = async () => {
    setCalling(true);
    try {
      const res = await apiClient.post(`/bookings/${id}/call`);
      setCallSession(res.data);
      setShowCallModal(true);
    } catch (err: any) {
      alert(err.response?.data?.message || 'Could not initiate secure call.');
    } finally {
      setCalling(false);
    }
  };

  const handleEndCall = async () => {
    if (callSession?.call_session_id) {
      try {
        await apiClient.post(`/bookings/${id}/call-end`, {
          call_session_id: callSession.call_session_id,
          duration_seconds: 30,
        });
      } catch (e) {
        // quiet
      }
    }
    setShowCallModal(false);
    setCallSession(null);
  };

  const handleOpenInvoice = async () => {
    setShowInvoiceModal(true);
    setLoadingInvoice(true);
    try {
      const res = await apiClient.get(`/bookings/${id}/invoice`);
      setInvoiceData(res.data.invoice);
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to generate tax invoice.');
      setShowInvoiceModal(false);
    } finally {
      setLoadingInvoice(false);
    }
  };

  const handleClaimWarranty = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!revisitReason.trim()) {
      alert('Please enter the reason for the warranty revisit.');
      return;
    }
    setClaimingWarranty(true);
    try {
      const res = await apiClient.post(`/bookings/${id}/claim-warranty`, {
        revisit_reason: revisitReason,
      });
      alert(res.data.message || 'Free warranty revisit booking created!');
      setShowWarrantyModal(false);
      setRevisitReason('');
      await fetchBooking();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to claim warranty.');
    } finally {
      setClaimingWarranty(false);
    }
  };

  const handleRespondAddon = async (addonId: number, action: 'approve' | 'reject') => {
    setRespondingAddonId(addonId);
    try {
      await apiClient.post(`/bookings/${id}/addons/${addonId}/respond`, {
        action,
        rejection_reason: action === 'reject' ? 'Declined by customer' : undefined,
      });
      await fetchBooking();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to update addon status.');
    } finally {
      setRespondingAddonId(null);
    }
  };

  const fetchBooking = async () => {
    try {
      const res = await apiClient.get(`/bookings/${id}`);
      setBooking(res.data.booking);
    } catch (err) {
      console.error('Failed to load booking details:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (id) {
      fetchBooking();
    }
  }, [id]);

  const handleCancel = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!window.confirm('Are you sure you want to cancel this booking?')) return;
    setCancelling(true);
    try {
      await apiClient.post(`/bookings/${id}/cancel`, {
        reason: cancelReason || 'Cancelled by customer',
      });
      await fetchBooking();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to cancel booking.');
    } finally {
      setCancelling(false);
    }
  };

  const handleReview = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmittingReview(true);
    try {
      await apiClient.post(`/bookings/${id}/review`, {
        rating: reviewRating,
        comment: reviewComment,
      });
      await fetchBooking();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to submit review.');
    } finally {
      setSubmittingReview(false);
    }
  };

  if (loading) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '60vh', gap: '10px' }}>
        <div style={{ width: '32px', height: '32px', border: '3px solid #0D5CA8', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 0.8s linear infinite' }} />
        <p style={{ fontSize: '13px', color: '#64748B' }}>Loading appointment details...</p>
      </div>
    );
  }

  if (!booking) {
    return (
      <div style={{ textAlign: 'center', padding: '60px 20px', maxWidth: '360px', margin: '0 auto' }}>
        <h2 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', marginBottom: '8px' }}>Booking Not Found</h2>
        <p style={{ fontSize: '13px', color: '#64748B', marginBottom: '16px' }}>The appointment record could not be loaded.</p>
        <button
          onClick={() => navigate('/customer/bookings')}
          style={{ padding: '8px 20px', borderRadius: '9999px', background: '#0D5CA8', color: '#FFFFFF', border: 'none', fontWeight: 700, cursor: 'pointer' }}
        >
          Back to My Bookings
        </button>
      </div>
    );
  }

  const isCompleted = booking.status === 'completed';
  const isCancelled = ['cancelled', 'refunded'].includes(booking.status);
  const isInProgress = booking.status === 'in_progress';
  const isOnTheWay = booking.status === 'on_the_way';

  let currentStep = 1;
  if (isCompleted) {
    currentStep = 5;
  } else if (isInProgress) {
    currentStep = 4;
  } else if (isOnTheWay) {
    currentStep = 3;
  } else if (booking.status === 'accepted') {
    currentStep = 2;
  }

  const fillPercent = (currentStep - 1) * 25;

  let serviceImg = '/images/feat_cleaning.png';
  if (booking.service?.image) {
    serviceImg = booking.service.image.startsWith('http')
      ? booking.service.image
      : booking.service.image.startsWith('/')
      ? booking.service.image
      : `/${booking.service.image}`;
  } else if ((booking.service?.name || '').toLowerCase().includes('plumb')) {
    serviceImg = '/images/feat_plumbing.png';
  } else if ((booking.service?.name || '').toLowerCase().includes('electr')) {
    serviceImg = '/images/feat_electrical.png';
  }

  const formatDate = (dateStr?: string) => {
    if (!dateStr) return '';
    try {
      const d = new Date(dateStr);
      return d.toLocaleDateString('en-GB', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
      });
    } catch {
      return dateStr;
    }
  };

  const formatTime = (dateStr?: string) => {
    if (!dateStr) return '';
    try {
      const d = new Date(dateStr);
      return d.toLocaleTimeString('en-IN', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
      });
    } catch {
      return dateStr;
    }
  };

  return (
    <div
      style={{
        width: '100%',
        maxWidth: '100%',
        margin: '0 auto',
        padding: 'calc(env(safe-area-inset-top, 36px) + 12px) 16px 120px 16px',
        boxSizing: 'border-box',
      }}
      className="max-w-2xl"
    >
      {/* Top Navigation Header */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px', padding: '2px 0' }}>
        <button
          onClick={() => navigate('/customer/bookings')}
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            color: '#0D5CA8',
            background: 'transparent',
            border: 'none',
            fontSize: '13.5px',
            fontWeight: 700,
            cursor: 'pointer',
          }}
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <polyline points="15 18 9 12 15 6"></polyline>
          </svg>
          <span>My Bookings</span>
        </button>
        <button
          onClick={() => navigate('/help-support')}
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: '4px',
            color: '#64748B',
            background: '#F1F5F9',
            padding: '4px 12px',
            borderRadius: '9999px',
            border: 'none',
            fontSize: '12px',
            fontWeight: 600,
            cursor: 'pointer',
          }}
        >
          <span>💬 Need Help?</span>
        </button>
      </div>

      {/* Service Header Card */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1.5px solid #E2E8F0',
          padding: '16px',
          marginBottom: '12px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <div style={{ display: 'flex', gap: '14px', alignItems: 'flex-start' }}>
          <div
            style={{
              width: '64px',
              height: '64px',
              minWidth: '64px',
              borderRadius: '14px',
              overflow: 'hidden',
              background: '#F1F5F9',
              border: '1px solid #E2E8F0',
            }}
          >
            <img
              src={serviceImg}
              alt={booking.service?.name || 'Service'}
              style={{ width: '100%', height: '100%', objectFit: 'cover' }}
              onError={(e) => {
                (e.currentTarget as HTMLImageElement).src = '/images/feat_cleaning.png';
              }}
            />
          </div>
          <div style={{ flex: 1, minWidth: 0 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '8px' }}>
              <div>
                <span style={{ fontSize: '11px', fontWeight: 700, color: '#0D5CA8', textTransform: 'uppercase', letterSpacing: '0.3px' }}>
                  {booking.service?.category?.name || 'Home Service'}
                </span>
                <h1 style={{ fontSize: '17px', fontWeight: 800, color: '#0A2540', margin: '2px 0 4px 0', lineHeight: 1.25 }}>
                  {booking.service?.name || 'Intense Bathroom Deep Cleaning'}
                </h1>
              </div>
              <div style={{ fontSize: '19px', fontWeight: 800, color: '#0A2540', whiteSpace: 'nowrap' }}>
                ₹{Number(booking.total_amount).toFixed(2)}
              </div>
            </div>
            <div style={{ fontSize: '12px', color: '#64748B', display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
              <span>Booking <strong style={{ color: '#0A2540' }}>#{booking.booking_number}</strong></span>
              {booking.service_subscription_id && (
                <span
                  style={{
                    background: '#ECFDF5',
                    color: '#065F46',
                    border: '1px solid #A7F3D0',
                    fontSize: '10.5px',
                    padding: '2px 8px',
                    borderRadius: '6px',
                    fontWeight: 700,
                  }}
                >
                  🔁 Recurring Visit {booking.visit_sequence ? `#${booking.visit_sequence}` : 'Active'}
                </span>
              )}
            </div>
          </div>
        </div>

        {/* Pending Payment Banner inside Header if applicable */}
        {booking.payment_mode === 'online' && booking.payment_status === 'pending' && !isCancelled && (
          <div
            style={{
              marginTop: '14px',
              padding: '10px 12px',
              background: '#FEF3C7',
              border: '1px solid #FDE68A',
              borderRadius: '12px',
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              gap: '10px',
            }}
          >
            <div style={{ fontSize: '12px', color: '#92400E', fontWeight: 600 }}>
              ⚠️ Payment pending for this booking.
            </div>
            <button
              onClick={() => navigate(`/checkout/${booking.id}`)}
              style={{
                padding: '6px 14px',
                fontSize: '12px',
                borderRadius: '9999px',
                fontWeight: 700,
                whiteSpace: 'nowrap',
                boxShadow: '0 2px 6px rgba(13,92,168,0.25)',
                background: '#0D5CA8',
                color: '#FFFFFF',
                border: 'none',
                cursor: 'pointer',
              }}
            >
              Pay ₹{Number(booking.total_amount).toFixed(2)}
            </button>
          </div>
        )}

        {/* Multi-Item Cart Service Items Breakdown (if more than 1 item) */}
        {booking.items && booking.items.length > 1 && (
          <div style={{ marginTop: '14px', paddingTop: '12px', borderTop: '1px solid #F1F5F9' }}>
            <div style={{ fontSize: '12px', fontWeight: 700, color: '#475569', marginBottom: '8px' }}>
              Included Package Items ({booking.items.length})
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
              {booking.items.map((item) => (
                <div key={item.id} style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', color: '#0A2540' }}>
                  <span>
                    {item.service?.name || 'Service Item'} <strong style={{ color: '#0D5CA8' }}>× {item.quantity}</strong>
                  </span>
                  <span style={{ fontWeight: 600 }}>₹{Number(item.subtotal).toFixed(2)}</span>
                </div>
              ))}
            </div>
          </div>
        )}
      </div>

      {/* Pending Doorstep Scope Expansion Add-on Requests */}
      {booking.addons && booking.addons.filter((a) => a.status === 'pending_approval').length > 0 && (
        <div
          style={{
            background: '#FFFBEB',
            borderRadius: '18px',
            border: '2px solid #F59E0B',
            padding: '16px',
            marginBottom: '12px',
            boxShadow: '0 4px 12px rgba(245, 158, 11, 0.15)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
            <span style={{ fontSize: '18px' }}>⚠️</span>
            <div>
              <div style={{ fontSize: '13px', fontWeight: 800, color: '#92400E', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                Extra Scope Approval Required
              </div>
              <div style={{ fontSize: '12px', color: '#78350F' }}>
                Technician requested additional parts or labour to complete this job.
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', marginTop: '10px' }}>
            {booking.addons
              .filter((a) => a.status === 'pending_approval')
              .map((addon) => (
                <div
                  key={addon.id}
                  style={{
                    background: '#FFFFFF',
                    borderRadius: '14px',
                    padding: '12px',
                    border: '1px solid #FDE68A',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '8px' }}>
                    <div>
                      <div style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540' }}>{addon.title}</div>
                      <div style={{ fontSize: '11px', color: '#64748B', marginTop: '2px' }}>
                        Type: <span style={{ textTransform: 'capitalize', fontWeight: 600 }}>{addon.type.replace(/_/g, ' ')}</span>
                      </div>
                      {addon.notes && (
                        <div style={{ fontSize: '12px', color: '#475569', marginTop: '4px', fontStyle: 'italic' }}>
                          "{addon.notes}"
                        </div>
                      )}
                    </div>
                    <div style={{ fontSize: '16px', fontWeight: 800, color: '#0D5CA8', whiteSpace: 'nowrap' }}>
                      ₹{Number(addon.amount).toFixed(2)}
                    </div>
                  </div>

                  <div style={{ display: 'flex', gap: '8px', marginTop: '12px' }}>
                    <button
                      onClick={() => handleRespondAddon(addon.id, 'approve')}
                      disabled={respondingAddonId === addon.id}
                      style={{
                        flex: 1,
                        padding: '9px',
                        borderRadius: '10px',
                        background: '#15803D',
                        color: '#FFFFFF',
                        border: 'none',
                        fontWeight: 700,
                        fontSize: '12.5px',
                        cursor: 'pointer',
                      }}
                    >
                      {respondingAddonId === addon.id ? 'Updating...' : `✓ Approve (+₹${Number(addon.amount).toFixed(2)})`}
                    </button>
                    <button
                      onClick={() => handleRespondAddon(addon.id, 'reject')}
                      disabled={respondingAddonId === addon.id}
                      style={{
                        padding: '9px 14px',
                        borderRadius: '10px',
                        background: '#F1F5F9',
                        color: '#64748B',
                        border: '1px solid #E2E8F0',
                        fontWeight: 700,
                        fontSize: '12.5px',
                        cursor: 'pointer',
                      }}
                    >
                      Decline
                    </button>
                  </div>
                </div>
              ))}
          </div>
        </div>
      )}

      {/* Job Photo Evidence Card (Before / After) */}
      {((booking.before_photos && booking.before_photos.length > 0) || (booking.after_photos && booking.after_photos.length > 0)) && (
        <div
          style={{
            background: '#FFFFFF',
            borderRadius: '18px',
            border: '1.5px solid #E2E8F0',
            padding: '16px',
            marginBottom: '12px',
            boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
          }}
        >
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
            <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: 0 }}>Job Quality &amp; Evidence Photos</h3>
            <span style={{ fontSize: '11px', background: '#DCFCE7', color: '#15803D', padding: '2px 8px', borderRadius: '9999px', fontWeight: 700 }}>
              Verified Work
            </span>
          </div>

          {booking.before_photos && booking.before_photos.length > 0 && (
            <div style={{ marginBottom: '12px' }}>
              <div style={{ fontSize: '11px', fontWeight: 700, color: '#64748B', textTransform: 'uppercase', marginBottom: '6px' }}>
                Pre-Work / Initial Condition ({booking.before_photos.length})
              </div>
              <div style={{ display: 'flex', gap: '8px', overflowX: 'auto', paddingBottom: '4px' }}>
                {booking.before_photos.map((url, idx) => (
                  <a key={idx} href={url} target="_blank" rel="noopener noreferrer" style={{ display: 'block', width: '80px', height: '80px', borderRadius: '12px', overflow: 'hidden', border: '1px solid #E2E8F0', flexShrink: 0 }}>
                    <img src={url} alt={`Before ${idx + 1}`} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                  </a>
                ))}
              </div>
            </div>
          )}

          {booking.after_photos && booking.after_photos.length > 0 && (
            <div>
              <div style={{ fontSize: '11px', fontWeight: 700, color: '#64748B', textTransform: 'uppercase', marginBottom: '6px' }}>
                Post-Work / Finished Quality ({booking.after_photos.length})
              </div>
              <div style={{ display: 'flex', gap: '8px', overflowX: 'auto', paddingBottom: '4px' }}>
                {booking.after_photos.map((url, idx) => (
                  <a key={idx} href={url} target="_blank" rel="noopener noreferrer" style={{ display: 'block', width: '80px', height: '80px', borderRadius: '12px', overflow: 'hidden', border: '1px solid #E2E8F0', flexShrink: 0 }}>
                    <img src={url} alt={`After ${idx + 1}`} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                  </a>
                ))}
              </div>
            </div>
          )}
        </div>
      )}

      {/* Live Status Stepper Card */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1.5px solid #E2E8F0',
          padding: '16px',
          marginBottom: '12px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
          <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: 0 }}>Service Progress</h3>
          {isCancelled ? (
            <span style={{ background: '#FEE2E2', color: '#B91C1C', fontSize: '11px', padding: '3px 9px', borderRadius: '9999px', fontWeight: 700 }}>
              Cancelled
            </span>
          ) : isCompleted ? (
            <span style={{ background: '#DCFCE7', color: '#15803D', fontSize: '11px', padding: '3px 9px', borderRadius: '9999px', fontWeight: 700 }}>
              ✓ Service Completed
            </span>
          ) : (
            <span style={{ background: '#EFF6FF', color: '#0D5CA8', fontSize: '11px', padding: '3px 9px', borderRadius: '9999px', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
              <span style={{ display: 'inline-block', width: '6px', height: '6px', borderRadius: '50%', background: '#0D5CA8' }} />
              Live Tracking
            </span>
          )}
        </div>

        {isCancelled ? (
          <div style={{ background: '#FEF2F2', border: '1px solid #FECACA', borderRadius: '12px', padding: '12px', textAlign: 'center' }}>
            <div style={{ fontSize: '13.5px', fontWeight: 700, color: '#991B1B', marginBottom: '3px' }}>This booking was cancelled</div>
            <div style={{ fontSize: '12px', color: '#7F1D1D' }}>Reason: {booking.cancellation_reason || 'Cancelled by customer'}</div>
            {booking.payment_status === 'paid' && (
              <div style={{ fontSize: '11.5px', color: '#166534', fontWeight: 600, margin: '6px 0 0 0' }}>
                ✓ Refund of ₹{Number(booking.total_amount).toFixed(2)} credited to your wallet balance.
              </div>
            )}
          </div>
        ) : (
          /* 5-Step Visual Stepper */
          <div style={{ display: 'flex', justifyContent: 'space-between', position: 'relative', margin: '8px 0 10px 0' }}>
            {/* Background Connection Line */}
            <div style={{ position: 'absolute', top: '14px', left: '16px', right: '16px', height: '3px', background: '#E2E8F0', zIndex: 1 }} />
            {/* Filled Connection Line */}
            <div
              style={{
                position: 'absolute',
                top: '14px',
                left: '16px',
                width: `calc(${fillPercent}% - 10px)`,
                height: '3px',
                background: '#0D5CA8',
                zIndex: 2,
                transition: 'width 0.3s ease',
              }}
            />

            {[
              { step: 1, label: 'Placed' },
              { step: 2, label: 'Assigned' },
              { step: 3, label: 'On Way' },
              { step: 4, label: 'Working' },
              { step: 5, label: 'Done' },
            ].map(({ step, label }) => {
              const isPast = currentStep > step;
              const isCurrent = currentStep === step;
              const isDone = step === 5 && isCompleted;

              return (
                <div key={step} style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', zIndex: 3, width: '56px', textAlign: 'center' }}>
                  <div
                    style={{
                      width: '28px',
                      height: '28px',
                      borderRadius: '50%',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      fontSize: '12px',
                      fontWeight: 800,
                      background: isDone ? '#10B981' : isPast || isCurrent ? '#0D5CA8' : '#FFFFFF',
                      color: isPast || isCurrent || isDone ? '#FFFFFF' : '#94A3B8',
                      border: isPast || isCurrent || isDone ? 'none' : '2px solid #CBD5E1',
                    }}
                  >
                    {isPast || isDone ? '✓' : step}
                  </div>
                  <span
                    style={{
                      fontSize: '10.5px',
                      fontWeight: isCurrent ? 700 : 600,
                      color: isDone ? '#10B981' : isCurrent || isPast ? '#0A2540' : '#94A3B8',
                      marginTop: '6px',
                      lineHeight: 1.1,
                    }}
                  >
                    {label}
                  </span>
                </div>
              );
            })}
          </div>
        )}
      </div>

      {/* 4-Digit Service Start OTP Security Card */}
      {booking.start_otp && ['accepted', 'on_the_way'].includes(booking.status) && (
        <div
          style={{
            background: 'linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%)',
            borderRadius: '18px',
            border: '1.5px solid #86EFAC',
            padding: '16px',
            marginBottom: '12px',
            boxShadow: '0 3px 10px rgba(16, 185, 129, 0.1)',
          }}
        >
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', color: '#166534', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#166534" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
              <span>Start Service OTP</span>
            </div>
            <span style={{ fontSize: '11px', background: '#FFFFFF', color: '#15803D', padding: '2px 8px', borderRadius: '9999px', fontWeight: 700, border: '1px solid #BBF7D0' }}>
              Secure Code
            </span>
          </div>

          <div style={{ background: '#FFFFFF', borderRadius: '14px', padding: '12px', textAlign: 'center', border: '1px solid #BBF7D0', marginBottom: '8px' }}>
            <div style={{ fontSize: '32px', fontWeight: 900, letterSpacing: '8px', color: '#15803D', fontFamily: 'monospace' }}>
              {booking.start_otp}
            </div>
          </div>

          <div style={{ fontSize: '12px', color: '#166534', lineHeight: 1.35, textAlign: 'center' }}>
            Share this 4-digit code with the technician <strong>only upon arrival at your home</strong> to begin service.
          </div>
        </div>
      )}

      {/* Assigned Technician Card */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1.5px solid #E2E8F0',
          padding: '16px',
          marginBottom: '12px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: '0 0 12px 0' }}>Assigned Technician</h3>

        {booking.provider ? (
          <>
            <div style={{ display: 'flex', gap: '12px', alignItems: 'center', marginBottom: '14px' }}>
              <div style={{ width: '50px', height: '50px', borderRadius: '50%', overflow: 'hidden', background: '#F1F5F9', border: '2px solid #0D5CA8' }}>
                <img
                  src="/images/app/rakesh_avatar.png"
                  alt={booking.provider.name}
                  style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                  onError={(e) => {
                    (e.currentTarget as HTMLImageElement).src = '/images/user_avatar.png';
                  }}
                />
              </div>
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <h4 style={{ fontSize: '15px', fontWeight: 700, color: '#0A2540', margin: 0 }}>{booking.provider.name}</h4>
                  <span style={{ background: '#DCFCE7', color: '#15803D', fontSize: '10.5px', padding: '1px 6px', borderRadius: '9999px', fontWeight: 700 }}>
                    Verified Pro
                  </span>
                </div>
                <div style={{ fontSize: '12px', color: '#64748B', marginTop: '2px' }}>
                  ★ 4.8 Rating • 240+ jobs completed
                </div>
              </div>
            </div>

            {/* Quick Action Buttons: Call, Chat & Track */}
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '8px' }}>
              <button
                type="button"
                onClick={handleInitiateCall}
                disabled={calling}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                  padding: '8px 8px',
                  borderRadius: '12px',
                  fontSize: '11.5px',
                  fontWeight: 700,
                  color: '#0D5CA8',
                  background: '#EFF6FF',
                  border: '1px solid #BFDBFE',
                  cursor: 'pointer',
                }}
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                <span>Call</span>
              </button>

              <button
                type="button"
                onClick={() => setIsChatOpen(true)}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                  padding: '8px 8px',
                  borderRadius: '12px',
                  fontSize: '11.5px',
                  fontWeight: 700,
                  color: '#0D5CA8',
                  background: '#EFF6FF',
                  border: '1px solid #BFDBFE',
                  cursor: 'pointer',
                }}
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>Chat</span>
              </button>

              {['on_the_way', 'in_progress', 'accepted'].includes(booking.status) ? (
                <button
                  onClick={() => navigate(`/bookings/${booking.id}/tracking`)}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '6px',
                    padding: '8px 8px',
                    borderRadius: '12px',
                    fontSize: '11.5px',
                    fontWeight: 700,
                    boxShadow: '0 2px 6px rgba(13,92,168,0.25)',
                    background: '#0D5CA8',
                    color: '#FFFFFF',
                    border: 'none',
                    cursor: 'pointer',
                  }}
                >
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                    <polygon points="3 11 22 2 13 21 11 13 3 11"></polygon>
                  </svg>
                  <span>Track</span>
                </button>
              ) : (
                <a
                  href={`https://wa.me/919876543210?text=Hi%2C%20regarding%20booking%20${booking.booking_number}`}
                  target="_blank"
                  rel="noreferrer"
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '6px',
                    padding: '8px 12px',
                    borderRadius: '12px',
                    fontSize: '12px',
                    fontWeight: 700,
                    color: '#166534',
                    background: '#F0FDF4',
                    border: '1px solid #BBF7D0',
                    textDecoration: 'none',
                  }}
                >
                  <span>💬 WhatsApp</span>
                </a>
              )}
            </div>

            {/* GST Tax Invoice button */}
            {isCompleted && (
              <button
                type="button"
                onClick={handleOpenInvoice}
                style={{
                  width: '100%',
                  marginTop: '10px',
                  padding: '9px',
                  borderRadius: '12px',
                  border: '1.5px solid #CBD5E1',
                  background: '#F8FAFC',
                  color: '#0A2540',
                  fontWeight: 700,
                  fontSize: '12px',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                  cursor: 'pointer',
                }}
              >
                <span>📄</span> Download GST Tax Invoice (SAC 9987)
              </button>
            )}
          </>
        ) : (
          <div style={{ background: '#F8FAFC', border: '1.5px dashed #CBD5E1', borderRadius: '14px', padding: '18px 14px', textAlign: 'center' }}>
            <div style={{ width: '44px', height: '44px', borderRadius: '50%', background: '#EFF6FF', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 10px auto' }}>
              <span style={{ fontSize: '20px' }}>🔍</span>
            </div>
            <div style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px' }}>Assigning Best Technician</div>
            <div style={{ fontSize: '12px', color: '#64748B', maxWidth: '270px', margin: '0 auto' }}>
              We are currently notifying top-rated professionals in your area. You'll receive their contact info shortly!
            </div>
          </div>
        )}
      </div>

      {/* Before / After Inspection Photo Proof */}
      <div style={{ marginBottom: '14px' }}>
        <BeforeAfterPhotoGallery
          beforePhotos={booking.before_photos}
          afterPhotos={booking.after_photos}
          serviceName={booking.service?.name}
        />
      </div>

      {/* In-Service Safety SOS Shield ("UC Safe") */}
      {['on_the_way', 'in_progress'].includes(booking.status) && (
        <div style={{ marginBottom: '14px' }}>
          <button
            type="button"
            onClick={() => setShowSosModal(true)}
            style={{
              width: '100%',
              padding: '11px 14px',
              borderRadius: '16px',
              backgroundColor: '#FEF2F2',
              border: '1.5px solid #FCA5A5',
              color: '#DC2626',
              fontWeight: 800,
              fontSize: '13px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              gap: '8px',
              cursor: 'pointer',
              boxShadow: '0 2px 6px rgba(220, 38, 38, 0.08)',
            }}
          >
            <span style={{ fontSize: '16px' }}>🚨</span>
            <span>Emergency Safety SOS (24x7 Safety Desk)</span>
          </button>
        </div>
      )}

      {/* Appointment & Location Card */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1.5px solid #E2E8F0',
          padding: '16px',
          marginBottom: '12px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: '0 0 12px 0' }}>Visit &amp; Location Details</h3>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          {/* Scheduled Date & Time */}
          <div style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
            <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: '#EFF6FF', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#0D5CA8' }}>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
            </div>
            <div>
              <div style={{ fontSize: '11.5px', color: '#64748B', fontWeight: 600 }}>SCHEDULED APPOINTMENT</div>
              <div style={{ fontSize: '14px', fontWeight: 700, color: '#0A2540', marginTop: '2px' }}>
                {formatDate(booking.scheduled_at)}
              </div>
              <div style={{ fontSize: '12.5px', color: '#0D5CA8', fontWeight: 600 }}>
                {formatTime(booking.scheduled_at)} (approx. {booking.service?.duration_minutes || 60} mins)
              </div>
            </div>
          </div>

          {/* Service Address */}
          <div style={{ display: 'flex', gap: '12px', alignItems: 'flex-start', paddingTop: '10px', borderTop: '1px solid #F1F5F9' }}>
            <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: '#F0FDF4', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#166534' }}>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                <circle cx="12" cy="10" r="3"></circle>
              </svg>
            </div>
            <div>
              <div style={{ fontSize: '11.5px', color: '#64748B', fontWeight: 600 }}>SERVICE ADDRESS</div>
              <div style={{ fontSize: '13.5px', fontWeight: 600, color: '#0A2540', marginTop: '2px', lineHeight: 1.35 }}>
                {booking.address}
              </div>
              <div style={{ fontSize: '12px', color: '#64748B', marginTop: '1px' }}>
                {booking.city}, {booking.state} - {booking.pincode}
              </div>
              {booking.notes && (
                <div style={{ fontSize: '11.5px', color: '#92400E', background: '#FEF3C7', padding: '4px 8px', borderRadius: '6px', marginTop: '6px', display: 'inline-block' }}>
                  Note: {booking.notes}
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Itemized Payment Summary */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1.5px solid #E2E8F0',
          padding: '16px',
          marginBottom: '12px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <div style={{ display: 'flex', justifySelf: 'space-between', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
          <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: 0 }}>Payment Details</h3>
          {booking.payment_status === 'paid' || booking.payment_status === 'successful' ? (
            <span style={{ background: '#DCFCE7', color: '#15803D', fontSize: '11px', padding: '2px 8px', borderRadius: '6px', fontWeight: 700 }}>
              ✓ Paid ({booking.payment_mode === 'cash' ? 'Cash' : 'Online'})
            </span>
          ) : booking.payment_mode === 'cash' ? (
            <span style={{ background: '#F1F5F9', color: '#475569', fontSize: '11px', padding: '2px 8px', borderRadius: '6px', fontWeight: 700 }}>
              💵 Cash on Delivery
            </span>
          ) : (
            <span style={{ background: '#FEF3C7', color: '#92400E', fontSize: '11px', padding: '2px 8px', borderRadius: '6px', fontWeight: 700 }}>
              ⚠️ Pending Payment
            </span>
          )}
        </div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', fontSize: '13px' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', color: '#64748B' }}>
            <span>Base Service Charge</span>
            <span>₹{Number(booking.service_amount || booking.total_amount).toFixed(2)}</span>
          </div>

          {Number(booking.discount_amount || 0) > 0 && (
            <div style={{ display: 'flex', justifyContent: 'space-between', color: '#15803D', fontWeight: 600 }}>
              <span>Member Discount</span>
              <span>- ₹{Number(booking.discount_amount).toFixed(2)}</span>
            </div>
          )}

          {/* Approved Extra Scope Add-ons */}
          {booking.addons &&
            booking.addons
              .filter((a) => a.status === 'approved')
              .map((addon) => (
                <div key={addon.id} style={{ display: 'flex', justifyContent: 'space-between', color: '#166534', fontWeight: 600 }}>
                  <span>+ {addon.title} (Approved Scope)</span>
                  <span>₹{Number(addon.amount).toFixed(2)}</span>
                </div>
              ))}

          <div style={{ display: 'flex', justifyContent: 'space-between', color: '#64748B' }}>
            <span>Taxes &amp; Safety Fee</span>
            <span>₹{Number(booking.tax_amount || 0).toFixed(2)}</span>
          </div>

          <div style={{ display: 'flex', justifyContent: 'space-between', paddingTop: '10px', borderTop: '1.5px dashed #E2E8F0', fontSize: '16px', fontWeight: 800, color: '#0A2540' }}>
            <span>Total Amount</span>
            <span style={{ color: '#0D5CA8' }}>₹{Number(booking.total_amount).toFixed(2)}</span>
          </div>
        </div>

        {booking.payment_mode === 'online' && booking.payment_status === 'pending' && !isCancelled && (
          <div style={{ marginTop: '14px' }}>
            <button
              onClick={() => navigate(`/checkout/${booking.id}`)}
              style={{
                width: '100%',
                padding: '10px',
                borderRadius: '12px',
                fontWeight: 800,
                fontSize: '14px',
                background: '#0D5CA8',
                color: '#FFFFFF',
                border: 'none',
                cursor: 'pointer',
              }}
            >
              Pay ₹{Number(booking.total_amount).toFixed(2)} Online Now
            </button>
          </div>
        )}
      </div>

      {/* 30-Day Digital Warranty Card */}
      {(booking.warranty_status || booking.is_revisit) && (
        <div
          style={{
            background: 'linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%)',
            borderRadius: '18px',
            border: '1.5px solid #86EFAC',
            padding: '16px',
            marginBottom: '12px',
            boxShadow: '0 2px 8px rgba(34, 197, 94, 0.08)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
              <span style={{ fontSize: '20px' }}>🛡️</span>
              <div>
                <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#166534', margin: 0 }}>
                  Sakhi 30-Day Doorstep Guarantee
                </h3>
                <span style={{ fontSize: '11px', color: '#15803D', fontWeight: 600 }}>
                  {booking.is_revisit
                    ? 'Free Warranty Revisit Booking'
                    : booking.warranty_status === 'active'
                    ? 'Warranty Active • Free Rework Protection'
                    : booking.warranty_status === 'claimed'
                    ? 'Warranty Claimed • Free Revisit Dispatched'
                    : 'Warranty Expired'}
                </span>
              </div>
            </div>
            {booking.warranty_status === 'active' && (
              <span style={{ fontSize: '11px', background: '#22C55E', color: '#FFFFFF', padding: '3px 8px', borderRadius: '9999px', fontWeight: 700 }}>
                Active
              </span>
            )}
          </div>

          <p style={{ fontSize: '12px', color: '#166534', lineHeight: '1.5', margin: '0 0 10px 0' }}>
            {booking.is_revisit
              ? `This job was dispatched as a free rework request against original booking #${booking.parent_booking_id || ''}. Reason: ${booking.revisit_reason || 'Service rework'}`
              : 'If any service problem recurs or quality is not 100% satisfactory, Sakhi guarantees a certified technician revisit at ₹0.'}
          </p>

          {booking.warranty_status === 'active' && !booking.is_revisit && (
            <button
              onClick={() => setShowWarrantyModal(true)}
              style={{
                width: '100%',
                background: '#16A34A',
                color: '#FFFFFF',
                border: 'none',
                borderRadius: '10px',
                padding: '9px',
                fontSize: '13px',
                fontWeight: 700,
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '6px',
              }}
            >
              <span>🛡️</span> Claim 30-Day Free Revisit
            </button>
          )}
        </div>
      )}

      {/* Rating & Review Section (if Completed) */}
      {isCompleted && (
        <div
          style={{
            background: '#FFFFFF',
            borderRadius: '18px',
            border: '1.5px solid #E2E8F0',
            padding: '16px',
            marginBottom: '12px',
            boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
          }}
        >
          <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: '0 0 12px 0' }}>Service Review &amp; Rating</h3>

          {booking.review ? (
            <div style={{ background: '#F8FAFC', border: '1px solid #E2E8F0', padding: '14px', borderRadius: '12px' }}>
              <div style={{ color: '#F59E0B', fontSize: '18px', marginBottom: '4px', letterSpacing: '2px' }}>
                {'★'.repeat(booking.review.rating)}{'☆'.repeat(5 - booking.review.rating)}
              </div>
              <div style={{ fontSize: '13.5px', color: '#0A2540', fontWeight: 600 }}>
                "{booking.review.comment || 'Service completed satisfactorily.'}"
              </div>
            </div>
          ) : (
            <form onSubmit={handleReview}>
              <div style={{ marginBottom: '12px' }}>
                <label style={{ fontSize: '12px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '6px' }}>
                  Select Rating
                </label>
                <select
                  value={reviewRating}
                  onChange={(e) => setReviewRating(Number(e.target.value))}
                  style={{ width: '100%', padding: '8px 12px', borderRadius: '10px', border: '1.5px solid #CBD5E1', fontSize: '13px' }}
                >
                  <option value={5}>★★★★★ 5 Stars - Outstanding</option>
                  <option value={4}>★★★★☆ 4 Stars - Very Good</option>
                  <option value={3}>★★★☆☆ 3 Stars - Average</option>
                  <option value={2}>★★☆☆☆ 2 Stars - Below Expectations</option>
                  <option value={1}>★☆☆☆☆ 1 Star - Poor</option>
                </select>
              </div>

              <div style={{ marginBottom: '12px' }}>
                <label style={{ fontSize: '12px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '6px' }}>
                  Your Feedback
                </label>
                <textarea
                  value={reviewComment}
                  onChange={(e) => setReviewComment(e.target.value)}
                  rows={2}
                  placeholder="Tell us about the technician's punctuality and quality of work..."
                  style={{ width: '100%', padding: '8px 12px', borderRadius: '10px', border: '1.5px solid #CBD5E1', fontSize: '13px', boxSizing: 'border-box' }}
                />
              </div>

              <button
                type="submit"
                disabled={submittingReview}
                style={{
                  width: '100%',
                  borderRadius: '10px',
                  padding: '9px',
                  fontWeight: 700,
                  fontSize: '13px',
                  background: '#0D5CA8',
                  color: '#FFFFFF',
                  border: 'none',
                  cursor: 'pointer',
                }}
              >
                {submittingReview ? 'Submitting...' : 'Submit Review'}
              </button>
            </form>
          )}
        </div>
      )}

      {/* Reschedule Booking Option */}
      {!isCancelled && !isCompleted && ['pending', 'offer_sent', 'accepted', 'on_the_way'].includes(booking.status) && (
        <div style={{ background: '#F0F9FF', borderRadius: '18px', border: '1.5px solid #BAE6FD', padding: '16px', marginBottom: '12px' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
            <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0369A1', margin: 0 }}>Reschedule Appointment</h3>
            <span style={{ fontSize: '11px', color: '#0369A1', fontWeight: 700, background: '#E0F2FE', padding: '2px 8px', borderRadius: '9999px' }}>
              Free &amp; Instant
            </span>
          </div>
          <p style={{ fontSize: '12px', color: '#64748B', margin: '0 0 10px 0', lineHeight: 1.35 }}>
            Change your service date or time slot at no extra charge. We will notify your technician automatically.
          </p>

          <button
            type="button"
            onClick={() => setShowRescheduleModal(true)}
            style={{
              width: '100%',
              borderRadius: '10px',
              fontWeight: 700,
              padding: '10px',
              background: '#0284C7',
              color: '#FFFFFF',
              border: 'none',
              cursor: 'pointer',
              fontSize: '13px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              gap: '6px',
            }}
          >
            <span>🗓️</span> Select New Date / Time Slot
          </button>
        </div>
      )}

      {/* Cancel Booking Option */}
      {!isCancelled && !isCompleted && (
        <div style={{ background: '#FFFDFD', borderRadius: '18px', border: '1.5px solid #FECACA', padding: '16px', marginBottom: '12px' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
            <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#B91C1C', margin: 0 }}>Cancel Service</h3>
            <span style={{ fontSize: '11px', color: '#166534', fontWeight: 700, background: '#DCFCE7', padding: '2px 8px', borderRadius: '9999px' }}>
              Free Cancellation
            </span>
          </div>
          <p style={{ fontSize: '12px', color: '#64748B', margin: '0 0 10px 0', lineHeight: 1.35 }}>
            Need to cancel or reschedule? Any payment already made will be immediately refunded to your wallet.
          </p>

          <form onSubmit={handleCancel} style={{ display: 'flex', gap: '8px' }}>
            <input
              type="text"
              value={cancelReason}
              onChange={(e) => setCancelReason(e.target.value)}
              placeholder="Reason for cancelling..."
              required
              style={{ flex: 1, padding: '8px 12px', borderRadius: '10px', border: '1.5px solid #CBD5E1', fontSize: '12.5px' }}
            />
            <button
              type="submit"
              disabled={cancelling}
              style={{
                whiteSpace: 'nowrap',
                borderRadius: '10px',
                fontWeight: 700,
                padding: '7px 14px',
                background: '#DC2626',
                color: '#FFFFFF',
                border: 'none',
                cursor: 'pointer',
              }}
            >
              {cancelling ? 'Cancelling...' : 'Cancel'}
            </button>
          </form>
        </div>
      )}

      {/* Warranty Claim Modal */}
      {showWarrantyModal && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(10, 37, 64, 0.6)',
            zIndex: 9999,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
          }}
        >
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '20px',
              maxWidth: '420px',
              width: '100%',
              padding: '20px',
              boxShadow: '0 20px 40px rgba(0, 0, 0, 0.2)',
            }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <span style={{ fontSize: '24px' }}>🛡️</span>
                <h3 style={{ fontSize: '16px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
                  Claim Free Warranty Revisit
                </h3>
              </div>
              <button
                onClick={() => setShowWarrantyModal(false)}
                style={{ background: 'none', border: 'none', fontSize: '18px', cursor: 'pointer', color: '#64748B' }}
              >
                ✕
              </button>
            </div>

            <p style={{ fontSize: '13px', color: '#475569', lineHeight: '1.4', margin: '0 0 14px 0' }}>
              Describe the problem you are experiencing with booking <strong>#{booking.booking_number}</strong>. We will assign a technician to revisit at <strong>₹0 (Free)</strong>.
            </p>

            <form onSubmit={handleClaimWarranty}>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ fontSize: '12px', fontWeight: 700, color: '#334155', display: 'block', marginBottom: '6px' }}>
                  What needs fixing? (Min 5 chars)
                </label>
                <textarea
                  value={revisitReason}
                  onChange={(e) => setRevisitReason(e.target.value)}
                  placeholder="e.g. Water is still leaking from the pipe joint repaired yesterday..."
                  rows={3}
                  required
                  style={{
                    width: '100%',
                    padding: '10px',
                    borderRadius: '10px',
                    border: '1.5px solid #CBD5E1',
                    fontSize: '13px',
                    boxSizing: 'border-box',
                  }}
                />
              </div>

              <div style={{ display: 'flex', gap: '10px' }}>
                <button
                  type="button"
                  onClick={() => setShowWarrantyModal(false)}
                  style={{
                    flex: 1,
                    background: '#F1F5F9',
                    color: '#475569',
                    border: 'none',
                    borderRadius: '10px',
                    padding: '10px',
                    fontWeight: 700,
                    cursor: 'pointer',
                  }}
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={claimingWarranty}
                  style={{
                    flex: 1.5,
                    background: '#16A34A',
                    color: '#FFFFFF',
                    border: 'none',
                    borderRadius: '10px',
                    padding: '10px',
                    fontWeight: 700,
                    cursor: 'pointer',
                  }}
                >
                  {claimingWarranty ? 'Dispatching...' : 'Request Revisit'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Privacy Masked Call Modal */}
      {showCallModal && callSession && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(10, 37, 64, 0.65)',
            zIndex: 9999,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
          }}
        >
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '24px',
              maxWidth: '380px',
              width: '100%',
              padding: '24px',
              textAlign: 'center',
              boxShadow: '0 20px 40px rgba(0, 0, 0, 0.25)',
            }}
          >
            <div
              style={{
                width: '64px',
                height: '64px',
                borderRadius: '50%',
                background: '#EFF6FF',
                color: '#0D5CA8',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                margin: '0 auto 14px auto',
                fontSize: '28px',
              }}
            >
              📞
            </div>

            <div style={{ display: 'inline-block', background: '#DCFCE7', color: '#166534', padding: '3px 10px', borderRadius: '9999px', fontSize: '11px', fontWeight: 700, marginBottom: '8px' }}>
              🛡️ Sakhi Privacy Shield Active
            </div>

            <h3 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', margin: '0 0 4px 0' }}>
              Calling {callSession.recipient?.name}
            </h3>
            <p style={{ fontSize: '13px', color: '#64748B', margin: '0 0 16px 0' }}>
              Your personal mobile number is protected and hidden.
            </p>

            <div style={{ background: '#F8FAFC', border: '1px solid #E2E8F0', borderRadius: '14px', padding: '12px', marginBottom: '18px', textAlign: 'left' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', marginBottom: '6px' }}>
                <span style={{ color: '#64748B' }}>Recipient:</span>
                <span style={{ fontWeight: 700, color: '#0A2540' }}>{callSession.recipient?.name}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', marginBottom: '6px' }}>
                <span style={{ color: '#64748B' }}>Masked Contact:</span>
                <span style={{ fontWeight: 700, color: '#0D5CA8' }}>{callSession.recipient?.masked_phone}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                <span style={{ color: '#64748B' }}>Virtual Bridge:</span>
                <span style={{ fontWeight: 700, color: '#16A34A' }}>{callSession.virtual_bridge_number}</span>
              </div>
            </div>

            <div style={{ display: 'flex', gap: '10px' }}>
              <a
                href={callSession.dial_intent_url}
                onClick={handleEndCall}
                style={{
                  flex: 1,
                  background: '#22C55E',
                  color: '#FFFFFF',
                  borderRadius: '12px',
                  padding: '12px',
                  fontWeight: 800,
                  fontSize: '13px',
                  textDecoration: 'none',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                }}
              >
                <span>📞</span> Dial Bridge
              </a>
              <button
                type="button"
                onClick={handleEndCall}
                style={{
                  flex: 1,
                  background: '#EF4444',
                  color: '#FFFFFF',
                  border: 'none',
                  borderRadius: '12px',
                  padding: '12px',
                  fontWeight: 700,
                  fontSize: '13px',
                  cursor: 'pointer',
                }}
              >
                End Call
              </button>
            </div>
          </div>
        </div>
      )}

      {/* GST Tax Invoice Modal */}
      {showInvoiceModal && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(10, 37, 64, 0.65)',
            zIndex: 9999,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
          }}
        >
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '24px',
              maxWidth: '480px',
              width: '100%',
              maxHeight: '90vh',
              overflowY: 'auto',
              padding: '24px',
              boxShadow: '0 20px 40px rgba(0, 0, 0, 0.25)',
            }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px', borderBottom: '1px solid #E2E8F0', paddingBottom: '10px' }}>
              <div>
                <h3 style={{ fontSize: '16px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
                  GST Tax Invoice
                </h3>
                <span style={{ fontSize: '11px', color: '#64748B' }}>
                  B2C E-Commerce Supply of Services
                </span>
              </div>
              <button
                onClick={() => setShowInvoiceModal(false)}
                style={{ background: 'none', border: 'none', fontSize: '18px', cursor: 'pointer', color: '#64748B' }}
              >
                ✕
              </button>
            </div>

            {loadingInvoice ? (
              <div style={{ textAlign: 'center', padding: '30px', color: '#64748B' }}>
                Generating GST invoice...
              </div>
            ) : invoiceData ? (
              <div style={{ fontSize: '12px', color: '#334155' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '12px', background: '#F8FAFC', padding: '10px', borderRadius: '10px' }}>
                  <div>
                    <strong>Invoice No:</strong> {invoiceData.invoice_number}<br />
                    <strong>Date:</strong> {invoiceData.invoice_date}
                  </div>
                  <div style={{ textAlign: 'right' }}>
                    <strong>SAC Code:</strong> {invoiceData.sac_code}<br />
                    <strong>GSTIN:</strong> {invoiceData.company.gstin}
                  </div>
                </div>

                <div style={{ marginBottom: '12px' }}>
                  <strong style={{ color: '#0A2540' }}>Billed By:</strong><br />
                  {invoiceData.company.name}<br />
                  {invoiceData.company.address}
                </div>

                <div style={{ marginBottom: '14px' }}>
                  <strong style={{ color: '#0A2540' }}>Billed To (Customer):</strong><br />
                  {invoiceData.customer.name} ({invoiceData.customer.phone})<br />
                  {invoiceData.customer.address}, {invoiceData.customer.city}
                </div>

                {/* Items */}
                <table style={{ width: '100%', borderCollapse: 'collapse', marginBottom: '14px' }}>
                  <thead>
                    <tr style={{ background: '#EFF6FF', textAlign: 'left', borderBottom: '1px solid #BFDBFE' }}>
                      <th style={{ padding: '6px' }}>Service</th>
                      <th style={{ padding: '6px', textAlign: 'center' }}>Qty</th>
                      <th style={{ padding: '6px', textAlign: 'right' }}>Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    {invoiceData.items.map((it: any, i: number) => (
                      <tr key={i} style={{ borderBottom: '1px solid #F1F5F9' }}>
                        <td style={{ padding: '6px' }}>{it.name}</td>
                        <td style={{ padding: '6px', textAlign: 'center' }}>{it.quantity}</td>
                        <td style={{ padding: '6px', textAlign: 'right' }}>₹{Number(it.total).toFixed(2)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>

                {/* Tax Breakdown */}
                <div style={{ background: '#F8FAFC', padding: '12px', borderRadius: '12px', marginBottom: '14px' }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '4px' }}>
                    <span>Taxable Value:</span>
                    <span>₹{Number(invoiceData.tax_breakdown.taxable_value).toFixed(2)}</span>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '4px' }}>
                    <span>CGST ({invoiceData.tax_breakdown.cgst_rate}):</span>
                    <span>₹{Number(invoiceData.tax_breakdown.cgst_amount).toFixed(2)}</span>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '6px' }}>
                    <span>SGST ({invoiceData.tax_breakdown.sgst_rate}):</span>
                    <span>₹{Number(invoiceData.tax_breakdown.sgst_amount).toFixed(2)}</span>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontWeight: 800, fontSize: '13.5px', color: '#0D5CA8', borderTop: '1px solid #E2E8F0', paddingTop: '6px' }}>
                    <span>Grand Total:</span>
                    <span>₹{Number(invoiceData.tax_breakdown.grand_total).toFixed(2)}</span>
                  </div>
                </div>

                {/* TDS 194-O note */}
                <div style={{ background: '#FEF3C7', border: '1px solid #FCD34D', borderRadius: '10px', padding: '10px', marginBottom: '16px', fontSize: '11px', color: '#92400E' }}>
                  <strong>TDS Section 194-O Compliance:</strong> 1% tax withheld (₹{invoiceData.tds_section_194_o.tds_withheld}) on technician operator payout in accordance with the Indian Income Tax Act.
                </div>

                <button
                  type="button"
                  onClick={() => window.print()}
                  style={{
                    width: '100%',
                    background: '#0D5CA8',
                    color: '#FFFFFF',
                    border: 'none',
                    borderRadius: '12px',
                    padding: '11px',
                    fontWeight: 700,
                    cursor: 'pointer',
                  }}
                >
                  Print / Save as PDF
                </button>
              </div>
            ) : null}
          </div>
        </div>
      )}

      {booking && (
        <>
          <BookingChatModal
            isOpen={isChatOpen}
            onClose={() => setIsChatOpen(false)}
            bookingId={booking.id}
            bookingNumber={booking.booking_number}
            partnerName={booking.provider?.name || 'Service Partner'}
            partnerAvatar={booking.provider?.avatar}
            partnerPhone={booking.provider?.phone}
          />

          <BookingRescheduleModal
            isOpen={showRescheduleModal}
            onClose={() => setShowRescheduleModal(false)}
            bookingId={booking.id}
            bookingNumber={booking.booking_number}
            currentDate={booking.scheduled_at ? new Date(booking.scheduled_at).toISOString().split('T')[0] : undefined}
            currentSlot={booking.time_slot}
            onRescheduled={(updated) => setBooking(updated)}
          />

          <BookingSosModal
            isOpen={showSosModal}
            onClose={() => setShowSosModal(false)}
            bookingId={booking.id}
            bookingNumber={booking.booking_number}
            userRole="customer"
          />
        </>
      )}
    </div>
  );
};

export default BookingDetails;
