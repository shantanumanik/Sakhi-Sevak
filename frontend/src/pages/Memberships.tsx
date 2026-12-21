import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { MembershipPlan } from '../types';

const DEFAULT_MEMBERSHIP_PLANS: MembershipPlan[] = [
  {
    id: 1,
    name: 'Silver Care Club',
    badge: 'Silver',
    price: 299,
    validity_months: 6,
    discount_percentage: 15,
    perks: [
      '15% off on all home service bookings',
      '2 free doorstep inspection visits',
      'Priority technician dispatch queue',
      'Zero emergency cancellation fee',
    ],
  } as any,
  {
    id: 2,
    name: 'Gold Master Club',
    badge: 'Gold',
    price: 599,
    validity_months: 12,
    discount_percentage: 20,
    perks: [
      'Flat 20% off on all bookings all year',
      'Unlimited free doorstep inspections',
      'Guaranteed technician arrival under 30 mins',
      '30-Day comprehensive rework warranty',
      'Dedicated priority VIP phone support',
    ],
  } as any,
];

export const Memberships: React.FC = () => {
  const { user } = useAuth();
  const navigate = useNavigate();

  const [plans, setPlans] = useState<MembershipPlan[]>(DEFAULT_MEMBERSHIP_PLANS);
  const [loading, setLoading] = useState<boolean>(false);

  useEffect(() => {
    const fetchPlans = async () => {
      try {
        const res = await apiClient.get('/memberships');
        if (res.data.membership_plans && res.data.membership_plans.length > 0) {
          setPlans(res.data.membership_plans);
        }
      } catch (err) {
        console.warn('Failed to load membership plans from API, fallback data remains active:', err);
      } finally {
        setLoading(false);
      }
    };

    fetchPlans();
  }, []);

  const handleJoinPlan = (planId: number) => {
    if (!user) {
      navigate('/login?redirect=/memberships');
      return;
    }
    navigate(`/checkout/${planId}?type=membership`);
  };

  return (
    <div style={{ padding: 'calc(env(safe-area-inset-top, 36px) + 14px) 16px 120px 16px', width: '100%', boxSizing: 'border-box' }} className="max-w-xl mx-auto">
      {/* Breadcrumbs (Matching public_memberships.blade.php) */}
      <div className="breadcrumb-trail" style={{ marginBottom: '16px', fontSize: '13px', color: '#64748B' }}>
        <NavLink to="/" style={{ color: '#0D5CA8', textDecoration: 'none', fontWeight: 600 }}>Home</NavLink>
        <span style={{ margin: '0 6px' }}>/</span>
        <span>Sakhi Sevak Plus Membership</span>
      </div>

      {/* Header Banner */}
      <div style={{ textAlign: 'center', marginBottom: '28px' }}>
        <div
          className="plus-gold-pill"
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            background: '#FEF3C7',
            color: '#92400E',
            fontSize: '11px',
            fontWeight: 800,
            padding: '4px 12px',
            borderRadius: '9999px',
            marginBottom: '10px',
            border: '1px solid #FDE68A',
            letterSpacing: '0.4px',
          }}
        >
          <span>👑</span> SAKHI SEVAK PLUS HOME CARE CLUB
        </div>
        <h1
          className="plus-main-title"
          style={{
            fontSize: '24px',
            fontWeight: 800,
            color: '#0A2540',
            margin: '0 0 8px 0',
            lineHeight: 1.25,
            letterSpacing: '-0.3px',
          }}
        >
          Save Up to 20% on Every Home Service
        </h1>
        <p
          className="plus-main-sub"
          style={{
            fontSize: '13px',
            color: '#64748B',
            margin: '0 auto',
            lineHeight: 1.45,
            maxWidth: '480px',
          }}
        >
          Join thousands of smart homeowners across SaatKrupa who enjoy fixed discounts, zero cancellation charges, and priority technician arrival.
        </p>
      </div>

      {/* Plans List */}
      {loading ? (
        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '30vh', gap: '10px' }}>
          <div style={{ width: '32px', height: '32px', border: '3px solid #0D5CA8', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 0.8s linear infinite' }} />
          <p style={{ fontSize: '12.5px', color: '#64748B' }}>Loading exclusive membership plans...</p>
        </div>
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '20px', marginBottom: '40px' }}>
          {plans.map((plan) => {
            const isGold = (plan.badge || '').toLowerCase() === 'gold';
            const isCurrent = user?.membership_plan_id === plan.id;
            const perksList = Array.isArray(plan.perks)
              ? plan.perks
              : typeof plan.perks === 'string'
              ? JSON.parse(plan.perks || '[]')
              : [
                  `${Number(plan.discount_percentage || 15).toFixed(0)}% off on all service bookings`,
                  'Priority booking dispatch queue',
                  'Dedicated customer support assistance',
                ];

            return (
              <div
                key={plan.id}
                className={`plan-card-luxury ${isGold ? 'plan-gold-highlight' : ''}`}
                style={{
                  background: '#111827',
                  borderRadius: '24px',
                  border: isGold ? '2px solid #F59E0B' : '1px solid #374151',
                  padding: '28px 22px',
                  display: 'flex',
                  flexDirection: 'column',
                  position: 'relative',
                  boxShadow: isGold ? '0 8px 24px rgba(245, 158, 11, 0.2)' : '0 4px 12px rgba(0,0,0,0.15)',
                }}
              >
                {isGold && (
                  <div
                    className="popular-ribbon"
                    style={{
                      position: 'absolute',
                      top: '-12px',
                      left: '50%',
                      transform: 'translateX(-50%)',
                      background: 'linear-gradient(90deg, #F59E0B, #D97706)',
                      color: '#000000',
                      fontSize: '11px',
                      fontWeight: 800,
                      padding: '4px 14px',
                      borderRadius: '9999px',
                      letterSpacing: '0.5px',
                      boxShadow: '0 2px 6px rgba(0,0,0,0.2)',
                    }}
                  >
                    ⭐ MOST POPULAR
                  </div>
                )}

                <div className="plan-tier-header" style={{ marginBottom: '14px' }}>
                  <span
                    className="tier-badge-label"
                    style={{
                      fontSize: '12px',
                      fontWeight: 800,
                      color: isGold ? '#F59E0B' : '#9CA3AF',
                      textTransform: 'uppercase',
                      letterSpacing: '0.5px',
                    }}
                  >
                    {plan.badge || 'SILVER'}
                  </span>
                  <h3
                    className="tier-name"
                    style={{
                      fontSize: '22px',
                      fontWeight: 800,
                      color: '#FFFFFF',
                      margin: '4px 0 0 0',
                    }}
                  >
                    {plan.name}
                  </h3>
                </div>

                <div className="plan-pricing-area" style={{ marginBottom: '16px' }}>
                  <div className="price-row" style={{ display: 'flex', alignItems: 'baseline', gap: '4px', marginBottom: '8px' }}>
                    <span className="curr-symbol" style={{ fontSize: '20px', fontWeight: 800, color: '#F59E0B' }}>
                      ₹
                    </span>
                    <span className="price-digits" style={{ fontSize: '40px', fontWeight: 900, color: '#FFFFFF' }}>
                      {Number(plan.price).toFixed(0)}
                    </span>
                    <span className="validity-text" style={{ fontSize: '13px', color: '#9CA3AF' }}>
                      / {plan.duration_days} days
                    </span>
                  </div>

                  <div
                    className="plan-discount-banner"
                    style={{
                      background: 'rgba(245, 158, 11, 0.15)',
                      color: '#FDE047',
                      fontSize: '13px',
                      fontWeight: 700,
                      padding: '6px 12px',
                      borderRadius: '8px',
                      textAlign: 'center',
                    }}
                  >
                    Save {Number(plan.discount_percentage || 10).toFixed(0)}% on all bookings
                  </div>
                </div>

                <ul className="plan-perks-checklist" style={{ listStyle: 'none', padding: 0, margin: '0 0 24px 0' }}>
                  {perksList.map((perk: string, idx: number) => (
                    <li
                      key={idx}
                      style={{
                        fontSize: '13px',
                        color: '#E5E7EB',
                        marginBottom: '10px',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '8px',
                        lineHeight: 1.4,
                      }}
                    >
                      <span className="check-icon" style={{ color: '#10B981', fontWeight: 800 }}>
                        ✓
                      </span>
                      <span>{perk}</span>
                    </li>
                  ))}
                </ul>

                <div className="plan-cta-wrap">
                  <button
                    onClick={() => handleJoinPlan(plan.id)}
                    className="btn-join-plus"
                    style={{
                      display: 'block',
                      width: '100%',
                      textAlign: 'center',
                      background: isGold
                        ? 'linear-gradient(90deg, #F59E0B, #D97706)'
                        : '#0D5CA8',
                      color: isGold ? '#000000' : '#FFFFFF',
                      fontSize: '14px',
                      fontWeight: 800,
                      padding: '13px',
                      borderRadius: '12px',
                      border: 'none',
                      cursor: 'pointer',
                      boxShadow: isGold
                        ? '0 4px 14px rgba(245, 158, 11, 0.35)'
                        : '0 4px 12px rgba(13, 92, 168, 0.25)',
                    }}
                  >
                    {isCurrent ? 'Current Active Plan' : `Join ${plan.badge || 'Plan'}`}
                  </button>
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* Membership FAQs */}
      <div
        className="faq-card-container"
        style={{
          background: '#FFFFFF',
          borderRadius: '20px',
          border: '1.5px solid #E2E8F0',
          padding: '20px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <h3 style={{ fontSize: '16px', fontWeight: 800, color: '#0A2540', margin: '0 0 14px 0' }}>
          Frequently Asked Questions
        </h3>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
          <div>
            <h4 style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
              How is the discount applied to my bookings?
            </h4>
            <p style={{ fontSize: '12.5px', color: '#64748B', margin: 0, lineHeight: 1.45 }}>
              The discount is calculated dynamically and deducted instantly at checkout on every eligible service booking. You do not need to enter any promo code.
            </p>
          </div>

          <div style={{ paddingTop: '10px', borderTop: '1px solid #F1F5F9' }}>
            <h4 style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
              What does Priority Technician Dispatch mean?
            </h4>
            <p style={{ fontSize: '12.5px', color: '#64748B', margin: 0, lineHeight: 1.45 }}>
              Your service requests are pushed directly to the top of our verified technician dispatch queue in SaatKrupa, ensuring acceptance within 15 minutes.
            </p>
          </div>

          <div style={{ paddingTop: '10px', borderTop: '1px solid #F1F5F9' }}>
            <h4 style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
              How do refunds work if I need to cancel?
            </h4>
            <p style={{ fontSize: '12.5px', color: '#64748B', margin: 0, lineHeight: 1.45 }}>
              As a Sakhi Sevak Plus member, you enjoy zero cancellation fees on services cancelled prior to technician work start. Your payment is instantly refunded to your in-app wallet.
            </p>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Memberships;
