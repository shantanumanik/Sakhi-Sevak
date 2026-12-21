import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import type { Category, MembershipPlan, Review, Service } from '../types';
import {
  ArrowRight,
  Award,
  Check,
  CheckCircle2,
  Clock,
  CreditCard,
  KeyRound,
  ShieldCheck,
  Sparkles,
  Star,
  UserCheck,
  X,
} from 'lucide-react';

const DEFAULT_CATEGORIES = [
  { slug: 'cleaning', name: 'Cleaning', image: '/images/categories/cleaning.png' },
  { slug: 'plumbing', name: 'Plumbing', image: '/images/categories/plumbing.png' },
  { slug: 'electrical', name: 'Electrical', image: '/images/categories/electrical.png' },
  { slug: 'painting', name: 'Painting', image: '/images/categories/painting.png' },
  { slug: 'carpentry', name: 'Carpentry', image: '/images/categories/carpentry.png' },
  { slug: 'appliance-repair', name: 'AC Repair', image: '/images/categories/ac_repair.png' },
  { slug: 'pest-control', name: 'Pest Control', image: '/images/categories/pest_control.png' },
  { slug: 'beauty-wellness', name: 'Beauty & Wellness', image: '/images/categories/beauty_wellness.png' },
];

const DEFAULT_POPULAR_SERVICES: Service[] = [
  {
    id: 10,
    name: 'AC Service & Repair',
    price: 499,
    discounted_price: 499,
    duration_minutes: 60,
    category_id: 4,
    category: { id: 4, name: 'Appliance Repair & AC Service', slug: 'appliance-repair' } as any,
    image: '/images/app/featured_ac.png',
    description: 'Complete jet pump water servicing, gas pressure check, and cooling filter cleaning.',
  } as any,
  {
    id: 1,
    name: 'Ceiling Fan Repair & Installation',
    price: 199,
    discounted_price: 199,
    duration_minutes: 45,
    category_id: 1,
    category: { id: 1, name: 'Electrical & Wiring', slug: 'electrical' } as any,
    image: '/images/feat_electrical.png',
    description: 'Complete diagnosis of humming noise, bearing lubrication, and capacitor replacement.',
  } as any,
  {
    id: 7,
    name: 'Intense Bathroom Deep Cleaning',
    price: 399,
    discounted_price: 399,
    duration_minutes: 90,
    category_id: 3,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: '/images/app/srv_deep_clean.png',
    description: 'Removal of stubborn hard water scale, tile grout scrubbing, and mirror de-clouding.',
  } as any,
  {
    id: 4,
    name: 'Tap & Water Leakage Repair',
    price: 199,
    discounted_price: 199,
    duration_minutes: 30,
    category_id: 2,
    category: { id: 2, name: 'Plumbing & Pipework', slug: 'plumbing' } as any,
    image: '/images/feat_plumbing.png',
    description: 'Fix dripping kitchen mixer faucets, spindle replacement, and shower head leaks.',
  } as any,
];

