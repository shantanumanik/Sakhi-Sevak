import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate, useParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useCart } from '../context/CartContext';
import { Service, Review } from '../types';
import { ArrowLeft, Bookmark, Calendar, MessageSquare, MapPin, ShoppingBag } from 'lucide-react';

const DEFAULT_SERVICE_MAP: Record<string, Partial<Service>> = {
  '1': {
    id: 1,
    name: 'Ceiling Fan Repair & Installation',
    price: 199,
    discounted_price: 199,
    duration_minutes: 45,
    category: { id: 1, name: 'Electrical & Wiring', slug: 'electrical' } as any,
    image: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=1200&q=85',
    description: 'Complete diagnosis of humming noise, bearing lubrication, capacitor replacement, regulator testing or installation of new decorative ceiling fans.',
  },
  '2': {
    id: 2,
    name: 'Complete House Wiring Inspection',
    price: 699,
    discounted_price: 699,
    duration_minutes: 120,
    category: { id: 1, name: 'Electrical & Wiring', slug: 'electrical' } as any,
    image: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=1200&q=85',
    description: 'Complete whole-home wiring audit with multimeter load analysis, main panel breaker testing, earthing check, and fire hazard prevention report.',
  },
  '4': {
    id: 4,
    name: 'Tap & Water Leakage Repair',
    price: 199,
    discounted_price: 199,
    duration_minutes: 30,
    category: { id: 2, name: 'Plumbing & Pipework', slug: 'plumbing' } as any,
    image: 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=1200&q=85',
    description: 'Fix dripping kitchen mixer faucets, spindle replacement, shower head leaks, concealed wall pipe seepage check, and Teflon joint re-sealing.',
  },
  '7': {
    id: 7,
    name: 'Intense Bathroom Deep Cleaning',
    price: 399,
    discounted_price: 399,
    duration_minutes: 90,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1200&q=85',
    description: 'Removal of stubborn hard water scale, tile grout machine scrubbing, mirror de-clouding, chrome descaling, and medical-grade sanitization.',
  },
  '8': {
    id: 8,
    name: 'Modular Kitchen Deep Cleaning',
    price: 749,
    discounted_price: 749,
    duration_minutes: 150,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=1200&q=85',
    description: 'High-power degreasing of chimney filters, stainless steel hob, modular cabinets exterior, tile backsplash, and sink pipe sanitization.',
  },
  '9': {
    id: 9,
    name: 'Sofa & Fabric Deep Shampooing',
    price: 499,
    discounted_price: 499,
    duration_minutes: 90,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1200&q=85',
    description: 'Industrial deep vacuum extraction, organic fabric shampoo injection, stain spot removal, and moisture drying for complete hygiene.',
  },
  '10': {
    id: 10,
    name: 'AC Service & Repair',
    price: 499,
    discounted_price: 499,
    duration_minutes: 60,
    category: { id: 4, name: 'Appliance Repair & AC Service', slug: 'appliance-repair' } as any,
    image: 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=1200&q=85',
    description: 'Comprehensive jet pump water service for indoor and outdoor coils, gas level pressure check, drain pipe flush, and cooling efficiency optimization.',
  },
};

