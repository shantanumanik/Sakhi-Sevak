import React, { useState } from 'react';
import { AlertTriangle, Phone, ShieldAlert, X, CheckCircle2, Siren } from 'lucide-react';
import { apiClient } from '../../api/client';

interface BookingSosModalProps {
  bookingId: number;
  bookingNumber?: string;
  isOpen: boolean;
  onClose: () => void;
  userRole?: 'customer' | 'provider';
}

export const BookingSosModal: React.FC<BookingSosModalProps> = ({
  bookingId,
  bookingNumber,
  isOpen,
  onClose,
  userRole = 'customer',
}) => {
  const [alertType, setAlertType] = useState<string>('emergency');
  const [notes, setNotes] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [triggeredAlert, setTriggeredAlert] = useState<any | null>(null);

  if (!isOpen) return null;

  const handleTriggerSos = async () => {
    setSubmitting(true);
    try {
      let lat: number | undefined;
      let lng: number | undefined;

      if (navigator.geolocation) {
        try {
          const pos: GeolocationPosition = await new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, { timeout: 4000 });
          });
          lat = pos.coords.latitude;
          lng = pos.coords.longitude;
        } catch {
          // Continue even if GPS permission is slow
        }
      }

      const res = await apiClient.post(`/bookings/${bookingId}/sos`, {
        alert_type: alertType,
        latitude: lat,
        longitude: lng,
        notes: notes.trim() || undefined,
      });

      setTriggeredAlert(res.data);
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to trigger SOS alert.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        zIndex: 99999,
        backgroundColor: 'rgba(15, 23, 42, 0.75)',
        backdropFilter: 'blur(6px)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '16px',
      }}
    >
      <div
        style={{
          width: '100%',
          maxWidth: '420px',
          backgroundColor: '#FFFFFF',
          borderRadius: '24px',
          boxShadow: '0 20px 40px rgba(0,0,0,0.3)',
          overflow: 'hidden',
          animation: 'scaleIn 0.2s ease-out',
        }}
      >
        {/* Urgent Header */}
        <div
          style={{
            background: 'linear-gradient(135deg, #DC2626 0%, #991B1B 100%)',
            padding: '18px 20px',
            color: '#FFFFFF',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
            <div
              style={{
                width: '38px',
                height: '38px',
                borderRadius: '50%',
                backgroundColor: 'rgba(255,255,255,0.2)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
              }}
            >
              <Siren size={20} color="#FFFFFF" className="animate-pulse" />
            </div>
            <div>
              <h3 style={{ fontSize: '16px', fontWeight: 900, margin: 0, color: '#FFFFFF' }}>
                Emergency Safety SOS
              </h3>
              <div style={{ fontSize: '11px', color: 'rgba(255,255,255,0.85)' }}>
                Booking #{bookingNumber || bookingId} • 24x7 Safety Desk
              </div>
            </div>
          </div>

          <button
            onClick={onClose}
            style={{
              width: '32px',
              height: '32px',
              borderRadius: '50%',
              backgroundColor: 'rgba(255,255,255,0.15)',
              border: 'none',
              color: '#FFFFFF',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              cursor: 'pointer',
            }}
          >
            <X size={16} />
          </button>
        </div>

        {triggeredAlert ? (
          <div style={{ padding: '24px 20px', textAlign: 'center' }}>
            <div
              style={{
                width: '60px',
                height: '60px',
                borderRadius: '50%',
                backgroundColor: '#DCFCE7',
                color: '#16A34A',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                margin: '0 auto 12px auto',
              }}
            >
              <CheckCircle2 size={36} />
            </div>

            <h4 style={{ fontSize: '17px', fontWeight: 800, color: '#0A2540', marginBottom: '6px' }}>
              Safety Desk Dispatched!
            </h4>

            <p style={{ fontSize: '12.5px', color: '#64748B', lineHeight: '1.45', marginBottom: '18px' }}>
              Your emergency distress signal and live GPS coordinates have been securely logged. Our dedicated safety control team is contacting you immediately.
            </p>

            {/* Direct Dial Emergency Hotlines */}
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px', marginBottom: '18px' }}>
              <a
                href="tel:112"
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                  padding: '12px',
                  borderRadius: '14px',
                  backgroundColor: '#DC2626',
                  color: '#FFFFFF',
                  fontWeight: 800,
                  fontSize: '13px',
                  textDecoration: 'none',
                }}
              >
                <Phone size={14} /> Police (112)
              </a>

              <a
                href="tel:108"
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                  padding: '12px',
                  borderRadius: '14px',
                  backgroundColor: '#0D5CA8',
                  color: '#FFFFFF',
                  fontWeight: 800,
                  fontSize: '13px',
                  textDecoration: 'none',
                }}
              >
                <Phone size={14} /> Medical (108)
              </a>
            </div>

            <button
              onClick={onClose}
              style={{
                width: '100%',
                padding: '12px',
                backgroundColor: '#F1F5F9',
                color: '#334155',
                border: 'none',
                borderRadius: '12px',
                fontWeight: 700,
                fontSize: '13px',
                cursor: 'pointer',
              }}
            >
              Close Window
            </button>
          </div>
        ) : (
          <div style={{ padding: '20px' }}>
            <div
              style={{
                padding: '10px 12px',
                backgroundColor: '#FEF2F2',
                border: '1px solid #FECACA',
                borderRadius: '12px',
                fontSize: '12px',
                color: '#991B1B',
                lineHeight: '1.4',
                marginBottom: '14px',
              }}
            >
              <strong>Safety Warning:</strong> Triggering an SOS logs your exact device GPS coordinates and escalates directly to the Sakhi Sevak Emergency Desk and local law enforcement.
            </div>

            <div style={{ marginBottom: '14px' }}>
              <label style={{ display: 'block', fontSize: '12px', fontWeight: 800, color: '#0A2540', marginBottom: '6px' }}>
                Select Emergency Type
              </label>
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' }}>
                {[
                  { key: 'emergency', label: '🚨 Immediate Danger' },
                  { key: 'harassment', label: '⚠️ Threat / Misbehavior' },
                  { key: 'medical', label: '🏥 Medical Emergency' },
                  { key: 'suspicious_activity', label: '👁️ Suspicious Activity' },
                ].map((type) => (
                  <button
                    key={type.key}
                    type="button"
                    onClick={() => setAlertType(type.key)}
                    style={{
                      padding: '8px 10px',
                      borderRadius: '10px',
                      fontSize: '11.5px',
                      fontWeight: 700,
                      border: alertType === type.key ? '2px solid #DC2626' : '1px solid #E2E8F0',
                      backgroundColor: alertType === type.key ? '#FEF2F2' : '#F8FAFC',
                      color: alertType === type.key ? '#DC2626' : '#475569',
                      cursor: 'pointer',
                      textAlign: 'left',
                    }}
                  >
                    {type.label}
                  </button>
                ))}
              </div>
            </div>

            <div style={{ marginBottom: '16px' }}>
              <label style={{ display: 'block', fontSize: '12px', fontWeight: 800, color: '#0A2540', marginBottom: '6px' }}>
                Additional Details (Optional)
              </label>
              <textarea
                rows={2}
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="Briefly describe what happened..."
                style={{
                  width: '100%',
                  padding: '10px',
                  borderRadius: '10px',
                  border: '1px solid #CBD5E1',
                  fontSize: '12px',
                  outline: 'none',
                  boxSizing: 'border-box',
                  resize: 'none',
                }}
              />
            </div>

            {/* Direct 1-Tap Trigger */}
            <button
              type="button"
              onClick={handleTriggerSos}
              disabled={submitting}
              style={{
                width: '100%',
                padding: '14px',
                borderRadius: '16px',
                backgroundColor: '#DC2626',
                color: '#FFFFFF',
                border: 'none',
                fontWeight: 900,
                fontSize: '14px',
                boxShadow: '0 4px 14px rgba(220, 38, 38, 0.4)',
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '8px',
                marginBottom: '10px',
              }}
            >
              <ShieldAlert size={18} />
              {submitting ? 'Transmitting Distress Signal...' : 'TRIGGER EMERGENCY SOS NOW'}
            </button>

            {/* Direct Dial Fallback */}
            <div style={{ display: 'flex', justifyContent: 'center', gap: '16px', fontSize: '11.5px', color: '#64748B' }}>
              <span>Or dial directly:</span>
              <a href="tel:112" style={{ color: '#DC2626', fontWeight: 800, textDecoration: 'none' }}>
                📞 Police (112)
              </a>
              <a href="tel:108" style={{ color: '#0D5CA8', fontWeight: 800, textDecoration: 'none' }}>
                🚑 Medical (108)
              </a>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};
