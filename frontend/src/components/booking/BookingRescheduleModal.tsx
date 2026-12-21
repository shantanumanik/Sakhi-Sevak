import React, { useState } from 'react';
import { Calendar, Clock, X, CheckCircle2, AlertCircle } from 'lucide-react';
import { apiClient } from '../../api/client';

interface BookingRescheduleModalProps {
  bookingId: number;
  bookingNumber?: string;
  currentDate?: string;
  currentSlot?: string;
  isOpen: boolean;
  onClose: () => void;
  onRescheduled: (updatedBooking: any) => void;
}

export const BookingRescheduleModal: React.FC<BookingRescheduleModalProps> = ({
  bookingId,
  bookingNumber,
  currentDate,
  currentSlot,
  isOpen,
  onClose,
  onRescheduled,
}) => {
  // Generate next 4 days
  const quickDates = [1, 2, 3, 4].map((offset) => {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    const iso = d.toISOString().split('T')[0];
    const isTomorrow = offset === 1;
    const dayName = isTomorrow ? 'Tomorrow' : d.toLocaleDateString('en-US', { weekday: 'short' });
    const monthDay = d.toLocaleDateString('en-US', { day: '2-digit', month: 'short' });
    return { iso, dayName, monthDay };
  });

  const slots = [
    { slot: '09:00 - 11:00', label: 'Morning Slot' },
    { slot: '11:00 - 13:00', label: 'Mid-day Slot' },
    { slot: '14:00 - 16:00', label: 'Afternoon Slot' },
    { slot: '16:00 - 18:00', label: 'Evening Slot' },
    { slot: '18:00 - 20:00', label: 'Late Evening' },
  ];

  const [selectedDate, setSelectedDate] = useState<string>(quickDates[0].iso);
  const [selectedSlot, setSelectedSlot] = useState<string>(slots[0].slot);
  const [reason, setReason] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);

  if (!isOpen) return null;

  const handleConfirmReschedule = async () => {
    setSubmitting(true);
    setError(null);
    try {
      const res = await apiClient.post(`/bookings/${bookingId}/reschedule`, {
        scheduled_date: selectedDate,
        time_slot: selectedSlot,
        scheduled_time: selectedSlot.split(' - ')[0],
        reason: reason.trim() || undefined,
      });

      onRescheduled(res.data.booking);
      onClose();
    } catch (err: any) {
      setError(err.response?.data?.message || 'Failed to reschedule booking.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        zIndex: 9999,
        backgroundColor: 'rgba(15, 23, 42, 0.65)',
        backdropFilter: 'blur(4px)',
        display: 'flex',
        alignItems: 'flex-end',
        justifyContent: 'center',
      }}
    >
      <div
        style={{
          width: '100%',
          maxWidth: '460px',
          maxHeight: '90vh',
          backgroundColor: '#FFFFFF',
          borderTopLeftRadius: '24px',
          borderTopRightRadius: '24px',
          display: 'flex',
          flexDirection: 'column',
          boxShadow: '0 -8px 30px rgba(0,0,0,0.2)',
          overflow: 'hidden',
          animation: 'slideUp 0.2s ease-out',
        }}
      >
        {/* Header */}
        <div
          style={{
            padding: '16px 20px',
            borderBottom: '1px solid #E2E8F0',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
          }}
        >
          <div>
            <h3 style={{ fontSize: '16px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
              Reschedule Service Slot
            </h3>
            <div style={{ fontSize: '11px', color: '#64748B' }}>
              Booking #{bookingNumber || bookingId} • Free Self-Serve Change
            </div>
          </div>
          <button
            onClick={onClose}
            style={{
              width: '32px',
              height: '32px',
              borderRadius: '50%',
              backgroundColor: '#F1F5F9',
              border: 'none',
              color: '#475569',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              cursor: 'pointer',
            }}
          >
            <X size={16} />
          </button>
        </div>

        {/* Scrollable Body */}
        <div style={{ padding: '20px', overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: '16px' }}>
          {error && (
            <div style={{ padding: '10px 12px', backgroundColor: '#FEF2F2', border: '1px solid #FECACA', borderRadius: '12px', fontSize: '12px', color: '#B91C1C' }}>
              {error}
            </div>
          )}

          {/* Zero Penalty Notice */}
          <div
            style={{
              padding: '10px 14px',
              backgroundColor: '#F0FDF4',
              border: '1px solid #BBF7D0',
              borderRadius: '14px',
              display: 'flex',
              alignItems: 'center',
              gap: '10px',
            }}
          >
            <CheckCircle2 size={18} color="#16A34A" style={{ flexShrink: 0 }} />
            <div style={{ fontSize: '11.5px', color: '#166534', lineHeight: '1.4' }}>
              <strong>100% Free Reschedule:</strong> You can change the date and time without any cancellation charge or coupon loss.
            </div>
          </div>

          {/* 1. Pick New Date */}
          <div>
            <label style={{ display: 'block', fontSize: '12px', fontWeight: 800, color: '#0A2540', marginBottom: '8px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              1. Choose New Date
            </label>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: '8px' }}>
              {quickDates.map((item) => {
                const isSelected = selectedDate === item.iso;
                return (
                  <button
                    key={item.iso}
                    type="button"
                    onClick={() => setSelectedDate(item.iso)}
                    style={{
                      padding: '10px 6px',
                      borderRadius: '14px',
                      border: isSelected ? '2px solid #0D5CA8' : '1px solid #E2E8F0',
                      backgroundColor: isSelected ? '#EFF6FF' : '#F8FAFC',
                      color: isSelected ? '#0D5CA8' : '#334155',
                      cursor: 'pointer',
                      textAlign: 'center',
                    }}
                  >
                    <div style={{ fontSize: '11px', fontWeight: 700, color: isSelected ? '#0D5CA8' : '#64748B' }}>
                      {item.dayName}
                    </div>
                    <div style={{ fontSize: '13px', fontWeight: 800, marginTop: '2px' }}>
                      {item.monthDay}
                    </div>
                  </button>
                );
              })}
            </div>
          </div>

          {/* 2. Pick Time Slot */}
          <div>
            <label style={{ display: 'block', fontSize: '12px', fontWeight: 800, color: '#0A2540', marginBottom: '8px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              2. Choose Time Slot
            </label>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
              {slots.map((s) => {
                const isSelected = selectedSlot === s.slot;
                return (
                  <button
                    key={s.slot}
                    type="button"
                    onClick={() => setSelectedSlot(s.slot)}
                    style={{
                      padding: '10px 14px',
                      borderRadius: '12px',
                      border: isSelected ? '2px solid #0D5CA8' : '1px solid #E2E8F0',
                      backgroundColor: isSelected ? '#EFF6FF' : '#FFFFFF',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      cursor: 'pointer',
                    }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <Clock size={15} color={isSelected ? '#0D5CA8' : '#64748B'} />
                      <span style={{ fontSize: '13px', fontWeight: 700, color: isSelected ? '#0D5CA8' : '#1E293B' }}>
                        {s.slot}
                      </span>
                    </div>
                    <span style={{ fontSize: '11px', fontWeight: 600, color: '#64748B' }}>
                      {s.label}
                    </span>
                  </button>
                );
              })}
            </div>
          </div>

          {/* Reason (Optional) */}
          <div>
            <label style={{ display: 'block', fontSize: '12px', fontWeight: 800, color: '#0A2540', marginBottom: '6px' }}>
              Reason for Reschedule (Optional)
            </label>
            <input
              type="text"
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder="e.g. Traveling / Meeting / Preferred time slot"
              style={{
                width: '100%',
                padding: '10px 12px',
                borderRadius: '12px',
                border: '1px solid #CBD5E1',
                fontSize: '13px',
                outline: 'none',
                boxSizing: 'border-box',
              }}
            />
          </div>
        </div>

        {/* Footer */}
        <div style={{ padding: '14px 20px calc(env(safe-area-inset-bottom, 14px) + 8px)', borderTop: '1px solid #E2E8F0' }}>
          <button
            type="button"
            onClick={handleConfirmReschedule}
            disabled={submitting}
            style={{
              width: '100%',
              padding: '13px',
              borderRadius: '9999px',
              backgroundColor: '#0D5CA8',
              color: '#FFFFFF',
              border: 'none',
              fontWeight: 800,
              fontSize: '14px',
              cursor: submitting ? 'default' : 'pointer',
              boxShadow: '0 4px 14px rgba(13, 92, 168, 0.3)',
            }}
          >
            {submitting ? 'Updating Slot...' : 'Confirm Rescheduled Appointment'}
          </button>
        </div>
      </div>
    </div>
  );
};
