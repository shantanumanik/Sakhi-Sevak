import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { NotificationItem } from '../types';
import { ArrowLeft, Bell, CheckCheck, Clock, KeyRound, ShieldCheck, Tag, Wallet } from 'lucide-react';

interface ExtendedNotification {
  id: number;
  user_id?: number;
  title: string;
  message: string;
  category?: 'booking' | 'wallet' | 'security' | 'offer';
  type?: string;
  actionUrl?: string;
  action_url?: string;
  actionText?: string;
  icon?: string;
  read_at?: string | null;
  created_at: string;
}

const DEFAULT_NOTIFICATIONS: ExtendedNotification[] = [
  {
    id: 1,
    title: '4-Digit Start OTP Ready',
    message: 'Your 4-digit start OTP for Intense Bathroom Deep Cleaning is 4821. Share only with technician Ramesh Patel after arrival at your doorstep.',
    type: 'security',
    category: 'security',
    read_at: null,
    created_at: new Date(Date.now() - 1000 * 60 * 12).toISOString(),
    actionUrl: '/bookings/101/tracking',
    actionText: 'View Live Tracking & OTP',
  },
  {
    id: 2,
    title: 'Technician Assigned',
    message: 'Verified Partner Ramesh Patel has been assigned to your appointment scheduled for tomorrow at 10:00 AM.',
    type: 'booking',
    category: 'booking',
    read_at: null,
    created_at: new Date(Date.now() - 1000 * 60 * 55).toISOString(),
    actionUrl: '/bookings/101',
    actionText: 'View Booking Details',
  },
  {
    id: 3,
    title: '₹500 Cashback Credited',
    message: 'Welcome bonus cashback of ₹500 has been added to your Sakhi Sevak Wallet. Use it towards any home service.',
    type: 'wallet',
    category: 'wallet',
    read_at: new Date(Date.now() - 1000 * 60 * 180).toISOString(),
    created_at: new Date(Date.now() - 1000 * 60 * 180).toISOString(),
    actionUrl: '/wallet',
    actionText: 'Check Wallet Balance',
  },
  {
    id: 4,
    title: 'Plus Club 20% Discount Active',
    message: 'Enjoy flat 20% discount on all AC servicing, deep cleaning, and electrical repairs with Sakhi Sevak Plus.',
    type: 'offer',
    category: 'offer',
    read_at: new Date(Date.now() - 1000 * 60 * 60 * 24).toISOString(),
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 24).toISOString(),
    actionUrl: '/memberships',
    actionText: 'Explore Plus Perks',
  },
  {
    id: 5,
    title: 'Safety Standard Verified',
    message: '100% of our service partners in Ahmedabad are background-verified with Government ID and police verification.',
    type: 'security',
    category: 'security',
    read_at: new Date(Date.now() - 1000 * 60 * 60 * 36).toISOString(),
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 36).toISOString(),
    actionUrl: '/help-support',
    actionText: 'Read Safety Standards',
  },
  {
    id: 6,
    title: 'Welcome to Sakhi Sevak!',
    message: 'Use coupon code SAKHI20 at checkout to save flat 20% on your first home service appointment.',
    type: 'offer',
    category: 'offer',
    read_at: new Date(Date.now() - 1000 * 60 * 60 * 48).toISOString(),
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 48).toISOString(),
    actionUrl: '/services',
    actionText: 'Explore Services Catalog',
  },
];

