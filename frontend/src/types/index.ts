export interface MembershipPlan {
  id: number;
  name: string;
  slug: string;
  badge?: string;
  price: string | number;
  duration_days: number;
  discount_percentage: number;
  description?: string;
  features?: string[] | string;
  perks?: string[] | string;
  badge_text?: string;
  is_active: boolean;
}

export interface User {
  id: number;
  name: string;
  email: string;
  phone: string;
  role: 'customer' | 'provider' | 'admin';
  avatar?: string;
  is_active: boolean;
  kyc_status?: 'pending' | 'approved' | 'rejected';
  skills?: string[];
  hourly_rate?: string | number;
  address?: string;
  city?: string;
  state?: string;
  pincode?: string;
  wallet_balance: string | number;
  is_approved?: boolean;
  date_of_birth?: string;
  pan_number?: string;
  aadhaar_number?: string;
  business_name?: string;
  experience_years?: number;
  primary_category_id?: number;
  business_registration_document?: string;
  business_address?: string;
  business_city?: string;
  business_timings?: string;
  business_working_days?: string;
  experience_certificate_path?: string;
  enrolled_in_training?: boolean;
  training_course_name?: string;
  kyc_rejection_reason?: string;
  partner_onboarding_step?: number;
  membership_plan_id?: number;
  membership_expires_at?: string;
  membership_plan?: MembershipPlan;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  icon?: string;
  image?: string;
  description?: string;
  services_count?: number;
  is_active: boolean;
  supports_subscription?: boolean;
  all_services?: Service[];
}

export interface Service {
  id: number;
  category_id: number;
  name: string;
  slug: string;
  description: string;
  price: string | number;
  discounted_price?: string | number;
  duration_minutes: number;
  icon?: string;
  image?: string;
  is_popular: boolean;
  is_active: boolean;
  category?: Category;
  supports_subscription?: boolean;
  subscription_frequencies?: ('weekly' | 'biweekly' | 'monthly' | 'custom')[];
  weekly_discount_percentage?: number;
  biweekly_discount_percentage?: number;
  monthly_discount_percentage?: number;
}

export interface BookingStatusLog {
  id: number;
  booking_id: number;
  from_status?: string;
  to_status: string;
  changed_by?: number;
  notes?: string;
  created_at: string;
  user?: User;
}

export interface Review {
  id: number;
  booking_id: number;
  customer_id: number;
  provider_id?: number;
  rating: number;
  comment?: string;
  created_at: string;
  customer?: User;
  provider?: User;
}

export interface BookingOffer {
  id: number;
  booking_id: number;
  provider_id: number;
  status: 'pending' | 'accepted' | 'rejected' | 'expired';
  sent_at: string;
  expires_at: string;
  responded_at?: string;
  booking?: Booking;
}

export interface BookingItem {
  id: number;
  booking_id: number;
  service_id: number;
  quantity: number;
  unit_price: string | number;
  subtotal: string | number;
  variant_name?: string;
  notes?: string;
  service?: Service;
}

export interface BookingAddon {
  id: number;
  booking_id: number;
  rate_card_id?: number;
  title: string;
  type: 'spare_part' | 'extra_labour' | 'inspection_fee' | 'consumable';
  amount: string | number;
  status: 'pending_approval' | 'approved' | 'rejected';
  payment_status: 'unpaid' | 'paid_online' | 'cash_on_completion';
  requested_by: number;
  actioned_by?: number;
  actioned_at?: string;
  rejection_reason?: string;
  notes?: string;
  requester?: User;
  actioner?: User;
}

export interface RateCard {
  id: number;
  category_id?: number;
  service_id?: number;
  item_name: string;
  item_code?: string;
  type: string;
  price: string | number;
  unit?: string;
  description?: string;
  is_active: boolean;
}

