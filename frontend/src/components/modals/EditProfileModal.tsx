import React, { useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { useBodyScrollLock } from '../../hooks/useBodyScrollLock';
import { CheckCircle2, User, Phone, Mail, MapPin, Wrench, X } from 'lucide-react';

interface EditProfileModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSuccess?: () => void;
}

export const EditProfileModal: React.FC<EditProfileModalProps> = ({ isOpen, onClose, onSuccess }) => {
  const { user, updateProfile } = useAuth();

  const [name, setName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [email, setEmail] = useState(user?.email || '');
  const [address, setAddress] = useState(user?.address || '');
  const [city, setCity] = useState(user?.city || 'Ahmedabad');
  const [state, setState] = useState(user?.state || 'Gujarat');
  const [pincode, setPincode] = useState(user?.pincode || '380015');
  const [hourlyRate, setHourlyRate] = useState<number>(Number(user?.hourly_rate || 350));
  const [skillsStr, setSkillsStr] = useState<string>(user?.skills?.join(', ') || 'electrical, appliance-repair');

  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState(false);

  useBodyScrollLock(isOpen);

  if (!isOpen) return null;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setSubmitting(true);

    try {
      const skillsArray = skillsStr
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);

      const payload: Record<string, any> = {
        name,
        phone,
        email,
        address,
        city,
        state,
        pincode,
      };

      if (user?.role === 'provider') {
        payload.hourly_rate = Number(hourlyRate);
        if (skillsArray.length > 0) {
          payload.skills = skillsArray;
        }
      }

      await updateProfile(payload);
      setSuccess(true);
      if (onSuccess) onSuccess();

      setTimeout(() => {
        setSuccess(false);
        onClose();
      }, 1200);
    } catch (err: any) {
      setError(err.response?.data?.message || 'Failed to update profile. Please verify your details.');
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
              <User size={18} />
            </div>
            <div>
              <h2 className="text-sm font-black text-[#0A2540]">Edit Profile</h2>
              <p className="text-[11px] font-semibold text-slate-500">Update your personal & contact details</p>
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

        {/* Scrollable Form */}
        <form
          onSubmit={handleSubmit}
          className="flex-1 min-h-0 overflow-y-auto overscroll-contain touch-pan-y p-4 space-y-3.5 text-xs text-[#0A2540]"
          style={{ WebkitOverflowScrolling: 'touch' }}
        >
          {error && (
            <div className="p-3 rounded-2xl bg-red-50 text-red-700 border border-red-200 font-semibold text-xs">
              {error}
            </div>
          )}

          {success && (
            <div className="p-3 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-xs flex items-center gap-2">
              <CheckCircle2 size={16} className="text-emerald-600" /> Profile successfully saved!
            </div>
          )}

          {/* Full Name */}
          <div>
            <label className="block font-bold mb-1 text-slate-700">Full Name *</label>
            <div className="relative">
              <input
                type="text"
                required
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Your Full Name"
                className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
              />
            </div>
          </div>

          {/* Phone & Email Row */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block font-bold mb-1 text-slate-700">Phone Number *</label>
              <input
                type="tel"
                required
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                placeholder="10-digit mobile"
                className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
              />
            </div>

            <div>
              <label className="block font-bold mb-1 text-slate-700">Email Address</label>
              <input
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="your.email@example.com"
                className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
              />
            </div>
          </div>

          {/* Address */}
          <div>
            <label className="block font-bold mb-1 text-slate-700">Street / Flat / Colony *</label>
            <input
              type="text"
              required
              value={address}
              onChange={(e) => setAddress(e.target.value)}
              placeholder="e.g. B-402, Shivalik Residency, Vastrapur"
              className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
            />
          </div>

          {/* City, State, Pincode */}
          <div className="grid grid-cols-3 gap-2">
            <div>
              <label className="block font-bold mb-1 text-slate-700">City *</label>
              <input
                type="text"
                required
                value={city}
                onChange={(e) => setCity(e.target.value)}
                className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
              />
            </div>
            <div>
              <label className="block font-bold mb-1 text-slate-700">State *</label>
              <input
                type="text"
                required
                value={state}
                onChange={(e) => setState(e.target.value)}
                className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
              />
            </div>
            <div>
              <label className="block font-bold mb-1 text-slate-700">Pincode *</label>
              <input
                type="text"
                required
                value={pincode}
                onChange={(e) => setPincode(e.target.value)}
                className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
              />
            </div>
          </div>

          {/* Provider Specific Details */}
          {user?.role === 'provider' && (
            <div className="pt-2 border-t border-slate-100 space-y-3">
              <div className="flex items-center gap-1.5 text-xs font-bold text-[#0D5CA8]">
                <Wrench size={14} /> Partner Professional Settings
              </div>

              <div>
                <label className="block font-bold mb-1 text-slate-700">Primary Skills (comma separated)</label>
                <input
                  type="text"
                  value={skillsStr}
                  onChange={(e) => setSkillsStr(e.target.value)}
                  placeholder="electrical, appliance-repair, ac service"
                  className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
                />
              </div>

              <div>
                <label className="block font-bold mb-1 text-slate-700">Standard Hourly Rate (₹)</label>
                <input
                  type="number"
                  min="100"
                  max="5000"
                  value={hourlyRate}
                  onChange={(e) => setHourlyRate(Number(e.target.value))}
                  className="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] font-semibold"
                />
              </div>
            </div>
          )}

          {/* Action Buttons */}
          <div className="pt-3 flex gap-2">
            <button
              type="button"
              onClick={onClose}
              className="flex-1 py-2.5 px-4 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 cursor-pointer"
            >
              Cancel
            </button>
            <button
              type="submit"
              disabled={submitting}
              className="btn-primary flex-1 py-2.5 px-4 rounded-xl font-bold cursor-pointer shadow-sm active:scale-98 transition flex items-center justify-center gap-1.5"
            >
              {submitting ? 'Saving...' : 'Save Changes'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