export const Notifications: React.FC = () => {
  const navigate = useNavigate();
  const [notifications, setNotifications] = useState<ExtendedNotification[]>(DEFAULT_NOTIFICATIONS);
  const [activeTab, setActiveTab] = useState<'all' | 'booking' | 'wallet' | 'security'>('all');
  const [loading, setLoading] = useState<boolean>(false);

  const fetchNotifications = async () => {
    try {
      const res = await apiClient.get('/notifications');
      if (res.data.notifications?.data && res.data.notifications.data.length > 0) {
        setNotifications(res.data.notifications.data);
      }
    } catch (err) {
      console.warn('Failed to load notifications from API, using default items:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchNotifications();
  }, []);

  const handleMarkAsRead = async (id: number) => {
    try {
      await apiClient.post(`/notifications/${id}/read`);
    } catch {
      // optimistic update
    }
    setNotifications((prev) =>
      prev.map((n) => (n.id === id ? { ...n, read_at: new Date().toISOString() } : n))
    );
  };

  const handleMarkAllRead = async () => {
    try {
      await apiClient.post('/notifications/mark-all-read');
    } catch {
      // optimistic update
    }
    setNotifications((prev) =>
      prev.map((n) => ({ ...n, read_at: new Date().toISOString() }))
    );
  };

  const filteredNotifications = notifications.filter((item) => {
    if (activeTab === 'all') return true;
    if (activeTab === 'booking') return item.category === 'booking';
    if (activeTab === 'wallet') return item.category === 'wallet' || item.category === 'offer';
    if (activeTab === 'security') return item.category === 'security';
    return true;
  });

  const unreadCount = notifications.filter((n) => !n.read_at).length;

  const getIconForNotification = (item: ExtendedNotification) => {
    if (item.category === 'security' || item.title.includes('OTP')) {
      return (
        <div className="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0 border border-amber-100">
          <KeyRound size={20} />
        </div>
      );
    }
    if (item.category === 'wallet' || item.title.includes('Cashback')) {
      return (
        <div className="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0 border border-emerald-100">
          <Wallet size={20} />
        </div>
      );
    }
    if (item.category === 'offer' || item.title.includes('Plus')) {
      return (
        <div className="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0 border border-purple-100">
          <Tag size={20} />
        </div>
      );
    }
    return (
      <div className="w-10 h-10 rounded-2xl bg-blue-50 text-[#0D5CA8] flex items-center justify-center flex-shrink-0 border border-blue-100">
        <ShieldCheck size={20} />
      </div>
    );
  };

  const formatTimestamp = (dateStr: string) => {
    try {
      const d = new Date(dateStr);
      const diffMinutes = Math.floor((Date.now() - d.getTime()) / (1000 * 60));
      if (diffMinutes < 5) return 'Just now';
      if (diffMinutes < 60) return `${diffMinutes} mins ago`;
      if (diffMinutes < 1440) return `${Math.floor(diffMinutes / 60)}h ago`;
      return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
    } catch {
      return 'Recent';
    }
  };

  return (
    <div
      className="w-full max-w-full m-0 p-0"
      style={{ paddingBottom: 'calc(110px + env(safe-area-inset-bottom, 24px))' }}
    >
      {/* Sleek Top Mobile Navigation Header */}
      <div
        className="bg-white border-b border-slate-100 px-4 py-3 sticky top-0 z-30"
        style={{ paddingTop: 'calc(env(safe-area-inset-top, 36px) + 12px)' }}
      >
        <div className="flex items-center justify-between mb-3">
          <button
            onClick={() => navigate(-1)}
            className="w-9 h-9 rounded-full bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-700 cursor-pointer shadow-2xs hover:bg-slate-100 transition"
            title="Back"
          >
            <ArrowLeft size={18} strokeWidth={2.5} />
          </button>

          <div className="text-center">
            <h1 className="text-base font-extrabold text-[#0A2540] m-0">Notifications</h1>
            <span className="text-[11px] text-slate-400 font-medium">
              {unreadCount > 0 ? `${unreadCount} unread alerts` : 'All alerts caught up'}
            </span>
          </div>

          {unreadCount > 0 ? (
            <button
              onClick={handleMarkAllRead}
              className="text-xs font-bold text-[#0D5CA8] bg-blue-50 hover:bg-blue-100 px-2.5 py-1.5 rounded-full border-0 cursor-pointer flex items-center gap-1 transition"
              title="Mark all as read"
            >
              <CheckCheck size={14} />
              <span className="text-[11px]">Read All</span>
            </button>
          ) : (
            <div className="w-9 h-9" />
          )}
        </div>

        {/* Filter Chips Bar */}
        <div
          className="flex gap-2 overflow-x-auto pb-1"
          style={{ scrollbarWidth: 'none', WebkitOverflowScrolling: 'touch' }}
        >
          {[
            { id: 'all', label: 'All', count: notifications.length },
            { id: 'booking', label: 'Bookings', count: notifications.filter((n) => n.category === 'booking').length },
            { id: 'wallet', label: 'Wallet & Offers', count: notifications.filter((n) => n.category === 'wallet' || n.category === 'offer').length },
            { id: 'security', label: 'Security OTP', count: notifications.filter((n) => n.category === 'security').length },
          ].map((tab) => {
            const isActive = activeTab === tab.id;
            return (
              <button
                key={tab.id}
                onClick={() => setActiveTab(tab.id as any)}
                className={`whitespace-nowrap px-3.5 py-1.5 rounded-full text-xs font-bold cursor-pointer transition flex items-center gap-1.5 ${
                  isActive
                    ? 'bg-[#0D5CA8] text-white shadow-xs'
                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                }`}
              >
                <span>{tab.label}</span>
                {tab.count > 0 && (
                  <span
                    className={`text-[10px] px-1.5 py-0.2 rounded-full ${
                      isActive ? 'bg-white/25 text-white' : 'bg-white text-slate-500'
                    }`}
                  >
                    {tab.count}
                  </span>
                )}
              </button>
            );
          })}
        </div>
      </div>

      {/* Notification List Container */}
      <div className="px-4 pt-4 max-w-xl mx-auto">
        {loading ? (
          <div className="flex flex-col items-center justify-center py-16 gap-3">
            <div className="w-8 h-8 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
            <p className="text-xs text-slate-400">Loading alerts...</p>
          </div>
        ) : filteredNotifications.length === 0 ? (
          <div className="bg-white p-8 rounded-3xl border border-slate-200 text-center text-xs text-slate-400 my-6 shadow-2xs">
            <div className="w-14 h-14 rounded-full bg-slate-50 flex items-center justify-center mx-auto mb-3 text-slate-300">
              <Bell size={28} />
            </div>
            <h3 className="text-sm font-bold text-[#0A2540] mb-1">No notifications here</h3>
            <p className="text-xs text-slate-500 max-w-xs mx-auto mb-4">
              You are all caught up! Updates regarding your service bookings, OTP codes, and wallet will appear here.
            </p>
            <button
              onClick={() => navigate('/services')}
              className="bg-[#0D5CA8] text-white text-xs font-bold px-4 py-2 rounded-full border-0 cursor-pointer"
            >
              Explore Services
            </button>
          </div>
        ) : (
          <div className="space-y-3">
            {filteredNotifications.map((item) => {
              const isUnread = !item.read_at;

              return (
                <div
                  key={item.id}
                  onClick={() => handleMarkAsRead(item.id)}
                  className={`p-4 rounded-2xl border transition relative cursor-pointer ${
                    isUnread
                      ? 'bg-white border-blue-200 shadow-sm ring-1 ring-blue-100'
                      : 'bg-white/80 border-slate-200/80 text-slate-600'
                  }`}
                >
                  <div className="flex items-start gap-3">
                    {getIconForNotification(item)}

                    <div className="flex-1 min-w-0">
                      <div className="flex items-center justify-between gap-2 mb-1">
                        <div className="flex items-center gap-1.5">
                          <h3 className="text-[13.5px] font-bold text-[#0A2540] m-0 leading-tight">
                            {item.title}
                          </h3>
                          {isUnread && (
                            <span className="w-2 h-2 rounded-full bg-[#2563EB] inline-block animate-pulse"></span>
                          )}
                        </div>
                        <span className="text-[11px] text-slate-400 whitespace-nowrap flex items-center gap-1">
                          <Clock size={11} />
                          {formatTimestamp(item.created_at)}
                        </span>
                      </div>

                      <p className="text-xs text-slate-600 leading-relaxed m-0 mb-2.5">
                        {item.message}
                      </p>

                      {item.actionUrl && (
                        <div className="pt-2 border-t border-slate-100 flex items-center justify-between">
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              handleMarkAsRead(item.id);
                              navigate(item.actionUrl!);
                            }}
                            className="text-xs font-bold text-[#0D5CA8] hover:text-[#0A4B82] bg-transparent border-0 p-0 cursor-pointer inline-flex items-center gap-1"
                          >
                            <span>{item.actionText || 'View Details'}</span>
                            <span>&rarr;</span>
                          </button>

                          {isUnread && (
                            <span className="text-[10px] text-blue-600 font-semibold bg-blue-50 px-2 py-0.5 rounded-full">
                              New Alert
                            </span>
                          )}
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        )}
        {/* Generous bottom clearance */}
        <div style={{ height: 'calc(110px + env(safe-area-inset-bottom, 24px))' }} />
      </div>
    </div>
  );
};
