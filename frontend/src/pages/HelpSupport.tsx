import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import {
  AlertTriangle,
  ArrowLeft,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Clock,
  Headphones,
  Mail,
  MessageCircle,
  MessageSquare,
  Phone,
  ShieldAlert,
  ShieldCheck,
  Sparkles,
  Zap,
} from 'lucide-react';

const FAQS = [
  {
    q: 'How does the 4-digit start OTP work?',
    a: 'For your security, every booking generates a unique 4-digit OTP shown on your live tracking screen. When the technician arrives at your doorstep, share this code with them to verify their identity and allow the job to start.',
  },
  {
    q: 'What is included in the 30-day warranty?',
    a: 'If any problem reoccurs within 30 days of service completion, our technician will revisit and resolve it completely free of charge. No inspection fees or hidden labor charges.',
  },
  {
    q: 'Can I pay in cash upon completion?',
    a: 'Yes, you can select "Cash on Completion" during checkout and hand the payment directly to your technician after you have inspected and are fully satisfied with the finished service.',
  },
  {
    q: 'How do I cancel or reschedule a booking?',
    a: 'You can cancel or reschedule any upcoming booking directly from the My Bookings tracking screen before the technician arrives. Any wallet or online payments will be refunded immediately.',
  },
  {
    q: 'Are the service partners background-checked?',
    a: 'Yes, 100% of our service partners undergo government Aadhaar and PAN verification, police record clearance, and practical skill evaluations before receiving job dispatches.',
  },
];

