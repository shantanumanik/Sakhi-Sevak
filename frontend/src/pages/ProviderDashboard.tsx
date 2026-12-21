import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { Booking, BookingOffer } from '../types';
import { optimizeImageFile } from '../utils/image';
import {
  AlertCircle,
  ArrowRight,
  Camera,
  CheckCircle2,
  ChevronRight,
  Clock,
  Compass,
  ExternalLink,
  Image as ImageIcon,
  KeyRound,
  MapPin,
  MessageCircle,
  Navigation,
  Phone,
  PlusCircle,
  Radio,
  RefreshCw,
  ShieldCheck,
  Sparkles,
  Star,
  TrendingUp,
  Wallet,
  Wrench,
  XCircle,
  Zap,
} from 'lucide-react';
import { BookingChatModal } from '../components/chat/BookingChatModal';
import { useBodyScrollLock } from '../hooks/useBodyScrollLock';

export const ProviderDashboard: React.FC = () => {
  const { user } = useAuth();
  const navigate = useNavigate();

  const [metrics, setMetrics] = useState<any>({});
  const [activeJobs, setActiveJobs] = useState<any[]>([]);
  const [offers, setOffers] = useState<any[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [isOnline, setIsOnline] = useState<boolean>(true);
  const [simulating, setSimulating] = useState<boolean>(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // OTP Verification Modal
  const [otpModalJob, setOtpModalJob] = useState<any | null>(null);
  const [otpInput, setOtpInput] = useState<string>('');
  const [otpError, setOtpError] = useState<string | null>(null);
  const [chatJob, setChatJob] = useState<any | null>(null);

  // Addon Scope Expansion Modal
  const [addonModalJob, setAddonModalJob] = useState<any | null>(null);
  const [rateCards, setRateCards] = useState<any[]>([]);
  const [selectedRateCardId, setSelectedRateCardId] = useState<string>('');
  const [addonTitle, setAddonTitle] = useState<string>('');
  const [addonType, setAddonType] = useState<string>('spare_part');
  const [addonAmount, setAddonAmount] = useState<string>('');
  const [addonQuantity, setAddonQuantity] = useState<number>(1);
  const [addonNotes, setAddonNotes] = useState<string>('');
  const [submittingAddon, setSubmittingAddon] = useState<boolean>(false);

  // Photo Evidence Modal
  const [photoModalJob, setPhotoModalJob] = useState<any | null>(null);
  const [photoType, setPhotoType] = useState<'before' | 'after'>('before');
  const [selectedFiles, setSelectedFiles] = useState<FileList | null>(null);
  const [uploadingPhotos, setUploadingPhotos] = useState<boolean>(false);

  // UPI Payout & TDS Modal
  const [showPayoutModal, setShowPayoutModal] = useState<boolean>(false);
  const [payoutUpi, setPayoutUpi] = useState<string>('');
  const [savingUpi, setSavingUpi] = useState<boolean>(false);
  const [withdrawAmount, setWithdrawAmount] = useState<string>('500');
  const [withdrawing, setWithdrawing] = useState<boolean>(false);
  const [payoutLedger, setPayoutLedger] = useState<any | null>(null);

  // Partner Subscription & Club Modal
  const [showSubscriptionModal, setShowSubscriptionModal] = useState<boolean>(false);
  const [subscriptionPlans, setSubscriptionPlans] = useState<any[]>([]);
  const [subscribingPlanId, setSubscribingPlanId] = useState<number | null>(null);

  useBodyScrollLock(
    Boolean(otpModalJob || addonModalJob || photoModalJob || showPayoutModal || showSubscriptionModal || chatJob)
  );

  const fetchSubscriptionPlans = async () => {
    try {
      const res = await apiClient.get('/provider/subscription-plans');
      setSubscriptionPlans(res.data.plans || []);
    } catch (e) {
      // quiet
    }
  };

  const handleSubscribePlan = async (plan: any) => {
    if (!confirm(`Subscribe to ${plan.name} for ₹${plan.price}? Fee will be deducted from your wallet balance.`)) {
      return;
    }
    setSubscribingPlanId(plan.id);
    try {
      const res = await apiClient.post('/provider/subscribe', {
        plan_id: plan.id,
        payment_method: 'wallet',
      });
      alert(res.data.message || 'Subscribed successfully!');
      setShowSubscriptionModal(false);
      fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to subscribe.');
    } finally {
      setSubscribingPlanId(null);
    }
  };

  const fetchPayouts = async () => {
    try {
      const res = await apiClient.get('/provider/payouts');
      setPayoutLedger(res.data);
      if (res.data.upi_id) setPayoutUpi(res.data.upi_id);
    } catch (e) {
      // quiet
    }
  };

  const handleSaveUpi = async (e: React.FormEvent) => {
    e.preventDefault();
    setSavingUpi(true);
    try {
      await apiClient.post('/provider/payout-account', { upi_id: payoutUpi });
      alert('UPI Payout account saved successfully!');
      fetchPayouts();
      fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to save UPI ID.');
    } finally {
      setSavingUpi(false);
    }
  };

  const handleWithdraw = async (e: React.FormEvent) => {
    e.preventDefault();
    setWithdrawing(true);
    try {
      const res = await apiClient.post('/provider/withdraw', {
        amount: Number(withdrawAmount),
        upi_id: payoutUpi,
      });
      alert(res.data.message || 'Instant withdrawal processed!');
      fetchPayouts();
      fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to process withdrawal.');
    } finally {
      setWithdrawing(false);
    }
  };

  const fetchDashboard = async () => {
    try {
      const [dashRes, offersRes] = await Promise.all([
        apiClient.get('/provider/dashboard'),
        apiClient.get('/provider/offers'),
      ]);

      setMetrics(dashRes.data);
      setActiveJobs(dashRes.data.active_jobs || []);
      setOffers(offersRes.data.data || []);
      if (typeof dashRes.data.is_available === 'boolean') {
        setIsOnline(dashRes.data.is_available);
      }
    } catch (err) {
      console.error('Failed to load provider metrics:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchDashboard();
    // Auto refresh offers every 30s
    const timer = setInterval(fetchDashboard, 30000);
    return () => clearInterval(timer);
  }, []);

  // Background Live GPS Location Reporter while en-route or online
  useEffect(() => {
    const hasEnRouteJob = activeJobs.some((j) => j.status === 'on_the_way');
    if ((!isOnline && !hasEnRouteJob) || !navigator.geolocation) return;

    const reportLocation = () => {
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const enRouteJob = activeJobs.find((j) => j.status === 'on_the_way');
          if (enRouteJob) {
            apiClient.post(`/provider/jobs/${enRouteJob.id}/telematics`, {
              latitude: pos.coords.latitude,
              longitude: pos.coords.longitude,
              speed: pos.coords.speed ? Math.round(pos.coords.speed * 3.6) : undefined,
              heading: pos.coords.heading ? Math.round(pos.coords.heading) : undefined,
            }).catch(() => {});
          } else {
            apiClient.post('/provider/location', {
              latitude: pos.coords.latitude,
              longitude: pos.coords.longitude,
            }).catch(() => {});
          }
        },
        () => {},
        { enableHighAccuracy: true, timeout: 8000 }
      );
    };

    reportLocation();
    const locTimer = setInterval(reportLocation, 15000);
    return () => clearInterval(locTimer);
  }, [isOnline, activeJobs]);

  const handleToggleShift = async () => {
    try {
      const targetState = !isOnline;
      const res = await apiClient.post('/provider/toggle-shift', {
        is_online: targetState,
      });
      setIsOnline(res.data.is_online);
      if (res.data.is_online && navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            apiClient.post('/provider/location', {
              latitude: pos.coords.latitude,
              longitude: pos.coords.longitude,
            }).catch(() => {});
          },
          () => {},
          { enableHighAccuracy: true, timeout: 8000 }
        );
      }
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to toggle duty status.');
    }
  };

  const handleSimulateOffer = async () => {
    setSimulating(true);
    try {
      try {
        const res = await apiClient.post('/provider/simulate-offer');
        await fetchDashboard();
        if (res.data?.offer?.booking) {
          window.scrollTo({ top: 150, behavior: 'smooth' });
        }
        return;
      } catch (err: any) {
        // Fallback: If simulate-offer route is missing on live server, dispatch via real booking
        if (err.response?.status === 404) {
          const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];
          await apiClient.post('/bookings', {
            service_id: 1,
            scheduled_date: tomorrow,
            scheduled_time: '11:00 AM',
            address: 'B-402, Shivalik Residency, Vastrapur',
            city: 'Ahmedabad',
            state: 'Gujarat',
            pincode: '380015',
            payment_mode: 'cash',
          });
          await fetchDashboard();
          window.scrollTo({ top: 150, behavior: 'smooth' });
          return;
        }
        throw err;
      }
    } catch (err: any) {
      alert(err.response?.data?.message || 'Could not simulate offer.');
    } finally {
      setSimulating(false);
    }
  };

  const handleAcceptOffer = async (offerId: number) => {
    setActionLoading(offerId);
    try {
      await apiClient.post(`/provider/offers/${offerId}/accept`);
      await fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Could not accept offer.');
    } finally {
      setActionLoading(null);
    }
  };

  const handleRejectOffer = async (offerId: number) => {
    setActionLoading(offerId);
    try {
      await apiClient.post(`/provider/offers/${offerId}/reject`);
      await fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Could not decline offer.');
    } finally {
      setActionLoading(null);
    }
  };

  const handleUpdateStatus = async (bookingId: number, status: string, otp?: string) => {
    setActionLoading(bookingId);
    try {
      await apiClient.post(`/provider/jobs/${bookingId}/update-status`, {
        status,
        otp,
      });
      setOtpModalJob(null);
      setOtpInput('');
      setOtpError(null);
      await fetchDashboard();
    } catch (err: any) {
      if (status === 'in_progress') {
        setOtpError(err.response?.data?.message || 'Invalid Start OTP. Ask customer for 4-digit code.');
      } else {
        alert(err.response?.data?.message || 'Could not update status.');
      }
    } finally {
      setActionLoading(null);
    }
  };

  const openAddonModal = async (job: any) => {
    setAddonModalJob(job);
    setSelectedRateCardId('');
    setAddonTitle('');
    setAddonType('spare_part');
    setAddonAmount('');
    setAddonQuantity(1);
    setAddonNotes('');
    try {
      const res = await apiClient.get(`/rate-cards?category_id=${job.service?.category_id || ''}`);
      setRateCards(res.data.rate_cards || []);
    } catch (e) {
      console.error('Failed to load rate cards', e);
    }
  };

  const handleRateCardChange = (cardId: string) => {
    setSelectedRateCardId(cardId);
    if (!cardId) return;
    const card = rateCards.find((c) => String(c.id) === cardId);
    if (card) {
      setAddonTitle(card.item_name);
      setAddonType(card.type || 'spare_part');
      setAddonAmount(String(Number(card.price) * addonQuantity));
    }
  };

  const handleQuantityChange = (q: number) => {
    const qty = Math.max(1, q);
    setAddonQuantity(qty);
    if (selectedRateCardId) {
      const card = rateCards.find((c) => String(c.id) === selectedRateCardId);
      if (card) {
        setAddonAmount(String(Number(card.price) * qty));
      }
    }
  };

  const handleSubmitAddon = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!addonModalJob) return;
    setSubmittingAddon(true);
    try {
      await apiClient.post(`/provider/jobs/${addonModalJob.id}/addons`, {
        rate_card_id: selectedRateCardId ? Number(selectedRateCardId) : undefined,
        title: addonTitle,
        type: addonType,
        amount: Number(addonAmount),
        quantity: addonQuantity,
        notes: addonNotes,
      });
      alert('Extra scope requested successfully! Customer has been notified for in-app approval.');
      setAddonModalJob(null);
      await fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to submit addon request.');
    } finally {
      setSubmittingAddon(false);
    }
  };

  const handleUploadPhotos = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!photoModalJob || !selectedFiles || selectedFiles.length === 0) return;
    setUploadingPhotos(true);
    try {
      const formData = new FormData();
      for (let i = 0; i < selectedFiles.length; i++) {
        const optimized = await optimizeImageFile(selectedFiles[i]);
        formData.append('photos[]', optimized);
      }
      const endpoint = photoType === 'before'
        ? `/provider/jobs/${photoModalJob.id}/before-photos`
        : `/provider/jobs/${photoModalJob.id}/after-photos`;

      await apiClient.post(endpoint, formData);
      alert(`${photoType === 'before' ? 'Pre-work' : 'Post-work'} photos uploaded successfully.`);
      setPhotoModalJob(null);
      setSelectedFiles(null);
      await fetchDashboard();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to upload photos.');
    } finally {
      setUploadingPhotos(false);
    }
  };

  const displayName = user?.name?.replace(/\s*\([^)]*\)/, '') || 'Rajesh Verma';
  const roleTitle = user?.skills?.join(', ') || 'Certified Electrician';

  return (
    <div className="min-h-screen bg-[#F6F8FD] pb-24 px-4 pt-4">
      <div className="max-w-3xl mx-auto space-y-4">
        {/* Partner Top Bar */}
        <div className="bg-white rounded-3xl p-4 shadow-sm border border-slate-200/90 flex items-center justify-between gap-3">
          <div className="flex items-center gap-3 min-w-0">
            <div className="relative shrink-0">
              <img
                src={user?.avatar || '/images/app/user_avatar_hd.png'}
                alt={displayName}
                className="w-12 h-12 rounded-2xl object-cover border-2 border-[#0D5CA8]/20 shadow-sm"
              />
              <span
                className={`absolute -bottom-1 -right-1 w-4 h-4 rounded-full border-2 border-white ${
                  isOnline ? 'bg-emerald-500' : 'bg-slate-400'
                }`}
              />
            </div>
            <div className="min-w-0">
              <div className="flex items-center gap-1.5">
                <h1 className="text-base font-black text-[#0A2540] leading-tight">
                  {displayName}
                </h1>
                <ShieldCheck size={16} className="text-emerald-600 shrink-0" />
              </div>
              <div className="flex items-center gap-1.5 mt-1">
                <span className="text-[10px] font-black uppercase text-[#0D5CA8] bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">
                  {roleTitle}
                </span>
                <span className="text-[11px] font-medium text-slate-500">
                  • Ahmedabad
                </span>
              </div>
            </div>
          </div>

          {/* Duty Toggle Button */}
          <button
            onClick={handleToggleShift}
            className={`shrink-0 whitespace-nowrap flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-black transition cursor-pointer shadow-xs ${
              isOnline
                ? 'bg-emerald-50 text-emerald-700 border border-emerald-300 hover:bg-emerald-100'
                : 'bg-slate-100 text-slate-500 border border-slate-300 hover:bg-slate-200'
            }`}
          >
            <span
              className={`w-2.5 h-2.5 rounded-full ${
                isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'
              }`}
            />
            <span>{isOnline ? 'ONLINE' : 'OFFLINE'}</span>
          </button>
        </div>

        {/* 4 Hero KPI Cards */}
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          {/* Wallet / Earnings */}
          <div
            onClick={() => {
              setShowPayoutModal(true);
              fetchPayouts();
            }}
            className="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-sm hover:border-[#0D5CA8]/50 transition cursor-pointer block"
          >
            <div className="flex items-center justify-between text-slate-400 mb-1">
              <span className="text-[11px] font-bold">UPI Payouts</span>
              <Wallet size={14} className="text-[#0D5CA8]" />
            </div>
            <div className="text-xl font-black text-[#0A2540]">
              ₹{Number(metrics.wallet_balance || user?.wallet_balance || 0).toFixed(0)}
            </div>
            <span className="text-[10px] text-emerald-600 font-bold flex items-center gap-0.5 mt-0.5">
              Instant UPI <ArrowRight size={10} />
            </span>
          </div>

          {/* Completed Jobs */}
          <div className="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-sm">
            <div className="flex items-center justify-between text-slate-400 mb-1">
              <span className="text-[11px] font-bold">Jobs Done</span>
              <CheckCircle2 size={14} className="text-emerald-600" />
            </div>
            <div className="text-xl font-black text-[#0A2540]">
              {metrics.completed_jobs_count || 0}
            </div>
            <span className="text-[10px] text-slate-400 font-medium">100% Verified</span>
          </div>

          {/* Rating */}
          <div className="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-sm">
            <div className="flex items-center justify-between text-slate-400 mb-1">
              <span className="text-[11px] font-bold">Rating</span>
              <Star size={14} className="text-amber-500 fill-amber-500" />
            </div>
            <div className="text-xl font-black text-[#0A2540] flex items-baseline gap-1">
              {metrics.rating || 5.0}
              <span className="text-[10px] text-amber-600 font-bold">★ Top</span>
            </div>
            <span className="text-[10px] text-slate-400 font-medium">Customer Reviews</span>
          </div>

          {/* Listed Services */}
          <NavLink
            to="/provider/services"
            className="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-sm hover:border-purple-300 transition no-underline block"
          >
            <div className="flex items-center justify-between text-slate-400 mb-1">
              <span className="text-[11px] font-bold">My Catalog</span>
              <Wrench size={14} className="text-purple-600" />
            </div>
            <div className="text-xl font-black text-[#0A2540]">
              {metrics.services_count || 7}
            </div>
            <span className="text-[10px] text-purple-600 font-bold flex items-center gap-0.5 mt-0.5">
              Manage Rates <ArrowRight size={10} />
            </span>
          </NavLink>
        </div>

        {/* Partner Club Subscription Tier Card */}
        {metrics.subscription?.has_active_subscription ? (
          <div className="bg-gradient-to-r from-amber-500 via-yellow-500 to-amber-600 rounded-3xl p-4 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-3 overflow-hidden">
            <div className="flex items-center gap-3 min-w-0 flex-1">
              <div className="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-2xl shrink-0">
                ⭐
              </div>
              <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-1.5">
                  <span className="text-xs font-black tracking-wider uppercase bg-white/25 px-2 py-0.5 rounded-md">
                    {metrics.subscription.badge || 'PRO PARTNER'}
                  </span>
                  <span className="text-[11px] font-bold text-amber-100">
                    {metrics.subscription.days_remaining} days left
                  </span>
                </div>
                <h3 className="text-sm font-black mt-1">
                  {metrics.subscription.plan_name} — {metrics.subscription.commission_percentage}% Flat Commission
                </h3>
                <p className="text-[11px] text-amber-100 leading-tight">
                  ⚡ {metrics.subscription.priority_multiplier}x Priority Dispatch • Total Saved: ₹{metrics.subscription.total_commission_saved || 0}
                </p>
              </div>
            </div>
            <button
              onClick={() => {
                setShowSubscriptionModal(true);
                fetchSubscriptionPlans();
              }}
              className="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-white text-amber-900 font-black text-xs rounded-xl shadow hover:bg-amber-50 transition cursor-pointer shrink-0 text-center"
            >
              Change Tier
            </button>
          </div>
        ) : (
          <div className="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-4 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-indigo-500/20 overflow-hidden">
            <div className="flex items-center gap-3 min-w-0 flex-1">
              <div className="w-11 h-11 rounded-2xl bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-xl shrink-0">
                💎
              </div>
              <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-1.5">
                  <span className="text-[10px] font-black uppercase tracking-wider bg-indigo-500 text-white px-2 py-0.5 rounded shrink-0">
                    PARTNER CLUB
                  </span>
                  <span className="text-xs font-bold text-indigo-200">
                    Standard 15% Platform Commission
                  </span>
                </div>
                <h3 className="text-sm font-black mt-1 text-white">
                  Upgrade to Cut Commission to 0% – 5%
                </h3>
                <p className="text-[11px] text-slate-300 leading-tight mt-0.5">
                  Get 1.5x – 2x instant lead priority & Verified Pro badge on customer app.
                </p>
              </div>
            </div>
            <button
              onClick={() => {
                setShowSubscriptionModal(true);
                fetchSubscriptionPlans();
              }}
              className="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-black text-xs rounded-xl shadow-md transition cursor-pointer shrink-0 whitespace-nowrap flex items-center justify-center gap-1"
            >
              ⭐ Upgrade Plan
            </button>
          </div>
        )}

        {/* Urban Company-Style Partner Performance Scorecard */}
        {metrics.scorecard && (
          <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm space-y-4">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <div
                  className={`w-10 h-10 rounded-2xl flex items-center justify-center text-xl shrink-0 ${
                    metrics.scorecard.tier === 'diamond'
                      ? 'bg-purple-100 text-purple-700'
                      : metrics.scorecard.tier === 'gold'
                      ? 'bg-amber-100 text-amber-700'
                      : 'bg-slate-100 text-slate-700'
                  }`}
                >
                  {metrics.scorecard.tier === 'diamond' ? '💎' : metrics.scorecard.tier === 'gold' ? '🥇' : '🥈'}
                </div>
                <div>
                  <span className="text-[10px] font-black uppercase tracking-wider text-slate-400">
                    Partner Performance Scorecard
                  </span>
                  <h3 className="text-sm font-black text-[#0A2540]">
                    {metrics.scorecard.tier_name}
                  </h3>
                </div>
              </div>
              <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                Top Tier Partner
              </span>
            </div>

            {/* 4 Scorecard Metric Tiles */}
            <div className="grid grid-cols-4 gap-2 text-center">
              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">Rating</div>
                <div className="text-sm font-black text-[#0A2540] flex items-center justify-center gap-0.5 mt-0.5">
                  <Star size={11} className="text-amber-500 fill-amber-500" />
                  {metrics.scorecard.rating || 5.0}
                </div>
              </div>

              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">Acceptance</div>
                <div className="text-sm font-black text-emerald-600 mt-0.5">
                  {metrics.scorecard.acceptance_rate}%
                </div>
              </div>

              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">Completion</div>
                <div className="text-sm font-black text-blue-600 mt-0.5">
                  {metrics.scorecard.completion_rate}%
                </div>
              </div>

              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">On-Time</div>
                <div className="text-sm font-black text-purple-600 mt-0.5">
                  {metrics.scorecard.punctuality_rate}%
                </div>
              </div>
            </div>

            <div className="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex items-center gap-1.5">
              <Sparkles size={13} className="text-amber-500 shrink-0" />
              <span>{metrics.scorecard.next_tier_requirement}</span>
            </div>
          </div>
        )}

        {/* Partner Academy & Training Card */}
        <div className="bg-gradient-to-r from-teal-700 via-emerald-700 to-teal-800 rounded-3xl p-4 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 overflow-hidden">
          <div className="flex items-center gap-3 min-w-0 flex-1">
            <div className="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-xl shrink-0">
              🎓
            </div>
            <div className="min-w-0 flex-1">
              <span className="text-[10px] font-black uppercase tracking-wider bg-white/20 px-2 py-0.5 rounded text-teal-100 inline-block">
                ACADEMY &amp; LMS
              </span>
              <h3 className="text-sm font-black mt-0.5 text-white">
                Partner Training &amp; Skill Certification
              </h3>
              <p className="text-[11px] text-teal-100 leading-tight">
                Watch 4 video modules, pass quizzes, and earn Verified Pro badge.
              </p>
            </div>
          </div>
          <button
            onClick={() => navigate('/provider/training')}
            className="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-white text-teal-900 font-black text-xs rounded-xl shadow hover:bg-teal-50 transition cursor-pointer shrink-0 whitespace-nowrap text-center"
          >
            Start LMS &rarr;
          </button>
        </div>

        {/* Demo Dispatch Tester Banner */}
        <div className="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-4 text-white shadow-md flex flex-col sm:flex-row items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-2xl bg-white/10 backdrop-blur-sm flex items-center justify-center flex-shrink-0">
              <Zap size={22} className="text-amber-300" />
            </div>
            <div>
              <div className="flex items-center gap-2">
                <h3 className="font-extrabold text-sm text-white">Live Job Dispatch Radar</h3>
                <span className="bg-amber-400 text-slate-900 text-[10px] font-black px-2 py-0.5 rounded-full uppercase">
                  Test Flow
                </span>
              </div>
              <p className="text-xs text-blue-100 mt-0.5">
                Simulate a real-time incoming booking to test Accept → Travel → OTP → Completion.
              </p>
            </div>
          </div>

          <button
            onClick={handleSimulateOffer}
            disabled={simulating}
            className="w-full sm:w-auto px-4 py-2.5 bg-white text-[#0D5CA8] hover:bg-blue-50 font-black text-xs rounded-xl shadow transition flex items-center justify-center gap-2 flex-shrink-0 cursor-pointer disabled:opacity-50"
          >
            {simulating ? (
              <>
                <RefreshCw size={14} className="animate-spin" />
                Dispatching...
              </>
            ) : (
              <>
                <Sparkles size={14} className="text-amber-500" />
                Simulate Job Offer
              </>
            )}
          </button>
        </div>

        {/* Pending Job Offers Section */}
        {offers.length > 0 && (
          <div className="space-y-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <span className="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping" />
                <h2 className="text-base font-black text-[#0A2540]">
                  Incoming Job Requests ({offers.length})
                </h2>
              </div>
              <span className="text-[11px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">
                Action Required
              </span>
            </div>

            <div className="space-y-3">
              {offers.map((offer) => {
                const booking = offer.booking;
                return (
                  <div
                    key={offer.id}
                    className="bg-white rounded-3xl p-5 border-2 border-amber-300 shadow-md relative overflow-hidden"
                  >
                    <div className="flex items-start justify-between gap-3 mb-3">
                      <div>
                        <div className="flex items-center gap-2 mb-1">
                          <span className="text-[10px] font-black uppercase text-amber-800 bg-amber-100 px-2.5 py-0.5 rounded-full">
                            {booking?.service?.category?.name || 'On Demand'}
                          </span>
                          <span className="text-[10px] font-mono text-slate-400">
                            #{booking?.booking_number}
                          </span>
                        </div>
                        <h3 className="font-extrabold text-lg text-[#0A2540] leading-snug">
                          {booking?.service?.name}
                        </h3>
                      </div>

                      <div className="text-right">
                        <span className="text-xs text-slate-400 font-bold block">Estimated Payout</span>
                        <span className="text-xl font-black text-emerald-600 block">
                          ₹{Number(booking?.total_amount || 0).toFixed(0)}
                        </span>
                      </div>
                    </div>

                    {/* Customer & Location */}
                    <div className="bg-slate-50 p-3 rounded-2xl space-y-1.5 text-xs text-slate-600 mb-4 border border-slate-100">
                      <div className="flex items-center justify-between font-bold text-slate-800">
                        <span>Customer: {booking?.customer?.name || 'Verified Customer'}</span>
                        <span className="text-slate-400 text-[11px]">approx. 2.4 km away</span>
                      </div>
                      <div className="flex items-center gap-1.5 text-slate-500">
                        <MapPin size={13} className="text-[#0D5CA8] flex-shrink-0" />
                        <span>{booking?.address || 'Vastrapur, Satellite'}, {booking?.city || 'Ahmedabad'}</span>
                      </div>
                      <div className="flex items-center gap-1.5 text-slate-500">
                        <Clock size={13} className="text-[#0D5CA8] flex-shrink-0" />
                        <span>
                          Scheduled:{' '}
                          {booking?.scheduled_at
                            ? new Date(booking.scheduled_at).toLocaleTimeString('en-IN', {
                                hour: '2-digit',
                                minute: '2-digit',
                              })
                            : 'Immediate'}
                        </span>
                      </div>
                    </div>

                    {/* Actions */}
                    <div className="grid grid-cols-2 gap-2.5">
                      <button
                        onClick={() => handleRejectOffer(offer.id)}
                        disabled={actionLoading === offer.id}
                        className="py-3 px-4 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer flex items-center justify-center gap-1.5"
                      >
                        <XCircle size={15} /> Decline
                      </button>
                      <button
                        onClick={() => handleAcceptOffer(offer.id)}
                        disabled={actionLoading === offer.id}
                        className="py-3 px-4 text-xs font-black text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-md transition cursor-pointer flex items-center justify-center gap-1.5"
                      >
                        <CheckCircle2 size={15} /> Accept Job (₹{booking?.total_amount})
                      </button>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        )}

        {/* Urban Company-Style Partner Performance Scorecard */}
        {metrics.scorecard && (
          <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm space-y-4">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <div
                  className={`w-10 h-10 rounded-2xl flex items-center justify-center text-xl shrink-0 ${
                    metrics.scorecard.tier === 'diamond'
                      ? 'bg-purple-100 text-purple-700'
                      : metrics.scorecard.tier === 'gold'
                      ? 'bg-amber-100 text-amber-700'
                      : 'bg-slate-100 text-slate-700'
                  }`}
                >
                  {metrics.scorecard.tier === 'diamond' ? '💎' : metrics.scorecard.tier === 'gold' ? '🥇' : '🥈'}
                </div>
                <div>
                  <span className="text-[10px] font-black uppercase tracking-wider text-slate-400">
                    Partner Performance Scorecard
                  </span>
                  <h3 className="text-sm font-black text-[#0A2540]">
                    {metrics.scorecard.tier_name}
                  </h3>
                </div>
              </div>
              <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                Top Tier Partner
              </span>
            </div>

            {/* 4 Scorecard Metric Tiles */}
            <div className="grid grid-cols-4 gap-2 text-center">
              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">Rating</div>
                <div className="text-sm font-black text-[#0A2540] flex items-center justify-center gap-0.5 mt-0.5">
                  <Star size={11} className="text-amber-500 fill-amber-500" />
                  {metrics.scorecard.rating || 5.0}
                </div>
              </div>

              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">Acceptance</div>
                <div className="text-sm font-black text-emerald-600 mt-0.5">
                  {metrics.scorecard.acceptance_rate}%
                </div>
              </div>

              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">Completion</div>
                <div className="text-sm font-black text-blue-600 mt-0.5">
                  {metrics.scorecard.completion_rate}%
                </div>
              </div>

              <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div className="text-[10px] font-bold text-slate-400">On-Time</div>
                <div className="text-sm font-black text-purple-600 mt-0.5">
                  {metrics.scorecard.punctuality_rate}%
                </div>
              </div>
            </div>

            <div className="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex items-center gap-1.5">
              <Sparkles size={13} className="text-amber-500 shrink-0" />
              <span>{metrics.scorecard.next_tier_requirement}</span>
            </div>
          </div>
        )}

        {/* Partner Academy & Training Card */}
        <div className="bg-gradient-to-r from-teal-700 via-emerald-700 to-teal-800 rounded-3xl p-4 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 overflow-hidden">
          <div className="flex items-center gap-3 min-w-0 flex-1">
            <div className="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-xl shrink-0">
              🎓
            </div>
            <div className="min-w-0 flex-1">
              <span className="text-[10px] font-black uppercase tracking-wider bg-white/20 px-2 py-0.5 rounded text-teal-100 inline-block">
                ACADEMY &amp; LMS
              </span>
              <h3 className="text-sm font-black mt-0.5 text-white">
                Partner Training &amp; Skill Certification
              </h3>
              <p className="text-[11px] text-teal-100 leading-tight">
                Watch 4 video modules, pass quizzes, and earn Verified Pro badge.
              </p>
            </div>
          </div>
          <button
            onClick={() => navigate('/provider/training')}
            className="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-white text-teal-900 font-black text-xs rounded-xl shadow hover:bg-teal-50 transition cursor-pointer shrink-0 whitespace-nowrap text-center"
          >
            Start LMS &rarr;
          </button>
        </div>

        {/* Active Jobs Section */}
        <div className="space-y-3">
          <div className="flex items-center justify-between">
            <h2 className="text-base font-black text-[#0A2540]">
              Active Work Orders ({activeJobs.length})
            </h2>
            <button
              onClick={fetchDashboard}
              className="text-xs font-bold text-[#0D5CA8] flex items-center gap-1 hover:underline cursor-pointer bg-transparent border-0"
            >
              <RefreshCw size={12} /> Refresh
            </button>
          </div>

          {activeJobs.length === 0 ? (
            <div className="bg-white p-8 rounded-3xl border border-slate-200/90 text-center space-y-3 shadow-sm">
              <div className="w-14 h-14 rounded-full bg-blue-50 text-[#0D5CA8] flex items-center justify-center mx-auto">
                <Compass size={28} className="animate-spin-slow" />
              </div>
              <div>
                <h3 className="font-extrabold text-sm text-[#0A2540]">Radar Active & Searching</h3>
                <p className="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                  You are online in SaatKrupa, Ahmedabad. New customer booking dispatches will appear here immediately.
                </p>
              </div>
              <button
                onClick={handleSimulateOffer}
                disabled={simulating}
                className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#EBF5FF] text-[#0D5CA8] hover:bg-blue-100 rounded-xl text-xs font-black transition cursor-pointer"
              >
                <Zap size={14} /> Send Test Request Now
              </button>
            </div>
          ) : (
            <div className="space-y-4">
              {activeJobs.map((job) => {
                const isAccepted = job.status === 'accepted';
                const isOnTheWay = job.status === 'on_the_way';
                const isInProgress = job.status === 'in_progress';
                const destination = encodeURIComponent(`${job.address || ''}, ${job.city || 'Ahmedabad'}`);
                const mapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${destination}`;

                return (
                  <div
                    key={job.id}
                    className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm space-y-4"
                  >
                    {/* Header */}
                    <div className="flex items-start justify-between gap-3">
                      <div>
                        <div className="flex items-center gap-2 mb-1">
                          <span className="text-[10px] font-mono font-bold text-[#0D5CA8] bg-[#EBF5FF] px-2 py-0.5 rounded-full">
                            #{job.booking_number}
                          </span>
                          <span className="text-[10px] font-bold text-slate-400">
                            {job.service?.category?.name || 'Home Service'}
                          </span>
                        </div>
                        <h3 className="font-extrabold text-base text-[#0A2540]">
                          {job.service?.name}
                        </h3>
                      </div>

                      {/* Status Tag */}
                      <span
                        className={`text-[11px] font-black uppercase px-3 py-1 rounded-full ${
                          isInProgress
                            ? 'bg-purple-100 text-purple-700 animate-pulse'
                            : isOnTheWay
                            ? 'bg-amber-100 text-amber-800'
                            : 'bg-blue-100 text-[#0D5CA8]'
                        }`}
                      >
                        {job.status.replace(/_/g, ' ')}
                      </span>
                    </div>

                    {/* 4-Stage Lifecycle Stepper */}
                    <div className="bg-slate-50 p-3 rounded-2xl border border-slate-100">
                      <div className="flex items-center justify-between text-[11px] font-bold text-slate-500 mb-2">
                        <span className="text-emerald-600 flex items-center gap-1">
                          <CheckCircle2 size={12} /> 1. Accepted
                        </span>
                        <span className={isOnTheWay || isInProgress ? 'text-emerald-600 flex items-center gap-1' : 'text-slate-400'}>
                          {isOnTheWay || isInProgress ? <CheckCircle2 size={12} /> : '○'} 2. On The Way
                        </span>
                        <span className={isInProgress ? 'text-emerald-600 flex items-center gap-1' : 'text-slate-400'}>
                          {isInProgress ? <CheckCircle2 size={12} /> : '○'} 3. OTP Start
                        </span>
                        <span className="text-slate-400">
                          ○ 4. Done
                        </span>
                      </div>
                      <div className="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                        <div
                          className="bg-emerald-500 h-full transition-all duration-500"
                          style={{
                            width: isInProgress ? '75%' : isOnTheWay ? '50%' : '25%',
                          }}
                        />
                      </div>
                    </div>

                    {/* Customer & Navigation Bar */}
                    <div className="bg-slate-50 p-3.5 rounded-2xl border border-slate-100 space-y-2">
                      <div className="flex items-center justify-between">
                        <span className="font-bold text-xs text-[#0A2540]">
                          Customer: {job.customer?.name || 'Amit Sharma'}
                        </span>
                        <div className="flex items-center gap-2">
                          <button
                            type="button"
                            onClick={() => setChatJob(job)}
                            className="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-50 text-[#0D5CA8] border border-blue-200 rounded-lg text-xs font-bold shadow-xs cursor-pointer"
                          >
                            <MessageCircle size={12} /> Chat
                          </button>
                          <a
                            href={`tel:${job.customer?.phone || '9876543210'}`}
                            className="inline-flex items-center gap-1 px-2.5 py-1 bg-white text-[#0D5CA8] border border-blue-200 rounded-lg text-xs font-bold shadow-xs no-underline"
                          >
                            <Phone size={12} /> Call
                          </a>
                          <a
                            href={mapsUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 px-2.5 py-1 bg-[#0D5CA8] text-white rounded-lg text-xs font-bold shadow-xs no-underline"
                          >
                            <Navigation size={12} /> Maps
                          </a>
                        </div>
                      </div>

                      <div className="text-xs text-slate-600 flex items-start gap-1.5 pt-1 border-t border-slate-200/60">
                        <MapPin size={13} className="text-[#0D5CA8] mt-0.5 flex-shrink-0" />
                        <span>
                          {job.address}, {job.city} ({job.pincode})
                        </span>
                      </div>

                      {job.notes && (
                        <div className="text-[11px] text-amber-800 bg-amber-50 p-2 rounded-xl">
                          <strong>Note:</strong> {job.notes}
                        </div>
                      )}

                      {/* Live GPS Telematics Odometer Strip */}
                      {isOnTheWay && (
                        <div className="flex items-center justify-between bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-3 py-2 rounded-xl text-xs font-bold mt-2">
                          <div className="flex items-center gap-1.5">
                            <span className="relative flex h-2.5 w-2.5">
                              <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                              <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                            </span>
                            <span>Live GPS Streaming (Free)</span>
                          </div>
                          <div className="flex items-center gap-2 text-[11px]">
                            {job.distance_travelled_km && Number(job.distance_travelled_km) > 0 ? (
                              <span className="font-mono bg-white px-2 py-0.5 rounded-md border border-emerald-300 text-emerald-700 shadow-2xs">
                                🚗 {job.distance_travelled_km} km driven
                              </span>
                            ) : null}
                            {job.distance_km ? (
                              <span className="text-slate-500 font-medium">
                                ({job.distance_km} km left)
                              </span>
                            ) : null}
                          </div>
                        </div>
                      )}
                    </div>

                    {/* Dynamic Action Buttons for 4-Stage Progression */}
                    <div className="pt-1">
                      {isAccepted && (
                        <button
                          onClick={() => handleUpdateStatus(job.id, 'on_the_way')}
                          disabled={actionLoading === job.id}
                          className="w-full bg-[#0D5CA8] hover:bg-blue-700 text-white font-extrabold text-xs py-3.5 px-4 rounded-2xl shadow transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                          <Navigation size={16} /> Start Travel (Mark On The Way)
                        </button>
                      )}

                      {isOnTheWay && (
                        <button
                          onClick={() => setOtpModalJob(job)}
                          disabled={actionLoading === job.id}
                          className="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs py-3.5 px-4 rounded-2xl shadow transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                          <KeyRound size={16} /> Arrived at Location • Enter OTP to Begin
                        </button>
                      )}

                      {isInProgress && (
                        <div className="space-y-2">
                          {/* Extra Scope & Photo Upload Buttons */}
                          <div className="grid grid-cols-2 gap-2">
                            <button
                              onClick={() => openAddonModal(job)}
                              type="button"
                              className="w-full bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-xs py-2.5 px-3 rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                              <PlusCircle size={14} /> Add Extra Scope
                            </button>
                            <button
                              onClick={() => {
                                setPhotoModalJob(job);
                                setPhotoType(job.before_photos?.length ? 'after' : 'before');
                              }}
                              type="button"
                              className="w-full bg-slate-700 hover:bg-slate-800 text-white font-extrabold text-xs py-2.5 px-3 rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                              <Camera size={14} /> Upload Photos
                            </button>
                          </div>

                          {/* Existing Add-ons List for this Job */}
                          {job.addons && job.addons.length > 0 && (
                            <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-200 text-xs space-y-1.5">
                              <div className="font-bold text-[11px] text-slate-500 uppercase">
                                Requested Add-ons ({job.addons.length})
                              </div>
                              {job.addons.map((ad: any) => (
                                <div key={ad.id} className="flex items-center justify-between">
                                  <span className="text-slate-700 font-medium">
                                    {ad.title} (₹{ad.amount})
                                  </span>
                                  <span
                                    className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${
                                      ad.status === 'approved'
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : ad.status === 'rejected'
                                        ? 'bg-red-100 text-red-800'
                                        : 'bg-amber-100 text-amber-800'
                                    }`}
                                  >
                                    {ad.status.replace(/_/g, ' ')}
                                  </span>
                                </div>
                              ))}
                            </div>
                          )}

                          <button
                            onClick={() => handleUpdateStatus(job.id, 'completed')}
                            disabled={actionLoading === job.id}
                            className="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs py-3.5 px-4 rounded-2xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
                          >
                            <CheckCircle2 size={16} /> Service Completed • Settle Payout (₹{job.total_amount})
                          </button>
                        </div>
                      )}
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>

        {/* Partner Support / Helpline Card */}
        <div className="bg-white rounded-3xl p-4 border border-slate-200/80 text-center space-y-1 text-xs text-slate-500">
          <p className="font-bold text-[#0A2540]">Sakhi Sevak Partner Support</p>
          <p className="text-[11px]">Need assistance with a job? Call Partner Desk at 1800-SAKHI-HELP</p>
        </div>
      </div>

      {/* OTP Verification Modal */}
      {otpModalJob && (
        <div className="fixed inset-0 z-[1100] bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overscroll-contain">
          <div className="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl text-center space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div className="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto">
              <KeyRound size={28} />
            </div>

            <div>
              <h3 className="text-lg font-black text-[#0A2540]">Enter Customer 4-Digit OTP</h3>
              <p className="text-xs text-slate-500 mt-1">
                Ask <strong>{otpModalJob.customer?.name || 'Customer'}</strong> for the 4-digit code displayed on their tracking screen.
              </p>
            </div>

            {/* Demo Helper Pill */}
            {(otpModalJob.start_otp || otpModalJob.demo_otp || true) && (
              <div
                onClick={() => setOtpInput(otpModalJob.start_otp || otpModalJob.demo_otp || '4829')}
                className="bg-amber-50 border border-amber-200 p-2.5 rounded-xl text-left cursor-pointer hover:bg-amber-100 transition"
              >
                <div className="flex items-center justify-between text-[11px] font-bold text-amber-900">
                  <span>Demo Start OTP Helper</span>
                  <span className="text-[#0D5CA8] underline">Click to Fill</span>
                </div>
                <div className="font-mono text-sm font-black text-amber-800 mt-0.5">
                  Code: {otpModalJob.start_otp || otpModalJob.demo_otp || '4829'}
                </div>
              </div>
            )}

            {otpError && (
              <div className="p-3 bg-red-50 text-red-600 text-xs rounded-xl font-medium border border-red-200">
                {otpError}
              </div>
            )}

            <input
              type="text"
              maxLength={4}
              value={otpInput}
              onChange={(e) => setOtpInput(e.target.value)}
              placeholder="••••"
              className="w-36 mx-auto text-center font-mono text-3xl font-black p-2.5 bg-slate-50 border-2 border-slate-300 rounded-2xl tracking-[0.5em] focus:outline-none focus:border-indigo-600 focus:bg-white transition"
              autoFocus
            />

            <div className="grid grid-cols-2 gap-2.5 pt-2">
              <button
                onClick={() => {
                  setOtpModalJob(null);
                  setOtpInput('');
                  setOtpError(null);
                }}
                className="py-3 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer"
              >
                Cancel
              </button>
              <button
                onClick={() => handleUpdateStatus(otpModalJob.id, 'in_progress', otpInput)}
                disabled={otpInput.length < 4 || actionLoading === otpModalJob.id}
                className="bg-indigo-600 hover:bg-indigo-700 text-white py-3 text-xs font-bold rounded-xl shadow transition cursor-pointer disabled:opacity-50"
              >
                Verify & Start
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Add-on Scope Expansion Modal */}
      {addonModalJob && (
        <div className="fixed inset-0 z-[1100] bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overscroll-contain">
          <div className="bg-white rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4 animate-in fade-in zoom-in-95 duration-150 max-h-[88dvh] overflow-y-auto overscroll-contain touch-pan-y">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2">
                <div className="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                  <PlusCircle size={20} />
                </div>
                <div>
                  <h3 className="text-base font-black text-[#0A2540]">Doorstep Scope Expansion</h3>
                  <p className="text-[11px] text-slate-500">Request parts or extra labour with customer consent</p>
                </div>
              </div>
              <button
                onClick={() => setAddonModalJob(null)}
                className="text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleSubmitAddon} className="space-y-3">
              {/* Rate Card Selector */}
              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1">
                  Standard Rate Card Catalog
                </label>
                <select
                  value={selectedRateCardId}
                  onChange={(e) => handleRateCardChange(e.target.value)}
                  className="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"
                >
                  <option value="">-- Select from standard parts / labour --</option>
                  {rateCards.map((rc) => (
                    <option key={rc.id} value={rc.id}>
                      {rc.item_name} (₹{rc.price} {rc.unit ? `/${rc.unit}` : ''})
                    </option>
                  ))}
                </select>
              </div>

              {/* Title */}
              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1">
                  Item / Part Name *
                </label>
                <input
                  type="text"
                  required
                  value={addonTitle}
                  onChange={(e) => setAddonTitle(e.target.value)}
                  placeholder="e.g. AC Capacitor Replacement"
                  className="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"
                />
              </div>

              {/* Type and Quantity */}
              <div className="grid grid-cols-2 gap-2">
                <div>
                  <label className="block text-xs font-bold text-slate-700 mb-1">
                    Category Type *
                  </label>
                  <select
                    value={addonType}
                    onChange={(e) => setAddonType(e.target.value)}
                    className="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"
                  >
                    <option value="spare_part">Spare Part</option>
                    <option value="extra_labour">Extra Labour</option>
                    <option value="consumable">Consumable Material</option>
                    <option value="inspection_fee">Inspection Fee</option>
                  </select>
                </div>

                <div>
                  <label className="block text-xs font-bold text-slate-700 mb-1">
                    Quantity
                  </label>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={() => handleQuantityChange(addonQuantity - 1)}
                      className="w-8 h-8 rounded-lg bg-slate-100 font-bold text-sm text-slate-700 flex items-center justify-center cursor-pointer"
                    >
                      -
                    </button>
                    <span className="font-bold text-xs w-6 text-center">{addonQuantity}</span>
                    <button
                      type="button"
                      onClick={() => handleQuantityChange(addonQuantity + 1)}
                      className="w-8 h-8 rounded-lg bg-slate-100 font-bold text-sm text-slate-700 flex items-center justify-center cursor-pointer"
                    >
                      +
                    </button>
                  </div>
                </div>
              </div>

              {/* Amount */}
              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1">
                  Total Additional Amount (₹) *
                </label>
                <input
                  type="number"
                  required
                  min="1"
                  step="0.01"
                  value={addonAmount}
                  onChange={(e) => setAddonAmount(e.target.value)}
                  placeholder="450.00"
                  className="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-[#0D5CA8] focus:outline-none focus:border-amber-500"
                />
              </div>

              {/* Notes */}
              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1">
                  Reason / Technical Justification
                </label>
                <textarea
                  rows={2}
                  value={addonNotes}
                  onChange={(e) => setAddonNotes(e.target.value)}
                  placeholder="Explain why this part or labour is necessary..."
                  className="w-full text-xs p-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"
                />
              </div>

              <div className="grid grid-cols-2 gap-2 pt-2">
                <button
                  type="button"
                  onClick={() => setAddonModalJob(null)}
                  className="py-2.5 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submittingAddon || !addonTitle || !addonAmount}
                  className="bg-amber-500 hover:bg-amber-600 text-white py-2.5 text-xs font-bold rounded-xl shadow transition cursor-pointer disabled:opacity-50"
                >
                  {submittingAddon ? 'Submitting...' : 'Request Customer Approval'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Mandatory Job Photo Evidence Modal */}
      {photoModalJob && (
        <div className="fixed inset-0 z-[1100] bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overscroll-contain">
          <div className="bg-white rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2">
                <div className="w-9 h-9 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center">
                  <Camera size={20} />
                </div>
                <div>
                  <h3 className="text-base font-black text-[#0A2540]">Job Photo Evidence</h3>
                  <p className="text-[11px] text-slate-500">Capture proof of work to prevent disputes</p>
                </div>
              </div>
              <button
                onClick={() => setPhotoModalJob(null)}
                className="text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleUploadPhotos} className="space-y-3">
              {/* Type Switcher */}
              <div className="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                <button
                  type="button"
                  onClick={() => setPhotoType('before')}
                  className={`py-2 text-xs font-bold rounded-lg transition cursor-pointer ${
                    photoType === 'before' ? 'bg-white text-[#0A2540] shadow-xs' : 'text-slate-500'
                  }`}
                >
                  Pre-Work Inspection
                </button>
                <button
                  type="button"
                  onClick={() => setPhotoType('after')}
                  className={`py-2 text-xs font-bold rounded-lg transition cursor-pointer ${
                    photoType === 'after' ? 'bg-white text-[#0A2540] shadow-xs' : 'text-slate-500'
                  }`}
                >
                  Post-Work Finished Proof
                </button>
              </div>

              {/* Existing Photos Count */}
              <div className="text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                Current count: {photoType === 'before' ? (photoModalJob.before_photos?.length || 0) : (photoModalJob.after_photos?.length || 0)} photos uploaded
              </div>

              {/* File Input */}
              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1">
                  Select 1–3 Photos *
                </label>
                <input
                  type="file"
                  required
                  multiple
                  accept="image/*"
                  onChange={(e) => setSelectedFiles(e.target.files)}
                  className="w-full text-xs p-2 bg-slate-50 border border-slate-200 rounded-xl"
                />
              </div>

              <div className="grid grid-cols-2 gap-2 pt-2">
                <button
                  type="button"
                  onClick={() => setPhotoModalJob(null)}
                  className="py-2.5 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={uploadingPhotos || !selectedFiles || selectedFiles.length === 0}
                  className="bg-slate-800 hover:bg-slate-900 text-white py-2.5 text-xs font-bold rounded-xl shadow transition cursor-pointer disabled:opacity-50"
                >
                  {uploadingPhotos ? 'Uploading...' : 'Upload Photos'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* UPI Payouts & TDS Section 194-O Modal */}
      {showPayoutModal && (
        <div className="fixed inset-0 bg-[#0A2540]/60 z-[1100] flex items-center justify-center p-4 overscroll-contain">
          <div className="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl max-h-[88dvh] overflow-y-auto overscroll-contain touch-pan-y">
            <div className="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
              <div className="flex items-center gap-2">
                <span className="text-2xl">💸</span>
                <div>
                  <h3 className="font-extrabold text-slate-900 text-base">Instant UPI Payouts</h3>
                  <span className="text-[11px] text-slate-500 font-medium">RazorpayX Direct Settlement • TDS 194-O</span>
                </div>
              </div>
              <button
                onClick={() => setShowPayoutModal(false)}
                className="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-sm hover:bg-slate-200"
              >
                ✕
              </button>
            </div>

            {/* Current Balance & TDS Summary */}
            <div className="grid grid-cols-2 gap-2 mb-4">
              <div className="bg-blue-50 border border-blue-200 p-3 rounded-2xl text-center">
                <span className="text-[10px] uppercase font-bold text-blue-600 block">Available Balance</span>
                <span className="text-xl font-black text-blue-900">₹{Number(metrics.wallet_balance || 0).toFixed(0)}</span>
              </div>
              <div className="bg-amber-50 border border-amber-200 p-3 rounded-2xl text-center">
                <span className="text-[10px] uppercase font-bold text-amber-700 block">TDS Withheld (1%)</span>
                <span className="text-xl font-black text-amber-900">₹{Number(payoutLedger?.total_tds_withheld || 0).toFixed(2)}</span>
              </div>
            </div>

            {/* Registered UPI VPA */}
            <form onSubmit={handleSaveUpi} className="space-y-3 mb-5 p-3.5 bg-slate-50 border border-slate-200 rounded-2xl">
              <div>
                <label className="text-xs font-bold text-slate-700 block mb-1">
                  Registered UPI VPA (Direct Settlement)
                </label>
                <div className="flex gap-2">
                  <input
                    type="text"
                    required
                    value={payoutUpi}
                    onChange={(e) => setPayoutUpi(e.target.value)}
                    placeholder="e.g. mobile@upi or name@okhdfcbank"
                    className="flex-1 px-3 py-2 text-xs border border-slate-300 rounded-xl bg-white font-medium"
                  />
                  <button
                    type="submit"
                    disabled={savingUpi}
                    className="px-3 py-2 bg-[#0D5CA8] hover:bg-[#094785] text-white text-xs font-bold rounded-xl disabled:opacity-50"
                  >
                    {savingUpi ? 'Saving...' : 'Save UPI'}
                  </button>
                </div>
                <span className="text-[10px] text-slate-400 block mt-1">
                  Completed job earnings (84% net after 15% platform fee & 1% TDS) are automatically disbursed here.
                </span>
              </div>
            </form>

            {/* Instant Withdrawal Option */}
            <form onSubmit={handleWithdraw} className="space-y-3 mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-2xl">
              <div>
                <label className="text-xs font-bold text-emerald-900 block mb-1">
                  Instant Wallet Withdrawal to UPI
                </label>
                <div className="flex gap-2">
                  <input
                    type="number"
                    min="50"
                    max={Number(metrics.wallet_balance || 0)}
                    value={withdrawAmount}
                    onChange={(e) => setWithdrawAmount(e.target.value)}
                    placeholder="Amount in ₹"
                    className="flex-1 px-3 py-2 text-xs border border-emerald-300 rounded-xl bg-white font-bold text-emerald-900"
                  />
                  <button
                    type="submit"
                    disabled={withdrawing || Number(metrics.wallet_balance || 0) < 50}
                    className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow disabled:opacity-50 flex items-center gap-1"
                  >
                    <span>💸</span> {withdrawing ? 'Transferring...' : 'Withdraw'}
                  </button>
                </div>
              </div>
            </form>

            {/* TDS Compliance Card */}
            <div className="p-3 bg-amber-50/80 border border-amber-200/80 rounded-xl text-[11px] text-amber-900 space-y-1">
              <div className="font-bold flex items-center gap-1">
                <span>🛡️</span> Income Tax Section 194-O Compliance
              </div>
              <p className="text-[10px] text-amber-800 leading-relaxed">
                As per Indian tax laws for e-commerce service platforms, 1% TDS is deducted on gross booking value. Form 16A TDS certificates are generated quarterly against your PAN.
              </p>
            </div>
          </div>
        </div>
      )}

      {/* Partner Club Subscription Modal */}
      {showSubscriptionModal && (
        <div className="fixed inset-0 z-[1100] bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto overscroll-contain">
          <div className="bg-white rounded-3xl max-w-xl w-full p-5 shadow-2xl border border-slate-200 my-8">
            <div className="flex items-center justify-between pb-3 border-b border-slate-100">
              <div className="flex items-center gap-2.5">
                <div className="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl shrink-0">
                  💎
                </div>
                <div>
                  <h3 className="text-base font-black text-[#0A2540]">Partner Plus Club Plans</h3>
                  <p className="text-[11px] text-slate-500">Lower commission &amp; get first-look job leads</p>
                </div>
              </div>
              <button
                onClick={() => setShowSubscriptionModal(false)}
                className="text-slate-400 hover:text-slate-600 cursor-pointer text-lg p-1"
              >
                ✕
              </button>
            </div>

            {/* Current Status Pill & Wallet Balance */}
            <div className="flex items-center justify-between bg-slate-50 p-3 rounded-2xl border border-slate-200/80 my-3 text-xs">
              <div>
                <span className="text-slate-400 font-bold block text-[10px] uppercase">Your Current Tier</span>
                <span className="font-black text-[#0A2540]">
                  {metrics.subscription?.plan_name || 'Standard Partner (Free)'} ({metrics.subscription?.commission_percentage ?? 15}% Fee)
                </span>
              </div>
              <div className="text-right">
                <span className="text-slate-400 font-bold block text-[10px] uppercase">Wallet Balance</span>
                <span className="font-black text-emerald-600">
                  ₹{Number(metrics.wallet_balance || user?.wallet_balance || 0).toFixed(2)}
                </span>
              </div>
            </div>

            {/* Plans List */}
            <div className="space-y-3 max-h-[60vh] overflow-y-auto pr-1">
              {subscriptionPlans.length === 0 ? (
                <div className="text-center py-8 text-slate-400 text-xs">Loading available partner plans...</div>
              ) : (
                subscriptionPlans.map((plan) => {
                  const isCurrent = metrics.subscription?.plan_name === plan.name;
                  const isPlatinum = Number(plan.commission_percentage) === 0;
                  const isGold = Number(plan.commission_percentage) === 5;

                  return (
                    <div
                      key={plan.id}
                      className={`p-4 rounded-2xl border transition relative ${
                        isCurrent
                          ? 'border-emerald-500 bg-emerald-50/40 shadow-xs'
                          : isPlatinum
                          ? 'border-amber-300 bg-gradient-to-r from-amber-50/60 to-yellow-50/60'
                          : isGold
                          ? 'border-blue-200 bg-blue-50/40'
                          : 'border-slate-200 bg-white hover:border-slate-300'
                      }`}
                    >
                      {/* Top Header */}
                      <div className="flex items-start justify-between gap-2 mb-2">
                        <div>
                          <div className="flex items-center gap-2">
                            <h4 className="font-black text-sm text-[#0A2540]">{plan.name}</h4>
                            {plan.badge && (
                              <span className="text-[9px] font-black uppercase px-2 py-0.5 rounded-full bg-amber-200 text-amber-900">
                                {plan.badge}
                              </span>
                            )}
                          </div>
                          <p className="text-[11px] text-slate-500 mt-0.5 leading-snug">{plan.description}</p>
                        </div>
                        <div className="text-right shrink-0">
                          <div className="text-base font-black text-[#0A2540]">₹{Number(plan.price).toFixed(0)}</div>
                          <span className="text-[10px] text-slate-400 font-bold">/ {plan.duration_days} Days</span>
                        </div>
                      </div>

                      {/* Key Value Badges */}
                      <div className="flex flex-wrap gap-1.5 mb-3">
                        <span className={`text-[10px] font-black px-2 py-0.5 rounded-md ${
                          isPlatinum
                            ? 'bg-emerald-600 text-white'
                            : 'bg-emerald-100 text-emerald-800'
                        }`}>
                          {Number(plan.commission_percentage) === 0 ? '✨ 0% ZERO COMMISSION' : `${plan.commission_percentage}% Commission`}
                        </span>
                        <span className="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-100 text-blue-800">
                          ⚡ {plan.priority_multiplier}x Priority Dispatch
                        </span>
                      </div>

                      {/* Perks */}
                      {plan.perks && plan.perks.length > 0 && (
                        <ul className="space-y-1 mb-3.5 text-[11px] text-slate-600">
                          {plan.perks.map((perk: string, idx: number) => (
                            <li key={idx} className="flex items-center gap-1.5">
                              <span className="text-emerald-500 font-black">✓</span>
                              <span>{perk}</span>
                            </li>
                          ))}
                        </ul>
                      )}

                      {/* Subscribe Action */}
                      <button
                        type="button"
                        disabled={isCurrent || subscribingPlanId === plan.id}
                        onClick={() => handleSubscribePlan(plan)}
                        className={`w-full py-2.5 rounded-xl font-black text-xs transition cursor-pointer flex items-center justify-center gap-1.5 shadow-xs ${
                          isCurrent
                            ? 'bg-emerald-600 text-white cursor-default opacity-90'
                            : isPlatinum
                            ? 'bg-gradient-to-r from-amber-500 to-yellow-500 hover:from-amber-600 hover:to-yellow-600 text-slate-950 font-black shadow-md'
                            : 'bg-[#0D5CA8] hover:bg-[#094785] text-white'
                        }`}
                      >
                        {isCurrent ? (
                          <><span>✓</span> Active Plan ({metrics.subscription?.days_remaining} Days Remaining)</>
                        ) : subscribingPlanId === plan.id ? (
                          'Processing Subscription...'
                        ) : (
                          <>Subscribe with Wallet (₹{Number(plan.price).toFixed(0)})</>
                        )}
                      </button>
                    </div>
                  );
                })
              )}
            </div>

            <p className="text-[10px] text-center text-slate-400 mt-3">
              Subscription fee is deducted from your partner wallet. You can cancel auto-renewal anytime.
            </p>
          </div>
        </div>
      )}

      {/* In-App Direct Customer-Technician Chat Modal */}
      {chatJob && (
        <BookingChatModal
          isOpen={!!chatJob}
          onClose={() => setChatJob(null)}
          bookingId={chatJob.id}
          bookingNumber={chatJob.booking_number}
          partnerName={chatJob.customer?.name || 'Customer'}
          partnerPhone={chatJob.customer?.phone}
          isPartnerView={true}
        />
      )}
    </div>
  );
};
