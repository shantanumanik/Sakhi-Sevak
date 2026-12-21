import React, { useState, useEffect, useRef } from 'react';
import { X, Send, Phone, CheckCheck, Sparkles, MessageCircle } from 'lucide-react';
import { apiClient } from '../../api/client';

export interface ChatMessage {
  id: number;
  booking_id: number;
  sender_id: number;
  sender_role: 'customer' | 'provider' | 'admin';
  message: string;
  quick_action?: string | null;
  is_read: boolean;
  created_at: string;
  sender?: {
    id: number;
    name: string;
    avatar?: string;
    role: string;
    phone?: string;
  };
}

interface BookingChatModalProps {
  bookingId: number;
  bookingNumber?: string;
  partnerName?: string;
  partnerAvatar?: string;
  partnerPhone?: string;
  isOpen: boolean;
  onClose: () => void;
  isPartnerView?: boolean;
}

export const BookingChatModal: React.FC<BookingChatModalProps> = ({
  bookingId,
  bookingNumber,
  partnerName = 'Service Professional',
  partnerAvatar,
  partnerPhone,
  isOpen,
  onClose,
  isPartnerView = false,
}) => {
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [inputText, setInputText] = useState('');
  const [sending, setSending] = useState(false);
  const [currentUserId, setCurrentUserId] = useState<number | null>(null);
  const messagesEndRef = useRef<HTMLDivElement>(null);

  const customerQuickPills = [
    { label: '🏠 At Home', action: 'at_home' },
    { label: '🔔 Ring Bell Twice', action: 'ring_bell' },
    { label: '📞 Call at Gate', action: 'call_at_gate' },
    { label: '🛗 Take Lift to Flat', action: 'take_lift' },
    { label: '⏳ Wait 5 Mins', action: 'wait_5_mins' },
  ];

  const providerQuickPills = [
    { label: '🚪 Reached Gate', action: 'reached_gate' },
    { label: '🛵 Arriving in 5 mins', action: 'arriving_soon' },
    { label: '🏢 Confirm Flat No.', action: 'confirm_flat' },
    { label: '👋 Waiting at Door', action: 'waiting_outside' },
  ];

  const quickPills = isPartnerView ? providerQuickPills : customerQuickPills;

  const fetchMessages = async () => {
    try {
      const res = await apiClient.get(`/bookings/${bookingId}/messages`);
      if (res.data?.messages) {
        setMessages(res.data.messages);
      }
      if (res.data?.current_user_id) {
        setCurrentUserId(res.data.current_user_id);
      }
    } catch {
      // Silently retry next poll interval
    }
  };

  useEffect(() => {
    if (!isOpen || !bookingId) return;

    fetchMessages();
    const interval = setInterval(fetchMessages, 3000);

    return () => clearInterval(interval);
  }, [isOpen, bookingId]);

  useEffect(() => {
    if (isOpen) {
      messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }
  }, [messages, isOpen]);

  const handleSendMessage = async (textToSend?: string, quickAction?: string) => {
    const text = (textToSend ?? inputText).trim();
    if (!text && !quickAction) return;

    setSending(true);
    try {
      const res = await apiClient.post(`/bookings/${bookingId}/messages`, {
        message: text || undefined,
        quick_action: quickAction || undefined,
      });

      if (res.data?.chat_message) {
        setMessages((prev) => [...prev, res.data.chat_message]);
        if (!textToSend && !quickAction) {
          setInputText('');
        }
      }
    } catch (e) {
      console.error('Failed to send message', e);
    } finally {
      setSending(false);
    }
  };

  if (!isOpen) return null;

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        zIndex: 9999,
        backgroundColor: 'rgba(15, 23, 42, 0.65)',
        backdropFilter: 'blur(4px)',
        display: 'flex',
        alignItems: 'flex-end',
        justifyContent: 'center',
      }}
    >
      <div
        style={{
          width: '100%',
          maxWidth: '480px',
          height: '85vh',
          backgroundColor: '#FFFFFF',
          borderTopLeftRadius: '24px',
          borderTopRightRadius: '24px',
          display: 'flex',
          flexDirection: 'column',
          boxShadow: '0 -8px 30px rgba(0,0,0,0.2)',
          overflow: 'hidden',
          animation: 'slideUp 0.25s ease-out',
        }}
      >
        {/* Header */}
        <div
          style={{
            padding: '14px 18px',
            background: 'linear-gradient(135deg, #0A2540 0%, #0D5CA8 100%)',
            color: '#FFFFFF',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <img
              src={partnerAvatar || '/images/app/rakesh_avatar.png'}
              alt={partnerName}
              style={{
                width: '42px',
                height: '42px',
                borderRadius: '50%',
                objectFit: 'cover',
                border: '2px solid rgba(255,255,255,0.4)',
              }}
            />
            <div>
              <div style={{ fontSize: '15px', fontWeight: 700, display: 'flex', alignItems: 'center', gap: '6px' }}>
                {partnerName}
                <span
                  style={{
                    fontSize: '10px',
                    fontWeight: 600,
                    backgroundColor: 'rgba(255,255,255,0.2)',
                    padding: '2px 6px',
                    borderRadius: '10px',
                  }}
                >
                  {isPartnerView ? 'Customer' : 'Service Pro'}
                </span>
              </div>
              <div style={{ fontSize: '11px', color: 'rgba(255,255,255,0.8)' }}>
                Booking #{bookingNumber || bookingId} • Live In-App Chat
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            {partnerPhone && (
              <a
                href={`tel:${partnerPhone}`}
                style={{
                  width: '34px',
                  height: '34px',
                  borderRadius: '50%',
                  backgroundColor: 'rgba(255,255,255,0.15)',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#FFFFFF',
                  textDecoration: 'none',
                }}
                title="Call"
              >
                <Phone size={15} />
              </a>
            )}
            <button
              onClick={onClose}
              style={{
                width: '34px',
                height: '34px',
                borderRadius: '50%',
                backgroundColor: 'rgba(255,255,255,0.15)',
                border: 'none',
                color: '#FFFFFF',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                cursor: 'pointer',
              }}
              title="Close Chat"
            >
              <X size={18} />
            </button>
          </div>
        </div>

        {/* Messages Body */}
        <div
          style={{
            flex: 1,
            overflowY: 'auto',
            padding: '16px',
            backgroundColor: '#F8FAFC',
            display: 'flex',
            flexDirection: 'column',
            gap: '12px',
          }}
        >
          {messages.length === 0 ? (
            <div
              style={{
                textAlign: 'center',
                padding: '40px 20px',
                color: '#94A3B8',
                fontSize: '13px',
              }}
            >
              <MessageCircle size={36} style={{ margin: '0 auto 10px', color: '#CBD5E1' }} />
              <div style={{ fontWeight: 600, color: '#64748B' }}>Direct In-App Chat</div>
              <div>Share gate instructions, timing updates, or location details directly with {partnerName}.</div>
            </div>
          ) : (
            messages.map((msg) => {
              const isMe = currentUserId ? msg.sender_id === currentUserId : msg.sender_role === (isPartnerView ? 'provider' : 'customer');
              const time = new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

              return (
                <div
                  key={msg.id}
                  style={{
                    display: 'flex',
                    flexDirection: 'column',
                    alignItems: isMe ? 'flex-end' : 'flex-start',
                  }}
                >
                  <div
                    style={{
                      maxWidth: '82%',
                      padding: '10px 14px',
                      borderRadius: isMe ? '18px 18px 4px 18px' : '18px 18px 18px 4px',
                      backgroundColor: isMe ? '#0D5CA8' : '#FFFFFF',
                      color: isMe ? '#FFFFFF' : '#0F172A',
                      boxShadow: '0 1px 4px rgba(0,0,0,0.06)',
                      border: isMe ? 'none' : '1px solid #E2E8F0',
                      fontSize: '13.5px',
                      lineHeight: '1.4',
                      wordBreak: 'break-word',
                    }}
                  >
                    {msg.message}
                  </div>
                  <div
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: '4px',
                      fontSize: '10.5px',
                      color: '#94A3B8',
                      marginTop: '3px',
                      padding: '0 4px',
                    }}
                  >
                    <span>{time}</span>
                    {isMe && <CheckCheck size={12} color={msg.is_read ? '#10B981' : '#94A3B8'} />}
                  </div>
                </div>
              );
            })
          )}
          <div ref={messagesEndRef} />
        </div>

        {/* Quick Action Chips */}
        <div
          style={{
            padding: '8px 12px',
            backgroundColor: '#FFFFFF',
            borderTop: '1px solid #E2E8F0',
            overflowX: 'auto',
            display: 'flex',
            gap: '8px',
            whiteSpace: 'nowrap',
          }}
        >
          {quickPills.map((pill) => (
            <button
              key={pill.action}
              onClick={() => handleSendMessage(undefined, pill.action)}
              disabled={sending}
              style={{
                fontSize: '11.5px',
                fontWeight: 600,
                color: '#0D5CA8',
                backgroundColor: '#EFF6FF',
                border: '1px solid #BFDBFE',
                borderRadius: '16px',
                padding: '5px 12px',
                cursor: 'pointer',
                flexShrink: 0,
                transition: 'all 0.15s ease',
              }}
            >
              {pill.label}
            </button>
          ))}
        </div>

        {/* Input Bar */}
        <div
          style={{
            padding: '10px 14px calc(env(safe-area-inset-bottom, 14px) + 8px)',
            backgroundColor: '#FFFFFF',
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
          }}
        >
          <input
            type="text"
            value={inputText}
            onChange={(e) => setInputText(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                handleSendMessage();
              }
            }}
            placeholder="Type a message or tap a quick chip..."
            style={{
              flex: 1,
              padding: '10px 14px',
              borderRadius: '22px',
              border: '1px solid #CBD5E1',
              fontSize: '13.5px',
              outline: 'none',
              backgroundColor: '#F8FAFC',
            }}
          />
          <button
            onClick={() => handleSendMessage()}
            disabled={sending || !inputText.trim()}
            style={{
              width: '42px',
              height: '42px',
              borderRadius: '50%',
              backgroundColor: inputText.trim() ? '#0D5CA8' : '#E2E8F0',
              color: inputText.trim() ? '#FFFFFF' : '#94A3B8',
              border: 'none',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              cursor: inputText.trim() ? 'pointer' : 'default',
              flexShrink: 0,
            }}
            title="Send"
          >
            <Send size={17} />
          </button>
        </div>
      </div>
    </div>
  );
};
