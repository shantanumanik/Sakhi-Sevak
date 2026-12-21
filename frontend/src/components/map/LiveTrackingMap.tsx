import React, { useEffect, useRef } from 'react';
import L from 'leaflet';
import { Compass, LocateFixed, Navigation } from 'lucide-react';

interface LiveTrackingMapProps {
  customerLat: number;
  customerLng: number;
  technicianLat: number;
  technicianLng: number;
  routeCoordinates?: [number, number][];
  technicianName?: string;
  customerAddress?: string;
  distanceKm?: number;
  distanceTravelledKm?: number;
  etaMinutes?: number;
  isEnRoute?: boolean;
}

export const LiveTrackingMap: React.FC<LiveTrackingMapProps> = ({
  customerLat,
  customerLng,
  technicianLat,
  technicianLng,
  routeCoordinates = [],
  technicianName = 'Technician',
  customerAddress = 'Service Destination',
  distanceKm,
  distanceTravelledKm,
  etaMinutes,
  isEnRoute = true,
}) => {
  const mapContainerRef = useRef<HTMLDivElement>(null);
  const mapInstanceRef = useRef<L.Map | null>(null);
  const techMarkerRef = useRef<L.Marker | null>(null);
  const custMarkerRef = useRef<L.Marker | null>(null);
  const routePolylineRef = useRef<L.Polyline | null>(null);
  const breadcrumbPolylineRef = useRef<L.Polyline | null>(null);

  // Initialize Map
  useEffect(() => {
    if (!mapContainerRef.current || mapInstanceRef.current) return;

    // Default center between customer and technician
    const centerLat = (customerLat + technicianLat) / 2 || 23.0225;
    const centerLng = (customerLng + technicianLng) / 2 || 72.5714;

    const map = L.map(mapContainerRef.current, {
      center: [centerLat, centerLng],
      zoom: 14,
      zoomControl: false,
      attributionControl: false,
    });

    // 100% Free Standard OpenStreetMap Tiles (Zero API Key, Zero Cost, No Watermarks)
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    mapInstanceRef.current = map;

    return () => {
      map.remove();
      mapInstanceRef.current = null;
    };
  }, []);

  // Update Markers and Polylines on Coordinate Updates
  useEffect(() => {
    const map = mapInstanceRef.current;
    if (!map) return;

    // 1. Customer Marker (Blue Home Pin)
    const customerIcon = L.divIcon({
      className: 'custom-customer-pin',
      html: `
        <div style="position: relative; display: flex; flex-direction: column; align-items: center;">
          <div style="background: #0D5CA8; color: #FFFFFF; width: 34px; height: 34px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(13,92,168,0.4); border: 2.5px solid #FFFFFF;">
            <span style="transform: rotate(45deg); font-size: 14px;">🏠</span>
          </div>
          <div style="background: rgba(10,37,64,0.85); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 6px; white-space: nowrap; margin-top: 4px; box-shadow: 0 2px 6px rgba(0,0,0,0.25);">
            You
          </div>
        </div>
      `,
      iconSize: [36, 50],
      iconAnchor: [18, 44],
    });

    if (!custMarkerRef.current) {
      custMarkerRef.current = L.marker([customerLat, customerLng], { icon: customerIcon })
        .addTo(map)
        .bindPopup(`<b>Service Location</b><br>${customerAddress}`);
    } else {
      custMarkerRef.current.setLatLng([customerLat, customerLng]);
      custMarkerRef.current.setIcon(customerIcon);
    }

    // 2. Technician Marker (Live Moving Pulse + Bike Icon)
    const technicianIcon = L.divIcon({
      className: 'custom-tech-pin',
      html: `
        <div style="position: relative; display: flex; flex-direction: column; align-items: center;">
          <div style="position: relative; width: 38px; height: 38px;">
            <div style="position: absolute; inset: -4px; border-radius: 50%; background: #10B981; opacity: 0.4; animation: ping 1.5s cubic-bezier(0, 0, 0.2, 1) infinite;"></div>
            <div style="position: relative; width: 38px; height: 38px; border-radius: 50%; background: #10B981; border: 3px solid #FFFFFF; box-shadow: 0 4px 12px rgba(16,185,129,0.5); display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-size: 18px;">
              🛵
            </div>
          </div>
          <div style="background: #0A2540; color: #10B981; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 6px; white-space: nowrap; margin-top: 3px; box-shadow: 0 2px 6px rgba(0,0,0,0.25);">
            ${technicianName.split(' ')[0]}
          </div>
        </div>
      `,
      iconSize: [40, 56],
      iconAnchor: [20, 48],
    });

    if (!techMarkerRef.current) {
      techMarkerRef.current = L.marker([technicianLat, technicianLng], { icon: technicianIcon })
        .addTo(map)
        .bindPopup(`<b>${technicianName}</b><br>${isEnRoute ? 'On the way to your location' : 'Assigned Specialist'}`);
    } else {
      techMarkerRef.current.setLatLng([technicianLat, technicianLng]);
      techMarkerRef.current.setIcon(technicianIcon);
    }

    // 3. Historical Breadcrumbs Path Travelled (Solid Emerald Line)
    if (routeCoordinates && routeCoordinates.length > 1) {
      if (!breadcrumbPolylineRef.current) {
        breadcrumbPolylineRef.current = L.polyline(routeCoordinates, {
          color: '#10B981',
          weight: 4,
          opacity: 0.85,
          lineJoin: 'round',
        }).addTo(map);
      } else {
        breadcrumbPolylineRef.current.setLatLngs(routeCoordinates);
      }
    }

    // 4. Connecting Line to Customer (Dashed Navy Line)
    const directLine = [
      [technicianLat, technicianLng] as [number, number],
      [customerLat, customerLng] as [number, number],
    ];

    if (!routePolylineRef.current) {
      routePolylineRef.current = L.polyline(directLine, {
        color: '#0D5CA8',
        weight: 3,
        dashArray: '6, 8',
        opacity: 0.75,
      }).addTo(map);
    } else {
      routePolylineRef.current.setLatLngs(directLine);
    }

    // 5. Fit bounds with padding so both markers fit
    const bounds = L.latLngBounds([
      [customerLat, customerLng],
      [technicianLat, technicianLng],
      ...(routeCoordinates.length > 0 ? routeCoordinates : []),
    ]);

    map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
  }, [customerLat, customerLng, technicianLat, technicianLng, routeCoordinates, technicianName]);

  const handleRecenter = () => {
    if (!mapInstanceRef.current) return;
    const bounds = L.latLngBounds([
      [customerLat, customerLng],
      [technicianLat, technicianLng],
    ]);
    mapInstanceRef.current.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
  };

  return (
    <div className="relative w-full rounded-2xl overflow-hidden border border-slate-200 shadow-sm bg-slate-100">
      {/* Map Canvas */}
      <div ref={mapContainerRef} className="w-full h-[250px] z-0" />

      {/* Recenter Quick Action */}
      <button
        onClick={handleRecenter}
        type="button"
        className="absolute top-3 right-3 z-[400] bg-white/90 hover:bg-white text-[#0A2540] p-2 rounded-xl shadow-md border border-slate-200 transition-all cursor-pointer flex items-center justify-center"
        title="Re-center on Route"
      >
        <LocateFixed size={16} className="text-[#0D5CA8]" />
      </button>

      {/* OpenStreetMap Attribution Badge */}
      <div className="absolute top-3 left-3 z-[400] bg-white/80 backdrop-blur-xs text-[9px] font-semibold text-slate-500 px-2 py-0.5 rounded-md shadow-xs pointer-events-none">
        OpenStreetMap • Live GPS
      </div>

      {/* Live Telematics Floating Bar */}
      {isEnRoute && (
        <div className="absolute bottom-2.5 inset-x-2.5 z-[400] bg-[#0A2540]/95 backdrop-blur-md rounded-xl p-2.5 text-white flex items-center justify-between shadow-xl border border-white/10">
          <div className="flex items-center gap-2.5">
            <div className="relative w-3 h-3 shrink-0">
              <span className="absolute inset-0 rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
              <span className="relative block w-3 h-3 rounded-full bg-emerald-500"></span>
            </div>
            <div>
              <div className="text-xs font-black tracking-wide text-white">
                Arriving in ~{etaMinutes || 5} mins
              </div>
              <div className="text-[10px] text-slate-300 font-medium flex items-center gap-2">
                <span>{distanceKm ? `${distanceKm} km away` : 'Approaching destination'}</span>
                {distanceTravelledKm && distanceTravelledKm > 0 ? (
                  <span className="bg-emerald-500/20 text-emerald-300 px-1.5 py-0.2 rounded font-mono">
                    {distanceTravelledKm} km driven
                  </span>
                ) : null}
              </div>
            </div>
          </div>

          <a
            href={`https://www.google.com/maps/dir/?api=1&destination=${customerLat},${customerLng}`}
            target="_blank"
            rel="noopener noreferrer"
            className="text-[11px] font-bold bg-[#0D5CA8] hover:bg-[#0A4B82] text-white px-2.5 py-1.5 rounded-lg flex items-center gap-1.5 transition no-underline shadow-xs shrink-0"
          >
            <Navigation size={12} /> Google Maps
          </a>
        </div>
      )}
    </div>
  );
};
