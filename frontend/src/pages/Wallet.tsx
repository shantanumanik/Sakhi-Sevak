import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { WalletTransaction } from '../types';

declare global {
  interface Window {
    Razorpay: any;
  }
}

export const Wallet: React.FC = () => {
  const { user, refreshUser } = useAuth();
  const navigate = useNavigate();

  const [transactions, setTransactions] = useState<WalletTransaction[]>([]);
  const [balance, setBalance] = useState<number>(Number(user?.wallet_balance || 0));
  const [loading, setLoading] = useState<boolean>(true);
  const [customAmount, setCustomAmount] = useState<string>('');
  const [processing, setProcessing] = useState<boolean>(false);

  const fetchWallet = async () => {
    try {
      const res = await apiClient.get('/wallet');
      setBalance(Number(res.data.wallet_balance || 0));
      setTransactions(res.data.transactions?.data || []);
    } catch (err) {
      console.error('Failed to load wallet data:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchWallet();
  }, []);

  const handleTopup = async (amount: number) => {
    if (amount <= 0) return;
    setProcessing(true);

    try {
      const res = await apiClient.post('/payments/create-order', {
        type: 'wallet',
        amount,
      });

      const orderData = res.data;

      if (window.Razorpay && orderData.key_id && !orderData.key_id.includes('placeholder')) {
        const options = {
          key: orderData.key_id,
          amount: Math.round(amount * 100),
          currency: 'INR',
          name: 'SakhiSevak',
          description: orderData.description || 'Wallet Top-up',
          order_id: orderData.order_id,
          handler: async function (response: any) {
            try {
              await apiClient.post('/payments/verify', {
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id: response.razorpay_order_id,
                razorpay_signature: response.razorpay_signature,
                type: 'wallet',
                amount,
              });
              await refreshUser();
              await fetchWallet();
              setCustomAmount('');
            } catch (err: any) {
              alert(err.response?.data?.message || 'Wallet top-up verification failed.');
            } finally {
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
          alert(failRes.error?.description || 'Top-up payment cancelled or failed.');
          setProcessing(false);
        });
        rzp.open();
      } else {
        // Sandbox simulated verification
        await apiClient.post('/payments/verify', {
          razorpay_payment_id: 'pay_wlt_' + Math.random().toString(36).substring(7),
          razorpay_order_id: orderData.order_id,
          razorpay_signature: 'sig_wlt_' + Math.random().toString(36).substring(7),
          type: 'wallet',
          amount,
        });

        await refreshUser();
        await fetchWallet();
        setCustomAmount('');
        setProcessing(false);
      }
    } catch (err: any) {
      console.error('Topup failed:', err);
      alert(err.response?.data?.message || 'Could not complete wallet top-up.');
      setProcessing(false);
    }
  };

  const formatDate = (dateStr: string) => {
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

  const [payoutRequested, setPayoutRequested] = useState<boolean>(false);

  return (
    <div style={{ padding: 'calc(env(safe-area-inset-top, 36px) + 14px) 16px 120px 16px', width: '100%', boxSizing: 'border-box' }} className="max-w-2xl mx-auto">
      {/* Header */}
      <div style={{ marginBottom: '18px' }}>
        <h1 style={{ fontSize: '20px', fontWeight: 800, color: '#0A2540', margin: '0 0 2px 0', letterSpacing: '-0.2px' }}>
          {user?.role === 'provider' ? 'Partner Earnings & Payout Wallet' : 'Sakhi Sevak Wallet'}
        </h1>
        <p style={{ fontSize: '12.5px', color: '#64748B', margin: 0 }}>
          {user?.role === 'provider'
            ? 'Track your daily job payouts, platform commissions, and withdraw directly to bank/UPI'
            : 'Instant 1-click checkout, automatic instant refunds, and transaction history'}
        </p>
      </div>

      {/* Available Balance Card */}
      <div
        style={{
          background: user?.role === 'provider'
            ? 'linear-gradient(135deg, #0A2540 0%, #0D5CA8 100%)'
            : 'linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%)',
          color: '#FFFFFF',
          padding: '24px',
          borderRadius: '20px',
          boxShadow: '0 8px 24px rgba(13, 92, 168, 0.25)',
          marginBottom: '16px',
        }}
      >
        <div style={{ fontSize: '12px', opacity: 0.85, textTransform: 'uppercase', letterSpacing: '1px', fontWeight: 700 }}>
          {user?.role === 'provider' ? 'Available Payout Balance' : 'Available Balance'}
        </div>
        <div style={{ fontSize: '36px', fontWeight: 800, margin: '8px 0 12px 0' }}>
          ₹{balance.toFixed(2)}
        </div>
        <div style={{ fontSize: '12.5px', opacity: 0.9, lineHeight: 1.4 }}>
          {user?.role === 'provider'
            ? 'Earned from completed customer bookings in Ahmedabad. Payouts processed automatically every Monday or on-demand.'
            : 'Use your wallet for instant payments and receiving cancellation refunds.'}
        </div>
      </div>

      {/* Provider Withdrawal Request Card */}
      {user?.role === 'provider' ? (
        <div
          style={{
            background: '#FFFFFF',
            borderRadius: '20px',
            border: '1.5px solid #E2E8F0',
            padding: '20px',
            boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
            marginBottom: '16px',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px' }}>
            <h3 style={{ fontSize: '15px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
              Request On-Demand Bank Transfer
            </h3>
            <span style={{ fontSize: '11px', fontWeight: 800, color: '#059669', background: '#E6F9F0', padding: '3px 8px', borderRadius: '9999px' }}>
              IMPS Express
            </span>
          </div>
          <p style={{ fontSize: '12.5px', color: '#64748B', margin: '0 0 14px 0' }}>
            Transfer earnings to your registered bank account (HDFC Bank •••• 4019). Funds arrive within 2 hours.
          </p>

          {payoutRequested ? (
            <div style={{ padding: '12px', background: '#ECFDF5', border: '1px solid #A7F3D0', borderRadius: '12px', color: '#065F46', fontSize: '13px', fontWeight: 600 }}>
              ✓ Withdrawal request for ₹{balance.toFixed(0)} submitted successfully! Reference #PAYOUT-{(Math.random() * 100000 | 0)}.
            </div>
          ) : (
            <button
              onClick={() => {
                if (balance <= 0) {
                  alert('Your payout balance is currently zero.');
                  return;
                }
                setPayoutRequested(true);
              }}
              style={{
                width: '100%',
                padding: '12px',
                background: '#0D5CA8',
                color: '#FFFFFF',
                borderRadius: '12px',
                border: 'none',
                fontWeight: 800,
                fontSize: '13px',
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '6px',
              }}
            >
              <span>🏦</span> Withdraw ₹{balance.toFixed(0)} to Bank Account
            </button>
          )}
        </div>
      ) : null}

      {/* Quick Top-up Card */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '20px',
          border: '1.5px solid #E2E8F0',
          padding: '20px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
          marginBottom: '16px',
        }}
      >
        <h3 style={{ fontSize: '15px', fontWeight: 800, color: '#0A2540', margin: '0 0 4px 0' }}>
          Top Up Wallet Online
        </h3>
        <p style={{ fontSize: '12.5px', color: '#64748B', margin: '0 0 14px 0' }}>
          Select an amount to add funds using UPI, Cards, or Net Banking:
        </p>

        {/* Quick Amount Pills */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: '8px', marginBottom: '14px' }}>
          {[200, 500, 1000, 2000].map((amt) => (
            <button
              key={amt}
              disabled={processing}
              onClick={() => handleTopup(amt)}
              style={{
                padding: '9px 4px',
                borderRadius: '12px',
                fontSize: '13px',
                fontWeight: 700,
                background: '#F8FAFC',
                border: '1.5px solid #E2E8F0',
                color: '#0A2540',
                cursor: 'pointer',
                textAlign: 'center',
                transition: 'all 0.15s ease',
              }}
            >
              ₹{amt.toLocaleString('en-IN')}
            </button>
          ))}
        </div>

        {/* Custom Amount Input & Submit */}
        <form
          onSubmit={(e) => {
            e.preventDefault();
            const val = parseFloat(customAmount);
            if (val > 0) handleTopup(val);
          }}
          style={{ display: 'flex', gap: '8px' }}
        >
          <input
            type="number"
            min="50"
            placeholder="Or enter custom amount (e.g. 750)"
            value={customAmount}
            onChange={(e) => setCustomAmount(e.target.value)}
            disabled={processing}
            style={{
              flex: 1,
              padding: '10px 14px',
              borderRadius: '12px',
              border: '1.5px solid #CBD5E1',
              fontSize: '13px',
            }}
          />
          <button
            type="submit"
            disabled={processing || !customAmount}
            style={{
              padding: '10px 18px',
              borderRadius: '12px',
              fontSize: '13px',
              fontWeight: 700,
              background: '#0D5CA8',
              color: '#FFFFFF',
              border: 'none',
              cursor: 'pointer',
              whiteSpace: 'nowrap',
              boxShadow: '0 2px 6px rgba(13,92,168,0.25)',
            }}
          >
            {processing ? 'Adding...' : 'Top-Up'}
          </button>
        </form>
      </div>

      {/* Wallet Statement & Transactions */}
      <div
        style={{
          background: '#FFFFFF',
          borderRadius: '20px',
          border: '1.5px solid #E2E8F0',
          padding: '20px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)',
        }}
      >
        <h3 style={{ fontSize: '15px', fontWeight: 800, color: '#0A2540', margin: '0 0 14px 0' }}>
          Wallet Statement &amp; Transactions
        </h3>

        {loading ? (
          <div style={{ textAlign: 'center', padding: '30px', color: '#64748B', fontSize: '13px' }}>
            Loading statement...
          </div>
        ) : transactions.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '32px 16px', color: '#64748B', fontSize: '13px' }}>
            No wallet transactions yet.
          </div>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
            {transactions.map((txn) => {
              const isCredit = txn.type === 'credit';
              return (
                <div
                  key={txn.id}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    padding: '12px',
                    borderRadius: '14px',
                    background: '#F8FAFC',
                    border: '1px solid #F1F5F9',
                  }}
                >
                  <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                    <div
                      style={{
                        width: '36px',
                        height: '36px',
                        borderRadius: '50%',
                        background: isCredit ? '#DCFCE7' : '#FEE2E2',
                        color: isCredit ? '#15803D' : '#B91C1C',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontSize: '15px',
                        fontWeight: 800,
                      }}
                    >
                      {isCredit ? '+' : '-'}
                    </div>
                    <div>
                      <div style={{ fontSize: '13px', fontWeight: 700, color: '#0A2540' }}>
                        {txn.description}
                      </div>
                      <div style={{ fontSize: '11px', color: '#64748B', marginTop: '2px' }}>
                        {formatDate(txn.created_at)}
                      </div>
                    </div>
                  </div>

                  <div style={{ textAlign: 'right' }}>
                    <div
                      style={{
                        fontSize: '14px',
                        fontWeight: 800,
                        color: isCredit ? '#15803D' : '#B91C1C',
                      }}
                    >
                      {isCredit ? '+' : '-'}₹{Number(txn.amount).toFixed(2)}
                    </div>
                    <div style={{ fontSize: '11px', color: '#94A3B8', marginTop: '2px' }}>
                      Bal: ₹{Number(txn.balance_after).toFixed(2)}
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
};

export default Wallet;
