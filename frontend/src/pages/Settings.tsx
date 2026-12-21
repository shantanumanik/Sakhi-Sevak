import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useLanguage } from '../context/LanguageContext';
import {
  checkApiHealth,
  getCurrentApiUrl,
  setCustomApiUrl,
} from '../api/client';
import { EditProfileModal } from '../components/modals/EditProfileModal';
import { AddressesModal } from '../components/modals/AddressesModal';
import { ChangePasswordModal } from '../components/modals/ChangePasswordModal';
import {
  ArrowLeft,
  Check,
  CheckCircle2,
  ChevronRight,
  CreditCard,
  Globe,
  Headphones,
  Lock,
  LogOut,
  MapPin,
  RefreshCw,
  Server,
  Shield,
  User,
  X,
  XCircle,
} from 'lucide-react';

export const Settings: React.FC = () => {
  const navigate = useNavigate();
  const { user, logout } = useAuth();
  const { language, setLanguage, t } = useLanguage();

  const [notifications, setNotifications] = useState(true);
  const [doorstepFastDispatch, setDoorstepFastDispatch] = useState(true);
  const [apiStatus, setApiStatus] = useState<{ connected: boolean; latencyMs: number; url: string; error?: string } | null>(null);
  const [testingApi, setTestingApi] = useState(false);
  const [customIp, setCustomIp] = useState('');
  const [showIpInput, setShowIpInput] = useState(false);

  // Modals state
  const [showEditProfile, setShowEditProfile] = useState(false);
  const [showAddresses, setShowAddresses] = useState(false);
  const [showChangePassword, setShowChangePassword] = useState(false);
  const [showLanguageModal, setShowLanguageModal] = useState(false);
  const [selectedLanguage, setSelectedLanguage] = useState('English (IN)');

  useEffect(() => {
    runApiCheck();
  }, []);

  const runApiCheck = async () => {
    setTestingApi(true);
    try {
      const res = await checkApiHealth();
      setApiStatus(res);
    } finally {
      setTestingApi(false);
    }
  };

  const handleApplyIp = async () => {
    if (!customIp.trim()) return;
    let url = customIp.trim();
    if (!url.startsWith('http://') && !url.startsWith('https://')) {
      url = `http://${url}`;
    }
    if (!url.includes(':') && !url.includes('/api/v1')) {
      url = `${url}:8000/api/v1`;
    }
    setCustomApiUrl(url);
    setShowIpInput(false);
    await runApiCheck();
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <div
      className="w-full max-w-md mx-auto px-4 py-4 pb-28 pt-safe-header"
      style={{
        paddingTop: 'max(calc(env(safe-area-inset-top, 0px) + 16px), 56px)',
      }}
    >
      {/* Top App Navigation Header */}
      <div className="flex items-center justify-between mb-4 py-1">
        <button
          type="button"
          onClick={() => navigate(-1)}
          className="w-10 h-10 rounded-full bg-white border border-slate-200/90 flex items-center justify-center text-slate-700 shadow-xs cursor-pointer transition active:scale-95 hover:bg-slate-50"
          title="Back"
        >
          <ArrowLeft size={18} strokeWidth={2.5} />
        </button>

        <h1 className="text-lg font-black text-[#0A2540] m-0 text-center flex-1 tracking-tight">
          Settings
        </h1>

        <div className="w-10" />
      </div>

      {/* Section 1: Account */}
      <div className="mb-5">
        <h3 className="text-xs font-black text-slate-500 uppercase tracking-wider mb-2.5 ml-1">
          Account & Security
        </h3>

        <div className="bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-xs">
          {/* Edit Profile */}
          <div
            onClick={() => setShowEditProfile(true)}
            className="flex items-center justify-between p-3.5 border-b border-slate-100 hover:bg-slate-50 cursor-pointer transition"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-blue-50 text-[#0D5CA8] flex items-center justify-center">
                <User size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Edit Profile</span>
                <span className="text-[11px] text-slate-400 font-medium">Name, phone, email & trade details</span>
              </div>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>

          {/* Change Password */}
          <div
            onClick={() => setShowChangePassword(true)}
            className="flex items-center justify-between p-3.5 border-b border-slate-100 hover:bg-slate-50 cursor-pointer transition"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <Lock size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Change Password</span>
                <span className="text-[11px] text-slate-400 font-medium">Update account security credentials</span>
              </div>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </div>

          {/* Notifications Toggle */}
          <div className="flex items-center justify-between p-3.5 border-b border-slate-100">
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                  <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Push & SMS Alerts</span>
                <span className="text-[11px] text-slate-400 font-medium">Live job updates & OTP delivery</span>
              </div>
            </div>
            <div
              onClick={() => setNotifications(!notifications)}
              className={`w-11 h-6 rounded-full relative cursor-pointer transition-colors ${
                notifications ? 'bg-[#0D5CA8]' : 'bg-slate-300'
              }`}
            >
              <div
                className={`w-5 h-5 rounded-full bg-white absolute top-0.5 transition-transform shadow-xs ${
                  notifications ? 'right-0.5' : 'left-0.5'
                }`}
              />
            </div>
          </div>

          {/* Language Selector */}
          <div
            onClick={() => setShowLanguageModal(true)}
            className="flex items-center justify-between p-3.5 hover:bg-slate-50 cursor-pointer transition"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <Globe size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Language</span>
                <span className="text-[11px] text-slate-400 font-medium">App display & voice language</span>
              </div>
            </div>
            <div className="flex items-center gap-1.5">
              <span className="text-xs font-bold text-[#0D5CA8]">{selectedLanguage}</span>
              <ChevronRight size={18} className="text-slate-300" />
            </div>
          </div>
        </div>
      </div>

      {/* Section 2: Preferences & Service Locations */}
      <div className="mb-5">
        <h3 className="text-xs font-black text-slate-500 uppercase tracking-wider mb-2.5 ml-1">
          Preferences & Service Delivery
        </h3>

        <div className="bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-xs">
          {/* Location & Saved Addresses */}
          <div
            onClick={() => setShowAddresses(true)}
            className="flex items-center justify-between p-3.5 border-b border-slate-100 hover:bg-slate-50 cursor-pointer transition"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-blue-50 text-[#0D5CA8] flex items-center justify-center">
                <MapPin size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">My Saved Addresses</span>
                <span className="text-[11px] text-slate-400 font-medium">
                  {user?.address ? `${user.address.substring(0, 28)}...` : 'Vastrapur, Ahmedabad'}
                </span>
              </div>
            </div>
            <div className="flex items-center gap-1">
              <span className="text-xs font-bold text-slate-500">{user?.city || 'Ahmedabad'}</span>
              <ChevronRight size={18} className="text-slate-300" />
            </div>
          </div>

          {/* Service Dispatch Preference Toggle */}
          <div className="flex items-center justify-between p-3.5 border-b border-slate-100">
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <Shield size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Fast Doorstep Dispatch</span>
                <span className="text-[11px] text-slate-400 font-medium">Automatic nearest technician matching</span>
              </div>
            </div>
            <div
              onClick={() => setDoorstepFastDispatch(!doorstepFastDispatch)}
              className={`w-11 h-6 rounded-full relative cursor-pointer transition-colors ${
                doorstepFastDispatch ? 'bg-[#0D5CA8]' : 'bg-slate-300'
              }`}
            >
              <div
                className={`w-5 h-5 rounded-full bg-white absolute top-0.5 transition-transform shadow-xs ${
                  doorstepFastDispatch ? 'right-0.5' : 'left-0.5'
                }`}
              />
            </div>
          </div>

          {/* Payment Methods */}
          <NavLink
            to="/wallet"
            className="flex items-center justify-between p-3.5 border-b border-slate-100 hover:bg-slate-50 transition no-underline"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                <CreditCard size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Payment Methods & Wallet</span>
                <span className="text-[11px] text-slate-400 font-medium">UPI, Saved Cards & Instant Payouts</span>
              </div>
            </div>
            <div className="flex items-center gap-1.5">
              <span className="text-xs font-black text-emerald-600">
                ₹{Number(user?.wallet_balance || 0).toFixed(0)}
              </span>
              <ChevronRight size={18} className="text-slate-300" />
            </div>
          </NavLink>

          {/* Help & Support */}
          <NavLink
            to="/help-support"
            className="flex items-center justify-between p-3.5 hover:bg-slate-50 transition no-underline"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <Headphones size={18} />
              </div>
              <div>
                <span className="text-sm font-bold text-[#0A2540] block">Help & Support</span>
                <span className="text-[11px] text-slate-400 font-medium">24/7 Helpline & FAQs</span>
              </div>
            </div>
            <ChevronRight size={18} className="text-slate-300" />
          </NavLink>
        </div>
      </div>

      {/* Section 3: Live API & Backend Connectivity */}
      <div className="mb-5">
        <h3 className="text-xs font-black text-slate-500 uppercase tracking-wider mb-2.5 ml-1">
          Backend API Connection
        </h3>

        <div className="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs space-y-3">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-2">
              <Server size={16} className="text-slate-500" />
              <span className="text-xs font-bold text-[#0A2540]">Hostinger Live Server</span>
            </div>
            <div className="flex items-center gap-1.5">
              {testingApi ? (
                <span className="text-[11px] text-slate-400 font-medium flex items-center gap-1">
                  <RefreshCw size={11} className="animate-spin" /> Testing...
                </span>
              ) : apiStatus?.connected ? (
                <span className="text-[11px] font-bold text-emerald-600 flex items-center gap-1">
                  <CheckCircle2 size={13} /> Connected ({apiStatus.latencyMs}ms)
                </span>
              ) : (
                <span className="text-[11px] font-bold text-red-500 flex items-center gap-1">
                  <XCircle size={13} /> Disconnected
                </span>
              )}
            </div>
          </div>

          <div className="text-[11px] text-slate-500 font-mono bg-slate-50 p-2.5 rounded-xl border border-slate-100 break-all">
            {getCurrentApiUrl()}
          </div>

          <div className="flex items-center justify-between pt-1">
            <button
              type="button"
              onClick={runApiCheck}
              disabled={testingApi}
              className="text-xs font-bold text-[#0D5CA8] hover:underline bg-transparent border-0 cursor-pointer flex items-center gap-1"
            >
              <RefreshCw size={12} className={testingApi ? 'animate-spin' : ''} /> Test Ping
            </button>
            <button
              type="button"
              onClick={() => setShowIpInput(!showIpInput)}
              className="text-xs text-slate-400 hover:text-slate-600 font-semibold bg-transparent border-0 cursor-pointer"
            >
              {showIpInput ? 'Cancel' : 'Change Host IP'}
            </button>
          </div>

          {showIpInput && (
            <div className="mt-2.5 flex gap-2">
              <input
                type="text"
                placeholder="e.g. 192.168.1.5"
                value={customIp}
                onChange={(e) => setCustomIp(e.target.value)}
                className="flex-1 p-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:outline-none"
              />
              <button
                type="button"
                onClick={handleApplyIp}
                className="bg-[#0D5CA8] text-white font-bold text-xs px-3 rounded-xl border-0 cursor-pointer"
              >
                Apply
              </button>
            </div>
          )}
        </div>
      </div>

      {/* Log Out Button */}
      {user && (
        <button
          type="button"
          onClick={handleLogout}
          className="w-full py-3.5 px-4 bg-white border border-red-200 rounded-2xl text-red-600 text-sm font-bold flex items-center justify-center gap-2 cursor-pointer shadow-xs active:scale-98 transition hover:bg-red-50"
        >
          <LogOut size={16} /> Log Out
        </button>
      )}

      {/* Modals */}
      <EditProfileModal
        isOpen={showEditProfile}
        onClose={() => setShowEditProfile(false)}
      />

      <AddressesModal
        isOpen={showAddresses}
        onClose={() => setShowAddresses(false)}
      />

      <ChangePasswordModal
        isOpen={showChangePassword}
        onClose={() => setShowChangePassword(false)}
      />

      {/* Language Selector Modal */}
      {showLanguageModal && (
        <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs animate-in fade-in duration-200">
          <div
            className="w-full max-w-sm bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-slate-200 p-5 space-y-4"
            style={{ paddingBottom: 'calc(env(safe-area-inset-bottom, 16px) + 16px)' }}
          >
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                  <Globe size={18} />
                </div>
                <h2 className="text-sm font-black text-[#0A2540]">Choose Language</h2>
              </div>
              <button
                type="button"
                onClick={() => setShowLanguageModal(false)}
                className="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 border-0 cursor-pointer"
              >
                <X size={16} />
              </button>
            </div>

            <div className="space-y-2">
              {[
                { code: 'en', label: 'English (IN)', sub: 'Default' },
                { code: 'hi', label: 'हिंदी (Hindi)', sub: 'भारतीय भाषा' },
                { code: 'gu', label: 'ગુજરાતી (Gujarati)', sub: 'સ્થાનિક ભાષા' },
              ].map((lang) => (
                <div
                  key={lang.code}
                  onClick={() => {
                    setLanguage(lang.code as any);
                    setSelectedLanguage(lang.label);
                    setShowLanguageModal(false);
                  }}
                  className={`p-3 rounded-2xl border flex items-center justify-between cursor-pointer transition ${
                    language === lang.code
                      ? 'border-[#0D5CA8] bg-blue-50/50'
                      : 'border-slate-200 bg-white hover:bg-slate-50'
                  }`}
                >
                  <div>
                    <span className="text-xs font-bold text-[#0A2540] block">{lang.label}</span>
                    <span className="text-[10px] text-slate-400">{lang.sub}</span>
                  </div>
                  {language === lang.code && (
                    <Check size={16} className="text-[#0D5CA8]" />
                  )}
                </div>
              ))}
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
