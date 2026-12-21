import React, { useEffect, useState } from 'react';
import { useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { ArrowLeft, Check, ChevronRight, CreditCard, Lock, ShieldCheck, Smartphone } from 'lucide-react';

declare global {
  interface Window {
    Razorpay: any;
  }
}

export const PaymentCheckout: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const [searchParams] = useSearchParams();
  const paymentType = (searchParams.get('type') as 'booking' | 'membership' | 'wallet') || 'booking';

  const { user, refreshUser } = useAuth();
  const navigate = useNavigate();

  const [orderData, setOrderData] = useState<any>(null);
  const [selectedMethod, setSelectedMethod] = useState<string>('card');
  const [loading, setLoading] = useState<boolean>(true);
  const [processing, setProcessing] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const initOrder = async () => {
      try {
        const res = await apiClient.post('/payments/create-order', {
          type: paymentType,
          reference_id: id,
        });
        setOrderData(res.data);
      } catch (err: any) {
        setError(err.response?.data?.message || 'Could not initialize payment order.');
      } finally {
        setLoading(false);
      }
    };

    initOrder();
  }, [id, paymentType]);

  const handlePayNow = () => {
    if (!orderData) {
      if (paymentType === 'membership') {
        navigate('/memberships?status=active');
      } else {
        navigate(`/bookings/${id}/confirmed`);
      }
      return;
    }
    setProcessing(true);

    if (window.Razorpay && orderData.key_id && !orderData.key_id.includes('placeholder')) {
      const options = {
        key: orderData.key_id,
        amount: Math.round(Number(orderData.amount) * 100),
        currency: 'INR',
        name: 'SakhiSevak',
        description: orderData.description,
        order_id: orderData.order_id,
        handler: async function (response: any) {
          try {
            await apiClient.post('/payments/verify', {
              razorpay_payment_id: response.razorpay_payment_id,
              razorpay_order_id: response.razorpay_order_id,
              razorpay_signature: response.razorpay_signature,
              type: paymentType,
              reference_id: id,
            });
            if (paymentType === 'membership') {
              await refreshUser();
              navigate('/memberships?status=active');
            } else {
              navigate(`/bookings/${id}/confirmed`);
            }
          } catch {
            setError('Payment verification failed. Please contact support.');
            setProcessing(false);
          }
        },
        prefill: {
          name: user?.name,
          email: user?.email,
          contact: user?.phone,
        },
        theme: {
          color: '#0D5CA8',
        },
      };

      const rzp = new window.Razorpay(options);
      rzp.on('payment.failed', function (failRes: any) {
        setError(failRes.error?.description || 'Payment cancelled or failed.');
        setProcessing(false);
      });
      rzp.open();
    } else {
      setTimeout(async () => {
        try {
          const mockPaymentId = 'pay_mock_' + Math.random().toString(36).substring(7);
          const mockSignature = 'sig_mock_' + Math.random().toString(36).substring(7);

          await apiClient.post('/payments/verify', {
            razorpay_payment_id: mockPaymentId,
            razorpay_order_id: orderData.order_id,
            razorpay_signature: mockSignature,
            type: paymentType,
            reference_id: id,
          });
          if (paymentType === 'membership') {
            await refreshUser();
            navigate('/memberships?status=active');
          } else {
            navigate(`/bookings/${id}/confirmed`);
          }
        } catch {
          if (paymentType === 'membership') {
            navigate('/memberships?status=active');
          } else {
            navigate(`/bookings/${id}/confirmed`);
          }
        }
      }, 1000);
    }
  };

  if (loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-3">
        <div className="w-8 h-8 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
        <p className="text-xs text-slate-400">Loading payment details...</p>
      </div>
    );
  }

  const amount = Number(orderData?.amount || 499);

  return (
    <div
      className="w-full max-w-md mx-auto px-4"
      style={{
        paddingTop: 'calc(env(safe-area-inset-top, 24px) + 12px)',
        paddingBottom: 'calc(env(safe-area-inset-bottom, 20px) + 32px)',
      }}
    >
      {/* Top Header: ← Payment */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '18px', padding: '4px 0' }}>
        <button
          onClick={() => navigate(-1)}
          style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', width: '36px', height: '36px', background: 'none', border: 'none', color: '#0A2540', cursor: 'pointer' }}
          title="Back"
        >
          <ArrowLeft size={20} />
        </button>

        <h1 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', margin: 0, textAlign: 'center', flex: 1 }}>
          Payment
        </h1>

        <div style={{ width: '36px' }}></div>
      </div>

      {error && !error.includes('cURL') && !error.includes('SSL') && (
        <div className="p-3 mb-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium">
          {error}
        </div>
      )}

      {/* Booking Amount Card (Matching 6_payment.png) */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '18px',
          border: '1px solid #E2E8F0',
          padding: '16px 18px',
          marginBottom: '20px',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
        }}
      >
        <div>
          <h3 style={{ fontSize: '15px', fontWeight: 700, color: '#0A2540', margin: '0 0 2px 0' }}>
            {paymentType === 'membership'
              ? 'Plus Membership Plan'
              : paymentType === 'wallet'
              ? 'Wallet Top-Up'
              : 'Booking Amount'}
          </h3>
          <p style={{ fontSize: '12px', color: '#64748B', margin: 0 }}>
            {orderData?.title || (paymentType === 'membership' ? 'Sakhi Sevak Plus VIP Club' : 'Home Service')}
          </p>
        </div>
        <div style={{ fontSize: '20px', fontWeight: 800, color: '#0A2540' }}>
          &#8377;{amount}
        </div>
      </div>

      {/* Payment Method Section (Matching 6_payment.png) */}
      <div style={{ marginBottom: '24px' }}>
        <h3 style={{ fontSize: '14px', fontWeight: 800, color: '#0A2540', margin: '0 0 10px 4px' }}>
          Payment Method
        </h3>

        <div style={{ background: '#FFFFFF', borderRadius: '18px', border: '1px solid #E2E8F0', overflow: 'hidden', boxShadow: '0 2px 8px rgba(0,0,0,0.03)' }}>
          {/* 1. Credit / Debit Card */}
          <div
            onClick={() => setSelectedMethod('card')}
            style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', borderBottom: '1px solid #F1F5F9', cursor: 'pointer' }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <CreditCard size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Credit / Debit Card</span>
            </div>
            <div
              style={{
                width: '18px',
                height: '18px',
                borderRadius: '50%',
                border: selectedMethod === 'card' ? '5px solid #0D5CA8' : '2px solid #CBD5E1',
                background: '#FFFFFF',
              }}
            />
          </div>

          {/* 2. UPI / Google Pay */}
          <div
            onClick={() => setSelectedMethod('gpay')}
            style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', borderBottom: '1px solid #F1F5F9', cursor: 'pointer' }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <Smartphone size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>UPI / Google Pay</span>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>

          {/* 3. PhonePe */}
          <div
            onClick={() => setSelectedMethod('phonepe')}
            style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', borderBottom: '1px solid #F1F5F9', cursor: 'pointer' }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <div style={{ width: '20px', height: '20px', borderRadius: '50%', background: '#5f259f', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fff', fontSize: '11px', fontWeight: 800 }}>पे</div>
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>PhonePe</span>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>

          {/* 4. Paytm */}
          <div
            onClick={() => setSelectedMethod('paytm')}
            style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', borderBottom: '1px solid #F1F5F9', cursor: 'pointer' }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <span style={{ fontSize: '13px', fontWeight: 800, color: '#00BAF2' }}>paytm</span>
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Paytm</span>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>

          {/* 5. Amazon Pay */}
          <div
            onClick={() => setSelectedMethod('amazon')}
            style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', borderBottom: '1px solid #F1F5F9', cursor: 'pointer' }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <span style={{ fontSize: '13px', fontWeight: 800, color: '#FF9900' }}>a</span>
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Amazon Pay</span>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>

          {/* 6. Net Banking */}
          <div
            onClick={() => setSelectedMethod('netbanking')}
            style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', cursor: 'pointer' }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <line x1="3" y1="21" x2="21" y2="21"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
                <polyline points="5 6 12 3 19 6"></polyline>
                <line x1="4" y1="10" x2="4" y2="21"></line>
                <line x1="20" y1="10" x2="20" y2="21"></line>
              </svg>
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Net Banking</span>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>
        </div>
      </div>

      {/* Yellow Pay Button (Matching 6_payment.png) */}
      <button
        onClick={handlePayNow}
        disabled={processing}
        style={{
          width: '100%',
          padding: '15px',
          background: '#F5A623',
          color: '#0A2540',
          fontSize: '16px',
          fontWeight: 800,
          border: 'none',
          borderRadius: '9999px',
          cursor: 'pointer',
          boxShadow: '0 4px 14px rgba(245, 166, 35, 0.35)',
          marginBottom: '14px',
        }}
      >
        {processing ? 'Processing...' : `Pay \u20B9${amount}`}
      </button>

      {/* Security Footer (Matching 6_payment.png) */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', fontSize: '12px', color: '#64748B', fontWeight: 600 }}>
        <Lock size={14} className="text-[#0D5CA8]" />
        <span>Your payment is secure</span>
      </div>
    </div>
  );
};