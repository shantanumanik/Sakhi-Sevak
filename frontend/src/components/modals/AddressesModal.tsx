import React, { useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { useBodyScrollLock } from '../../hooks/useBodyScrollLock';
import { CheckCircle2, Home, MapPin, Plus, Trash2, X } from 'lucide-react';

interface AddressesModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSuccess?: () => void;
}

export const AddressesModal: React.FC<AddressesModalProps> = ({ isOpen, onClose, onSuccess }) => {
  const { user, updateProfile } = useAuth();

  const [isEditing, setIsEditing] = useState(false);
  const [address, setAddress] = useState(user?.address || 'B-402, Shivalik Residency, Vastrapur');
  const [city, setCity] = useState(user?.city || 'Ahmedabad');
  const [state, setState] = useState(user?.state || 'Gujarat');
  const [pincode, setPincode] = useState(user?.pincode || '380015');
  const [tag, setTag] = useState<'Home' | 'Work' | 'Other'>('Home');

  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState(false);

  useBodyScrollLock(isOpen);

  if (!isOpen) return null;

  const handleSaveAddress = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!address.trim() || !city.trim() || !pincode.trim()) {
      setError('Please fill all required address fields.');
      return;
    }

    setError(null);
    setSubmitting(true);

    try {
      await updateProfile({
        address,
        city,
        state,
        pincode,
      });

      setSuccess(true);
      setIsEditing(false);
      if (onSuccess) onSuccess();

      setTimeout(() => {
        setSuccess(false);
      }, 1500);
    } catch (err: any) {
      setError(err.response?.data?.message || 'Could not update address.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="fixed inset-0 z-[1100] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity animate-in fade-in duration-200 overscroll-contain">
      <div
        className="w-full max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-slate-200 max-h-[88dvh] flex flex-col overflow-hidden"
        style={{ paddingBottom: 'calc(env(safe-area-inset-bottom, 16px) + 12px)' }}
      >
        {/* Header */}
        <div className="flex items-center justify-between p-4 border-b border-slate-100 bg-[#FAFBFD] shrink-0">
          <div className="flex items-center gap-2">
            <div className="w-8 h-8 rounded-xl bg-blue-50 text-[#0D5CA8] flex items-center justify-center">
              <MapPin size={18} />
            </div>
            <div>
              <h2 className="text-sm font-black text-[#0A2540]">My Saved Addresses</h2>
              <p className="text-[11px] font-semibold text-slate-500">Service delivery & technician dispatch locations</p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 cursor-pointer border-0"
          >
            <X size={16} />
          </button>
        </div>

        {/* Content */}
        <div
          className="flex-1 min-h-0 overflow-y-auto overscroll-contain touch-pan-y p-4 space-y-4 text-xs text-[#0A2540]"
          style={{ WebkitOverflowScrolling: 'touch' }}
        >
          {error && (
            <div className="p-3 rounded-2xl bg-red-50 text-red-700 border border-red-200 font-semibold text-xs">
              {error}
            </div>
          )}

          {success && (
            <div className="p-3 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-xs flex items-center gap-2">
              <CheckCircle2 size={16} className="text-emerald-600" /> Default delivery address updated!
            </div>
          )}

          {/* Current Address Card */}
          <div className="p-4 rounded-2xl border-2 border-[#0D5CA8]/30 bg-blue-50/40 space-y-2 relative">
            <div className="flex items-center justify-between">
              <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#0D5CA8] text-white font-black text-[10px] uppercase tracking-wide">
                <Home size={12} /> {tag} • Default
              </span>
              <button
                type="button"
                onClick={() => setIsEditing(!isEditing)}
                className="text-xs font-bold text-[#0D5CA8] hover:underline bg-transparent border-0 cursor-pointer"
              >
                {isEditing ? 'Cancel Edit' : 'Edit'}
              </button>
            </div>

            <div className="font-extrabold text-sm text-[#0A2540]">{user?.name}</div>
            <div className="text-slate-600 text-xs leading-relaxed font-medium">
              {user?.address || address}<br />
              {user?.city || city}, {user?.state || state} - {user?.pincode || pincode}
            </div>
            <div className="text-[11px] font-semibold text-slate-500">Phone: {user?.phone || 'Not set'}</div>
          </div>

          {/* Edit Form */}
          {isEditing && (
            <form onSubmit={handleSaveAddress} className="space-y-3 p-4 rounded-2xl border border-slate-200 bg-slate-50/70">
              <div className="flex gap-2">
                {(['Home', 'Work', 'Other'] as const).map((t) => (
                  <button
                    key={t}
                    type="button"
                    onClick={() => setTag(t)}
                    className={`px-3 py-1 rounded-full text-xs font-bold transition border cursor-pointer ${
                      tag === t
                        ? 'bg-[#0D5CA8] text-white border-[#0D5CA8]'
                        : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                    }`}
                  >
                    {t}
                  </button>
                ))}
              </div>

              <div>
                <label className="block font-bold mb-1 text-slate-700">Flat / House No. / Building / Street *</label>
                <input
                  type="text"
                  required
                  value={address}
                  onChange={(e) => setAddress(e.target.value)}
                  placeholder="e.g. B-402, Shivalik Residency, Vastrapur"
                  className="w-full p-2.5 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
                />
              </div>

              <div className="grid grid-cols-3 gap-2">
                <div>
                  <label className="block font-bold mb-1 text-slate-700">City *</label>
                  <input
                    type="text"
                    required
                    value={city}
                    onChange={(e) => setCity(e.target.value)}
                    className="w-full p-2.5 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
                  />
                </div>
                <div>
                  <label className="block font-bold mb-1 text-slate-700">State *</label>
                  <input
                    type="text"
                    required
                    value={state}
                    onChange={(e) => setState(e.target.value)}
                    className="w-full p-2.5 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
                  />
                </div>
                <div>
                  <label className="block font-bold mb-1 text-slate-700">Pincode *</label>
                  <input
                    type="text"
                    required
                    value={pincode}
                    onChange={(e) => setPincode(e.target.value)}
                    className="w-full p-2.5 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
                  />
                </div>
              </div>

              <div className="pt-2 flex gap-2">
                <button
                  type="button"
                  onClick={() => setIsEditing(false)}
                  className="flex-1 py-2 px-3 rounded-xl border border-slate-200 text-slate-600 font-bold bg-white hover:bg-slate-100 cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="btn-primary flex-1 py-2 px-3 rounded-xl font-bold cursor-pointer shadow-sm active:scale-98 transition flex items-center justify-center gap-1.5"
                >
                  {submitting ? 'Saving...' : 'Update Address'}
                </button>
              </div>
            </form>
          )}

          {/* Quick Info Box */}
          <div className="text-[11px] text-slate-400 p-3 rounded-2xl bg-slate-50 border border-slate-100">
            ℹ️ This address is automatically used during 1-click booking and technician navigation throughout SaatKrupa, Ahmedabad.
          </div>

          {/* Close Button */}
          <div className="pt-2">
            <button
              type="button"
              onClick={onClose}
              className="w-full py-2.5 rounded-full border border-slate-200 text-slate-700 font-bold hover:bg-slate-50 cursor-pointer"
            >
              Done
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};
