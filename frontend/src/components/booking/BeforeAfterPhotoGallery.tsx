import React, { useState } from 'react';
import { Camera, CheckCircle2, ChevronRight, Eye, ShieldCheck, Sparkles, X } from 'lucide-react';

interface BeforeAfterPhotoGalleryProps {
  beforePhotos?: string[] | null;
  afterPhotos?: string[] | null;
  serviceName?: string;
}

export const BeforeAfterPhotoGallery: React.FC<BeforeAfterPhotoGalleryProps> = ({
  beforePhotos = [],
  afterPhotos = [],
  serviceName = 'Service',
}) => {
  const [activeTab, setActiveTab] = useState<'comparison' | 'before' | 'after'>('comparison');
  const [previewImage, setPreviewImage] = useState<{ url: string; title: string } | null>(null);

  const beforeList = beforePhotos || [];
  const afterList = afterPhotos || [];
  const hasPhotos = beforeList.length > 0 || afterList.length > 0;

  if (!hasPhotos) {
    return (
      <div
        style={{
          background: '#F8FAFC',
          borderRadius: '18px',
          border: '1.5px dashed #CBD5E1',
          padding: '16px',
          textAlign: 'center',
          color: '#64748B',
        }}
      >
        <Camera size={24} style={{ margin: '0 auto 6px', color: '#94A3B8' }} />
        <div style={{ fontSize: '13px', fontWeight: 700, color: '#334155' }}>
          Work Inspection Photos
        </div>
        <div style={{ fontSize: '11.5px', color: '#94A3B8', marginTop: '2px' }}>
          Technician will upload Before &amp; After inspection photos during the service.
        </div>
      </div>
    );
  }

  return (
    <div
      style={{
        background: '#FFFFFF',
        borderRadius: '18px',
        border: '1px solid #E2E8F0',
        padding: '16px',
        boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
      }}
    >
      {/* Header */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '12px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <div
            style={{
              width: '32px',
              height: '32px',
              borderRadius: '10px',
              backgroundColor: '#EFF6FF',
              color: '#0D5CA8',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
            }}
          >
            <Camera size={16} />
          </div>
          <div>
            <h4 style={{ fontSize: '13.5px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
              Work Quality Proof
            </h4>
            <div style={{ fontSize: '11px', color: '#64748B' }}>
              Verified photographic inspection
            </div>
          </div>
        </div>

        <span
          style={{
            fontSize: '10.5px',
            fontWeight: 700,
            color: '#15803D',
            backgroundColor: '#DCFCE7',
            padding: '3px 8px',
            borderRadius: '12px',
            display: 'flex',
            alignItems: 'center',
            gap: '4px',
          }}
        >
          <CheckCircle2 size={11} /> Verified Proof
        </span>
      </div>

      {/* Mode Tabs */}
      <div
        style={{
          display: 'flex',
          backgroundColor: '#F1F5F9',
          padding: '3px',
          borderRadius: '12px',
          marginBottom: '14px',
          gap: '4px',
        }}
      >
        {[
          { key: 'comparison', label: 'Side by Side' },
          { key: 'before', label: `Before (${beforeList.length})` },
          { key: 'after', label: `After (${afterList.length})` },
        ].map((t) => (
          <button
            key={t.key}
            type="button"
            onClick={() => setActiveTab(t.key as any)}
            style={{
              flex: 1,
              padding: '6px 8px',
              borderRadius: '9px',
              fontSize: '11.5px',
              fontWeight: 700,
              border: 'none',
              backgroundColor: activeTab === t.key ? '#FFFFFF' : 'transparent',
              color: activeTab === t.key ? '#0D5CA8' : '#64748B',
              boxShadow: activeTab === t.key ? '0 1px 3px rgba(0,0,0,0.08)' : 'none',
              cursor: 'pointer',
            }}
          >
            {t.label}
          </button>
        ))}
      </div>

      {/* Photos View */}
      {activeTab === 'comparison' && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
          {/* Before Column */}
          <div>
            <div style={{ fontSize: '11px', fontWeight: 800, color: '#DC2626', marginBottom: '6px', display: 'flex', alignItems: 'center', gap: '4px' }}>
              <span>🔴 Before Service</span>
            </div>
            {beforeList.length === 0 ? (
              <div style={{ height: '110px', backgroundColor: '#F8FAFC', borderRadius: '12px', border: '1px solid #E2E8F0', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '11px', color: '#94A3B8' }}>
                No photo
              </div>
            ) : (
              <div
                onClick={() => setPreviewImage({ url: beforeList[0], title: 'Before Service' })}
                style={{
                  position: 'relative',
                  height: '110px',
                  borderRadius: '12px',
                  overflow: 'hidden',
                  cursor: 'pointer',
                  border: '1px solid #CBD5E1',
                }}
              >
                <img
                  src={beforeList[0]}
                  alt="Before Service"
                  style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                />
                <div style={{ position: 'absolute', bottom: '6px', right: '6px', backgroundColor: 'rgba(0,0,0,0.6)', color: '#FFFFFF', padding: '2px 6px', borderRadius: '6px', fontSize: '10px', display: 'flex', alignItems: 'center', gap: '3px' }}>
                  <Eye size={10} /> View
                </div>
              </div>
            )}
          </div>

          {/* After Column */}
          <div>
            <div style={{ fontSize: '11px', fontWeight: 800, color: '#16A34A', marginBottom: '6px', display: 'flex', alignItems: 'center', gap: '4px' }}>
              <span>🟢 After Service</span>
            </div>
            {afterList.length === 0 ? (
              <div style={{ height: '110px', backgroundColor: '#F8FAFC', borderRadius: '12px', border: '1px solid #E2E8F0', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '11px', color: '#94A3B8' }}>
                Pending work
              </div>
            ) : (
              <div
                onClick={() => setPreviewImage({ url: afterList[0], title: 'After Service' })}
                style={{
                  position: 'relative',
                  height: '110px',
                  borderRadius: '12px',
                  overflow: 'hidden',
                  cursor: 'pointer',
                  border: '1px solid #CBD5E1',
                }}
              >
                <img
                  src={afterList[0]}
                  alt="After Service"
                  style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                />
                <div style={{ position: 'absolute', bottom: '6px', right: '6px', backgroundColor: 'rgba(0,0,0,0.6)', color: '#FFFFFF', padding: '2px 6px', borderRadius: '6px', fontSize: '10px', display: 'flex', alignItems: 'center', gap: '3px' }}>
                  <Eye size={10} /> View
                </div>
              </div>
            )}
          </div>
        </div>
      )}

      {activeTab === 'before' && (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '8px' }}>
          {beforeList.map((url, i) => (
            <div
              key={i}
              onClick={() => setPreviewImage({ url, title: `Before Service #${i + 1}` })}
              style={{
                height: '90px',
                borderRadius: '12px',
                overflow: 'hidden',
                cursor: 'pointer',
                border: '1px solid #E2E8F0',
              }}
            >
              <img src={url} alt={`Before ${i + 1}`} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
            </div>
          ))}
        </div>
      )}

      {activeTab === 'after' && (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '8px' }}>
          {afterList.map((url, i) => (
            <div
              key={i}
              onClick={() => setPreviewImage({ url, title: `After Service #${i + 1}` })}
              style={{
                height: '90px',
                borderRadius: '12px',
                overflow: 'hidden',
                cursor: 'pointer',
                border: '1px solid #E2E8F0',
              }}
            >
              <img src={url} alt={`After ${i + 1}`} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
            </div>
          ))}
        </div>
      )}

      {/* Lightbox Modal */}
      {previewImage && (
        <div
          onClick={() => setPreviewImage(null)}
          style={{
            position: 'fixed',
            inset: 0,
            zIndex: 99999,
            backgroundColor: 'rgba(0,0,0,0.85)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
          }}
        >
          <div
            onClick={(e) => e.stopPropagation()}
            style={{
              position: 'relative',
              maxWidth: '90vw',
              maxHeight: '85vh',
              borderRadius: '16px',
              overflow: 'hidden',
              backgroundColor: '#000000',
            }}
          >
            <div
              style={{
                position: 'absolute',
                top: '12px',
                left: '14px',
                color: '#FFFFFF',
                fontSize: '13px',
                fontWeight: 700,
                textShadow: '0 1px 4px rgba(0,0,0,0.8)',
              }}
            >
              {previewImage.title}
            </div>
            <button
              onClick={() => setPreviewImage(null)}
              style={{
                position: 'absolute',
                top: '10px',
                right: '10px',
                width: '32px',
                height: '32px',
                borderRadius: '50%',
                backgroundColor: 'rgba(255,255,255,0.2)',
                border: 'none',
                color: '#FFFFFF',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                cursor: 'pointer',
              }}
            >
              <X size={16} />
            </button>
            <img
              src={previewImage.url}
              alt="Inspection Preview"
              style={{ maxWidth: '100%', maxHeight: '80vh', objectFit: 'contain' }}
            />
          </div>
        </div>
      )}
    </div>
  );
};