export const Home: React.FC = () => {
  const { user } = useAuth();
  const [categories, setCategories] = useState<Category[]>([]);
  const [popularServices, setPopularServices] = useState<Service[]>(DEFAULT_POPULAR_SERVICES);
  const [, setMembershipPlans] = useState<MembershipPlan[]>([]);
  const [reviews, setReviews] = useState<Review[]>([]);
  const [stats, setStats] = useState<Record<string, any>>({});
  const [searchQuery, setSearchQuery] = useState('');
  const navigate = useNavigate();

  useEffect(() => {
    if (user?.role === 'provider') {
      navigate('/provider/dashboard', { replace: true });
    }
  }, [user, navigate]);

  useEffect(() => {
    const fetchDiscovery = async () => {
      try {
        const res = await apiClient.get('/home');
        if (res.data.categories && res.data.categories.length > 0) {
          setCategories(res.data.categories);
        }
        if (res.data.popular_services && res.data.popular_services.length > 0) {
          setPopularServices(res.data.popular_services);
        }
        setMembershipPlans(res.data.membership_plans || []);
        setReviews(res.data.reviews || []);
        setStats(res.data.stats || {});
      } catch (err) {
        console.warn('Discovery API call failed, using default offline data:', err);
      }
    };

    fetchDiscovery();
  }, []);

  const displayCategories = DEFAULT_CATEGORIES.map((cat) => {
    const serverCat = categories.find((c) => c.slug === cat.slug);
    return {
      ...cat,
      services_count: serverCat?.services_count,
    };
  });

  return (
    <div className="w-full">
      {/* Sakhi Sevak Native Discovery Section (Matching Reference Mockup 3_home.png & resources/views/home.blade.php) */}
      <section className="sakhi-home-discovery-section">
        <div className="container sakhi-home-container">
          {/* Search & Filter Bar */}
          <div className="sakhi-search-filter-row">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                navigate(searchQuery ? `/services?search=${encodeURIComponent(searchQuery)}` : '/services');
              }}
              className="sakhi-search-form"
            >
              <span className="sakhi-search-icon-wrap">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
              </span>
              <input
                type="text"
                name="search"
                placeholder="Search for services, e.g. AC repair, cleaning..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="sakhi-search-input"
              />
              <button type="submit" className="sakhi-filter-btn" title="Filters">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <line x1="3" y1="6" x2="21" y2="6"></line>
                  <circle cx="17" cy="6" r="2.2" fill="#FFFFFF" stroke="#0D5CA8" strokeWidth="2"></circle>
                  <line x1="3" y1="12" x2="21" y2="12"></line>
                  <circle cx="8" cy="12" r="2.2" fill="#FFFFFF" stroke="#0D5CA8" strokeWidth="2"></circle>
                  <line x1="3" y1="18" x2="21" y2="18"></line>
                  <circle cx="15" cy="18" r="2.2" fill="#FFFFFF" stroke="#0D5CA8" strokeWidth="2"></circle>
                </svg>
              </button>
            </form>
          </div>

          {/* Hero Banner: If logged in, show Royal Blue App Banner (Exact Image 1); if guest, show Reliable Home Services banner */}
          {user ? (
            <div
              style={{
                background: 'linear-gradient(135deg, #1D6AE5 0%, #2563EB 50%, #3B82F6 100%)',
                borderRadius: '24px',
                padding: '20px 18px',
                color: '#FFFFFF',
                marginBottom: '20px',
                boxShadow: '0 8px 24px rgba(29, 106, 229, 0.25)',
                position: 'relative',
                overflow: 'hidden',
              }}
            >
              <div
                style={{
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '6px',
                  background: 'rgba(255, 255, 255, 0.2)',
                  backdropFilter: 'blur(8px)',
                  borderRadius: '9999px',
                  padding: '4px 12px',
                  fontSize: '10.5px',
                  fontWeight: 800,
                  letterSpacing: '0.3px',
                  marginBottom: '10px',
                }}
              >
                ✨ AHMEDABAD &amp; SAATKRUPA'S #1 SERVICE APP
              </div>
              <h2
                style={{
                  fontSize: '22px',
                  fontWeight: 800,
                  lineHeight: 1.25,
                  margin: '0 0 8px 0',
                  color: '#FFFFFF',
                }}
              >
                Expert Home Services,<br />
                <span style={{ color: '#FDBA2F' }}>Right at Your Doorstep</span>
              </h2>
              <p
                style={{
                  fontSize: '12px',
                  color: 'rgba(255, 255, 255, 0.9)',
                  lineHeight: 1.4,
                  margin: '0 0 16px 0',
                }}
              >
                Verified professionals, upfront transparent pricing, and 4-digit start OTP security guarantee.
              </p>
              <div style={{ display: 'flex', gap: '10px', alignItems: 'center', flexWrap: 'wrap' }}>
                <button
                  onClick={() => navigate('/services')}
                  style={{
                    background: '#FFFFFF',
                    color: '#0D5CA8',
                    fontWeight: 700,
                    fontSize: '12.5px',
                    padding: '8px 18px',
                    borderRadius: '9999px',
                    border: 'none',
                    cursor: 'pointer',
                    boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
                  }}
                >
                  Book a Service &rarr;
                </button>
                <button
                  onClick={() => navigate('/memberships')}
                  style={{
                    background: 'rgba(255, 255, 255, 0.15)',
                    border: '1px solid rgba(255, 255, 255, 0.35)',
                    color: '#FFFFFF',
                    fontWeight: 700,
                    fontSize: '12.5px',
                    padding: '8px 16px',
                    borderRadius: '9999px',
                    cursor: 'pointer',
                  }}
                >
                  👑 Plus Club (20% Off)
                </button>
              </div>
            </div>
          ) : (
            <div
              className="sakhi-home-hero-banner"
              style={{
                position: 'relative',
                background: 'linear-gradient(135deg, #EBF5FF 0%, #F5F9FD 60%, #FFFDF7 100%)',
                borderRadius: '20px',
                padding: '20px 16px',
                marginBottom: '24px',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                overflow: 'hidden',
                border: '1px solid #E2E8F0',
                boxShadow: '0 4px 14px rgba(13, 92, 168, 0.04)',
              }}
            >
              <div style={{ flex: 1.2, zIndex: 2, paddingRight: '8px' }}>
                <h2 style={{ fontSize: '21px', fontWeight: 800, color: '#0A2540', lineHeight: 1.2, margin: '0 0 6px 0' }}>
                  Reliable<br />Home Services
                </h2>
                <p style={{ fontSize: '11.5px', fontWeight: 600, color: '#475569', margin: '0 0 14px 0', letterSpacing: '0.2px' }}>
                  Quality &bull; Trusted &bull; Affordable
                </p>
                <button
                  onClick={() => navigate('/services')}
                  style={{
                    display: 'inline-block',
                    background: '#F5A623',
                    color: '#0A2540',
                    fontWeight: 700,
                    fontSize: '12px',
                    padding: '8px 18px',
                    borderRadius: '9999px',
                    border: 'none',
                    cursor: 'pointer',
                    boxShadow: '0 2px 8px rgba(245, 166, 35, 0.3)',
                  }}
                >
                  Book Now
                </button>
              </div>
              <div style={{ flex: 1.1, display: 'flex', justifyContent: 'flex-end', zIndex: 1 }}>
                <img
                  src="/images/app/home_couch.png"
                  alt="Reliable Home Services"
                  style={{ width: '140px', height: 'auto', objectFit: 'contain', borderRadius: '12px' }}
                />
              </div>
            </div>
          )}

          {/* Service Categories (8 Cards in Checkerboard Pastel Grid Matching Reference Image) */}
          <div className="sakhi-section-block">
            <div className="sakhi-section-header" style={{ marginBottom: user ? '4px' : '12px' }}>
              <div>
                <h3 className="sakhi-section-title" style={{ margin: 0 }}>Service Categories</h3>
                {user && (
                  <p style={{ fontSize: '12px', color: '#64748B', margin: '2px 0 0 0' }}>
                    Pick from our trusted specialized categories
                  </p>
                )}
              </div>
              <NavLink to="/services" className="sakhi-view-all">
                {user ? 'See All \u2192' : 'View All'}
              </NavLink>
            </div>

            <div className="sakhi-cat-grid">
              {displayCategories.map((cat) => (
                <div
                  key={cat.slug}
                  onClick={() => navigate(`/services?category=${cat.slug}`)}
                  className="sakhi-cat-item cursor-pointer"
                >
                  <div className="sakhi-cat-box">
                    <img src={cat.image} alt={cat.name} className="sakhi-cat-img" />
                  </div>
                  <span className="sakhi-cat-label">{cat.name}</span>
                </div>
              ))}
            </div>
          </div>

          {/* Featured / Most Popular Services (Matching Image 1) */}
          <div className="sakhi-section-block">
            <div className="sakhi-section-header" style={{ marginBottom: user ? '4px' : '12px' }}>
              <div>
                <h3 className="sakhi-section-title" style={{ margin: 0 }}>
                  {user ? 'Most Popular Services' : 'Featured Services'}
                </h3>
                {user && (
                  <p style={{ fontSize: '12px', color: '#64748B', margin: '2px 0 0 0' }}>
                    Highest rated jobs booked in your area
                  </p>
                )}
              </div>
              <NavLink to="/services" className="sakhi-view-all">
                {user ? 'Explore Catalog \u2192' : 'View All'}
              </NavLink>
            </div>

            <div className="sakhi-featured-list">
              {/* 1. AC Service & Repair (Exact Screen 3 Card) */}
              <div
                onClick={() => {
                  const ac = popularServices.find(
                    (s) => s.category?.slug === 'appliance-repair' || s.name.toLowerCase().includes('ac')
                  );
                  navigate(ac ? `/services/${ac.id}` : '/services');
                }}
                className="sakhi-featured-card cursor-pointer"
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '12px 14px',
                  border: '1px solid #E2E8F0',
                  textDecoration: 'none',
                  gap: '14px',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
                }}
              >
                <img
                  src="/images/app/featured_ac.png"
                  alt="AC Service & Repair"
                  style={{ width: '76px', height: '52px', objectFit: 'contain', flexShrink: 0 }}
                />
                <div className="sakhi-featured-content" style={{ flex: 1 }}>
                  <h4 style={{ fontSize: '14.5px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
                    AC Service &amp; Repair
                  </h4>
                  <div style={{ fontSize: '12px', color: '#64748B', fontWeight: 500 }}>
                    Starting at <span style={{ fontWeight: 700, color: '#0D5CA8' }}>&#8377;499</span>
                  </div>
                </div>
                <div style={{ color: '#64748B', fontSize: '18px', fontWeight: 400 }}>&rsaquo;</div>
              </div>

              {/* Other Popular Services */}
              {popularServices
                .filter((s) => !s.name.toLowerCase().includes('ac'))
                .slice(0, 3)
                .map((service) => (
                  <div
                    key={service.id}
                    onClick={() => navigate(`/services/${service.id}`)}
                    className="sakhi-featured-card cursor-pointer"
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      background: '#FFFFFF',
                      borderRadius: '16px',
                      padding: '12px 14px',
                      border: '1px solid #E2E8F0',
                      textDecoration: 'none',
                      gap: '14px',
                      boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
                    }}
                  >
                    <img
                      src={
                        service.image ||
                        (service.category?.slug === 'cleaning'
                          ? '/images/app/srv_deep_clean.png'
                          : service.category?.slug === 'plumbing'
                          ? '/images/featured/plumbing.png'
                          : '/images/featured/electrical.png')
                      }
                      alt={service.name}
                      style={{ width: '76px', height: '52px', objectFit: 'cover', borderRadius: '10px', flexShrink: 0 }}
                    />
                    <div className="sakhi-featured-content" style={{ flex: 1 }}>
                      <h4 style={{ fontSize: '14.5px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
                        {service.name}
                      </h4>
                      <div style={{ fontSize: '12px', color: '#64748B', fontWeight: 500 }}>
                        Starting at{' '}
                        <span style={{ fontWeight: 700, color: '#0D5CA8' }}>
                          &#8377;{Number(service.discounted_price || service.price).toFixed(0)}
                        </span>
                      </div>
                    </div>
                    <div style={{ color: '#64748B', fontSize: '18px', fontWeight: 400 }}>&rsaquo;</div>
                  </div>
                ))}
            </div>
          </div>

          {/* How Sakhi Sevak Works For You (3-Step Seamless Process) */}
          <div className="sakhi-section-block" style={{ marginTop: '28px' }}>
            <div style={{ marginBottom: '16px' }}>
              <div
                style={{
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '6px',
                  background: '#EBF5FF',
                  color: '#0D5CA8',
                  borderRadius: '9999px',
                  padding: '3px 10px',
                  fontSize: '10.5px',
                  fontWeight: 800,
                  letterSpacing: '0.4px',
                  marginBottom: '4px',
                }}
              >
                ✨ SIMPLE 3-STEP EXPERIENCE
              </div>
              <h3 className="sakhi-section-title" style={{ margin: '2px 0 4px 0', fontSize: '18px' }}>
                How Sakhi Sevak Works For You
              </h3>
              <p style={{ fontSize: '12px', color: '#64748B', margin: 0 }}>
                Effortless booking from your phone to verified technician at your doorstep.
              </p>
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
              {/* Step 1 */}
              <div
                style={{
                  display: 'flex',
                  alignItems: 'flex-start',
                  gap: '14px',
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                  position: 'relative',
                }}
              >
                <div
                  style={{
                    width: '42px',
                    height: '42px',
                    borderRadius: '12px',
                    background: '#EFF6FF',
                    color: '#2563EB',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    fontSize: '15px',
                    fontWeight: 800,
                    flexShrink: 0,
                  }}
                >
                  01
                </div>
                <div style={{ flex: 1 }}>
                  <h4 style={{ fontSize: '14px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
                    Select Service &amp; View Upfront Price
                  </h4>
                  <p style={{ fontSize: '12px', color: '#64748B', margin: 0, lineHeight: 1.4 }}>
                    Browse verified home services across Ahmedabad. Pick your preferred slot with fixed, transparent pricing.
                  </p>
                </div>
              </div>

              {/* Step 2 */}
              <div
                style={{
                  display: 'flex',
                  alignItems: 'flex-start',
                  gap: '14px',
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                  position: 'relative',
                }}
              >
                <div
                  style={{
                    width: '42px',
                    height: '42px',
                    borderRadius: '12px',
                    background: '#FEF3C7',
                    color: '#D97706',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    fontSize: '15px',
                    fontWeight: 800,
                    flexShrink: 0,
                  }}
                >
                  02
                </div>
                <div style={{ flex: 1 }}>
                  <h4 style={{ fontSize: '14px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
                    Verified Pro Arrives with 4-Digit OTP
                  </h4>
                  <p style={{ fontSize: '12px', color: '#64748B', margin: 0, lineHeight: 1.4 }}>
                    A background-checked professional arrives at your door. Share your secret 4-digit code to start the service safely.
                  </p>
                </div>
              </div>

              {/* Step 3 */}
              <div
                style={{
                  display: 'flex',
                  alignItems: 'flex-start',
                  gap: '14px',
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                  position: 'relative',
                }}
              >
                <div
                  style={{
                    width: '42px',
                    height: '42px',
                    borderRadius: '12px',
                    background: '#ECFDF5',
                    color: '#059669',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    fontSize: '15px',
                    fontWeight: 800,
                    flexShrink: 0,
                  }}
                >
                  03
                </div>
                <div style={{ flex: 1 }}>
                  <h4 style={{ fontSize: '14px', fontWeight: 700, color: '#0A2540', margin: '0 0 4px 0' }}>
                    Pay Securely &amp; 7-Day Guarantee
                  </h4>
                  <p style={{ fontSize: '12px', color: '#64748B', margin: 0, lineHeight: 1.4 }}>
                    Pay after job completion via UPI, Wallet, or Cash. Enjoy complete peace of mind with our 7-day service warranty.
                  </p>
                </div>
              </div>
            </div>
          </div>

          {/* Why Choose Sakhi Sevak (The Standard vs Local Contractors) */}
          <div className="sakhi-section-block" style={{ marginTop: '28px' }}>
            <div style={{ marginBottom: '14px' }}>
              <div
                style={{
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '6px',
                  background: '#FEF3C7',
                  color: '#92400E',
                  borderRadius: '9999px',
                  padding: '3px 10px',
                  fontSize: '10.5px',
                  fontWeight: 800,
                  letterSpacing: '0.4px',
                  marginBottom: '4px',
                }}
              >
                🛡️ THE SAKHI SEVAK STANDARD
              </div>
              <h3 className="sakhi-section-title" style={{ margin: '2px 0 4px 0', fontSize: '18px' }}>
                Why Choose Sakhi Sevak
              </h3>
              <p style={{ fontSize: '12px', color: '#64748B', margin: 0 }}>
                Safety, verified standards, and transparent pricing over unverified local mechanics.
              </p>
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
              {/* Feature 1: Verification */}
              <div
                style={{
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                  <UserCheck size={16} className="text-[#0D5CA8]" />
                  <span style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540' }}>
                    Background Verification
                  </span>
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', color: '#059669', fontWeight: 600 }}>
                    <span style={{ background: '#ECFDF5', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✓</span>
                    <span>Sakhi Sevak: 100% Verified with Govt. KYC &amp; Police Check</span>
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11.5px', color: '#94A3B8' }}>
                    <span style={{ background: '#FEE2E2', color: '#DC2626', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✕</span>
                    <span>Local: Zero background checks or ID screening</span>
                  </div>
                </div>
              </div>

              {/* Feature 2: Start OTP */}
              <div
                style={{
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                  <KeyRound size={16} className="text-[#0D5CA8]" />
                  <span style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540' }}>
                    Job Security &amp; Safety
                  </span>
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', color: '#059669', fontWeight: 600 }}>
                    <span style={{ background: '#ECFDF5', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✓</span>
                    <span>Sakhi Sevak: Mandatory 4-Digit Start OTP Protocol</span>
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11.5px', color: '#94A3B8' }}>
                    <span style={{ background: '#FEE2E2', color: '#DC2626', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✕</span>
                    <span>Local: No arrival or start verification protocol</span>
                  </div>
                </div>
              </div>

              {/* Feature 3: Pricing */}
              <div
                style={{
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                  <CreditCard size={16} className="text-[#0D5CA8]" />
                  <span style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540' }}>
                    Fixed Upfront Pricing
                  </span>
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', color: '#059669', fontWeight: 600 }}>
                    <span style={{ background: '#ECFDF5', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✓</span>
                    <span>Sakhi Sevak: Fixed Rates on App, Zero Hidden Fees</span>
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11.5px', color: '#94A3B8' }}>
                    <span style={{ background: '#FEE2E2', color: '#DC2626', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✕</span>
                    <span>Local: Arbitrary on-spot bargaining &amp; sudden surcharges</span>
                  </div>
                </div>
              </div>

              {/* Feature 4: 7-Day Guarantee */}
              <div
                style={{
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '14px',
                  border: '1px solid #E2E8F0',
                  boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                  <ShieldCheck size={16} className="text-[#0D5CA8]" />
                  <span style={{ fontSize: '13.5px', fontWeight: 700, color: '#0A2540' }}>
                    7-Day Service Warranty
                  </span>
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', color: '#059669', fontWeight: 600 }}>
                    <span style={{ background: '#ECFDF5', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✓</span>
                    <span>Sakhi Sevak: 7-Day Free Rework or Money-Back Guarantee</span>
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11.5px', color: '#94A3B8' }}>
                    <span style={{ background: '#FEE2E2', color: '#DC2626', borderRadius: '50%', padding: '2px 5px', fontSize: '11px' }}>✕</span>
                    <span>Local: Zero warranty once technician walks away</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Extended Sections (Plus Club, Reviews, Stats) with safe area clearance */}
      <div
        className="container mx-auto px-4 max-w-5xl"
        style={{
          marginTop: '20px',
          clear: 'both',
          paddingBottom: 'calc(130px + env(safe-area-inset-bottom, 32px))',
        }}
      >
        {/* Plus Club Membership Highlight */}
        <section
          style={{
            background: 'linear-gradient(135deg, #0A2540 0%, #1E293B 100%)',
            borderRadius: '24px',
            padding: '22px 18px',
            color: '#FFFFFF',
            boxShadow: '0 10px 28px rgba(10, 37, 64, 0.25)',
            marginBottom: '24px',
          }}
        >
          <div style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', background: 'rgba(245, 166, 35, 0.2)', border: '1px solid rgba(245, 166, 35, 0.4)', color: '#F5A623', padding: '4px 12px', borderRadius: '9999px', fontSize: '11px', fontWeight: 800, marginBottom: '10px' }}>
            👑 Sakhi Sevak Plus Membership
          </div>
          <h2 style={{ fontSize: '20px', fontWeight: 900, lineHeight: 1.25, margin: '0 0 8px 0', color: '#FFFFFF' }}>
            Save Flat 20% on Every Single Booking
          </h2>
          <p style={{ fontSize: '12px', color: '#CBD5E1', lineHeight: 1.45, margin: '0 0 16px 0' }}>
            Get unlimited free technician visits, zero emergency surcharge, and priority response in under 30 minutes.
          </p>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontSize: '12px', color: '#E2E8F0', marginBottom: '18px' }}>
            <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <CheckCircle2 size={14} className="text-[#10B981]" /> Zero Inspection Fee on all visits
            </span>
            <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <CheckCircle2 size={14} className="text-[#10B981]" /> Verified Master Technicians assigned
            </span>
            <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <CheckCircle2 size={14} className="text-[#10B981]" /> 30-Day Extended Service Warranty
            </span>
          </div>

          <button
            onClick={() => navigate('/memberships')}
            style={{
              width: '100%',
              background: 'linear-gradient(90deg, #F5A623 0%, #FBBF24 100%)',
              color: '#0A2540',
              fontWeight: 800,
              fontSize: '13px',
              padding: '12px',
              borderRadius: '14px',
              border: 'none',
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              gap: '6px',
              boxShadow: '0 4px 14px rgba(245, 166, 35, 0.35)',
            }}
          >
            Join Plus Club &rarr;
          </button>
        </section>

        {/* Customer Trust & Ratings */}
        <section style={{ marginBottom: '24px' }}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '12px' }}>
            <h3 style={{ fontSize: '16px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
              What Our Customers Say
            </h3>
            <span style={{ fontSize: '11.5px', color: '#F5A623', fontWeight: 700 }}>
              ★ 4.9 / 5 (1,250+ reviews)
            </span>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
            <div
              style={{
                background: '#FFFFFF',
                borderRadius: '16px',
                padding: '14px',
                border: '1px solid #E2E8F0',
                boxShadow: '0 2px 6px rgba(0,0,0,0.02)',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '3px', color: '#F5A623', marginBottom: '6px' }}>
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
              </div>
              <p style={{ fontSize: '12px', color: '#475569', fontStyle: 'italic', margin: '0 0 10px 0', lineHeight: 1.4 }}>
                "Prompt, professional, and courteous service. Ramesh verified the OTP at arrival and left my bathroom spotless!"
              </p>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <div style={{ width: '28px', height: '28px', borderRadius: '50%', background: '#EBF5FF', color: '#0D5CA8', fontWeight: 700, fontSize: '12px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  P
                </div>
                <div>
                  <span style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', display: 'block' }}>Pooja Shah</span>
                  <span style={{ fontSize: '10px', color: '#94A3B8' }}>Bopal, Ahmedabad</span>
                </div>
              </div>
            </div>

            <div
              style={{
                background: '#FFFFFF',
                borderRadius: '16px',
                padding: '14px',
                border: '1px solid #E2E8F0',
                boxShadow: '0 2px 6px rgba(0,0,0,0.02)',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '3px', color: '#F5A623', marginBottom: '6px' }}>
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
                <Star size={13} fill="#F5A623" />
              </div>
              <p style={{ fontSize: '12px', color: '#475569', fontStyle: 'italic', margin: '0 0 10px 0', lineHeight: 1.4 }}>
                "Fixed AC gas leak within 45 minutes of booking. Upfront price was exact with zero bargaining."
              </p>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <div style={{ width: '28px', height: '28px', borderRadius: '50%', background: '#FEF3C7', color: '#B45309', fontWeight: 700, fontSize: '12px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  H
                </div>
                <div>
                  <span style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', display: 'block' }}>Hardik Patel</span>
                  <span style={{ fontSize: '10px', color: '#94A3B8' }}>Satellite, Ahmedabad</span>
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* Platform Stats Grid */}
        <section
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(2, 1fr)',
            gap: '10px',
            background: '#FFFFFF',
            padding: '16px',
            borderRadius: '20px',
            border: '1px solid #E2E8F0',
            textAlign: 'center',
            boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
            marginBottom: '16px',
          }}
        >
          <div style={{ padding: '8px' }}>
            <span style={{ fontSize: '20px', fontWeight: 900, color: '#0D5CA8', display: 'block' }}>1250+</span>
            <span style={{ fontSize: '11px', color: '#64748B', fontWeight: 600 }}>Jobs Completed</span>
          </div>
          <div style={{ padding: '8px' }}>
            <span style={{ fontSize: '20px', fontWeight: 900, color: '#10B981', display: 'block' }}>150+</span>
            <span style={{ fontSize: '11px', color: '#64748B', fontWeight: 600 }}>Verified Partners</span>
          </div>
          <div style={{ padding: '8px' }}>
            <span style={{ fontSize: '20px', fontWeight: 900, color: '#F5A623', display: 'block' }}>4.9 ★</span>
            <span style={{ fontSize: '11px', color: '#64748B', fontWeight: 600 }}>Customer Rating</span>
          </div>
          <div style={{ padding: '8px' }}>
            <span style={{ fontSize: '20px', fontWeight: 900, color: '#0A2540', display: 'block' }}>SaatKrupa</span>
            <span style={{ fontSize: '11px', color: '#64748B', fontWeight: 600 }}>Gujarat Coverage</span>
          </div>
        </section>

        {/* Trailing spacer for guaranteed scroll clearance above bottom dock */}
        <div style={{ height: '70px' }} />
      </div>
    </div>
  );
};