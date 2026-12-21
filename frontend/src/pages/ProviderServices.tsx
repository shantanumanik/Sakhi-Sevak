import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { apiClient } from '../api/client';
import { Category, ProviderServiceItem } from '../types';
import { useBodyScrollLock } from '../hooks/useBodyScrollLock';
import { ArrowLeft, Check, Clock, Pause, Play, Plus, Sparkles, Trash2, Wrench } from 'lucide-react';

export const ProviderServices: React.FC = () => {
  const navigate = useNavigate();

  const [listedServices, setListedServices] = useState<ProviderServiceItem[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [stats, setStats] = useState<any>({});
  const [loading, setLoading] = useState<boolean>(true);
  const [showAddModal, setShowAddModal] = useState<boolean>(false);
  const [selectedServiceId, setSelectedServiceId] = useState<number | ''>('');
  const [customPrice, setCustomPrice] = useState<number | ''>('');
  const [experienceYears, setExperienceYears] = useState<number>(3);
  const [submitting, setSubmitting] = useState<boolean>(false);

  // Custom Service Request State
  const [customRequests, setCustomRequests] = useState<any[]>([]);
  const [showRequestModal, setShowRequestModal] = useState<boolean>(false);
  const [reqCategoryId, setReqCategoryId] = useState<number | ''>('');
  const [reqServiceName, setReqServiceName] = useState<string>('');
  const [reqPrice, setReqPrice] = useState<string>('');
  const [reqDuration, setReqDuration] = useState<string>('60');
  const [reqDescription, setReqDescription] = useState<string>('');
  const [submittingReq, setSubmittingReq] = useState<boolean>(false);

  useBodyScrollLock(showAddModal || showRequestModal);

  const fetchServices = async () => {
    try {
      const [srvRes, reqRes] = await Promise.all([
        apiClient.get('/provider/services'),
        apiClient.get('/provider/service-requests').catch(() => ({ data: { requests: [] } })),
      ]);
      setListedServices(srvRes.data.listed_services || []);
      setCategories(srvRes.data.categories || []);
      setStats(srvRes.data.stats || {});
      setCustomRequests(reqRes.data?.requests || []);
    } catch (err) {
      console.error('Failed to load provider services:', err);
    } finally {
      setLoading(false);
    }
  };

  const handleRequestCustomService = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!reqCategoryId || !reqServiceName || !reqPrice) return;
    setSubmittingReq(true);
    try {
      await apiClient.post('/provider/service-requests', {
        category_id: Number(reqCategoryId),
        service_name: reqServiceName,
        suggested_price: Number(reqPrice),
        duration_minutes: Number(reqDuration) || 60,
        description: reqDescription,
      });
      setShowRequestModal(false);
      setReqCategoryId('');
      setReqServiceName('');
      setReqPrice('');
      setReqDuration('60');
      setReqDescription('');
      fetchServices();
    } catch (err) {
      console.error('Failed to submit custom service request:', err);
    } finally {
      setSubmittingReq(false);
    }
  };

  useEffect(() => {
    fetchServices();
  }, []);

  const handleToggle = async (serviceId: number) => {
    try {
      await apiClient.post(`/provider/services/${serviceId}/toggle`);
      fetchServices();
    } catch (err) {
      console.error('Failed to toggle status:', err);
    }
  };

  const handleRemove = async (serviceId: number) => {
    if (!window.confirm('Remove this service from your offering?')) return;
    try {
      await apiClient.delete(`/provider/services/${serviceId}`);
      fetchServices();
    } catch (err) {
      console.error('Failed to remove service:', err);
    }
  };

  const handleAddService = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedServiceId) return;
    setSubmitting(true);

    try {
      await apiClient.post('/provider/services', {
        service_id: selectedServiceId,
        custom_price: customPrice || undefined,
        experience_years: experienceYears,
      });

      setShowAddModal(false);
      setSelectedServiceId('');
      setCustomPrice('');
      fetchServices();
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to list service.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#F6F8FD] pb-24 px-4 pt-4">
      <div className="max-w-3xl mx-auto space-y-4">
        {/* Navigation & Header */}
        <div className="flex flex-wrap items-center justify-between gap-2">
          <button
            onClick={() => navigate('/provider/dashboard')}
            className="inline-flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-[#0D5CA8] bg-white border border-slate-200/90 py-2.5 px-4 rounded-full shadow-xs cursor-pointer transition active:scale-95"
          >
            <ArrowLeft size={16} /> Back
          </button>

          <div className="flex items-center gap-2">
            <button
              onClick={() => setShowRequestModal(true)}
              className="bg-amber-500 hover:bg-amber-600 text-white text-xs py-2.5 px-3.5 rounded-full flex items-center gap-1.5 cursor-pointer shadow-sm font-black active:scale-95 transition"
            >
              <Sparkles size={14} /> Request New Service
            </button>
            <button
              onClick={() => setShowAddModal(true)}
              className="btn-primary text-xs py-2.5 px-4 rounded-full flex items-center gap-1.5 cursor-pointer shadow-sm font-black active:scale-95"
            >
              <Plus size={16} /> Add Service
            </button>
          </div>
        </div>

        <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm flex items-center justify-between">
          <div>
            <span className="text-[10px] font-bold text-[#0D5CA8] bg-[#EBF5FF] px-2.5 py-0.5 rounded-full uppercase">
              Portfolio
            </span>
            <h1 className="text-xl font-black text-[#0A2540] mt-1">My Service Offerings</h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Control which customer bookings you accept in Ahmedabad
            </p>
          </div>
          <div className="text-right">
            <span className="text-2xl font-black text-[#0D5CA8]">
              {stats.active_count || 0}
            </span>
            <span className="text-[11px] text-slate-400 block font-medium">Active Services</span>
          </div>
        </div>

      {loading ? (
        <div className="flex flex-col items-center justify-center py-16 gap-3">
          <div className="w-8 h-8 border-3 border-[#0D5CA8] border-t-transparent rounded-full animate-spin"></div>
          <p className="text-xs text-slate-400">Loading your service portfolio...</p>
        </div>
      ) : listedServices.length === 0 ? (
        <div className="bg-white p-8 rounded-3xl border border-slate-200 text-center text-xs text-slate-400">
          You haven't listed any services yet. Click "+ Add Service" to start receiving job dispatches.
        </div>
      ) : (
        <div className="space-y-3">
          {listedServices.map((item) => (
            <div
              key={item.id}
              className={`bg-white rounded-3xl p-5 border transition flex items-center justify-between gap-4 ${
                item.is_active ? 'border-slate-200/90 shadow-sm' : 'border-slate-200 bg-slate-50 opacity-75'
              }`}
            >
              <div>
                <div className="flex items-center gap-2 mb-1">
                  <span className="text-[10px] font-bold text-[#0D5CA8] bg-[#EBF5FF] px-2.5 py-0.5 rounded-full uppercase">
                    {item.service?.category?.name || 'Category'}
                  </span>
                  <span
                    className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${
                      item.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-700'
                    }`}
                  >
                    {item.is_active ? 'Active & Receiving Jobs' : 'Paused'}
                  </span>
                </div>

                <h3 className="font-bold text-base text-[#0A2540]">{item.service?.name}</h3>
                <span className="text-xs font-black text-[#0D5CA8] mt-1 block">
                  Your Rate: ₹{Number(item.custom_price || item.service?.price || 0).toFixed(0)}
                </span>
              </div>

              <div className="flex items-center gap-2">
                <button
                  onClick={() => handleToggle(item.service_id)}
                  className={`p-2.5 rounded-xl border text-xs font-bold transition flex items-center gap-1 cursor-pointer ${
                    item.is_active
                      ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100'
                      : 'bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100'
                  }`}
                  title={item.is_active ? 'Pause Service' : 'Activate Service'}
                >
                  {item.is_active ? <Pause size={14} /> : <Play size={14} />}
                  <span>{item.is_active ? 'Pause' : 'Activate'}</span>
                </button>

                <button
                  onClick={() => handleRemove(item.service_id)}
                  className="p-2.5 rounded-xl text-slate-400 hover:text-red-600 hover:bg-red-50 transition border border-slate-200 cursor-pointer"
                  title="Remove Service"
                >
                  <Trash2 size={14} />
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Custom Service Requests History */}
      {customRequests.length > 0 && (
        <div className="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm space-y-3">
          <div className="flex items-center justify-between">
            <h2 className="text-sm font-black text-[#0A2540]">Custom Service Requests ({customRequests.length})</h2>
            <span className="text-[11px] font-semibold text-slate-400">Admin Approval Queue</span>
          </div>
          <div className="space-y-2.5">
            {customRequests.map((req) => (
              <div key={req.id} className="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 flex items-center justify-between gap-3">
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2">
                    <span className="text-[10px] font-bold text-[#0D5CA8] bg-[#EBF5FF] px-2 py-0.5 rounded-full">
                      {req.category?.name || 'Category'}
                    </span>
                    <span className={`text-[10px] font-black uppercase px-2 py-0.5 rounded-full ${
                      req.status === 'approved'
                        ? 'bg-emerald-100 text-emerald-700'
                        : req.status === 'rejected'
                        ? 'bg-red-100 text-red-700'
                        : 'bg-amber-100 text-amber-800'
                    }`}>
                      {req.status}
                    </span>
                  </div>
                  <div className="font-bold text-sm text-[#0A2540] mt-1">{req.service_name}</div>
                  <div className="text-[11px] text-slate-500">
                    Suggested: ₹{Number(req.suggested_price).toFixed(0)} • {req.duration_minutes} mins
                  </div>
                  {req.admin_notes && (
                    <div className="text-[11px] text-slate-600 mt-1 italic">Note: {req.admin_notes}</div>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Add Service Modal */}
      {showAddModal && (
        <div className="fixed inset-0 z-[1100] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 overscroll-contain">
          <div className="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl">
            <h3 className="text-lg font-black text-[#0A2540] mb-1">List New Service</h3>
            <p className="text-xs text-slate-400 mb-4">Select from available platform catalog</p>

            <form onSubmit={handleAddService} className="space-y-4">
              <div>
                <label className="text-xs font-bold text-slate-700 block mb-1">Select Service</label>
                <select
                  value={selectedServiceId}
                  onChange={(e) => setSelectedServiceId(Number(e.target.value))}
                  className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                  required
                >
                  <option value="">Choose service...</option>
                  {categories.map((cat) => (
                    <optgroup key={cat.id} label={cat.name}>
                      {cat.all_services?.map((svc) => (
                        <option key={svc.id} value={svc.id}>
                          {svc.name} (Base ₹{svc.price})
                        </option>
                      ))}
                    </optgroup>
                  ))}
                </select>
              </div>

              <div>
                <label className="text-xs font-bold text-slate-700 block mb-1">Your Custom Price (₹)</label>
                <input
                  type="number"
                  min="0"
                  value={customPrice}
                  onChange={(e) => setCustomPrice(Number(e.target.value))}
                  placeholder="Leave empty to use base price"
                  className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                />
              </div>

              <div className="flex items-center gap-2 pt-2">
                <button
                  type="button"
                  onClick={() => setShowAddModal(false)}
                  className="flex-1 py-2.5 text-xs font-bold text-slate-500 bg-slate-100 rounded-xl"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="flex-1 btn-primary py-2.5 text-xs font-bold rounded-xl"
                >
                  {submitting ? 'Saving...' : 'Add to Offering'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Request New Custom Service Modal */}
      {showRequestModal && (
        <div className="fixed inset-0 z-[1100] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 overscroll-contain">
          <div className="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl max-h-[88dvh] overflow-y-auto overscroll-contain touch-pan-y">
            <h3 className="text-lg font-black text-[#0A2540] mb-1">Request New Service</h3>
            <p className="text-xs text-slate-400 mb-4">Propose a custom service for Admin review &amp; catalog publishing</p>

            <form onSubmit={handleRequestCustomService} className="space-y-3.5">
              <div>
                <label className="text-xs font-bold text-slate-700 block mb-1">Category *</label>
                <select
                  value={reqCategoryId}
                  onChange={(e) => setReqCategoryId(Number(e.target.value))}
                  className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                  required
                >
                  <option value="">Choose category...</option>
                  {categories.map((cat) => (
                    <option key={cat.id} value={cat.id}>{cat.name}</option>
                  ))}
                </select>
              </div>

              <div>
                <label className="text-xs font-bold text-slate-700 block mb-1">Service Title *</label>
                <input
                  type="text"
                  required
                  value={reqServiceName}
                  onChange={(e) => setReqServiceName(e.target.value)}
                  placeholder="e.g. Chimney Deep Degreasing"
                  className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                />
              </div>

              <div className="grid grid-cols-2 gap-2.5">
                <div>
                  <label className="text-xs font-bold text-slate-700 block mb-1">Suggested Price (₹) *</label>
                  <input
                    type="number"
                    min="50"
                    required
                    value={reqPrice}
                    onChange={(e) => setReqPrice(e.target.value)}
                    placeholder="599"
                    className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                  />
                </div>
                <div>
                  <label className="text-xs font-bold text-slate-700 block mb-1">Duration (Mins)</label>
                  <input
                    type="number"
                    min="15"
                    max="480"
                    value={reqDuration}
                    onChange={(e) => setReqDuration(e.target.value)}
                    className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label className="text-xs font-bold text-slate-700 block mb-1">Scope &amp; Details</label>
                <textarea
                  rows={2}
                  value={reqDescription}
                  onChange={(e) => setReqDescription(e.target.value)}
                  placeholder="What is included in this service?"
                  className="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none"
                />
              </div>

              <div className="flex items-center gap-2 pt-2">
                <button
                  type="button"
                  onClick={() => setShowRequestModal(false)}
                  className="flex-1 py-2.5 text-xs font-bold text-slate-500 bg-slate-100 rounded-xl cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submittingReq}
                  className="flex-1 bg-amber-500 hover:bg-amber-600 text-white py-2.5 text-xs font-bold rounded-xl cursor-pointer"
                >
                  {submittingReq ? 'Submitting...' : 'Submit Request'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
      </div>
    </div>
  );
};
