import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { Service } from '../types';
import { getCurrentCoordinates, reverseGeocode } from '../utils/geo';
import {
  ArrowLeft,
  Calendar,
  CheckCircle2,
  Clock,
  CreditCard,
  DollarSign,
  Edit2,
  Gift,
  Home,
  Info,
  LocateFixed,
  MapPin,
  MessageSquare,
  Minus,
  Plus,
  Repeat,
  Shield,
  ShieldCheck,
  Sparkles,
  Tag,
  Wallet,
} from 'lucide-react';

interface DynamicSlot {
  slot: string;
  label: string;
  period: string;
  available: boolean;
  remaining_capacity: number;
  is_fast_filling?: boolean;
  reason?: string;
}

export const BookService: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const { user } = useAuth();
  const navigate = useNavigate();

  const [service, setService] = useState<Service | null>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [editingAddress, setEditingAddress] = useState<boolean>(false);

  // Form State
  const [bookingType, setBookingType] = useState<'onetime' | 'subscription'>('onetime');
  const [subscriptionFrequency, setSubscriptionFrequency] = useState<'weekly' | 'biweekly' | 'monthly' | 'custom'>('weekly');
  const [customDays, setCustomDays] = useState<string[]>(['Mon', 'Wed', 'Fri']);
  const [visitsCount, setVisitsCount] = useState<number>(4);
  const [subscriptionQuote, setSubscriptionQuote] = useState<any | null>(null);
  const [loadingQuote, setLoadingQuote] = useState<boolean>(false);
  const [quantity, setQuantity] = useState<number>(1);
  const [scheduledDate, setScheduledDate] = useState<string>(() => {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    return tomorrow.toISOString().split('T')[0];
  });
  const [scheduledTime, setScheduledTime] = useState<string>('10:00:00');
  const [timeSlot, setTimeSlot] = useState<string>('10:00 - 12:00');
  const [slots, setSlots] = useState<DynamicSlot[]>([]);
  const [loadingSlots, setLoadingSlots] = useState<boolean>(false);

  const [address, setAddress] = useState<string>(user?.address || 'B-402, Shivalik Residency, Vastrapur');
  const [houseFlatNo, setHouseFlatNo] = useState<string>('');
  const [landmark, setLandmark] = useState<string>('');
  const [addressLabel, setAddressLabel] = useState<'home' | 'work' | 'other'>('home');
  const [city, setCity] = useState<string>(user?.city || 'Ahmedabad');
  const [state, setState] = useState<string>(user?.state || 'Gujarat');
  const [pincode, setPincode] = useState<string>(user?.pincode || '380015');
  const [notes, setNotes] = useState<string>('');
  const [paymentMode, setPaymentMode] = useState<'cash' | 'wallet' | 'online'>('online');
  const [latitude, setLatitude] = useState<number | null>(null);
  const [longitude, setLongitude] = useState<number | null>(null);
  const [detectingLocation, setDetectingLocation] = useState<boolean>(false);

  const handleDetectLocation = async () => {
    setDetectingLocation(true);
    try {
      const coords = await getCurrentCoordinates();
      setLatitude(coords.latitude);
      setLongitude(coords.longitude);

      const geo = await reverseGeocode(coords.latitude, coords.longitude);
      if (geo.road || geo.suburb) {
        setAddress([geo.road, geo.suburb].filter(Boolean).join(', '));
      }
      if (geo.city) setCity(geo.city);
      if (geo.state) setState(geo.state);
      if (geo.pincode) setPincode(geo.pincode);
    } catch (err: any) {
      alert(err.message || 'Could not fetch device GPS location.');
    } finally {
      setDetectingLocation(false);
    }
  };

  // Coupon State
  const [couponInput, setCouponInput] = useState<string>('');
  const [appliedCoupon, setAppliedCoupon] = useState<any | null>(null);
  const [couponDiscount, setCouponDiscount] = useState<number>(0);
  const [validatingCoupon, setValidatingCoupon] = useState<boolean>(false);
  const [couponError, setCouponError] = useState<string | null>(null);
  const [couponMessage, setCouponMessage] = useState<string | null>(null);

  // Quick dates generator (Next 4 days)
  const quickDates = [1, 2, 3, 4].map((offset) => {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    const iso = d.toISOString().split('T')[0];
    const isTomorrow = offset === 1;
    const dayName = isTomorrow ? 'Tomorrow' : d.toLocaleDateString('en-US', { weekday: 'short' });
    const monthDay = d.toLocaleDateString('en-US', { day: '2-digit', month: 'short' });
    return { iso, dayName, monthDay };
  });

  useEffect(() => {
    const fetchService = async () => {
      try {
        const res = await apiClient.get(`/services/${id}`);
        setService(res.data.service);
      } catch (err) {
        console.error('Failed to load service:', err);
      } finally {
        setLoading(false);
      }
    };

    fetchService();
  }, [id]);

  useEffect(() => {
    const fetchSlots = async () => {
      setLoadingSlots(true);
      try {
        const res = await apiClient.get('/services/slots', {
          params: { date: scheduledDate, pincode, service_id: id },
        });
        const fetched: DynamicSlot[] = res.data.slots || [];
        setSlots(fetched);
        const firstAvail = fetched.find((s) => s.available);
        if (firstAvail && !fetched.some((s) => s.slot === timeSlot && s.available)) {
          setTimeSlot(firstAvail.slot);
          setScheduledTime(firstAvail.slot.split(' - ')[0] + ':00');
        }
      } catch (err) {
        console.error('Failed to load dynamic slots:', err);
      } finally {
        setLoadingSlots(false);
      }
    };

    fetchSlots();
  }, [scheduledDate, pincode, id]);

  useEffect(() => {
    if (bookingType !== 'subscription' || !id) return;
    const fetchQuote = async () => {
      setLoadingQuote(true);
      try {
        const res = await apiClient.get(`/services/${id}/subscription-quote`, {
          params: {
            frequency: subscriptionFrequency,
            visits_count: visitsCount,
          },
        });
        setSubscriptionQuote(res.data.quote);
      } catch (err) {
        console.error('Failed to load subscription quote:', err);
      } finally {
        setLoadingQuote(false);
      }
    };
    fetchQuote();
  }, [bookingType, subscriptionFrequency, visitsCount, id]);

  if (loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[70vh] gap-3 pt-[calc(env(safe-area-inset-top,24px)+20px)]">
        <div className="w-10 h-10 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
        <p className="text-xs font-semibold text-slate-500">Preparing your booking...</p>
      </div>
    );
  }

  if (!service) {
    return (
      <div className="container mx-auto px-4 py-16 text-center max-w-md pt-[calc(env(safe-area-inset-top,24px)+20px)]">
        <div className="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
          <Info size={28} />
        </div>
        <h2 className="text-lg font-bold text-slate-800 mb-2">Service not found</h2>
        <p className="text-xs text-slate-500 mb-6">The requested service could not be retrieved from the catalog.</p>
        <button
          onClick={() => navigate('/services')}
          className="py-2.5 px-6 rounded-full font-bold text-xs text-white bg-[#0D5CA8] hover:bg-[#094785] transition"
        >
          Browse All Services
        </button>
      </div>
    );
  }

  const unitPrice = Number(service.discounted_price || service.price);
  const supportsSubscription = Boolean(service.supports_subscription);
  const isSubscription = supportsSubscription && bookingType === 'subscription';

  const basePricePerVisit = isSubscription && subscriptionQuote
    ? Number(subscriptionQuote.base_price_per_visit)
    : unitPrice;

  const effectivePricePerVisit = isSubscription && subscriptionQuote
    ? Number(subscriptionQuote.price_per_visit)
    : unitPrice;

  const serviceSubtotal = isSubscription && subscriptionQuote
    ? basePricePerVisit * Number(subscriptionQuote.visits_count)
    : unitPrice * quantity;

  const hasMembership = !!user?.membership_plan_id;
  const membershipDiscount = (!isSubscription && hasMembership) ? Math.round(serviceSubtotal * 0.2) : 0;
  const subscriptionSavings = isSubscription && subscriptionQuote ? Number(subscriptionQuote.total_savings) : 0;
  const totalDiscount = membershipDiscount + couponDiscount + subscriptionSavings;
  const totalAmount = isSubscription && subscriptionQuote
    ? Math.max(0, Number(subscriptionQuote.total_amount) - couponDiscount)
    : Math.max(0, serviceSubtotal - totalDiscount);

  const handleApplyCoupon = async () => {
    if (!couponInput.trim()) return;
    setValidatingCoupon(true);
    setCouponError(null);
    setCouponMessage(null);
    try {
      const res = await apiClient.post('/coupons/validate', {
        code: couponInput.trim(),
        cart_subtotal: serviceSubtotal,
      });
      setAppliedCoupon(res.data.coupon);
      setCouponDiscount(Number(res.data.discount_amount));
      setCouponMessage(res.data.message);
    } catch (err: any) {
      setCouponError(err.response?.data?.message || 'Invalid promo code');
      setAppliedCoupon(null);
      setCouponDiscount(0);
    } finally {
      setValidatingCoupon(false);
    }
  };

  const handleRemoveCoupon = () => {
    setAppliedCoupon(null);
    setCouponDiscount(0);
    setCouponInput('');
    setCouponMessage(null);
    setCouponError(null);
  };

  const handleBookingSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);

    // If user is not signed in, save draft and redirect to login
    if (!user) {
      sessionStorage.setItem(
        'booking_draft',
        JSON.stringify({
          service_id: service.id,
          booking_type: bookingType,
          frequency: subscriptionFrequency,
          custom_days: customDays,
          visits_count: visitsCount,
          quantity,
          scheduled_date: scheduledDate,
          scheduled_time: scheduledTime,
          time_slot: timeSlot,
          address,
          house_flat_no: houseFlatNo,
          landmark,
          address_label: addressLabel,
          city,
          state,
          pincode,
          notes,
          payment_mode: paymentMode,
          coupon_code: appliedCoupon?.code,
        })
      );
      navigate(`/login?redirect=/book/${service.id}`);
      return;
    }

    setSubmitting(true);
    try {
      if (isSubscription) {
        const res = await apiClient.post('/subscriptions', {
          service_id: service.id,
          frequency: subscriptionFrequency,
          custom_days: subscriptionFrequency === 'custom' ? customDays : undefined,
          time_slot: timeSlot,
          starts_at: scheduledDate,
          address,
          house_flat_no: houseFlatNo || undefined,
          landmark: landmark || undefined,
          address_label: addressLabel,
          city,
          state,
          pincode,
          latitude: latitude ?? undefined,
          longitude: longitude ?? undefined,
          notes,
          payment_mode: paymentMode,
          visits_count: visitsCount,
        });

        const firstBooking = res.data.first_visit_booking;
        const needsPayment = paymentMode === 'online' && Number(firstBooking?.total_amount ?? totalAmount) > 0;
        if (needsPayment && firstBooking) {
          navigate(`/checkout/${firstBooking.id}`);
        } else if (firstBooking) {
          navigate(`/bookings/${firstBooking.id}/confirmed`);
        } else {
          navigate('/customer/bookings');
        }
      } else {
        const res = await apiClient.post('/bookings', {
          service_id: service.id,
          items: [
            {
              service_id: service.id,
              quantity,
              variant_name: null,
            },
          ],
          scheduled_date: scheduledDate,
          scheduled_time: scheduledTime,
          time_slot: timeSlot,
          address,
          house_flat_no: houseFlatNo || undefined,
          landmark: landmark || undefined,
          address_label: addressLabel,
          city,
          state,
          pincode,
          latitude: latitude ?? undefined,
          longitude: longitude ?? undefined,
          notes,
          payment_mode: paymentMode,
          coupon_code: appliedCoupon?.code || undefined,
        });

        const newBooking = res.data.booking;
        const requiresPayment = res.data.requires_payment ?? (paymentMode === 'online' && Number(newBooking?.total_amount ?? totalAmount) > 0);
        if (requiresPayment) {
          navigate(`/checkout/${newBooking.id}`);
        } else {
          navigate(`/bookings/${newBooking.id}/confirmed`);
        }
      }
    } catch (err: any) {
      setError(err.response?.data?.message || 'Failed to submit booking. Please check your inputs.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#F6F8FD] text-[#0A2540] pb-36">
      {/* 1. Sticky Safe-Area Header with Notch/Status-Bar Clearance */}
      <header
        className="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-2xs"
        style={{
          paddingTop: 'calc(env(safe-area-inset-top, 36px) + 10px)',
          paddingBottom: '12px',
        }}
      >
        <div className="max-w-2xl mx-auto px-4 flex items-center justify-between gap-3">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-700 cursor-pointer transition active:scale-95 shadow-2xs"
            aria-label="Back"
          >
            <ArrowLeft size={19} strokeWidth={2.5} />
          </button>

          <div className="flex-1 text-center min-w-0 px-1">
            <h1 className="text-base font-extrabold text-[#0A2540] truncate tracking-tight">
              {service.name}
            </h1>
            <p className="text-[11px] font-semibold text-[#0D5CA8]">
              Book &amp; Schedule Service
            </p>
          </div>

          <div className="w-10 flex items-center justify-end">
            <span className="inline-flex items-center gap-1 bg-emerald-50 border border-emerald-200 px-2 py-1 rounded-full text-[10px] font-bold text-emerald-700 shadow-2xs">
              <ShieldCheck size={12} className="text-emerald-600" /> Verified
            </span>
          </div>
        </div>
      </header>

      <main className="max-w-2xl mx-auto px-4 pt-3 space-y-4">
        {/* 2. Service Hero Card */}
        <div className="bg-white rounded-2xl overflow-hidden border border-slate-200/80 shadow-xs">
          <div className="relative h-44 sm:h-52 w-full overflow-hidden bg-slate-100">
            <img
              src={service.image || '/images/app/book_clean_hero.png'}
              alt={service.name}
              className="w-full h-full object-cover"
              onError={(e) => {
                (e.currentTarget as HTMLImageElement).src = '/images/app/book_clean_hero.png';
              }}
            />
            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent" />

            <div className="absolute top-3 right-3 flex items-center gap-2">
              <span className="bg-white/95 backdrop-blur-md px-2.5 py-1 rounded-full text-xs font-bold text-slate-800 shadow-sm flex items-center gap-1">
                <span className="text-amber-500 font-bold">★</span> 4.8 <span className="text-slate-400 font-normal">(1.2k)</span>
              </span>
              <span className="bg-[#0D5CA8] text-white px-3 py-1 rounded-full text-xs font-black shadow-sm">
                ₹{unitPrice}
              </span>
            </div>

            <div className="absolute bottom-3 left-3 right-3 text-white">
              <div className="text-[11px] font-bold uppercase tracking-wider text-sky-200 mb-0.5">
                {service.category?.name || 'Home Maintenance'}
              </div>
              <h2 className="text-lg font-extrabold text-white leading-tight drop-shadow-xs">
                {service.name}
              </h2>
            </div>
          </div>

          {/* Unit Quantity Stepper (Only for One-Time Visit) */}
          {bookingType === 'onetime' && (
            <div className="p-3 bg-white border-t border-slate-100 flex items-center justify-between">
              <div>
                <div className="text-xs font-bold text-slate-800">Quantity / Units to Service</div>
                <div className="text-[11px] text-slate-400">₹{unitPrice} per unit</div>
              </div>
              <div className="flex items-center gap-2 bg-slate-100 p-1 rounded-xl">
                <button
                  type="button"
                  onClick={() => setQuantity(Math.max(1, quantity - 1))}
                  className="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-700 flex items-center justify-center font-bold active:scale-95 disabled:opacity-40 cursor-pointer"
                  disabled={quantity <= 1}
                  aria-label="Decrease quantity"
                >
                  <Minus size={14} />
                </button>
                <span className="w-6 text-center text-xs font-black text-slate-800">{quantity}</span>
                <button
                  type="button"
                  onClick={() => setQuantity(Math.min(10, quantity + 1))}
                  className="w-8 h-8 rounded-lg bg-[#0D5CA8] text-white flex items-center justify-center font-bold active:scale-95 cursor-pointer"
                  aria-label="Increase quantity"
                >
                  <Plus size={14} />
                </button>
              </div>
            </div>
          )}

          <div className="p-3 bg-sky-50/70 border-t border-sky-100 flex items-center justify-between text-xs text-slate-700 flex-wrap gap-2">
            <div className="flex items-center gap-1.5 font-bold text-[#0D5CA8]">
              <ShieldCheck size={15} /> 30-Day Happiness Guarantee
            </div>
            <div className="flex items-center gap-1 text-slate-500 font-medium">
              <Clock size={14} className="text-slate-400" /> ~{service.duration_minutes || 45} mins estimated
            </div>
          </div>
        </div>

        {/* 2b. Booking Type Selector: 1-Time vs Recurring Subscription */}
        {supportsSubscription && (
        <div className="bg-white rounded-2xl p-3.5 border border-slate-200/90 shadow-xs">
          <div className="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 px-0.5">
            Choose Booking Frequency
          </div>
          <div className="grid grid-cols-2 gap-2">
            <button
              type="button"
              onClick={() => setBookingType('onetime')}
              className={`p-3 rounded-xl border text-left transition-all cursor-pointer ${
                bookingType === 'onetime'
                  ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8] shadow-xs'
                  : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100 text-slate-600'
              }`}
            >
              <div className="flex items-center justify-between">
                <span className="text-xs font-black text-[#0A2540]">⚡ One-Time</span>
                {bookingType === 'onetime' && <CheckCircle2 size={14} className="text-[#0D5CA8]" />}
              </div>
              <div className="text-[11px] text-slate-500 mt-1 font-medium">Single visit booking</div>
              <div className="text-[11px] font-extrabold text-[#0D5CA8] mt-1.5">₹{unitPrice} / visit</div>
            </button>

            <button
              type="button"
              onClick={() => setBookingType('subscription')}
              className={`p-3 rounded-xl border text-left transition-all cursor-pointer relative overflow-hidden ${
                bookingType === 'subscription'
                  ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8] shadow-xs'
                  : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100 text-slate-600'
              }`}
            >
              <div className="absolute top-0 right-0 bg-emerald-600 text-white text-[8px] font-black px-1.5 py-0.5 rounded-bl uppercase tracking-wider">
                Save 15%
              </div>
              <div className="flex items-center justify-between">
                <span className="text-xs font-black text-[#0A2540]">🔁 Subscription</span>
                {bookingType === 'subscription' && <CheckCircle2 size={14} className="text-[#0D5CA8]" />}
              </div>
              <div className="text-[11px] text-slate-500 mt-1 font-medium">Weekly, Bi-weekly, Monthly</div>
              <div className="text-[11px] font-extrabold text-emerald-600 mt-1.5">From ₹{Math.round(unitPrice * 0.85)} / visit</div>
            </button>
          </div>
        </div>
        )}

        {/* 2c. Recurring Subscription Frequency & Schedule Card */}
        {supportsSubscription && bookingType === 'subscription' && (
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-blue-200 bg-gradient-to-br from-white to-sky-50/30 shadow-xs space-y-3.5">
            <div className="flex items-center justify-between">
              <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide">
                <Repeat size={15} className="text-[#0D5CA8]" /> Select Plan Frequency
              </label>
              <span className="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
                Recurring Tier Active
              </span>
            </div>

            {/* Frequency Grid */}
            <div className="grid grid-cols-2 gap-2.5">
              {[
                { key: 'weekly', label: 'Weekly Service', visits: 4, desc: '1 visit every week (4 visits/mo)', discount: 10, badge: 'Popular' },
                { key: 'biweekly', label: 'Bi-Weekly', visits: 2, desc: 'Every 2 weeks (2 visits/mo)', discount: 5, badge: null },
                { key: 'monthly', label: 'Monthly Care', visits: 1, desc: '1 comprehensive visit/mo', discount: 15, badge: 'Best Value' },
                { key: 'custom', label: 'Custom Days', visits: customDays.length * 4, desc: 'Pick weekdays (Maid/Cook)', discount: 8, badge: null },
              ].map((f) => {
                const isSel = subscriptionFrequency === f.key;
                return (
                  <button
                    type="button"
                    key={f.key}
                    onClick={() => {
                      setSubscriptionFrequency(f.key as any);
                      if (f.key === 'weekly') setVisitsCount(4);
                      else if (f.key === 'biweekly') setVisitsCount(2);
                      else if (f.key === 'monthly') setVisitsCount(1);
                      else setVisitsCount(customDays.length * 4);
                    }}
                    className={`p-3 rounded-xl border text-left transition-all cursor-pointer flex flex-col justify-between min-h-[92px] ${
                      isSel
                        ? 'bg-white border-[#0D5CA8] ring-2 ring-[#0D5CA8]/40 shadow-sm'
                        : 'bg-white/80 border-slate-200 hover:bg-white text-slate-700'
                    }`}
                  >
                    <div>
                      <div className="flex items-center justify-between">
                        <span className="text-xs font-extrabold text-[#0A2540]">{f.label}</span>
                        {f.badge && (
                          <span className="text-[9px] font-bold bg-[#0D5CA8] text-white px-1.5 py-0.2 rounded">
                            {f.badge}
                          </span>
                        )}
                      </div>
                      <p className="text-[10px] text-slate-500 mt-1 leading-tight">{f.desc}</p>
                    </div>
                    <div className="mt-2 pt-1.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                      <span className="font-extrabold text-emerald-600">{f.discount}% OFF</span>
                      <span className="text-slate-400 font-medium">{f.visits} {f.visits === 1 ? 'visit' : 'visits'}</span>
                    </div>
                  </button>
                );
              })}
            </div>

            {/* Custom Weekday Pills */}
            {subscriptionFrequency === 'custom' && (
              <div className="pt-2 border-t border-blue-100">
                <label className="text-[11px] font-bold text-slate-600 block mb-2">
                  Select recurring service days of the week:
                </label>
                <div className="flex gap-1.5 flex-wrap">
                  {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day) => {
                    const isDaySel = customDays.includes(day);
                    return (
                      <button
                        type="button"
                        key={day}
                        onClick={() => {
                          const next = isDaySel ? customDays.filter((d) => d !== day) : [...customDays, day];
                          if (next.length === 0) return;
                          setCustomDays(next);
                          setVisitsCount(next.length * 4);
                        }}
                        className={`py-1.5 px-3 rounded-lg text-xs font-extrabold transition-all cursor-pointer ${
                          isDaySel
                            ? 'bg-[#0D5CA8] text-white shadow-xs'
                            : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'
                        }`}
                      >
                        {day}
                      </button>
                    );
                  })}
                </div>
                <p className="text-[10px] text-slate-500 mt-1.5 font-medium">
                  {customDays.length} days/week = {customDays.length * 4} visits per month planned
                </p>
              </div>
            )}

            {/* Subscription Calculation Preview */}
            {subscriptionQuote && (
              <div className="bg-emerald-50 border border-emerald-200 rounded-xl p-3 flex items-center justify-between text-xs">
                <div>
                  <div className="font-bold text-emerald-900">
                    ₹{subscriptionQuote.price_per_visit} / visit <span className="line-through text-slate-400 text-[11px] font-normal">₹{subscriptionQuote.base_price_per_visit}</span>
                  </div>
                  <div className="text-[10px] text-emerald-700">
                    {subscriptionQuote.visits_count} visits planned • {subscriptionQuote.discount_percentage}% discount applied
                  </div>
                </div>
                <div className="text-right">
                  <div className="text-[10px] text-slate-400 font-bold uppercase">Plan Total</div>
                  <div className="text-sm font-black text-[#0D5CA8]">₹{subscriptionQuote.total_amount}</div>
                </div>
              </div>
            )}
          </div>
        )}

        {error && (
          <div className="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-2xl font-medium flex items-center gap-2">
            <Info size={16} className="text-red-500 shrink-0" />
            <span>{error}</span>
          </div>
        )}

        <form onSubmit={handleBookingSubmit} className="space-y-4">
          {/* 3. Date Selection Card */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <div className="flex items-center justify-between mb-3">
              <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide">
                <Calendar size={15} className="text-[#0D5CA8]" /> 1. Select Scheduled Date
              </label>
              <span className="text-[11px] font-semibold text-[#0D5CA8] bg-sky-50 px-2 py-0.5 rounded-md">
                Selected: {new Date(scheduledDate).toLocaleDateString('en-US', { day: '2-digit', month: 'short' })}
              </span>
            </div>

            {/* Quick Date Pills */}
            <div className="grid grid-cols-4 gap-2 mb-3">
              {quickDates.map((q) => {
                const isSelected = scheduledDate === q.iso;
                return (
                  <button
                    type="button"
                    key={q.iso}
                    onClick={() => setScheduledDate(q.iso)}
                    className={`py-2.5 px-2 rounded-xl text-center border transition-all cursor-pointer ${
                      isSelected
                        ? 'bg-[#0D5CA8] text-white border-[#0D5CA8] shadow-sm scale-[1.02]'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'
                    }`}
                  >
                    <div className="text-[11px] font-extrabold leading-tight">{q.dayName}</div>
                    <div className={`text-[10px] mt-0.5 ${isSelected ? 'text-sky-200' : 'text-slate-400'}`}>
                      {q.monthDay}
                    </div>
                  </button>
                );
              })}
            </div>

            {/* Custom Date Picker fallback */}
            <div className="flex items-center gap-2 pt-2 border-t border-slate-100 text-xs">
              <span className="text-[11px] text-slate-400 font-medium">Or pick any custom date:</span>
              <input
                type="date"
                min={new Date().toISOString().split('T')[0]}
                value={scheduledDate}
                onChange={(e) => setScheduledDate(e.target.value)}
                className="flex-1 p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#0D5CA8]"
                required
              />
            </div>
          </div>

          {/* 4. Preferred Time Slot Picker */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <div className="flex items-center justify-between mb-3">
              <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide">
                <Clock size={15} className="text-[#0D5CA8]" /> 2. Preferred Time Slot
              </label>
              <span className="text-[11px] text-slate-400">
                {loadingSlots ? 'Checking capacity...' : 'Capacity-based slots'}
              </span>
            </div>

            {loadingSlots ? (
              <div className="py-6 flex items-center justify-center gap-2 text-xs text-slate-400">
                <div className="w-4 h-4 border-2 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
                <span>Checking technician availability...</span>
              </div>
            ) : (
              <div className="grid grid-cols-2 gap-2.5">
                {(slots.length > 0
                  ? slots
                  : [
                      { slot: '08:00 - 10:00', label: '08:00 AM - 10:00 AM', period: 'Morning', available: true, remaining_capacity: 3 },
                      { slot: '10:00 - 12:00', label: '10:00 AM - 12:00 PM', period: 'Morning', available: true, remaining_capacity: 2, is_fast_filling: true },
                      { slot: '14:00 - 16:00', label: '02:00 PM - 04:00 PM', period: 'Afternoon', available: true, remaining_capacity: 4 },
                      { slot: '17:00 - 19:00', label: '05:00 PM - 07:00 PM', period: 'Evening', available: true, remaining_capacity: 3 },
                    ]
                ).map((s) => {
                  const isSelected = timeSlot === s.slot;
                  const isAvail = s.available;

                  return (
                    <button
                      type="button"
                      key={s.slot}
                      disabled={!isAvail}
                      onClick={() => {
                        if (isAvail) {
                          setTimeSlot(s.slot);
                          setScheduledTime(s.slot.split(' - ')[0] + ':00');
                        }
                      }}
                      className={`p-3 rounded-xl text-left border transition-all flex flex-col justify-between min-h-[72px] ${
                        !isAvail
                          ? 'bg-slate-100/70 border-slate-200 text-slate-400 cursor-not-allowed opacity-60'
                          : isSelected
                          ? 'bg-[#EBF5FF] border-[#0D5CA8] text-[#0A2540] ring-1 ring-[#0D5CA8] cursor-pointer'
                          : 'bg-slate-50 border-slate-200/80 text-slate-700 hover:bg-slate-100 cursor-pointer'
                      }`}
                    >
                      <div className="flex items-center justify-between w-full">
                        <span className="text-[10px] uppercase font-bold text-slate-400 tracking-wider">
                          {s.period}
                        </span>
                        {isSelected && isAvail && (
                          <CheckCircle2 size={15} className="text-[#0D5CA8] shrink-0" />
                        )}
                        {!isAvail && (
                          <span className="text-[9px] font-bold text-slate-400">Full</span>
                        )}
                      </div>
                      <div className="text-xs font-extrabold mt-1">{s.label}</div>
                      <div className="mt-1">
                        {isAvail ? (
                          s.is_fast_filling ? (
                            <span className="text-[9px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.5 rounded">
                              Only {s.remaining_capacity} left
                            </span>
                          ) : (
                            <span className="text-[9px] font-medium text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">
                              Available
                            </span>
                          )
                        ) : (
                          <span className="text-[9px] text-slate-400">
                            {s.reason || 'Unavailable'}
                          </span>
                        )}
                      </div>
                    </button>
                  );
                })}
              </div>
            )}
          </div>

          {/* 5. Service Delivery Address Card */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <div className="flex items-center justify-between mb-3">
              <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide">
                <MapPin size={15} className="text-[#0D5CA8]" /> 3. Service Delivery Address
              </label>
              <button
                type="button"
                onClick={() => setEditingAddress(!editingAddress)}
                className="text-[11px] font-bold text-[#0D5CA8] flex items-center gap-1 hover:underline cursor-pointer"
              >
                <Edit2 size={12} /> {editingAddress ? 'Done Editing' : 'Change Address'}
              </button>
            </div>

            {/* GPS Detection Action */}
            <div className="mb-3">
              <button
                type="button"
                onClick={handleDetectLocation}
                disabled={detectingLocation}
                className="w-full flex items-center justify-center gap-2 py-2 px-3 rounded-xl bg-[#EBF5FF] hover:bg-[#D8EDFF] text-[#0D5CA8] text-xs font-bold transition-all border border-[#0D5CA8]/20 cursor-pointer shadow-2xs"
              >
                <LocateFixed size={14} className={detectingLocation ? 'animate-spin' : ''} />
                <span>{detectingLocation ? 'Acquiring GPS Satellite Fix...' : 'Use My Current GPS Location (Free)'}</span>
              </button>
              {latitude && longitude && (
                <div className="mt-1.5 flex items-center gap-1.5 text-[10px] text-emerald-600 font-bold px-1">
                  <CheckCircle2 size={12} />
                  <span>GPS Locked: {latitude.toFixed(4)}, {longitude.toFixed(4)} (Exact Pin Ready)</span>
                </div>
              )}
            </div>

            {/* Saved Address Preview Card */}
            {!editingAddress ? (
              <div className="p-3.5 bg-slate-50 border border-slate-200 rounded-xl flex items-start gap-3">
                <div className="w-8 h-8 rounded-lg bg-[#EBF5FF] text-[#0D5CA8] flex items-center justify-center shrink-0 mt-0.5">
                  <Home size={16} />
                </div>
                <div className="flex-1 min-w-0">
                  <div className="flex items-center gap-2">
                    <span className="text-xs font-bold text-[#0A2540]">Primary Service Location</span>
                    <span className="text-[9px] font-extrabold bg-blue-100 text-[#0D5CA8] px-1.5 py-0.5 rounded">
                      {city}
                    </span>
                  </div>
                  <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                    {address}, {city}, {state} - {pincode}
                  </p>
                </div>
              </div>
            ) : (
              /* Editable Address Form */
              <div className="space-y-3 pt-1">
                <div>
                  <span className="text-[11px] font-bold text-slate-500 block mb-1.5">
                    Address Label
                  </span>
                  <div className="flex gap-2">
                    {(['home', 'work', 'other'] as const).map((lbl) => (
                      <button
                        key={lbl}
                        type="button"
                        onClick={() => setAddressLabel(lbl)}
                        className={`px-3 py-1.5 rounded-lg text-xs font-bold capitalize transition cursor-pointer ${
                          addressLabel === lbl
                            ? 'bg-[#0D5CA8] text-white shadow-xs'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                        }`}
                      >
                        {lbl}
                      </button>
                    ))}
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-2">
                  <div>
                    <span className="text-[11px] font-bold text-slate-500 block mb-1">
                      Flat / House / Villa No.
                    </span>
                    <input
                      type="text"
                      value={houseFlatNo}
                      onChange={(e) => setHouseFlatNo(e.target.value)}
                      placeholder="e.g. B-402"
                      className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                    />
                  </div>
                  <div>
                    <span className="text-[11px] font-bold text-slate-500 block mb-1">
                      Landmark / Gate Name
                    </span>
                    <input
                      type="text"
                      value={landmark}
                      onChange={(e) => setLandmark(e.target.value)}
                      placeholder="e.g. Opp Vastrapur Lake"
                      className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                    />
                  </div>
                </div>

                <div>
                  <span className="text-[11px] font-bold text-slate-500 block mb-1">
                    Street / Society / Area Address
                  </span>
                  <input
                    type="text"
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    placeholder="e.g. Shivalik Residency, Vastrapur"
                    className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                    required
                  />
                </div>

                <div className="grid grid-cols-3 gap-2">
                  <div>
                    <span className="text-[11px] font-bold text-slate-500 block mb-1">City</span>
                    <input
                      type="text"
                      value={city}
                      onChange={(e) => setCity(e.target.value)}
                      className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                      required
                    />
                  </div>
                  <div>
                    <span className="text-[11px] font-bold text-slate-500 block mb-1">State</span>
                    <input
                      type="text"
                      value={state}
                      onChange={(e) => setState(e.target.value)}
                      className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                      required
                    />
                  </div>
                  <div>
                    <span className="text-[11px] font-bold text-slate-500 block mb-1">Pincode</span>
                    <input
                      type="text"
                      value={pincode}
                      onChange={(e) => setPincode(e.target.value)}
                      className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                      required
                    />
                  </div>
                </div>
              </div>
            )}

            {/* Special Instructions for Partner */}
            <div className="mt-3 pt-3 border-t border-slate-100">
              <span className="text-[11px] font-bold text-slate-500 flex items-center gap-1 mb-1">
                <MessageSquare size={12} className="text-slate-400" /> Instructions for Technician (Optional)
              </span>
              <input
                type="text"
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="e.g. Call before reaching, ring doorbell twice, gate pass required"
                className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-[#0D5CA8]"
              />
            </div>
          </div>

          {/* 6. Payment Method Selector */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide mb-3">
              <CreditCard size={15} className="text-[#0D5CA8]" /> 4. Choose Payment Method
            </label>

            <div className="space-y-2.5">
              {/* Razorpay Online */}
              <label
                className={`flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition ${
                  paymentMode === 'online'
                    ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8]'
                    : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100'
                }`}
              >
                <div className="flex items-center gap-3 min-w-0">
                  <input
                    type="radio"
                    name="paymentMode"
                    value="online"
                    checked={paymentMode === 'online'}
                    onChange={() => setPaymentMode('online')}
                    className="accent-[#0D5CA8] w-4 h-4 cursor-pointer"
                  />
                  <div>
                    <span className="font-extrabold text-xs text-[#0A2540] flex items-center gap-1.5">
                      <CreditCard size={14} className="text-[#0D5CA8]" /> Online Payment (Cards / UPI / Netbanking)
                    </span>
                    <span className="text-[10px] text-slate-500 block mt-0.5">
                      Instant confirmation via Razorpay • 100% Encrypted
                    </span>
                  </div>
                </div>
                <span className="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md shrink-0">
                  Recommended
                </span>
              </label>

              {/* Sakhi Sevak Wallet */}
              <label
                className={`flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition ${
                  paymentMode === 'wallet'
                    ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8]'
                    : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100'
                }`}
              >
                <div className="flex items-center gap-3 min-w-0">
                  <input
                    type="radio"
                    name="paymentMode"
                    value="wallet"
                    checked={paymentMode === 'wallet'}
                    onChange={() => setPaymentMode('wallet')}
                    className="accent-[#0D5CA8] w-4 h-4 cursor-pointer"
                  />
                  <div>
                    <span className="font-extrabold text-xs text-[#0A2540] flex items-center gap-1.5">
                      <Wallet size={14} className="text-[#0D5CA8]" /> Sakhi Sevak Wallet
                    </span>
                    <span className="text-[10px] text-slate-500 block mt-0.5">
                      Available balance: ₹{Number(user?.wallet_balance || 0).toFixed(2)}
                    </span>
                  </div>
                </div>
                <span className="text-[10px] font-bold text-[#0D5CA8] bg-sky-50 px-2 py-0.5 rounded-md shrink-0">
                  1-Tap Pay
                </span>
              </label>

              {/* Cash on Completion */}
              <label
                className={`flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition ${
                  paymentMode === 'cash'
                    ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8]'
                    : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100'
                }`}
              >
                <div className="flex items-center gap-3 min-w-0">
                  <input
                    type="radio"
                    name="paymentMode"
                    value="cash"
                    checked={paymentMode === 'cash'}
                    onChange={() => setPaymentMode('cash')}
                    className="accent-[#0D5CA8] w-4 h-4 cursor-pointer"
                  />
                  <div>
                    <span className="font-extrabold text-xs text-[#0A2540] flex items-center gap-1.5">
                      <DollarSign size={14} className="text-[#0D5CA8]" /> Cash on Completion
                    </span>
                    <span className="text-[10px] text-slate-500 block mt-0.5">
                      Pay cash or UPI directly to technician after service
                    </span>
                  </div>
                </div>
              </label>
            </div>
          </div>

          {/* Coupons & Offers */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs space-y-3 text-xs">
            <h3 className="font-extrabold text-[#0A2540] text-xs uppercase tracking-wide flex items-center gap-1.5">
              <Gift size={14} className="text-[#0D5CA8]" /> Coupons &amp; Offers
            </h3>

            {appliedCoupon ? (
              <div className="p-3 bg-emerald-50 border border-emerald-300 rounded-xl flex items-center justify-between">
                <div>
                  <div className="flex items-center gap-1.5 font-extrabold text-emerald-800 text-xs">
                    <CheckCircle2 size={14} /> Coupon '{appliedCoupon.code}' Applied!
                  </div>
                  <div className="text-[11px] text-emerald-700 mt-0.5">
                    Saved ₹{couponDiscount} on this booking
                  </div>
                </div>
                <button
                  type="button"
                  onClick={handleRemoveCoupon}
                  className="text-xs text-rose-600 font-bold hover:underline"
                >
                  Remove
                </button>
              </div>
            ) : (
              <div>
                <div className="flex gap-2">
                  <input
                    type="text"
                    value={couponInput}
                    onChange={(e) => setCouponInput(e.target.value.toUpperCase())}
                    placeholder="Enter Coupon (e.g. WELCOME50)"
                    className="flex-1 px-3 py-2 border border-slate-200 rounded-xl text-xs uppercase font-bold tracking-wider focus:outline-none focus:ring-2 focus:ring-[#0D5CA8]"
                  />
                  <button
                    type="button"
                    onClick={handleApplyCoupon}
                    disabled={validatingCoupon || !couponInput.trim()}
                    className="px-4 py-2 bg-[#0D5CA8] hover:bg-[#09427A] text-white font-bold rounded-xl text-xs transition disabled:opacity-50"
                  >
                    {validatingCoupon ? 'Applying...' : 'Apply'}
                  </button>
                </div>
                {couponError && (
                  <p className="text-[11px] text-rose-600 font-medium mt-1.5">{couponError}</p>
                )}
                {couponMessage && (
                  <p className="text-[11px] text-emerald-600 font-medium mt-1.5">{couponMessage}</p>
                )}
                <div className="flex items-center gap-2 mt-2 pt-2 border-t border-slate-100 text-[11px] text-slate-500">
                  <span>Available:</span>
                  <button
                    type="button"
                    onClick={() => { setCouponInput('WELCOME50'); }}
                    className="text-[#0D5CA8] font-bold hover:underline bg-blue-50 px-1.5 py-0.5 rounded"
                  >
                    WELCOME50
                  </button>
                  <button
                    type="button"
                    onClick={() => { setCouponInput('SAKHI100'); }}
                    className="text-[#0D5CA8] font-bold hover:underline bg-blue-50 px-1.5 py-0.5 rounded"
                  >
                    SAKHI100
                  </button>
                </div>
              </div>
            )}
          </div>

          {/* 7. Transparent Bill Breakdown */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs space-y-2.5 text-xs">
            <h3 className="font-extrabold text-[#0A2540] text-xs uppercase tracking-wide flex items-center gap-1.5 mb-3">
              <Tag size={14} className="text-[#0D5CA8]" /> 5. Payment Summary
            </h3>

            <div className="flex justify-between text-slate-600">
              <span>
                {isSubscription
                  ? `Subscription Visits (${visitsCount} visits × ₹${basePricePerVisit})`
                  : `Service Subtotal ${quantity > 1 ? `(${quantity} units × ₹${unitPrice})` : ''}`}
              </span>
              <span className="font-semibold text-slate-800">₹{serviceSubtotal}</span>
            </div>

            {isSubscription && subscriptionQuote && (
              <div className="flex justify-between text-emerald-600 font-bold">
                <span className="flex items-center gap-1">
                  <Sparkles size={12} /> Recurring {subscriptionFrequency.toUpperCase()} Discount ({subscriptionQuote.discount_percentage}%)
                </span>
                <span>-₹{subscriptionSavings}</span>
              </div>
            )}

            {!isSubscription && membershipDiscount > 0 && (
              <div className="flex justify-between text-emerald-600 font-bold">
                <span className="flex items-center gap-1">
                  <Sparkles size={12} /> Plus Membership Discount (20%)
                </span>
                <span>-₹{membershipDiscount}</span>
              </div>
            )}

            {couponDiscount > 0 && (
              <div className="flex justify-between text-emerald-600 font-bold">
                <span className="flex items-center gap-1">
                  <Gift size={12} /> Promo Code Discount ({appliedCoupon?.code})
                </span>
                <span>-₹{couponDiscount}</span>
              </div>
            )}

            <div className="flex justify-between text-slate-600">
              <span className="flex items-center gap-1">
                Safety &amp; Tool Inspection Fee
              </span>
              <span className="text-emerald-600 font-extrabold flex items-center gap-1">
                <span className="line-through text-slate-400 font-normal text-[11px]">₹49</span> FREE
              </span>
            </div>

            <div className="pt-2.5 border-t border-slate-200 flex justify-between items-center text-sm">
              <span className="font-extrabold text-[#0A2540]">Total Payable</span>
              <div className="text-right">
                <span className="text-lg font-black text-[#0D5CA8]">₹{totalAmount}</span>
                {totalDiscount > 0 && (
                  <div className="text-[10px] text-emerald-600 font-bold">You saved ₹{totalDiscount}</div>
                )}
              </div>
            </div>
          </div>

          {/* 8. Sticky Action Button Bar */}
          <div
            className="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-lg px-4"
            style={{
              paddingTop: '12px',
              paddingBottom: 'calc(env(safe-area-inset-bottom, 16px) + 12px)',
            }}
          >
            <div className="max-w-2xl mx-auto flex items-center justify-between gap-4">
              <div>
                <span className="text-[10px] text-slate-400 uppercase font-extrabold tracking-wider block">
                  Grand Total
                </span>
                <div className="flex items-baseline gap-1.5">
                  <span className="text-xl font-black text-[#0D5CA8]">₹{totalAmount}</span>
                  {totalDiscount > 0 && (
                    <span className="text-xs text-slate-400 line-through">₹{serviceSubtotal}</span>
                  )}
                </div>
              </div>

              <button
                type="submit"
                disabled={submitting}
                className="py-3 px-6 rounded-full font-bold text-sm text-white bg-gradient-to-r from-[#0D5CA8] to-[#1C77FF] hover:from-[#094785] hover:to-[#0D5CA8] active:scale-[0.99] transition shadow-md shadow-blue-500/25 flex-1 max-w-xs cursor-pointer disabled:opacity-50 flex items-center justify-center gap-2"
              >
                {submitting ? (
                  <>
                    <div className="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin" />
                    <span>Booking...</span>
                  </>
                ) : (
                  <>
                    <span>{paymentMode === 'online' ? 'Proceed to Payment' : 'Confirm Booking'}</span>
                    <span>&rarr;</span>
                  </>
                )}
              </button>
            </div>
          </div>
        </form>
      </main>
    </div>
  );
};
