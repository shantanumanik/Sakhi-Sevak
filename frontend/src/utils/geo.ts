import { Geolocation } from '@capacitor/geolocation';

export interface GeoLocationResult {
  latitude: number;
  longitude: number;
  accuracy?: number;
}

export interface ReverseGeocodeResult {
  displayName: string;
  road?: string;
  suburb?: string;
  city?: string;
  state?: string;
  pincode?: string;
}

/**
 * Get current device GPS coordinates using Capacitor Geolocation with HTML5 fallback.
 */
export async function getCurrentCoordinates(): Promise<GeoLocationResult> {
  try {
    // Attempt Capacitor native geolocation first (handles Android/iOS runtime permissions)
    const position = await Geolocation.getCurrentPosition({
      enableHighAccuracy: true,
      timeout: 10000,
    });

    return {
      latitude: position.coords.latitude,
      longitude: position.coords.longitude,
      accuracy: position.coords.accuracy,
    };
  } catch (nativeErr) {
    // Fallback to web browser navigator.geolocation
    return new Promise((resolve, reject) => {
      if (!navigator.geolocation) {
        reject(new Error('Geolocation is not supported by your device or browser.'));
        return;
      }

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          resolve({
            latitude: pos.coords.latitude,
            longitude: pos.coords.longitude,
            accuracy: pos.coords.accuracy,
          });
        },
        (err) => reject(new Error(err.message || 'Unable to retrieve location.')),
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
      );
    });
  }
}

/**
 * Free Reverse Geocode using OpenStreetMap Nominatim API (No API key / zero cost).
 */
export async function reverseGeocode(lat: number, lon: number): Promise<ReverseGeocodeResult> {
  try {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}&zoom=18&addressdetails=1`;
    const response = await fetch(url, {
      headers: {
        'Accept': 'application/json',
        'User-Agent': 'AajivikaApp/1.0',
      },
    });

    if (!response.ok) {
      throw new Error(`Reverse geocode failed with HTTP ${response.status}`);
    }

    const data = await response.json();
    const addr = data.address || {};

    const road = addr.road || addr.pedestrian || addr.suburb || '';
    const suburb = addr.suburb || addr.neighbourhood || addr.residential || '';
    const city = addr.city || addr.town || addr.village || addr.county || 'Ahmedabad';
    const state = addr.state || 'Gujarat';
    const pincode = addr.postcode || '';

    return {
      displayName: data.display_name || `${lat.toFixed(4)}, ${lon.toFixed(4)}`,
      road,
      suburb,
      city,
      state,
      pincode,
    };
  } catch (error) {
    console.warn('Nominatim reverse geocode error:', error);
    return {
      displayName: `GPS: ${lat.toFixed(5)}, ${lon.toFixed(5)}`,
    };
  }
}
