import React, { useEffect, useState } from 'react';
import { NavLink, useSearchParams, useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { Category, Service } from '../types';
import { ArrowLeft, RotateCw, Search } from 'lucide-react';

const DEFAULT_CATEGORIES_CATALOG: Category[] = [
  { id: 1, name: 'Electrical & Wiring', slug: 'electrical', is_active: true } as any,
  { id: 2, name: 'Plumbing & Pipework', slug: 'plumbing', is_active: true } as any,
  { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning', is_active: true } as any,
  { id: 4, name: 'Appliance Repair & AC Service', slug: 'appliance-repair', is_active: true } as any,
  { id: 5, name: 'Carpentry & Woodwork', slug: 'carpentry', is_active: true } as any,
  { id: 6, name: 'Painting & Wall Treatment', slug: 'painting', is_active: true } as any,
  { id: 7, name: 'Pest Control Services', slug: 'pest-control', is_active: true } as any,
  { id: 8, name: 'Beauty & Wellness', slug: 'beauty-wellness', is_active: true } as any,
];

const DEFAULT_SERVICES_LIST: Service[] = [
  // Home Cleaning & Hygiene (Exact match for Screenshot 2)
  {
    id: 7,
    name: 'Intense Bathroom Deep Cleaning',
    price: 399,
    discounted_price: 399,
    duration_minutes: 90,
    category_id: 3,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: '/images/app/srv_deep_clean.png',
    description: 'Removal of stubborn hard water scale, tile grout machine scrubbing, mirror de-clouding, chrome descaling, and medical-grade sanitization.',
  } as any,
  {
    id: 8,
    name: 'Modular Kitchen Deep Cleaning',
    price: 749,
    discounted_price: 749,
    duration_minutes: 150,
    category_id: 3,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: '/images/app/srv_home_clean.png',
    description: 'High-power degreasing of chimney filters, stainless steel hob, modular cabinets exterior, tile backsplash, and sink pipe sanitization.',
  } as any,
  {
    id: 9,
    name: 'Sofa & Fabric Deep Shampooing',
    price: 499,
    discounted_price: 499,
    duration_minutes: 90,
    category_id: 3,
    category: { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning' } as any,
    image: '/images/app/srv_sofa_clean.png',
    description: 'Industrial deep vacuum extraction, organic fabric shampoo injection, stain spot removal, and moisture drying for complete hygiene.',
  } as any,
  // Electrical & Wiring
  {
    id: 1,
    name: 'Ceiling Fan Repair & Installation',
    price: 199,
    discounted_price: 199,
    duration_minutes: 45,
    category_id: 1,
    category: { id: 1, name: 'Electrical & Wiring', slug: 'electrical' } as any,
    image: '/images/feat_electrical.png',
    description: 'Complete diagnosis of humming noise, bearing lubrication, capacitor replacement, regulator testing or installation of new decorative ceiling fans.',
  } as any,
  {
    id: 2,
    name: 'Complete House Wiring Inspection',
    price: 699,
    discounted_price: 699,
    duration_minutes: 120,
    category_id: 1,
    category: { id: 1, name: 'Electrical & Wiring', slug: 'electrical' } as any,
    image: 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80',
    description: 'Complete whole-home wiring audit with multimeter load analysis, main panel breaker testing, earthing check, and fire hazard prevention report.',
  } as any,
  {
    id: 3,
    name: 'Switchboard Installation & Repair',
    price: 249,
    discounted_price: 249,
    duration_minutes: 40,
    category_id: 1,
    category: { id: 1, name: 'Electrical & Wiring', slug: 'electrical' } as any,
    image: '/images/feat_electrical.png',
    description: 'Modular switchboard wiring, replacement of burnt switches/sockets, MCB breaker inspection and safety earthing tests.',
  } as any,
  // Plumbing & Pipework
  {
    id: 4,
    name: 'Tap & Water Leakage Repair',
    price: 199,
    discounted_price: 199,
    duration_minutes: 30,
    category_id: 2,
    category: { id: 2, name: 'Plumbing & Pipework', slug: 'plumbing' } as any,
    image: '/images/feat_plumbing.png',
    description: 'Fix dripping kitchen mixer faucets, spindle replacement, shower head leaks, concealed wall pipe seepage check, and Teflon joint re-sealing.',
  } as any,
  {
    id: 5,
    name: 'Drain & Basin Unblocking',
    price: 299,
    discounted_price: 299,
    duration_minutes: 45,
    category_id: 2,
    category: { id: 2, name: 'Plumbing & Pipework', slug: 'plumbing' } as any,
    image: 'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=600&q=80',
    description: 'Heavy duty spring wire and air pressure drain unblocking for clogged kitchen sinks, bathroom floor traps, and washbasins.',
  } as any,
  // Appliance & AC
  {
    id: 10,
    name: 'AC Service & Repair',
    price: 499,
    discounted_price: 499,
    duration_minutes: 60,
    category_id: 4,
    category: { id: 4, name: 'Appliance Repair & AC Service', slug: 'appliance-repair' } as any,
    image: '/images/app/featured_ac.png',
    description: 'Comprehensive jet pump water service for indoor and outdoor coils, gas level pressure check, drain pipe flush, and cooling efficiency optimization.',
  } as any,
];

const getServiceThumbnail = (srv: Service, idx: number) => {
  if (srv.image) return srv.image;
  if ((srv as any).image_url) return (srv as any).image_url;
  const name = (srv.name || '').toLowerCase();
  if (name.includes('bathroom')) return '/images/app/srv_deep_clean.png';
  if (name.includes('kitchen')) return '/images/app/srv_home_clean.png';
  if (name.includes('sofa')) return '/images/app/srv_sofa_clean.png';
  if (name.includes('carpet')) return '/images/app/srv_carpet_clean.png';
  if (name.includes('fan')) return '/images/feat_electrical.png';
  if (name.includes('wiring')) return 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80';
  if (name.includes('switch')) return '/images/feat_electrical.png';
  if (name.includes('tap') || name.includes('pipe') || name.includes('drain')) return '/images/feat_plumbing.png';
  if (name.includes('ac')) return '/images/app/featured_ac.png';
  
  const catSlug = srv.category?.slug || 'cleaning';
  if (catSlug === 'plumbing') {
    const plumbImgs = ['/images/feat_plumbing.png', '/images/categories/plumbing.png'];
    return plumbImgs[idx % plumbImgs.length];
  } else if (catSlug === 'electrical') {
    const elecImgs = ['/images/feat_electrical.png', '/images/categories/electrical.png'];
    return elecImgs[idx % elecImgs.length];
  } else if (catSlug === 'appliance-repair') {
    const appImgs = ['/images/app/featured_ac.png', '/images/categories/ac_repair.png'];
    return appImgs[idx % appImgs.length];
  } else if (catSlug === 'cleaning') {
    const cleanImgs = [
      '/images/app/srv_home_clean.png',
      '/images/app/srv_deep_clean.png',
      '/images/app/srv_sofa_clean.png',
      '/images/app/srv_carpet_clean.png',
    ];
    return cleanImgs[idx % cleanImgs.length];
  } else if (catSlug === 'pest-control') {
    return '/images/categories/pest_control.png';
  } else if (catSlug === 'carpentry') {
    return '/images/categories/carpentry.png';
  } else if (catSlug === 'painting') {
    return '/images/categories/painting.png';
  } else if (catSlug === 'beauty-wellness') {
    return '/images/categories/beauty_wellness.png';
  }
  return '/images/app/srv_home_clean.png';
};

export const Services: React.FC = () => {
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const selectedCategory = searchParams.get('category') || '';
  const searchQuery = searchParams.get('search') || '';

  const initialServices = selectedCategory
    ? DEFAULT_SERVICES_LIST.filter((s) => s.category?.slug === selectedCategory)
    : DEFAULT_SERVICES_LIST;

  const [services, setServices] = useState<Service[]>(initialServices);
  const [categories, setCategories] = useState<Category[]>(DEFAULT_CATEGORIES_CATALOG);
  const [loading, setLoading] = useState<boolean>(false);
  const [inputSearch, setInputSearch] = useState(searchQuery);

  const fetchCatalog = async () => {
    try {
      const [servicesRes, categoriesRes] = await Promise.all([
        apiClient.get('/services', {
          params: {
            category: selectedCategory || undefined,
            search: searchQuery || undefined,
          },
        }),
        apiClient.get('/categories'),
      ]);

      if (servicesRes.data.data && servicesRes.data.data.length > 0) {
        setServices(servicesRes.data.data);
      }
      if (categoriesRes.data.categories && categoriesRes.data.categories.length > 0) {
        setCategories(categoriesRes.data.categories);
      }
    } catch (err) {
      console.warn('Failed to load services from API, fallback data remains active:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    // When category or search changes, update filtered default services immediately
    if (selectedCategory) {
      const filtered = DEFAULT_SERVICES_LIST.filter((s) => s.category?.slug === selectedCategory);
      setServices(filtered.length > 0 ? filtered : DEFAULT_SERVICES_LIST);
    } else if (searchQuery) {
      const q = searchQuery.toLowerCase();
      setServices(DEFAULT_SERVICES_LIST.filter((s) => s.name.toLowerCase().includes(q) || s.description.toLowerCase().includes(q)));
    } else {
      setServices(DEFAULT_SERVICES_LIST);
    }
    fetchCatalog();
  }, [selectedCategory, searchQuery]);

  const handleCategorySelect = (slug: string) => {
    const params = new URLSearchParams(searchParams);
    if (slug) {
      params.set('category', slug);
    } else {
      params.delete('category');
    }
    setSearchParams(params);
  };

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams(searchParams);
    if (inputSearch.trim()) {
      params.set('search', inputSearch.trim());
    } else {
      params.delete('search');
    }
    setSearchParams(params);
  };

  const currentCategoryName = selectedCategory
    ? (categories.find((c) => c.slug === selectedCategory)?.name || 'Services')
    : (searchQuery ? `Search: "${searchQuery}"` : 'All Services');

  return (
    <div
      className="w-full max-w-full m-0 p-0 px-4 pt-safe-header"
      style={{
        paddingTop: 'calc(env(safe-area-inset-top, 36px) + 12px)',
        paddingBottom: 'calc(140px + env(safe-area-inset-bottom, 36px))',
      }}
    >
      {/* Top App Navigation Header matching public_services.blade.php & media_1793513109308_6c68401e.png */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px', padding: '2px 0' }}>
        <button
          onClick={() => navigate('/')}
          style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', width: '36px', height: '36px', border: 'none', background: 'none', color: '#0A2540', cursor: 'pointer' }}
          title="Back to Home"
        >
          <ArrowLeft size={22} strokeWidth={2.5} />
        </button>

        <h1 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', margin: 0, textAlign: 'center', flex: 1, letterSpacing: '-0.2px' }}>
          {currentCategoryName}
        </h1>

        <button
          onClick={() => {
            setInputSearch('');
            setSearchParams(new URLSearchParams());
          }}
          style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', width: '36px', height: '36px', border: 'none', background: 'none', color: '#0A2540', cursor: 'pointer' }}
          title="Reset Catalog"
        >
          <RotateCw size={20} strokeWidth={2} />
        </button>
      </div>

      {/* Universal Search Bar with Go button */}
      <div style={{ marginBottom: '10px' }}>
        <form
          onSubmit={handleSearchSubmit}
          style={{
            display: 'flex',
            alignItems: 'center',
            background: '#FFFFFF',
            border: '1.5px solid #E2E8F0',
            borderRadius: '9999px',
            padding: '6px 12px',
            gap: '8px',
            boxShadow: '0 1px 4px rgba(0,0,0,0.03)',
          }}
        >
          <Search size={17} stroke="#64748B" strokeWidth={2.5} style={{ flexShrink: 0 }} />
          <input
            type="text"
            value={inputSearch}
            onChange={(e) => setInputSearch(e.target.value)}
            placeholder="Search for fan repair, pest, cleaning, plumbing..."
            style={{
              border: 'none',
              outline: 'none',
              flex: 1,
              fontSize: '13.5px',
              background: 'transparent',
              padding: '2px 0',
              color: '#0A2540',
            }}
          />
          {inputSearch && (
            <button
              type="button"
              onClick={() => {
                setInputSearch('');
                const p = new URLSearchParams(searchParams);
                p.delete('search');
                setSearchParams(p);
              }}
              style={{
                border: 'none',
                background: 'transparent',
                color: '#94A3B8',
                fontSize: '16px',
                fontWeight: 700,
                cursor: 'pointer',
                padding: '0 4px',
              }}
            >
              &times;
            </button>
          )}
          <button
            type="submit"
            style={{
              background: '#0D5CA8',
              color: '#FFFFFF',
              border: 'none',
              borderRadius: '9999px',
              padding: '5px 14px',
              fontWeight: 700,
              fontSize: '12.5px',
              cursor: 'pointer',
              flexShrink: 0,
            }}
          >
            Go
          </button>
        </form>
      </div>

      {/* Dynamic Category Filter Chips */}
      <div
        style={{
          display: 'flex',
          gap: '8px',
          overflowX: 'auto',
          padding: '2px 0 6px 0',
          marginBottom: '12px',
          WebkitOverflowScrolling: 'touch',
          scrollbarWidth: 'none',
        }}
      >
        <button
          onClick={() => handleCategorySelect('')}
          style={{
            whiteSpace: 'nowrap',
            padding: '6px 16px',
            borderRadius: '9999px',
            fontSize: '13px',
            fontWeight: 700,
            cursor: 'pointer',
            transition: 'all 0.15s',
            border: !selectedCategory ? 'none' : '1.5px solid #E2E8F0',
            background: !selectedCategory ? '#0D5CA8' : '#FFFFFF',
            color: !selectedCategory ? '#FFFFFF' : '#475569',
            boxShadow: !selectedCategory ? '0 2px 6px rgba(13,92,168,0.25)' : 'none',
          }}
        >
          All
        </button>
        {categories.map((cat) => {
          const isActive = selectedCategory === cat.slug;
          return (
            <button
              key={cat.id}
              onClick={() => handleCategorySelect(cat.slug)}
              style={{
                whiteSpace: 'nowrap',
                padding: '6px 15px',
                borderRadius: '9999px',
                fontSize: '13px',
                fontWeight: isActive ? 700 : 600,
                cursor: 'pointer',
                transition: 'all 0.15s',
                border: isActive ? 'none' : '1.5px solid #E2E8F0',
                background: isActive ? '#0D5CA8' : '#FFFFFF',
                color: isActive ? '#FFFFFF' : '#475569',
                boxShadow: isActive ? '0 2px 6px rgba(13,92,168,0.25)' : 'none',
              }}
            >
              {cat.name}
            </button>
          );
        })}
      </div>

      {/* Services List */}
      {loading ? (
        <div className="flex flex-col items-center justify-center min-h-[40vh] gap-3">
          <div className="w-8 h-8 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
          <p className="text-xs text-slate-400">Loading catalog...</p>
        </div>
      ) : services.length === 0 ? (
        <div style={{ textAlign: 'center', padding: '36px 20px', background: '#FFFFFF', borderRadius: '16px', border: '1px solid #E2E8F0', margin: '20px 0' }}>
          <div style={{ fontSize: '32px', marginBottom: '8px' }}>🔍</div>
          <h3 style={{ fontSize: '16px', fontWeight: 700, color: '#0A2540', marginBottom: '6px' }}>No services found</h3>
          <p style={{ fontSize: '13px', color: '#64748B', marginBottom: '14px' }}>
            No results found for your search. Try searching for electrician, plumber, AC, or cleaning.
          </p>
          <button
            onClick={() => {
              setInputSearch('');
              setSearchParams(new URLSearchParams());
            }}
            style={{
              padding: '7px 18px',
              borderRadius: '9999px',
              background: '#0D5CA8',
              color: '#FFFFFF',
              border: 'none',
              fontWeight: 700,
              fontSize: '13px',
              cursor: 'pointer',
            }}
          >
            View All Services
          </button>
        </div>
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
          {services.map((srv, idx) => {
            const thumb = getServiceThumbnail(srv, idx);
            const price = Number(srv.discounted_price || srv.price).toFixed(0);
            return (
              <NavLink
                to={`/services/${srv.id}`}
                key={srv.id}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  background: '#FFFFFF',
                  borderRadius: '16px',
                  padding: '12px',
                  border: '1px solid #E2E8F0',
                  textDecoration: 'none',
                  gap: '12px',
                  boxShadow: '0 2px 6px rgba(13, 92, 168, 0.03)',
                  width: '100%',
                  boxSizing: 'border-box',
                }}
              >
                <img
                  src={thumb}
                  alt={srv.name}
                  style={{
                    width: '84px',
                    height: '84px',
                    borderRadius: '12px',
                    objectFit: 'cover',
                    flexShrink: 0,
                    background: '#F8FAFC',
                  }}
                />
                <div style={{ flex: 1, minWidth: 0 }}>
                  <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '6px', marginBottom: '3px' }}>
                    <h3 style={{ fontSize: '15px', fontWeight: 700, color: '#0A2540', margin: 0, lineHeight: 1.25, flex: 1 }}>
                      {srv.name}
                    </h3>
                    <span
                      style={{
                        background: '#EBF5FF',
                        color: '#0D5CA8',
                        fontSize: '10.5px',
                        padding: '2px 7px',
                        borderRadius: '9999px',
                        fontWeight: 600,
                        whiteSpace: 'nowrap',
                      }}
                    >
                      {srv.category?.name || 'Service'}
                    </span>
                  </div>
                  <p
                    style={{
                      fontSize: '12px',
                      color: '#64748B',
                      margin: '0 0 6px 0',
                      lineHeight: 1.35,
                      display: '-webkit-box',
                      WebkitLineClamp: 2,
                      WebkitBoxOrient: 'vertical',
                      overflow: 'hidden',
                    }}
                  >
                    {srv.description || 'Verified expert technician service with satisfaction guarantee.'}
                  </p>
                  <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '4px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '11.5px', fontWeight: 600, color: '#475569' }}>
                      <span style={{ color: '#F5A623' }}>★</span> 4.8 ({250 + (idx * 30)})
                    </div>
                    <div style={{ fontSize: '12px', color: '#64748B' }}>
                      {srv.duration_minutes || 60} mins &bull; <strong style={{ fontSize: '14px', color: '#0D5CA8' }}>₹{price}</strong>
                    </div>
                  </div>
                </div>
              </NavLink>
            );
          })}
        </div>
      )}
      {/* Generous bottom clearance to prevent bottom nav bar from covering the last item */}
      <div style={{ height: 'calc(115px + env(safe-area-inset-bottom, 24px))' }} />
    </div>
  );
};
