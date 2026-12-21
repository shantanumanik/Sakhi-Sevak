import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { apiClient } from '../api/client';
import { optimizeImageFile } from '../utils/image';
import {
  AlertTriangle,
  Award,
  CheckCircle2,
  Clock,
  FileCheck,
  FileText,
  GraduationCap,
  Lock,
  LogOut,
  MessageCircle,
  PhoneCall,
  RefreshCw,
  ShieldCheck,
  UploadCloud,
  XCircle,
} from 'lucide-react';

export const PartnerPending: React.FC = () => {
  const { user, refreshUser, logout } = useAuth();
  const navigate = useNavigate();

  const [loading, setLoading] = useState<boolean>(false);
  const [statusData, setStatusData] = useState<any>(null);
  const [documents, setDocuments] = useState<any[]>([]);
  const [error, setError] = useState<string | null>(null);

  // Re-upload state
  const [showUploadForm, setShowUploadForm] = useState<boolean>(false);
  const [docType, setDocType] = useState<string>('aadhaar');
  const [docNumber, setDocNumber] = useState<string>('');
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [uploading, setUploading] = useState<boolean>(false);
  const [uploadSuccess, setUploadSuccess] = useState<string | null>(null);

  const fetchStatus = async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await apiClient.get('/partner/status');
      setStatusData(res.data);
      if (res.data.is_approved) {
        await refreshUser();
        navigate('/provider/dashboard');
        return;
      }

      // Also fetch documents
      try {
        const docRes = await apiClient.get('/partner/kyc-documents');
        setDocuments(docRes.data.documents || []);
      } catch {
        // quiet
      }
    } catch (err: any) {
      console.error('Failed to fetch partner status:', err);
      setError('Unable to fetch live status. Please check your internet connection.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchStatus();
  }, []);

  const handleUploadKyc = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedFile) {
      alert('Please select a photo or document file.');
      return;
    }
    setUploading(true);
    setUploadSuccess(null);
    try {
      const optimized = await optimizeImageFile(selectedFile);
      const formData = new FormData();
      formData.append('document_type', docType);
      if (docNumber) formData.append('document_number', docNumber);
      formData.append('file', optimized);

      await apiClient.post('/partner/kyc/upload', formData);

      setUploadSuccess('Document re-uploaded successfully! Our admin team has been notified.');
      setSelectedFile(null);
      setDocNumber('');
      setShowUploadForm(false);
      await fetchStatus();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to upload document.');
    } finally {
      setUploading(false);
    }
  };

  const isRejected = statusData?.approval_status === 'rejected';

  return (
    <div
      className="min-h-screen bg-slate-50 flex flex-col justify-center px-4 py-8 max-w-md mx-auto text-center"
      style={{
        paddingTop: 'calc(env(safe-area-inset-top, 36px) + 20px)',
        paddingBottom: 'calc(env(safe-area-inset-bottom, 24px) + 20px)',
      }}
    >
      {/* Brand Icon / Logo */}
      <div className="mx-auto mb-4">
        {isRejected ? (
          <div className="w-16 h-16 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto shadow-sm">
            <XCircle size={36} />
          </div>
        ) : (
          <div className="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto shadow-sm">
            <Clock size={36} />
          </div>
        )}
      </div>

      {/* Header */}
      <div className="mb-6">
        <span
          className={`text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full ${
            isRejected ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'
          }`}
        >
          {isRejected ? 'Action Required' : 'Status: Verification In Progress'}
        </span>
        <h1 className="text-xl font-extrabold text-slate-900 mt-2">
          {isRejected ? 'Application Needs Attention' : 'Application Under Verification'}
        </h1>
        <p className="text-xs text-slate-500 mt-1">
          Welcome, <strong>{user?.name || 'Partner'}</strong>! Your service partner registration is being evaluated by
          our security & quality team.
        </p>
      </div>

      {uploadSuccess && (
        <div className="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-3.5 mb-4 text-xs font-semibold flex items-center gap-2 text-left">
          <CheckCircle2 size={16} className="text-emerald-600 shrink-0" />
          <span>{uploadSuccess}</span>
        </div>
      )}

      {isRejected && (
        <div className="bg-red-50 border border-red-200 rounded-2xl p-4 mb-4 text-left">
          <div className="text-xs font-bold text-red-800 mb-1 flex items-center gap-1.5">
            <AlertTriangle size={15} /> Feedback / Rejection Reason:
          </div>
          <div className="text-xs text-red-700 mb-3">
            {statusData?.rejection_reason || 'Please upload clear government ID and valid business credentials.'}
          </div>
          <button
            type="button"
            onClick={() => setShowUploadForm(!showUploadForm)}
            className="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-3 rounded-xl text-xs flex items-center justify-center gap-1.5 cursor-pointer shadow-xs"
          >
            <UploadCloud size={14} />
            <span>{showUploadForm ? 'Cancel Document Re-Upload' : 'Re-Upload Required Documents'}</span>
          </button>
        </div>
      )}

      {/* Document Upload Form */}
      {showUploadForm && (
        <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 text-left mb-4 space-y-3">
          <h3 className="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 flex items-center gap-1.5">
            <FileText size={14} className="text-[#0D5CA8]" /> Upload Replacement Document
          </h3>
          <form onSubmit={handleUploadKyc} className="space-y-3">
            <div>
              <label className="block text-[11px] font-bold text-slate-700 mb-1">Document Type *</label>
              <select
                value={docType}
                onChange={(e) => setDocType(e.target.value)}
                className="w-full text-xs border border-slate-300 rounded-xl p-2.5 bg-slate-50 font-medium"
              >
                <option value="aadhaar">Aadhaar Card (Front/Back)</option>
                <option value="pan">PAN Card</option>
                <option value="trade_certificate">Trade / Skill Certificate</option>
                <option value="business_registration">Business Registration (GST / Udyam)</option>
                <option value="driving_license">Driving License</option>
              </select>
            </div>

            <div>
              <label className="block text-[11px] font-bold text-slate-700 mb-1">Document Number (Optional)</label>
              <input
                type="text"
                placeholder="e.g. 1234 5678 9012"
                value={docNumber}
                onChange={(e) => setDocNumber(e.target.value)}
                className="w-full text-xs border border-slate-300 rounded-xl p-2.5 font-medium"
              />
            </div>

            <div>
              <label className="block text-[11px] font-bold text-slate-700 mb-1">Select File (JPG, PNG, PDF max 5MB) *</label>
              <input
                type="file"
                accept="image/*,application/pdf"
                onChange={(e) => setSelectedFile(e.target.files?.[0] || null)}
                className="w-full text-xs border border-slate-300 rounded-xl p-2 font-medium bg-slate-50"
                required
              />
            </div>

            <button
              type="submit"
              disabled={uploading || !selectedFile}
              className="w-full bg-[#0D5CA8] hover:bg-[#0A4B82] text-white font-bold py-2.5 px-3 rounded-xl text-xs flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50"
            >
              <UploadCloud size={14} />
              <span>{uploading ? 'Uploading...' : 'Submit Document for Verification'}</span>
            </button>
          </form>
        </div>
      )}

      {/* Uploaded Documents List */}
      {documents.length > 0 && (
        <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 text-left mb-4 space-y-2.5">
          <h2 className="text-xs font-bold text-slate-800 border-b border-slate-100 pb-2 flex items-center justify-between">
            <span>📑 Uploaded Documents ({documents.length})</span>
            {!showUploadForm && (
              <button
                type="button"
                onClick={() => setShowUploadForm(true)}
                className="text-[11px] text-[#0D5CA8] font-bold hover:underline"
              >
                + Add Document
              </button>
            )}
          </h2>
          {documents.map((doc) => (
            <div key={doc.id} className="flex items-center justify-between py-1.5 border-b border-slate-50 last:border-none">
              <div className="flex items-center gap-2">
                <FileText size={15} className="text-slate-400" />
                <div>
                  <div className="text-xs font-semibold text-slate-900 capitalize">
                    {doc.document_type?.replace('_', ' ')}
                  </div>
                  <div className="text-[10px] text-slate-400">{doc.file_name}</div>
                </div>
              </div>
              <span
                className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${
                  doc.status === 'approved'
                    ? 'bg-emerald-100 text-emerald-700'
                    : doc.status === 'rejected'
                    ? 'bg-red-100 text-red-700'
                    : 'bg-amber-100 text-amber-800'
                }`}
              >
                {doc.status?.toUpperCase()}
              </span>
            </div>
          ))}
        </div>
      )}

      {/* 3-Stage Progress Card */}
      <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 text-left mb-4 space-y-3">
        <h2 className="text-xs font-bold text-slate-800 border-b border-slate-100 pb-2">
          📋 Onboarding Stages Overview
        </h2>

        {/* Stage 1 */}
        <div className="flex items-start gap-2.5">
          <div className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            ✓
          </div>
          <div className="text-xs">
            <div className="font-semibold text-slate-900">Stage 1: Basic & Identity KYC</div>
            <div className="text-slate-500 text-[11px]">Phone: {user?.phone} • PAN & Aadhaar uploaded</div>
          </div>
        </div>

        {/* Stage 2 */}
        <div className="flex items-start gap-2.5">
          <div className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            ✓
          </div>
          <div className="text-xs">
            <div className="font-semibold text-slate-900">Stage 2: Business & Operations</div>
            <div className="text-slate-500 text-[11px]">
              {user?.business_name || 'Trade Enterprise'} • {user?.business_city || 'Ahmedabad'}
            </div>
          </div>
        </div>

        {/* Stage 3 */}
        <div className="flex items-start gap-2.5">
          <div className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            ✓
          </div>
          <div className="text-xs">
            <div className="font-semibold text-slate-900">Stage 3: Skill Verification & Training</div>
            {statusData?.enrolled_in_training || user?.enrolled_in_training ? (
              <div className="text-sky-600 font-semibold text-[11px] flex items-center gap-1 mt-0.5">
                <GraduationCap size={13} /> Enrolled in Professional Training Course
              </div>
            ) : (
              <div className="text-emerald-600 font-semibold text-[11px] flex items-center gap-1 mt-0.5">
                <FileCheck size={13} /> Experience certificate under audit
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Access Restriction Notice */}
      <div className="bg-sky-50 border border-sky-100 rounded-2xl p-4 mb-6 text-left flex items-start gap-2.5">
        <ShieldCheck size={20} className="text-[#0D5CA8] shrink-0 mt-0.5" />
        <div className="text-xs text-sky-900 leading-relaxed">
          <strong>Access Restricted:</strong> Provider tools, customer dispatch, and wallet payouts remain locked until
          our team verifies your application. Approval typically takes <strong>24 to 48 hours</strong>.
        </div>
      </div>

      {/* Action Buttons */}
      <div className="space-y-2.5">
        <button
          type="button"
          onClick={fetchStatus}
          disabled={loading}
          className="w-full bg-[#0D5CA8] hover:bg-[#0A4B82] active:bg-[#083D6B] text-white font-extrabold py-3.5 px-4 rounded-xl flex items-center justify-center gap-2 shadow-md shadow-[#0D5CA8]/25 text-sm cursor-pointer transition-all active:scale-[0.98] disabled:opacity-60"
        >
          <RefreshCw size={17} className={loading ? 'animate-spin text-white' : 'text-white'} />
          <span className="text-white font-bold tracking-wide">
            {loading ? 'Checking Status...' : 'Refresh Status'}
          </span>
        </button>

        <a
          href="https://wa.me/917949200000"
          target="_blank"
          rel="noreferrer"
          className="w-full bg-white border border-slate-200 text-slate-700 font-semibold py-3 px-4 rounded-xl flex items-center justify-center gap-2 text-sm shadow-sm"
        >
          <MessageCircle size={16} className="text-emerald-600" /> WhatsApp Partner Support
        </a>

        <button
          type="button"
          onClick={logout}
          className="w-full text-slate-400 hover:text-red-600 font-medium py-2 text-xs flex items-center justify-center gap-1.5 transition-colors"
        >
          <LogOut size={14} /> Sign Out of Partner Account
        </button>
      </div>

      <div className="mt-8 text-[11px] text-slate-400">
        Sakhi Sevak Partner Operations • SaatKrupa, Ahmedabad
      </div>
    </div>
  );
};