export const HelpSupport: React.FC = () => {
  const navigate = useNavigate();
  const [openFaq, setOpenFaq] = useState<number | null>(0);
  const [category, setCategory] = useState<string>('technician_delay');
  const [selectedBookingId, setSelectedBookingId] = useState<string>('');
  const [bookings, setBookings] = useState<any[]>([]);
  const [querySubject, setQuerySubject] = useState<string>('');
  const [queryMessage, setQueryMessage] = useState<string>('');
  const [createdTicket, setCreatedTicket] = useState<any | null>(null);
  const [myTickets, setMyTickets] = useState<any[]>([]);
  const [submitting, setSubmitting] = useState<boolean>(false);

  useEffect(() => {
    // Fetch user bookings and tickets
    apiClient.get('/bookings?per_page=5').then((res) => {
      setBookings(res.data?.bookings?.data || []);
    }).catch(() => {});

    apiClient.get('/support/tickets').then((res) => {
      setMyTickets(res.data?.tickets?.data || []);
    }).catch(() => {});
  }, []);

  const handleSendQuery = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!queryMessage.trim()) return;
    setSubmitting(true);
    try {
      const res = await apiClient.post('/support/tickets', {
        booking_id: selectedBookingId ? parseInt(selectedBookingId) : undefined,
        category,
        subject: querySubject.trim() || `Dispute: ${category.replace(/_/g, ' ')}`,
        description: queryMessage.trim(),
      });

      setCreatedTicket(res.data);
      setQueryMessage('');
      setQuerySubject('');

      // Refresh tickets
      const ticketRes = await apiClient.get('/support/tickets');
      setMyTickets(ticketRes.data?.tickets?.data || []);
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to submit ticket.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      className="min-h-screen bg-[#F6F8FD] text-[#0A2540] pb-28 pt-safe-header"
      style={{
        paddingTop: 'max(calc(env(safe-area-inset-top, 0px) + 16px), 56px)',
        paddingLeft: '16px',
        paddingRight: '16px',
      }}
    >
      <div className="max-w-md mx-auto space-y-4">
        {/* Top Header */}
        <div className="flex items-center justify-between py-2">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="w-10 h-10 rounded-full bg-white border border-slate-200/90 flex items-center justify-center text-slate-700 shadow-xs cursor-pointer transition active:scale-95 hover:bg-slate-50"
            aria-label="Back"
          >
            <ArrowLeft size={18} strokeWidth={2.5} />
          </button>

          <div className="text-center flex-1 min-w-0 px-2">
            <h1 className="text-lg font-black text-[#0A2540] tracking-tight">Help & Support</h1>
            <p className="text-[11px] font-semibold text-slate-500">24/7 SaatKrupa Care Desk</p>
          </div>

          <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
            <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
            Live
          </span>
        </div>

        {/* Emergency Dispatch Assistance Banner */}
        <div className="bg-gradient-to-r from-[#0D5CA8] to-blue-700 rounded-3xl p-5 text-white shadow-md relative overflow-hidden">
          <div className="relative z-10 space-y-2">
            <div className="inline-flex items-center gap-1.5 bg-white/20 backdrop-blur-md px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold uppercase tracking-wide">
              <Zap size={12} className="text-amber-300" /> Instant Escalation
            </div>
            <h2 className="text-base font-extrabold leading-snug">
              Need immediate help with an active booking?
            </h2>
            <p className="text-xs text-blue-100 leading-relaxed">
              If your technician is delayed, OTP verification is stuck, or you need emergency rework, our priority support line is active.
            </p>
            <div className="pt-1">
              <a
                href="tel:+919320549621"
                className="inline-flex items-center gap-2 bg-white text-[#0D5CA8] font-black text-xs px-4 py-2 rounded-full shadow-sm active:scale-95 transition no-underline"
              >
                <Phone size={14} /> Call Priority Desk (+91 93205 49621)
              </a>
            </div>
          </div>
        </div>

        {/* 3 Direct Contact Cards */}
        <div className="grid grid-cols-2 gap-3">
          {/* 1. Phone Helpline */}
          <a
            href="tel:+919320549621"
            className="bg-white p-4 rounded-3xl border border-slate-200/90 shadow-sm text-center hover:border-emerald-400 transition no-underline block active:scale-98"
          >
            <div className="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2 border border-emerald-100">
              <Phone size={20} />
            </div>
            <span className="text-xs font-black block text-[#0A2540]">Call Helpline</span>
            <span className="text-[11px] text-emerald-600 font-bold block mt-0.5">
              +91 93205 49621
            </span>
            <span className="text-[10px] text-slate-400 block mt-1">Available 24/7</span>
          </a>

          {/* 2. WhatsApp Support */}
          <a
            href="https://wa.me/919320549621?text=Hello%20Sakhi%20Sevak%20Support%2C%20I%20need%20assistance"
            target="_blank"
            rel="noopener noreferrer"
            className="bg-white p-4 rounded-3xl border border-slate-200/90 shadow-sm text-center hover:border-emerald-400 transition no-underline block active:scale-98"
          >
            <div className="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2 border border-emerald-100">
              <MessageCircle size={20} />
            </div>
            <span className="text-xs font-black block text-[#0A2540]">WhatsApp Chat</span>
            <span className="text-[11px] text-emerald-600 font-bold block mt-0.5">Instant Reply</span>
            <span className="text-[10px] text-slate-400 block mt-1">Average wait &lt; 2m</span>
          </a>
        </div>

        {/* Email Support Card */}
        <a
          href="mailto:support@sakhisevak.com?subject=Sakhi%20Sevak%20Support%20Request"
          className="bg-white p-3.5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between gap-3 text-decoration-none text-[#0A2540] hover:border-[#0D5CA8]/40 transition active:scale-98"
        >
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-2xl bg-blue-50 text-[#0D5CA8] flex items-center justify-center shrink-0 border border-blue-100">
              <Mail size={18} />
            </div>
            <div>
              <span className="text-xs font-black block text-[#0A2540]">Email Support Desk</span>
              <span className="text-[11px] text-slate-500 font-medium">
                support@sakhisevak.com • Replies in 2h
              </span>
            </div>
          </div>
          <span className="text-xs font-black text-[#0D5CA8] bg-blue-50 px-2.5 py-1 rounded-full">
            Write &rarr;
          </span>
        </a>

        {/* FAQs Section */}
        <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm space-y-3">
          <div className="flex items-center justify-between pb-1 border-b border-slate-100">
            <h2 className="text-sm font-black text-[#0A2540]">Frequently Asked Questions</h2>
            <span className="text-[11px] font-bold text-slate-400">{FAQS.length} answers</span>
          </div>

          <div className="space-y-2.5">
            {FAQS.map((faq, idx) => (
              <div
                key={idx}
                className="rounded-2xl border border-slate-100 p-3 transition hover:border-slate-200 bg-[#FAFBFD]"
              >
                <button
                  type="button"
                  onClick={() => setOpenFaq(openFaq === idx ? null : idx)}
                  className="w-full flex items-center justify-between text-left text-xs font-bold text-[#0A2540] hover:text-[#0D5CA8] bg-transparent border-0 cursor-pointer p-0"
                >
                  <span className="pr-2">{faq.q}</span>
                  <span className="shrink-0 text-slate-400">
                    {openFaq === idx ? <ChevronUp size={16} /> : <ChevronDown size={16} />}
                  </span>
                </button>
                {openFaq === idx && (
                  <p className="text-[11.5px] text-slate-600 mt-2.5 leading-relaxed pt-2 border-t border-slate-200/60">
                    {faq.a}
                  </p>
                )}
              </div>
            ))}
          </div>
        </div>

        {/* Automated Booking Dispute & Support Desk */}
        <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm space-y-3">
          <div className="flex items-center gap-2">
            <div className="w-8 h-8 rounded-xl bg-blue-50 text-[#0D5CA8] flex items-center justify-center">
              <ShieldAlert size={16} />
            </div>
            <div>
              <h2 className="text-xs font-black text-[#0A2540]">Active Booking Issue Resolution</h2>
              <p className="text-[10.5px] text-slate-400">Urban Company-standard dispute escalation &amp; resolution</p>
            </div>
          </div>

          {createdTicket ? (
            <div className="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 space-y-2">
              <div className="flex items-center gap-2 text-emerald-800 font-black text-xs">
                <CheckCircle2 size={16} className="text-emerald-600" />
                <span>Ticket #{createdTicket.ticket?.ticket_number} Created</span>
              </div>
              {createdTicket.auto_resolution && (
                <div className="text-[11.5px] text-emerald-900 bg-white/70 p-2.5 rounded-xl border border-emerald-100 leading-relaxed font-medium">
                  <strong>Automated Action:</strong> {createdTicket.auto_resolution}
                </div>
              )}
              <p className="text-[11px] text-emerald-700">
                A senior safety &amp; quality supervisor has been assigned to your case.
              </p>
              <button
                type="button"
                onClick={() => setCreatedTicket(null)}
                className="text-[11px] text-emerald-700 font-bold underline bg-transparent border-0 cursor-pointer pt-1"
              >
                Log another issue
              </button>
            </div>
          ) : (
            <form onSubmit={handleSendQuery} className="space-y-3">
              {/* Category selector */}
              <div>
                <label className="block text-[11px] font-bold text-slate-600 mb-1.5">
                  Select Issue Type:
                </label>
                <div className="grid grid-cols-2 gap-1.5">
                  {[
                    { key: 'technician_delay', label: '⏱️ Partner Running Late' },
                    { key: 'overcharged', label: '💵 Extra Cash Demanded' },
                    { key: 'damage_claim', label: '🛡️ Property / Appliance Damage' },
                    { key: 'poor_service', label: '🔧 Incomplete / Poor Service' },
                  ].map((cat) => (
                    <button
                      key={cat.key}
                      type="button"
                      onClick={() => setCategory(cat.key)}
                      className={`text-left p-2 rounded-xl text-[11px] font-bold border transition ${
                        category === cat.key
                          ? 'bg-blue-50 border-[#0D5CA8] text-[#0D5CA8]'
                          : 'bg-slate-50 border-slate-200 text-slate-600'
                      }`}
                    >
                      {cat.label}
                    </button>
                  ))}
                </div>
              </div>

              {/* Booking dropdown if available */}
              {bookings.length > 0 && (
                <div>
                  <label className="block text-[11px] font-bold text-slate-600 mb-1">
                    Select Related Booking:
                  </label>
                  <select
                    value={selectedBookingId}
                    onChange={(e) => setSelectedBookingId(e.target.value)}
                    className="w-full text-xs p-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold"
                  >
                    <option value="">Select a booking (Optional)</option>
                    {bookings.map((b) => (
                      <option key={b.id} value={b.id}>
                        #{b.booking_number} — {b.service?.name} ({b.status})
                      </option>
                    ))}
                  </select>
                </div>
              )}

              <input
                type="text"
                placeholder="Subject / Summary"
                value={querySubject}
                onChange={(e) => setQuerySubject(e.target.value)}
                className="w-full text-xs p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] transition"
              />

              <textarea
                placeholder="Please describe the issue in detail..."
                value={queryMessage}
                onChange={(e) => setQueryMessage(e.target.value)}
                rows={3}
                required
                className="w-full text-xs p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0D5CA8] transition resize-none"
              />

              <button
                type="submit"
                disabled={submitting}
                className="w-full text-xs py-2.5 rounded-full font-black bg-[#0D5CA8] hover:bg-blue-700 text-white cursor-pointer shadow-sm transition flex items-center justify-center gap-2 border-none"
              >
                {submitting ? 'Submitting & Dispatching...' : 'Submit Dispute for Immediate Resolution'}
              </button>
            </form>
          )}

          {/* Active User Tickets */}
          {myTickets.length > 0 && (
            <div className="pt-2 border-t border-slate-100 space-y-2">
              <span className="text-[11px] font-extrabold uppercase text-slate-400 block">
                My Recent Support Tickets ({myTickets.length})
              </span>
              <div className="space-y-1.5">
                {myTickets.slice(0, 3).map((t) => (
                  <div
                    key={t.id}
                    className="p-2.5 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-between text-xs"
                  >
                    <div>
                      <div className="font-bold text-[#0A2540]">
                        #{t.ticket_number} • {t.subject}
                      </div>
                      <div className="text-[10.5px] text-slate-500">
                        {t.category.replace(/_/g, ' ')} • {new Date(t.created_at).toLocaleDateString()}
                      </div>
                    </div>
                    <span
                      className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${
                        t.status === 'resolved'
                          ? 'bg-emerald-100 text-emerald-800'
                          : 'bg-amber-100 text-amber-800'
                      }`}
                    >
                      {t.status}
                    </span>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};
