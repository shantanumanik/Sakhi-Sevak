import React from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { useCart } from '../../context/CartContext';
import { ArrowRight, ShoppingBag } from 'lucide-react';

export const FloatingCartBar: React.FC = () => {
  const { itemCount, cartSubtotal } = useCart();
  const location = useLocation();
  const navigate = useNavigate();

  // Hide on checkout, cart, or dedicated book pages
  const isHidden =
    itemCount === 0 ||
    location.pathname === '/cart' ||
    location.pathname.startsWith('/checkout') ||
    location.pathname.startsWith('/book/') ||
    location.pathname.startsWith('/login') ||
    location.pathname.startsWith('/register') ||
    location.pathname.includes('/tracking') ||
    location.pathname.includes('/confirmed');

  if (isHidden) return null;

  return (
    <aside
      aria-label="Floating Cart"
      className="fixed bottom-[calc(env(safe-area-inset-bottom,16px)+64px)] left-0 right-0 z-40 px-4 pointer-events-none animate-in slide-in-from-bottom-3 duration-200"
    >
      <div className="max-w-md mx-auto pointer-events-auto">
        <button
          type="button"
          onClick={() => navigate('/cart')}
          className="w-full bg-[#0A2540] hover:bg-[#07192B] text-white p-3.5 rounded-2xl shadow-xl shadow-slate-900/25 flex items-center justify-between border border-white/10 active:scale-[0.99] transition-all cursor-pointer"
        >
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#0D5CA8] text-white flex items-center justify-center font-black relative shrink-0">
              <ShoppingBag size={20} />
              <span className="absolute -top-1.5 -right-1.5 bg-emerald-500 text-white text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center border-2 border-[#0A2540]">
                {itemCount}
              </span>
            </div>
            <div className="text-left">
              <div className="text-xs font-black text-white">
                {itemCount} {itemCount === 1 ? 'Service' : 'Services'} Selected
              </div>
              <div className="text-[11px] text-slate-300 font-bold">
                Total: ₹{cartSubtotal.toFixed(0)}
              </div>
            </div>
          </div>

          <div className="flex items-center gap-1.5 bg-[#0D5CA8] hover:bg-[#0A4B82] text-white text-xs font-extrabold px-3.5 py-2 rounded-xl transition shadow-xs">
            <span>View Cart</span>
            <ArrowRight size={14} />
          </div>
        </button>
      </div>
    </aside>
  );
};