export const ServiceDetail: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const defaultSrv = id && DEFAULT_SERVICE_MAP[id] ? (DEFAULT_SERVICE_MAP[id] as Service) : null;
  const [service, setService] = useState<Service | null>(defaultSrv);
  const [reviews, setReviews] = useState<Review[]>([]);
  const [loading, setLoading] = useState<boolean>(!defaultSrv);
  const [isBookmarked, setIsBookmarked] = useState<boolean>(false);
  const { addToCart, items } = useCart();
  const navigate = useNavigate();

  const cartItem = service ? items.find((i) => i.service.id === service.id) : null;

  useEffect(() => {
    const fetchService = async () => {
      try {
        const res = await apiClient.get(`/services/${id}`);
        if (res.data.service) {
          setService(res.data.service);
        }
        setReviews(res.data.reviews || []);
      } catch (err) {
        console.warn('Failed to load service from API, using fallback data:', err);
      } finally {
        setLoading(false);
      }
    };

    fetchService();
  }, [id]);

  if (loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-3">
        <div className="w-8 h-8 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
        <p className="text-xs text-slate-400">Loading technician profile...</p>
      </div>
    );
  }

  if (!service) {
    return (
      <div className="container mx-auto px-4 py-12 text-center max-w-md">
        <h2 className="text-xl font-bold text-slate-800 mb-2">Service not found</h2>
        <button onClick={() => navigate('/services')} className="btn-primary text-xs py-2 px-4">
          Back to Services
        </button>
      </div>
    );
  }

  const catSlug = service.category?.slug || 'cleaning';

  // Exact hero photo mapping matching public_service_show.blade.php & media_1793513160735_586ecbec.png
  let heroPhoto = 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1200&q=85';
  if (catSlug === 'plumbing') {
    heroPhoto = 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=1200&q=85';
  } else if (catSlug === 'electrical') {
    heroPhoto = 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=1200&q=85';
  } else if (catSlug === 'cleaning') {
    heroPhoto = 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1200&q=85';
  }

  // Exact provider tech details
  let techName = 'Ramesh Patel';
  let techRole = 'Cleaner';
  if (catSlug === 'plumbing') {
    techName = 'Daniel Walker';
    techRole = 'Plumber';
  } else if (catSlug === 'electrical') {
    techName = 'Rajesh Verma';
    techRole = 'Electrician';
  } else if (catSlug === 'painting') {
    techName = 'Sunita Sharma';
    techRole = 'Painter';
  }

  const effectivePrice = Number(service.discounted_price || service.price).toFixed(0);

  return (
    <div className="app-detail-container">
      {/* Top Action Bar (Matching public_service_show.blade.php & media_1793513160735_586ecbec.png) */}
      <div
        className="app-detail-top-nav"
        style={{ top: 'calc(env(safe-area-inset-top, 36px) + 12px)' }}
      >
        <button
          onClick={() => navigate('/services')}
          className="app-back-btn"
          title="Back to Services"
        >
          <ArrowLeft size={20} strokeWidth={2.5} />
        </button>

        <button
          onClick={() => setIsBookmarked(!isBookmarked)}
          className={`app-bookmark-btn ${isBookmarked ? 'bookmarked' : ''}`}
          title="Save to Favorites"
        >
          <Bookmark size={20} strokeWidth={2} fill={isBookmarked ? '#FF6F3D' : 'none'} />
        </button>
      </div>

      {/* Hero Portrait Photo */}
      <div className="app-hero-portrait-card">
        <img
          src={(service as any).image || heroPhoto}
          alt={service.name}
          className="app-hero-photo-img"
        />
      </div>

      {/* Overlay Info Card (Matching Reference Screen 3) */}
      <div className="app-profile-overlay-card">
        <div className="app-profile-header-row">
          <div className="app-profile-name-group">
            <div className="app-tech-title-row">
              <h1 className="app-profile-tech-name">{techName}</h1>
              <span className="tech-category-pill">{techRole}</span>
            </div>
            <div className="app-profile-location">
              <MapPin size={14} className="text-slate-400" />
              <span>SaatKrupa, Ahmedabad</span>
            </div>
          </div>

          <div className="app-profile-rating-badge">
            <span style={{ color: '#F5A623', fontSize: '15px' }}>★</span>
            <strong style={{ fontSize: '14px', color: '#0F172A' }}>4.9</strong>
            <span style={{ fontSize: '13px', color: '#64748B', fontWeight: 500 }}>(130)</span>
          </div>
        </div>

        <div className="app-profile-price-row">
          <div className="app-price-highlight">
            ₹{effectivePrice}
            <span className="app-price-unit ml-1">(per visit)</span>
          </div>
          <div className="app-service-official-title">
            Service: <strong>{service.name}</strong>
          </div>
        </div>

        {/* About Me Section */}
        <div className="app-profile-section-block">
          <h2 className="app-block-heading">About Me</h2>
          <p className="app-block-paragraph">
            {service.description ||
              "Removal of stubborn hard water scale, tile grout machine scrubbing, mirror de-clouding, chrome descaling, and medical-grade sanitization."}
          </p>
        </div>

        {/* Gallery Section */}
        <div className="app-profile-section-block">
          <div className="flex items-center justify-between mb-3">
            <h2 className="app-block-heading m-0">Gallery</h2>
            <a href="#reviews" className="text-xs font-bold text-[#0D5CA8] no-underline">View all</a>
          </div>

          <div className="app-gallery-thumbnails-row">
            <div className="gallery-thumb-item">
              <img
                src="https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=400&q=80"
                alt="Job Gallery 1"
                className="gallery-img"
              />
            </div>
            <div className="gallery-thumb-item">
              <img
                src="https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=400&q=80"
                alt="Job Gallery 2"
                className="gallery-img"
              />
            </div>
            <div className="gallery-thumb-item">
              <img
                src="https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=400&q=80"
                alt="Job Gallery 3"
                className="gallery-img"
              />
            </div>
          </div>
        </div>

        {/* What is Included Card */}
        <div className="app-profile-section-block">
          <h2 className="app-block-heading">What is Included</h2>
          <div className="app-inclusions-list">
            <div className="app-inc-item">
              <span className="inc-check-icon">✓</span>
              <div>
                <strong>Full Inspection & Diagnostics</strong>
                <div className="inc-subtext">Complete root-cause check on technician arrival</div>
              </div>
            </div>
            <div className="app-inc-item">
              <span className="inc-check-icon">✓</span>
              <div>
                <strong>Professional Tools & Safety Equipment</strong>
                <div className="inc-subtext">Certified safety gear and specialized repair tools</div>
              </div>
            </div>
            <div className="app-inc-item">
              <span className="inc-check-icon">✓</span>
              <div>
                <strong>Post-Service Cleanup & Operational Testing</strong>
                <div className="inc-subtext">Clean workspace and customer testing before leaving</div>
              </div>
            </div>
            <div className="app-inc-item">
              <span className="inc-check-icon">✓</span>
              <div>
                <strong>7-Day Service Warranty & Free Rework</strong>
                <div className="inc-subtext">Free rework if any issue reoccurs within 7 days</div>
              </div>
            </div>
          </div>
        </div>

        {/* 4-Digit Start OTP Security Card */}
        <div className="app-otp-protocol-card">
          <div className="otp-card-icon">🔐</div>
          <div className="otp-card-content">
            <h4 className="otp-protocol-title">4-Digit Start OTP Security Protocol</h4>
            <p className="otp-protocol-desc">
              For your total safety, the technician cannot begin work until you verify their government ID at your door and provide your unique 4-digit start OTP generated inside your booking dashboard.
            </p>
          </div>
        </div>

        {/* Verified Customer Reviews Section */}
        <div id="reviews" className="app-profile-section-block mt-8">
          <div className="flex items-center justify-between mb-3">
            <h2 className="app-block-heading m-0">Verified Customer Reviews</h2>
            <span className="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
              🛡️ 100% Genuine
            </span>
          </div>

          <div className="app-reviews-list">
            {reviews.length > 0 ? (
              reviews.map((rev) => (
                <div key={rev.id} className="app-review-card">
                  <div className="app-review-header">
                    <div className="reviewer-meta">
                      <img
                        src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=100&q=80"
                        alt="Customer"
                        className="reviewer-avatar"
                      />
                      <div>
                        <div className="reviewer-name">{rev.customer?.name || 'Verified Customer'}</div>
                        <div className="reviewer-verified-tag">✓ Verified Booking</div>
                      </div>
                    </div>
                    <div className="reviewer-stars">{'★'.repeat(rev.rating)}</div>
                  </div>
                  <p className="review-body-text">"{rev.comment}"</p>
                </div>
              ))
            ) : (
              <div className="app-review-card">
                <div className="app-review-header">
                  <div className="reviewer-meta">
                    <img
                      src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=100&q=80"
                      alt="Customer"
                      className="reviewer-avatar"
                    />
                    <div>
                      <div className="reviewer-name">Amit Sharma</div>
                      <div className="reviewer-verified-tag">✓ Verified Customer • Gold Member</div>
                    </div>
                  </div>
                  <div className="reviewer-stars text-amber-500">★★★★★</div>
                </div>
                <p className="review-body-text">
                  "The technician arrived within 25 minutes. Very polite, wore proper shoe covers, and fixed the issue quickly. Highly recommend!"
                </p>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Fixed Bottom Action Bar */}
      <div className="app-fixed-bottom-bar">
        <div className="app-fixed-inner flex items-center gap-3">
          <button
            type="button"
            onClick={() => {
              if (service) addToCart(service);
            }}
            className="btn-app-bottom-secondary flex items-center justify-center gap-1.5 cursor-pointer"
            style={{ flex: '1', border: cartItem ? '1.5px solid #0D5CA8' : undefined }}
          >
            <ShoppingBag size={18} className={cartItem ? 'text-[#0D5CA8]' : ''} />
            <span>{cartItem ? `In Cart (${cartItem.quantity})` : 'Add to Cart'}</span>
          </button>

          <NavLink
            to={`/book/${service.id}`}
            className="btn-app-bottom-primary flex items-center justify-center gap-1.5"
            style={{ flex: '1' }}
          >
            <Calendar size={18} />
            <span>Book Now</span>
          </NavLink>
        </div>
      </div>
    </div>
  );
};
