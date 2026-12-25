export type Role = 'admin' | 'hostess' | 'cashier' | 'kitchen'

export interface BranchSummary {
  id: number
  name: string
  code: string
  is_default?: boolean
  is_active?: boolean
}

export interface Branch {
  id: number
  name: string
  code: string
  address: string | null
  contact_phone: string | null
  tin: string | null
  vat_enabled: boolean
  service_charge_rate: number
  receipt_footer: string | null
  is_active: boolean
  is_default: boolean
  tables_count?: number
  users_count?: number
  orders_count?: number
  created_at?: string
  updated_at?: string
}

export interface ActiveSession {
  id: number
  name: string
  abilities: string[]
  is_current: boolean
  last_used_at: string | null
  expires_at: string | null
  created_at: string | null
}

export interface User {
  id: number
  name: string
  email: string
  role: Role
  is_owner?: boolean
  is_active: boolean
  must_change_password: boolean
  branch_id?: number | null
  branch?: BranchSummary | null
  created_by?: number | null
  created_at?: string
}

export interface Category {
  id: number
  name: string
  slug?: string
  menu_items_count?: number
}

export type DishArtworkKind = 'bowl' | 'plate' | 'glass' | 'dessert'

export interface MenuItem {
  id: number
  category_id: number
  name: string
  description?: string
  price: number
  is_available: boolean
  is_popular?: boolean
  daily_stock?: number | null
  default_daily_stock?: number | null
  low_stock_threshold?: number
  image?: string
  artwork?: DishArtworkKind
}

export type TableStatus = 'available' | 'occupied'

export interface DiningTable {
  id: number
  branch_id?: number | null
  branch?: BranchSummary | null
  table_number: string
  capacity: number
  status: TableStatus
  active_order_id?: number | null
  active_order_ref?: string | null
}

export type OrderStatus = 'pending' | 'preparing' | 'ready' | 'served' | 'paid' | 'cancelled'
export type PaymentStatus = 'unpaid' | 'paid'
export type PaymentMethod = 'cash' | 'gcash' | 'card'
export type OrderType = 'dine_in' | 'takeout'
export type DiscountType = 'none' | 'senior' | 'pwd' | 'promo'

export interface PaymentEntry {
  id?: number
  order_id?: number
  type: 'charge' | 'refund'
  payment_method: PaymentMethod
  amount: number
  tendered_amount: number
  change_amount: number
  reference_no?: string | null
  notes?: string | null
  processed_by?: number | null
  processed_by_user?: { id: number; name: string; role: Role } | null
  paid_at: string
}

export interface OrderPaymentsSummary {
  order_id: number
  order_ref: string
  order_total: number
  charged_total: number
  refunded_total: number
  net_paid: number
  payments: PaymentEntry[]
}

export interface OrderStatusLog {
  id: number
  order_id: number
  from_status: string | null
  to_status: string
  changed_by?: number | null
  changed_by_user?: { id: number; name: string; role: Role } | null
  notes?: string | null
  changed_at: string
}

export interface OrderLogsResponse {
  order_id: number
  order_ref: string
  metrics: {
    kitchen_wait_seconds: number | null
    prep_seconds: number | null
    total_cycle_seconds: number | null
  }
  logs: OrderStatusLog[]
}

export interface OrderItem {
  id?: number
  client_key?: string
  order_id?: number
  menu_item_id: number
  menu_item?: MenuItem
  name: string
  unit_price: number
  quantity: number
  notes?: string
  image?: string
  artwork?: DishArtworkKind
}

export interface Order {
  id: number
  branch_id?: number | null
  branch?: BranchSummary | null
  order_ref: string
  order_type: OrderType
  table_id: number | null
  table?: DiningTable | null
  table_number: string
  customer_name?: string | null
  user_id: number
  server_name: string
  status: OrderStatus
  payment_status?: PaymentStatus
  subtotal: number
  discount_type: DiscountType
  discount_amount: number
  vat_amount: number
  service_charge?: number | null
  total: number
  payment_method?: PaymentMethod | null
  amount_paid?: number | null
  change_amount?: number | null
  payments?: PaymentEntry[]
  cancellation_reason?: string | null
  cancelled_by?: number | null
  cancelled_at?: string | null
  paid_at?: string | null
  created_at: string
  updated_at?: string
  items: OrderItem[]
}

export interface PaymentLegInput {
  payment_method: PaymentMethod
  amount_paid: number
  reference_no?: string | null
  notes?: string | null
}

export interface BranchDashboardMetric {
  branch_id: number
  name: string
  code: string
  is_active: boolean
  today_sales: number
  paid_orders_today: number
  active_orders_count: number
}