export interface Booking {
  id: number;
  booking_number: string;
  customer_id: number;
  provider_id?: number;
  service_id: number;
  status: 'pending' | 'offer_sent' | 'accepted' | 'on_the_way' | 'in_progress' | 'completed' | 'cancelled' | 'refunded';
  scheduled_at: string;
  time_slot?: string;
  address: string;
  house_flat_no?: string;
  landmark?: string;
  address_label?: string;
  city: string;
  state: string;
  pincode: string;
  latitude?: number;
  longitude?: number;
  technician_lat?: number;
  technician_lng?: number;
  eta_minutes?: number;
  distance_km?: number;
  service_subscription_id?: number;
  visit_sequence?: number;
  service_subscription?: ServiceSubscription;
  distance_travelled_km?: number;
  notes?: string;
  service_amount: string | number;
  discount_amount: string | number;
  tax_amount?: string | number;
  total_amount: string | number;
  payment_mode: 'cash' | 'wallet' | 'online';
  payment_status: 'pending' | 'paid' | 'successful' | 'refunded';
  start_otp?: string;
  started_at?: string;
  completed_at?: string;
  cancelled_at?: string;
  cancellation_reason?: string;
  created_at: string;
  before_photos?: string[];
  after_photos?: string[];
  service?: Service;
  provider?: User;
  customer?: User;
  status_logs?: BookingStatusLog[];
  review?: Review;
  items?: BookingItem[];
  addons?: BookingAddon[];
  warranty_expires_at?: string;
  warranty_status?: 'active' | 'claimed' | 'expired' | 'not_applicable';
  parent_booking_id?: number;
  is_revisit?: boolean;
  revisit_reason?: string;
  coupon_id?: number;
  coupon_code?: string;
}

export interface ServiceSubscription {
  id: number;
  subscription_number: string;
  customer_id: number;
  provider_id?: number;
  service_id: number;
  frequency: 'weekly' | 'biweekly' | 'monthly' | 'custom';
  custom_days?: string[];
  time_slot: string;
  starts_at: string;
  ends_at?: string;
  next_visit_date?: string;
  price_per_visit: string | number;
  discount_percentage: number;
  total_visits_planned: number;
  total_visits_completed: number;
  total_amount: string | number;
  address: string;
  house_flat_no?: string;
  landmark?: string;
  address_label?: string;
  city: string;
  state: string;
  pincode: string;
  latitude?: number;
  longitude?: number;
  notes?: string;
  status: 'active' | 'paused' | 'cancelled' | 'completed';
  payment_mode: 'wallet' | 'online' | 'cash';
  payment_status: 'paid' | 'pending';
  customer?: User;
  provider?: User;
  service?: Service;
  bookings?: Booking[];
  created_at: string;
}

export interface Coupon {
  id: number;
  code: string;
  title: string;
  description?: string;
  discount_type: 'fixed' | 'percentage';
  discount_value: number | string;
  min_order_value: number | string;
  max_discount?: number | string;
  expires_at?: string;
  is_active: boolean;
}

export interface ReferralReward {
  id: number;
  referrer_id: number;
  referee_id: number;
  booking_id?: number;
  referrer_amount: number | string;
  referee_amount: number | string;
  status: 'pending' | 'credited' | 'cancelled';
  credited_at?: string;
  notes?: string;
  referee?: { id: number; name: string; created_at: string };
}

export interface NotificationItem {
  id: number;
  user_id: number;
  title: string;
  message: string;
  action_url?: string;
  icon?: string;
  read_at?: string;
  created_at: string;
}

export interface WalletTransaction {
  id: number;
  amount: string | number;
  type: 'credit' | 'debit';
  balance_after: string | number;
  description: string;
  reference_type?: string;
  reference_id?: string;
  created_at: string;
}

export interface ProviderServiceItem {
  id: number;
  provider_id: number;
  service_id: number;
  custom_price: string | number;
  experience_years: number;
  notes?: string;
  is_active: boolean;
  service?: Service;
}
