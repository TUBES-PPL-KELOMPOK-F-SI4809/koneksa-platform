import { StatusBadge } from "@/components/koneksa/StatusBadge";

export type StockStatus = "healthy" | "low" | "out";

export function stockStatus(v: { stock_quantity: number; low_stock_threshold?: number | null }): StockStatus {
  if (v.stock_quantity <= 0) return "out";
  return v.stock_quantity <= (v.low_stock_threshold ?? 0) ? "low" : "healthy";
}

export function StockBadge({ status }: { status: StockStatus }) {
  const map = {
    healthy: { tone: "success", label: "Aman" },
    low: { tone: "warning", label: "Menipis" },
    out: { tone: "error", label: "Habis" },
  } as const;
  return <StatusBadge tone={map[status].tone}>{map[status].label}</StatusBadge>;
}