export interface DashboardSummary {
  branch_id?: number | null
  date: string
  timezone: string
  today_sales: number
  paid_orders_today: number
  unpaid_orders_count: number
  active_orders_count: number
  orders_by_status: {
    unpaid: number
    pending: number
    preparing: number
    ready: number
    served: number
    paid_today: number
  }
  tables: {
    total: number
    available: number
    occupied: number
  }
  recent_orders: Order[]
  branch_breakdown?: BranchDashboardMetric[]
}

export interface SalesReport {
  branch_id?: number | null
  date: string | null
  start_date: string
  end_date: string
  timezone: string
  summary: {
    subtotal_total?: number
    service_charge_total?: number
    vat_total?: number
    total_sales: number
    discounts_total: number
    refunds_total: number
    cancellation_refunds_total?: number
    order_count: number
    average_order_value: number
    cancelled_orders_count: number
    by_payment_method: {
      cash: { count: number; total: number }
      gcash: { count: number; total: number }
      card: { count: number; total: number }
    }
    by_order_type: {
      dine_in: { count: number; total: number }
      takeout: { count: number; total: number }
    }
  }
  daily_breakdown: {
    date: string
    order_count: number
    total_sales: number
    discounts_total: number
    refunds_total: number
  }[]
  items_sold: {
    menu_item_id: number
    name: string
    quantity_sold: number
    revenue: number
  }[]
  orders: Order[]
}

export type ReceiptPrintMode = 'browser' | 'thermal'

export interface StoreSetting {
  id: number
  restaurant_name: string
  tagline: string | null
  branch_address: string | null
  contact_phone: string | null
  tin: string | null
  receipt_footer: string
  vat_enabled: boolean
  service_charge_rate: number
  receipt_print_mode?: ReceiptPrintMode
  auto_print_receipt?: boolean
  active_branch?: BranchSummary | null
  updated_at?: string
}

export type PromoType = 'percent' | 'fixed'

export interface Promo {
  id: number
  name: string
  discount_type: PromoType
  value: number
  min_order_amount: number
  is_active: boolean
  created_at?: string
  updated_at?: string
}

export interface ShiftCloseoutSummary {
  shift_date: string
  expected_cash: number
  expected_gcash: number
  expected_card: number
  gross_sales: number
  discounts_total: number
  refunds_total: number
  net_sales: number
  order_count: number
}

export interface ShiftCloseout {
  id: number
  branch_id?: number | null
  branch?: BranchSummary | null
  shift_date: string
  closed_by: number
  closed_by_user?: Pick<User, 'id' | 'name' | 'email' | 'role'> | null
  opening_float: number
  expected_cash: number
  actual_cash: number
  cash_variance: number
  expected_gcash: number
  expected_card: number
  gross_sales: number
  discounts_total: number
  refunds_total: number
  net_sales: number
  order_count: number
  notes: string | null
  closed_at: string
}

export interface ShiftCloseoutResponse {
  branch_id?: number | null
  today_summary: ShiftCloseoutSummary
  closeouts: ShiftCloseout[]
}

export interface HourlySalesBucket {
  hour: number
  label: string
  order_count: number
  total_sales: number
}

export interface KitchenSpeedMetrics {
  sample_count: number
  avg_wait_seconds: number
  avg_prep_seconds: number
  avg_total_seconds: number
}

export interface StaffPerformanceRow {
  user_id: number
  name: string
  role: string
  order_count: number
  total_sales: number
  average_bill: number
  discounts_total: number
  cancelled_count: number
  refunds_processed_total: number
}

export interface ReportInsights {
  range: {
    start_date: string
    end_date: string
    timezone: string
  }
  hourly_breakdown: HourlySalesBucket[]
  peak_hour: HourlySalesBucket | null
  kitchen_metrics: KitchenSpeedMetrics
  staff_breakdown: StaffPerformanceRow[]
}

export type AuditEventType = 'refund' | 'cancellation' | 'force_clear'

export interface AuditEvent {
  id: string
  type: AuditEventType
  timestamp: string | null
  order_id: number | null
  order_ref: string | null
  branch_id?: number | null
  branch_name?: string | null
  table_label: string | null
  actor_name: string
  actor_role: string
  amount: number | null
  payment_method: string | null
  reason: string
}

export interface CompletedAuditOrder {
  id: number
  branch_id?: number | null
  branch_name?: string | null
  order_ref: string
  order_type: OrderType
  table_label: string
  customer_name: string | null
  server_name: string
  payment_method: PaymentMethod | null
  item_count: number
  total: number
  paid_at: string | null
  completed_at: string | null
  completed_by_name: string
  completed_by_role: string
}

export interface AuditReport {
  range: {
    start_date: string
    end_date: string
  }
  type: string
  summary: {
    total_events: number
    refund_count: number
    refund_amount: number
    cancellation_count: number
    force_clear_count: number
    completed_orders_count: number
    completed_orders_total: number
  }
  events: AuditEvent[]
  completed_orders: CompletedAuditOrder[]
}
