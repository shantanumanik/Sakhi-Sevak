import React, { useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { ArrowLeft, CheckCircle2 } from 'lucide-react';

const sentiments = ['Very Poor', 'Poor', 'Fair', 'Good', 'Excellent'];

export const BookingReview: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();

  const [rating, setRating] = useState<number>(4);
  const [comment, setComment] = useState<string>('Very professional and on time. Did a great job!');
  const [tipAmount, setTipAmount] = useState<number>(0);
  const [isCustomTip, setIsCustomTip] = useState<boolean>(false);
  const [customTipInput, setCustomTipInput] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [success, setSuccess] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);

  const tipOptions = [0, 30, 50, 100, 200];

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);

    const finalTip = isCustomTip ? Math.max(0, parseFloat(customTipInput) || 0) : tipAmount;

    try {
      await apiClient.post(`/bookings/${id}/review`, {
        rating,
        comment,
        tip_amount: finalTip > 0 ? finalTip : undefined,
      });

      setSuccess(true);
      setTimeout(() => {
        navigate('/customer/bookings');
      }, 1500);
    } catch (err: any) {
      setError(err.response?.data?.message || 'Failed to submit review.');
      setSubmitting(false);
    }
  };

  return (
    <div className="w-full max-w-md mx-auto px-4 pt-[calc(env(safe-area-inset-top,12px)+8px)] pb-24">
      {/* Top App Navigation Header (Matching Screen 9) */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', padding: '4px 0' }}>
        <button
          onClick={() => navigate(-1)}
          style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', width: '36px', height: '36px', background: 'none', border: 'none', color: '#0A2540', cursor: 'pointer' }}
          title="Back"
        >
          <ArrowLeft size={20} />
        </button>

        <h1 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', margin: 0, textAlign: 'center', flex: 1 }}>
          Rate Your Experience
        </h1>

        <div style={{ width: '36px' }}></div>
      </div>

      {success ? (
        <div style={{ background: '#FFFFFF', borderRadius: '20px', border: '1px solid #E2E8F0', padding: '32px 20px', textAlign: 'center', boxShadow: '0 4px 14px rgba(0,0,0,0.03)' }}>
          <div style={{ width: '64px', height: '64px', borderRadius: '50%', background: '#DCFCE7', color: '#16A34A', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 16px auto' }}>
            <CheckCircle2 size={36} />
          </div>
          <h2 style={{ fontSize: '19px', fontWeight: 800, color: '#0A2540', marginBottom: '6px' }}>Thank you!</h2>
          <p style={{ fontSize: '13px', color: '#64748B' }}>Your review helps our community maintain top-tier service standards.</p>
        </div>
      ) : (
        <form onSubmit={handleSubmit}>
          {error && (
            <div className="p-3 mb-4 bg-red-50 text-red-700 text-xs rounded-xl font-medium">
              {error}
            </div>
          )}

          {/* Technician Card (Matching Screen 9) */}
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '18px',
              border: '1px solid #E2E8F0',
              padding: '16px',
              marginBottom: '22px',
              display: 'flex',
              alignItems: 'center',
              gap: '14px',
              boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
            }}
          >
            <img
              src="/images/app/rakesh_review_avatar.png"
              alt="Rakesh Kumar"
              style={{ width: '56px', height: '56px', borderRadius: '50%', objectFit: 'cover', border: '2px solid #E2E8F0' }}
            />
            <div>
              <h3 style={{ fontSize: '15.5px', fontWeight: 800, color: '#0A2540', margin: '0 0 2px 0' }}>
                Rakesh Kumar
              </h3>
              <div style={{ fontSize: '12px', color: '#64748B', marginBottom: '3px' }}>
                Home Cleaning
              </div>
              <div style={{ fontSize: '11.5px', color: '#94A3B8', fontWeight: 500 }}>
                <span style={{ color: '#F5A623' }}>★</span> 14 Oct 2026, 10:00 AM
              </div>
            </div>
          </div>

          {/* 5-Star Interactive Rating (Matching Screen 9) */}
          <div style={{ textAlign: 'center', marginBottom: '22px' }}>
            <div style={{ display: 'flex', justifyContent: 'center', gap: '10px', fontSize: '32px', marginBottom: '4px' }}>
              {[1, 2, 3, 4, 5].map((s) => (
                <span
                  key={s}
                  onClick={() => setRating(s)}
                  style={{
                    color: s <= rating ? '#F5A623' : '#CBD5E1',
                    cursor: 'pointer',
                    userSelect: 'none',
                    transition: 'transform 0.15s',
                  }}
                  className="hover:scale-125"
                >
                  ★
                </span>
              ))}
            </div>
            <div style={{ fontSize: '13.5px', fontWeight: 700, color: '#0D5CA8' }}>
              {sentiments[rating - 1] || 'Good'}
            </div>
          </div>

          {/* Textarea: Tell us about your experience (Matching Screen 9) */}
          <div style={{ marginBottom: '20px' }}>
            <label style={{ display: 'block', fontSize: '13.5px', fontWeight: 700, color: '#0A2540', marginBottom: '8px' }}>
              Tell us about your experience
            </label>
            <div style={{ background: '#FFFFFF', border: '1.5px solid #E2E8F0', borderRadius: '16px', padding: '12px 14px', boxShadow: '0 2px 8px rgba(0,0,0,0.03)' }}>
              <textarea
                rows={4}
                maxLength={500}
                value={comment}
                onChange={(e) => setComment(e.target.value)}
                placeholder="Write your review here..."
                style={{ width: '100%', border: 'none', outline: 'none', fontSize: '13px', fontFamily: 'inherit', color: '#1E293B', resize: 'none', lineHeight: 1.45 }}
              />
              <div style={{ textAlign: 'right', fontSize: '11px', color: '#94A3B8', fontWeight: 600 }}>
                {comment.length}/500
              </div>
            </div>
          </div>

          {/* Add Photos (Optional) (Matching Screen 9) */}
          <div style={{ marginBottom: '28px' }}>
            <label style={{ display: 'block', fontSize: '13.5px', fontWeight: 700, color: '#0A2540', marginBottom: '10px' }}>
              Add Photos <span style={{ fontSize: '11.5px', fontWeight: 500, color: '#64748B' }}>(Optional)</span>
            </label>
            <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
              <div style={{ width: '64px', height: '64px', borderRadius: '14px', overflow: 'hidden', border: '1.5px solid #E2E8F0' }}>
                <img src="/images/app/srv_home_clean.png" alt="Service photo" style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
              </div>
              <div style={{ width: '64px', height: '64px', borderRadius: '14px', overflow: 'hidden', border: '1.5px solid #E2E8F0' }}>
                <img src="/images/app/srv_deep_clean.png" alt="Service photo" style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
              </div>
              <div
                onClick={() => alert('Photo gallery selector')}
                style={{
                  width: '64px',
                  height: '64px',
                  borderRadius: '14px',
                  border: '1.5px dashed #CBD5E1',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  cursor: 'pointer',
                  color: '#94A3B8',
                  fontSize: '24px',
                  background: '#F8FAFC',
                }}
              >
                +
              </div>
            </div>
          </div>

          {/* Urban Company-Style Technician Tipping */}
          <div
            style={{
              background: '#FFFFFF',
              border: '1.5px solid #E2E8F0',
              borderRadius: '18px',
              padding: '16px',
              marginBottom: '24px',
              boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '4px' }}>
              <label style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540' }}>
                Tip Your Technician 💖
              </label>
              {(isCustomTip ? parseFloat(customTipInput) || 0 : tipAmount) > 0 && (
                <span style={{ fontSize: '13px', fontWeight: 800, color: '#16A34A' }}>
                  +₹{isCustomTip ? parseFloat(customTipInput) || 0 : tipAmount}
                </span>
              )}
            </div>
            <p style={{ fontSize: '11.5px', color: '#64748B', margin: '0 0 12px 0' }}>
              100% of the tip goes directly to the technician's bank/wallet.
            </p>

            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: isCustomTip ? '10px' : '0' }}>
              {tipOptions.map((amt) => {
                const isSelected = !isCustomTip && tipAmount === amt;
                return (
                  <button
                    key={amt}
                    type="button"
                    onClick={() => {
                      setIsCustomTip(false);
                      setTipAmount(amt);
                    }}
                    style={{
                      flex: '1 0 calc(30% - 8px)',
                      padding: '8px 10px',
                      borderRadius: '12px',
                      fontSize: '12.5px',
                      fontWeight: 700,
                      border: isSelected ? '2px solid #0D5CA8' : '1px solid #CBD5E1',
                      background: isSelected ? '#EFF6FF' : '#F8FAFC',
                      color: isSelected ? '#0D5CA8' : '#334155',
                      cursor: 'pointer',
                    }}
                  >
                    {amt === 0 ? 'No Tip' : `₹${amt}`}
                  </button>
                );
              })}

              <button
                type="button"
                onClick={() => setIsCustomTip(true)}
                style={{
                  flex: '1 0 calc(30% - 8px)',
                  padding: '8px 10px',
                  borderRadius: '12px',
                  fontSize: '12.5px',
                  fontWeight: 700,
                  border: isCustomTip ? '2px solid #0D5CA8' : '1px solid #CBD5E1',
                  background: isCustomTip ? '#EFF6FF' : '#F8FAFC',
                  color: isCustomTip ? '#0D5CA8' : '#334155',
                  cursor: 'pointer',
                }}
              >
                Custom
              </button>
            </div>

            {isCustomTip && (
              <div style={{ marginTop: '8px' }}>
                <input
                  type="number"
                  min="1"
                  max="5000"
                  value={customTipInput}
                  onChange={(e) => setCustomTipInput(e.target.value)}
                  placeholder="Enter custom tip amount (e.g. ₹150)"
                  style={{
                    width: '100%',
                    padding: '8px 12px',
                    borderRadius: '10px',
                    border: '1px solid #0D5CA8',
                    fontSize: '13px',
                    outline: 'none',
                    boxSizing: 'border-box',
                  }}
                />
              </div>
            )}
          </div>

          {/* Bottom Action: Submit Review (Matching Screen 9) */}
          <button
            type="submit"
            disabled={submitting}
            style={{
              display: 'block',
              width: '100%',
              padding: '14px',
              background: '#F5A623',
              color: '#0A2540',
              fontSize: '15px',
              fontWeight: 800,
              border: 'none',
              borderRadius: '9999px',
              cursor: 'pointer',
              boxShadow: '0 4px 14px rgba(245, 166, 35, 0.35)',
            }}
          >
            {submitting ? 'Submitting...' : 'Submit Review'}
          </button>
        </form>
      )}
    </div>
  );
};