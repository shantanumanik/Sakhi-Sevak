import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import { apiClient } from '../api/client';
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
  ShieldCheck,
  ShoppingBag,
  Sparkles,
  Tag,
  Trash2,
  Wallet,
} from 'lucide-react';

interface DynamicSlot {
  slot: string;
  label: string;
  period: string;
  available: boolean;
  remaining_capacity: number;
}

export const Cart: React.FC = () => {
  const { items, updateQuantity, removeFromCart, clearCart, itemCount, cartSubtotal } = useCart();
  const { user } = useAuth();
  const navigate = useNavigate();

  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [editingAddress, setEditingAddress] = useState<boolean>(false);

  // Form State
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
  const [surge, setSurge] = useState<{ isActive: boolean; multiplier: number; label: string } | null>(null);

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

  useEffect(() => {
    const fetchSlots = async () => {
      setLoadingSlots(true);
      try {
        const res = await apiClient.get('/services/slots', {
          params: { date: scheduledDate, pincode },
        });
        const fetched: DynamicSlot[] = res.data.slots || [];
        setSlots(fetched);
        const firstAvail = fetched.find((s) => s.available);
        if (firstAvail && !fetched.some((s) => s.slot === timeSlot && s.available)) {
          setTimeSlot(firstAvail.slot);
          setScheduledTime(firstAvail.slot.split(' - ')[0] + ':00');
        }
      } catch (err) {
        console.error('Failed to load slots:', err);
      } finally {
        setLoadingSlots(false);
      }
    };
    fetchSlots();
  }, [scheduledDate, pincode]);

  useEffect(() => {
    apiClient
      .get('/surge/current')
      .then((res) => {
        if (res.data?.surge?.is_active) {
          setSurge({
            isActive: true,
            multiplier: Number(res.data.surge.multiplier) || 1.25,
            label: res.data.surge.surge_label || '⚡ High Demand Surge',
          });
        }
      })
      .catch(() => {});
  }, []);

  const hasMembership = !!user?.membership_plan_id;
  const membershipDiscount = hasMembership ? Math.round(cartSubtotal * 0.2) : 0;
  const totalDiscount = membershipDiscount + couponDiscount;
  const surgeAmount = surge?.isActive ? Math.round(cartSubtotal * (surge.multiplier - 1.0)) : 0;
  const totalAmount = Math.max(0, cartSubtotal + surgeAmount - totalDiscount);

  const handleApplyCoupon = async () => {
    if (!couponInput.trim()) return;
    setValidatingCoupon(true);
    setCouponError(null);
    setCouponMessage(null);
    try {
      const res = await apiClient.post('/coupons/validate', {
        code: couponInput.trim(),
        cart_subtotal: cartSubtotal,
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

  const handleCheckoutSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (items.length === 0) return;

    if (!user) {
      navigate('/login?redirect=/cart');
      return;
    }

    setSubmitting(true);
    setError(null);

    try {
      const res = await apiClient.post('/bookings', {
        items: items.map((i) => ({
          service_id: i.service.id,
          quantity: i.quantity,
          variant_name: null,
        })),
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
      clearCart();

      if (requiresPayment) {
        navigate(`/checkout/${newBooking.id}`);
      } else {
        navigate(`/bookings/${newBooking.id}/confirmed`);
      }
    } catch (err: any) {
      setError(err.response?.data?.message || 'Failed to place order. Please check your inputs.');
    } finally {
      setSubmitting(false);
    }
  };

  if (items.length === 0) {
    return (
      <div className="min-h-screen bg-[#F6F8FD] text-[#0A2540] flex flex-col justify-center items-center px-4 py-16 text-center">
        <div className="w-20 h-20 bg-blue-50 text-[#0D5CA8] rounded-full flex items-center justify-center mb-4 shadow-sm border border-blue-100">
          <ShoppingBag size={36} />
        </div>
        <h2 className="text-xl font-extrabold text-[#0A2540] mb-2">Your Cart is Empty</h2>
        <p className="text-xs text-slate-500 max-w-xs mb-6">
          Add electrician, plumbing, cleaning, or appliance services to bundle and save!
        </p>
        <button
          type="button"
          onClick={() => navigate('/services')}
          className="py-3 px-8 rounded-full font-bold text-xs text-white bg-[#0D5CA8] hover:bg-[#094785] transition shadow-md shadow-blue-500/20 cursor-pointer"
        >
          Explore Services
        </button>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#F6F8FD] text-[#0A2540] pb-36">
      {/* Top Header */}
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
          >
            <ArrowLeft size={19} strokeWidth={2.5} />
          </button>

          <div className="flex-1 text-center min-w-0 px-1">
            <h1 className="text-base font-extrabold text-[#0A2540] truncate tracking-tight">
              Service Cart ({itemCount})
            </h1>
            <p className="text-[11px] font-semibold text-[#0D5CA8]">
              Multi-Service Booking Checkout
            </p>
          </div>

          <button
            type="button"
            onClick={clearCart}
            className="text-xs font-bold text-rose-600 hover:text-rose-700 cursor-pointer flex items-center gap-1"
            title="Clear Cart"
          >
            <Trash2 size={14} /> Clear
          </button>
        </div>
      </header>

      <main className="max-w-2xl mx-auto px-4 pt-3 space-y-4">
        {error && (
          <div className="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-2xl font-medium flex items-center gap-2">
            <Info size={16} className="text-red-500 shrink-0" />
            <span>{error}</span>
          </div>
        )}

        {/* Dynamic Surge Pricing Alert Banner */}
        {surge?.isActive && (
          <div className="p-3.5 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 text-amber-900 text-xs rounded-2xl font-bold flex items-center justify-between shadow-2xs">
            <div className="flex items-center gap-2">
              <span className="text-base">⚡</span>
              <div>
                <div className="font-extrabold">{surge.label} ({surge.multiplier}x)</div>
                <div className="text-[10.5px] text-amber-700 font-medium">High demand in your area. Ensures priority technician assignment.</div>
              </div>
            </div>
            <span className="text-amber-800 font-black shrink-0">+₹{surgeAmount}</span>
          </div>
        )}

        {/* 1. Selected Services Card */}
        <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs space-y-3">
          <div className="flex items-center justify-between pb-2 border-b border-slate-100">
            <span className="text-xs font-black text-[#0A2540] uppercase tracking-wide">
              Selected Services ({items.length})
            </span>
            <NavLink
              to="/services"
              className="text-xs font-bold text-[#0D5CA8] hover:underline"
            >
              + Add More
            </NavLink>
          </div>

          <div className="divide-y divide-slate-100">
            {items.map(({ service, quantity }) => {
              const unitPrice = Number(service.discounted_price || service.price || 0);
              const lineTotal = unitPrice * quantity;

              return (
                <div key={service.id} className="py-3 flex items-center justify-between gap-3">
                  <div className="flex items-center gap-3 min-w-0">
                    <img
                      src={service.image || '/images/app/book_clean_hero.png'}
                      alt={service.name}
                      className="w-12 h-12 rounded-xl object-cover bg-slate-100 border border-slate-200 shrink-0"
                    />
                    <div className="min-w-0">
                      <div className="text-xs font-bold text-[#0A2540] truncate">{service.name}</div>
                      <div className="text-[11px] text-slate-500 font-medium">
                        ₹{unitPrice} / unit
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center gap-3 shrink-0">
                    <div className="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                      <button
                        type="button"
                        onClick={() => updateQuantity(service.id, quantity - 1)}
                        className="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-700 flex items-center justify-center font-bold active:scale-95 cursor-pointer text-xs"
                      >
                        <Minus size={12} />
                      </button>
                      <span className="w-5 text-center text-xs font-black text-slate-800">{quantity}</span>
                      <button
                        type="button"
                        onClick={() => updateQuantity(service.id, quantity + 1)}
                        className="w-7 h-7 rounded-lg bg-[#0D5CA8] text-white flex items-center justify-center font-bold active:scale-95 cursor-pointer text-xs"
                      >
                        <Plus size={12} />
                      </button>
                    </div>

                    <div className="text-right w-16">
                      <div className="text-xs font-black text-[#0A2540]">₹{lineTotal}</div>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>

        <form onSubmit={handleCheckoutSubmit} className="space-y-4">
          {/* 2. Date Selection Card */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <div className="flex items-center justify-between mb-3">
              <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide">
                <Calendar size={15} className="text-[#0D5CA8]" /> 1. Select Scheduled Date
              </label>
              <span className="text-[11px] font-semibold text-[#0D5CA8] bg-sky-50 px-2 py-0.5 rounded-md">
                Selected: {new Date(scheduledDate).toLocaleDateString('en-US', { day: '2-digit', month: 'short' })}
              </span>
            </div>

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

            <div className="flex items-center gap-2 pt-2 border-t border-slate-100 text-xs">
              <span className="text-[11px] text-slate-400 font-medium">Or pick any date:</span>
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

          {/* 3. Time Slot Picker */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <div className="flex items-center justify-between mb-3">
              <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide">
                <Clock size={15} className="text-[#0D5CA8]" /> 2. Preferred Time Slot
              </label>
              <span className="text-[11px] text-slate-400">
                {loadingSlots ? 'Checking capacity...' : 'Capacity-based slots'}
              </span>
            </div>

            <div className="grid grid-cols-2 gap-2.5">
              {(slots.length > 0
                ? slots
                : [
                    { slot: '08:00 - 10:00', label: '08:00 AM - 10:00 AM', period: 'Morning', available: true, remaining_capacity: 3 },
                    { slot: '10:00 - 12:00', label: '10:00 AM - 12:00 PM', period: 'Morning', available: true, remaining_capacity: 2 },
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
                      {isSelected && isAvail && <CheckCircle2 size={15} className="text-[#0D5CA8] shrink-0" />}
                    </div>
                    <div className="text-xs font-extrabold mt-1">{s.label}</div>
                  </button>
                );
              })}
            </div>
          </div>

          {/* 4. Service Delivery Address Card */}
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
                  <span>GPS Locked: {latitude.toFixed(4)}, {longitude.toFixed(4)}</span>
                </div>
              )}
            </div>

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
              <div className="space-y-3 pt-1">
                <input
                  type="text"
                  value={address}
                  onChange={(e) => setAddress(e.target.value)}
                  placeholder="Street / Society address"
                  className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:border-[#0D5CA8]"
                  required
                />
              </div>
            )}

            <div className="mt-3 pt-3 border-t border-slate-100">
              <span className="text-[11px] font-bold text-slate-500 flex items-center gap-1 mb-1">
                <MessageSquare size={12} className="text-slate-400" /> Instructions for Technician (Optional)
              </span>
              <input
                type="text"
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="e.g. Call before reaching, ring doorbell twice"
                className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-[#0D5CA8]"
              />
            </div>
          </div>

          {/* 5. Payment Method Selector */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <label className="text-xs font-bold text-[#0A2540] flex items-center gap-1.5 uppercase tracking-wide mb-3">
              <CreditCard size={15} className="text-[#0D5CA8]" /> 4. Choose Payment Method
            </label>

            <div className="space-y-2.5">
              <label
                className={`flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition ${
                  paymentMode === 'online'
                    ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8]'
                    : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100'
                }`}
              >
                <div className="flex items-center gap-3">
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
                      <CreditCard size={14} className="text-[#0D5CA8]" /> Online Payment (Cards / UPI)
                    </span>
                    <span className="text-[10px] text-slate-500 block mt-0.5">
                      Instant confirmation via Razorpay
                    </span>
                  </div>
                </div>
                <span className="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md">
                  Recommended
                </span>
              </label>

              <label
                className={`flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition ${
                  paymentMode === 'wallet'
                    ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8]'
                    : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100'
                }`}
              >
                <div className="flex items-center gap-3">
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
                <span className="text-[10px] font-bold text-[#0D5CA8] bg-sky-50 px-2 py-0.5 rounded-md">
                  1-Tap Pay
                </span>
              </label>

              <label
                className={`flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition ${
                  paymentMode === 'cash'
                    ? 'bg-[#EBF5FF] border-[#0D5CA8] ring-1 ring-[#0D5CA8]'
                    : 'bg-slate-50 border-slate-200/80 hover:bg-slate-100'
                }`}
              >
                <div className="flex items-center gap-3">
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
                      Pay cash or UPI directly after service
                    </span>
                  </div>
                </div>
              </label>
            </div>
          </div>

          {/* 6. Coupons */}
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
                    Saved ₹{couponDiscount} on this bundle
                  </div>
                </div>
                <button
                  type="button"
                  onClick={handleRemoveCoupon}
                  className="text-xs text-rose-600 font-bold hover:underline cursor-pointer"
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
                    className="px-4 py-2 bg-[#0D5CA8] hover:bg-[#09427A] text-white font-bold rounded-xl text-xs transition disabled:opacity-50 cursor-pointer"
                  >
                    {validatingCoupon ? 'Applying...' : 'Apply'}
                  </button>
                </div>
                {couponError && <p className="text-[11px] text-rose-600 font-medium mt-1.5">{couponError}</p>}
                {couponMessage && <p className="text-[11px] text-emerald-600 font-medium mt-1.5">{couponMessage}</p>}
              </div>
            )}
          </div>

          {/* 7. Bill Summary */}
          <div className="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs space-y-2.5 text-xs">
            <h3 className="font-extrabold text-[#0A2540] text-xs uppercase tracking-wide flex items-center gap-1.5 mb-3">
              <Tag size={14} className="text-[#0D5CA8]" /> 5. Payment Summary
            </h3>

            <div className="flex justify-between text-slate-600">
              <span>Cart Subtotal ({itemCount} {itemCount === 1 ? 'service' : 'services'})</span>
              <span className="font-semibold text-slate-800">₹{cartSubtotal}</span>
            </div>

            {membershipDiscount > 0 && (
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

            {surgeAmount > 0 && (
              <div className="flex justify-between text-amber-800 font-bold">
                <span className="flex items-center gap-1">
                  ⚡ High Demand Surge ({surge?.multiplier}x)
                </span>
                <span>+₹{surgeAmount}</span>
              </div>
            )}

            <div className="flex justify-between text-slate-600">
              <span>Safety &amp; Tool Inspection Fee</span>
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
                    <span className="text-xs text-slate-400 line-through">₹{cartSubtotal}</span>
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
                    <span>{paymentMode === 'online' ? 'Proceed to Payment' : 'Confirm Multi-Service'}</span>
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
