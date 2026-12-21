import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft, RefreshCw, Zap, Users, Navigation, MapPin, Shield, CheckCircle2 } from 'lucide-react';
import { apiClient } from '../api/client';

export const AdminFleetMap: React.FC = () => {
  const navigate = useNavigate();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [refreshing, setRefreshing] = useState<boolean>(false);

  // Surge State
  const [surgeActive, setSurgeActive] = useState<boolean>(false);
  const [surgeMultiplier, setSurgeMultiplier] = useState<number>(1.25);
  const [surgeReason, setSurgeReason] = useState<string>('high_demand');
  const [updatingSurge, setUpdatingSurge] = useState<boolean>(false);
  const [surgeSuccess, setSurgeSuccess] = useState<string | null>(null);

  const fetchFleetData = async () => {
    try {
      const res = await apiClient.get('/admin/fleet/live-map');
      setData(res.data);
      if (res.data?.surge) {
        setSurgeActive(Boolean(res.data.surge.is_active));
        setSurgeMultiplier(Number(res.data.surge.multiplier) || 1.25);
        setSurgeReason(res.data.surge.reason || 'high_demand');
      }
    } catch (err) {
      console.error('Failed to load fleet map', err);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  useEffect(() => {
    fetchFleetData();
    const interval = setInterval(fetchFleetData, 8000);
    return () => clearInterval(interval);
  }, []);

  const handleUpdateSurge = async () => {
    setUpdatingSurge(true);
    setSurgeSuccess(null);
    try {
      const res = await apiClient.post('/admin/surge/update', {
        is_active: surgeActive,
        multiplier: surgeMultiplier,
        reason: surgeReason,
        surge_label: surgeReason === 'heavy_rain' ? '🌧️ Monsoon Surge' : '⚡ High Demand Surge',
      });
      setSurgeSuccess(res.data.message || 'Surge settings updated.');
      await fetchFleetData();
      setTimeout(() => setSurgeSuccess(null), 3000);
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to update surge.');
    } finally {
      setUpdatingSurge(false);
    }
  };

  return (
    <div
      className="w-full max-w-md mx-auto px-4 pb-28 pt-safe-screen"
      style={{ paddingTop: 'calc(env(safe-area-inset-top, 36px) + 14px)' }}
    >
      {/* Top Header */}
      <div className="flex items-center justify-between mb-4">
        <button
          onClick={() => navigate(-1)}
          className="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-700 cursor-pointer border-none"
        >
          <ArrowLeft size={18} />
        </button>
        <h1 className="text-base font-extrabold text-[#0A2540] m-0 text-center flex-1">
          Live Fleet &amp; Surge Dispatch
        </h1>
        <button
          onClick={() => {
            setRefreshing(true);
            fetchFleetData();
          }}
          disabled={refreshing}
          className="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-700 cursor-pointer border-none"
        >
          <RefreshCw size={16} className={refreshing ? 'animate-spin' : ''} />
        </button>
      </div>

      {loading ? (
        <div className="py-16 text-center text-slate-400 text-xs">Loading fleet telematics...</div>
      ) : (
        <div className="space-y-4">
          {/* Quick Metrics Bar */}
          <div className="grid grid-cols-3 gap-2">
            <div className="bg-white p-3 rounded-2xl border border-slate-200/90 shadow-sm text-center">
              <div className="text-[10px] font-bold text-slate-400">Total Partners</div>
              <div className="text-lg font-black text-[#0A2540] mt-0.5">
                {data?.partners_total || 0}
              </div>
            </div>

            <div className="bg-white p-3 rounded-2xl border border-slate-200/90 shadow-sm text-center">
              <div className="text-[10px] font-bold text-slate-400">Online &amp; Active</div>
              <div className="text-lg font-black text-emerald-600 mt-0.5 flex items-center justify-center gap-1">
                <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                {data?.partners_online || 0}
              </div>
            </div>

            <div className="bg-white p-3 rounded-2xl border border-slate-200/90 shadow-sm text-center">
              <div className="text-[10px] font-bold text-slate-400">In-Transit Jobs</div>
              <div className="text-lg font-black text-[#0D5CA8] mt-0.5">
                {data?.active_jobs_count || 0}
              </div>
            </div>
          </div>

          {/* Dynamic Surge Pricing Card */}
          <div className="bg-white rounded-3xl p-4 border border-slate-200/90 shadow-sm space-y-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm">
                  ⚡
                </div>
                <div>
                  <h3 className="text-xs font-black text-[#0A2540] m-0">Dynamic Surge Pricing</h3>
                  <p className="text-[10.5px] text-slate-400 m-0">Peak hours / monsoon automated pricing</p>
                </div>
              </div>

              <label className="relative inline-flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  checked={surgeActive}
                  onChange={(e) => setSurgeActive(e.target.checked)}
                  className="sr-only peer"
                />
                <div className="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500" />
              </label>
            </div>

            {surgeActive && (
              <div className="bg-amber-50 p-3 rounded-2xl border border-amber-200/80 space-y-3">
                <div className="flex items-center justify-between text-xs">
                  <span className="font-bold text-amber-900">Surge Multiplier:</span>
                  <span className="font-black text-amber-700 text-sm">{surgeMultiplier.toFixed(2)}x</span>
                </div>

                <div className="flex gap-2">
                  {[1.15, 1.25, 1.35, 1.5].map((mult) => (
                    <button
                      key={mult}
                      type="button"
                      onClick={() => setSurgeMultiplier(mult)}
                      className={`flex-1 py-1.5 rounded-xl font-bold text-xs border cursor-pointer ${
                        surgeMultiplier === mult
                          ? 'bg-amber-500 text-white border-amber-600'
                          : 'bg-white text-slate-700 border-amber-200'
                      }`}
                    >
                      {mult}x
                    </button>
                  ))}
                </div>

                <div className="flex gap-2">
                  <select
                    value={surgeReason}
                    onChange={(e) => setSurgeReason(e.target.value)}
                    className="flex-1 text-xs font-semibold p-2 rounded-xl bg-white border border-amber-200 text-slate-800"
                  >
                    <option value="high_demand">High Customer Demand</option>
                    <option value="heavy_rain">Monsoon / Heavy Rain</option>
                    <option value="peak_hours">Peak Evening Hours</option>
                  </select>
                </div>
              </div>
            )}

            {surgeSuccess && (
              <div className="text-[11px] font-bold text-emerald-700 bg-emerald-50 p-2 rounded-xl">
                ✓ {surgeSuccess}
              </div>
            )}

            <button
              type="button"
              onClick={handleUpdateSurge}
              disabled={updatingSurge}
              className="w-full py-2.5 bg-[#0A2540] hover:bg-slate-800 text-white font-extrabold text-xs rounded-xl shadow cursor-pointer border-none"
            >
              {updatingSurge ? 'Saving...' : 'Apply Surge Settings to Live Dispatch'}
            </button>
          </div>

          {/* Active Partners List */}
          <div className="space-y-3">
            <h3 className="text-xs font-black uppercase tracking-wider text-slate-400">
              Online Technicians ({data?.partners?.filter((p: any) => p.is_online).length || 0})
            </h3>

            {data?.partners
              ?.filter((p: any) => p.is_online)
              .map((partner: any) => (
                <div
                  key={partner.id}
                  className="bg-white rounded-2xl p-3 border border-slate-200/90 shadow-sm flex items-center justify-between gap-3"
                >
                  <div className="flex items-center gap-3">
                    <div className="relative">
                      <img
                        src={partner.avatar || '/images/app/rakesh_avatar.png'}
                        alt={partner.name}
                        className="w-10 h-10 rounded-full object-cover border border-slate-200"
                      />
                      <span className="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-500 border-2 border-white" />
                    </div>
                    <div>
                      <h4 className="text-xs font-black text-[#0A2540] m-0">{partner.name}</h4>
                      <p className="text-[11px] text-slate-400 m-0">
                        {partner.category || 'Home Services'} • Lat: {partner.current_lat.toFixed(3)}, Lng: {partner.current_lng.toFixed(3)}
                      </p>
                    </div>
                  </div>

                  <a
                    href={`tel:${partner.phone}`}
                    className="w-8 h-8 rounded-full bg-blue-50 text-[#0D5CA8] flex items-center justify-center no-underline text-xs"
                  >
                    📞
                  </a>
                </div>
              ))}
          </div>

          {/* Active Jobs List */}
          <div className="space-y-3">
            <h3 className="text-xs font-black uppercase tracking-wider text-slate-400">
              Active Orders In Transit ({data?.active_jobs?.length || 0})
            </h3>

            {data?.active_jobs?.length === 0 ? (
              <div className="bg-white rounded-2xl p-6 text-center text-slate-400 text-xs">
                No orders currently in transit.
              </div>
            ) : (
              data?.active_jobs?.map((job: any) => (
                <div
                  key={job.id}
                  className="bg-white rounded-2xl p-3.5 border border-slate-200/90 shadow-sm space-y-2"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-mono font-bold text-[#0D5CA8] bg-blue-50 px-2 py-0.5 rounded-full">
                      #{job.booking_number}
                    </span>
                    <span className="text-[10px] font-black uppercase text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">
                      {job.status}
                    </span>
                  </div>

                  <div className="text-xs font-black text-[#0A2540]">{job.service_name}</div>

                  <div className="flex items-center justify-between text-[11px] text-slate-500 border-t border-slate-100 pt-1.5">
                    <span>Cust: {job.customer_name}</span>
                    <span>Tech: {job.technician_name}</span>
                    <span className="font-bold text-[#0D5CA8]">ETA: {job.eta_minutes}m</span>
                  </div>
                </div>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  );
};

export default AdminFleetMap;
