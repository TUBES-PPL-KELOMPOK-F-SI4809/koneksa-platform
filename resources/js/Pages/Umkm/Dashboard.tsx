import { Link } from "@inertiajs/react";
import { AlertTriangle, ArrowRight, Boxes, CircleSlash, Crown, Plus, Wallet } from "lucide-react";
import { TrendChart } from "@/components/koneksa/charts";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatCard } from "@/components/koneksa/StatCard";
import { StockBadge } from "@/components/koneksa/StockBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import ShellLayout from "@/layouts/ShellLayout";
import { idr, num, variantLabel } from "@/lib/laravel";

type Props = {
  counts: { active: number; low: number; out: number };
  financials: { totalRevenue: number; totalSalesCount: number };
  salesTrend: { day: string; date: string; amount: number; count: number }[];
  lowStockVariants: { id: number; variant_key: string; stock_quantity: number; product: { name: string } | null }[];
  hasBusiness: boolean;
  pendingVipInvitationsCount: number;
};

/** Ringkasan operasional usaha (FR-08): omzet, tren 7 hari, dan peringatan stok. */
export default function UmkmDashboard({ counts, financials, salesTrend, lowStockVariants, pendingVipInvitationsCount }: Props) {
  return (
    <ShellLayout title="Ringkasan usaha">
      <PageHeader
        title="Ringkasan usaha"
        description="Omzet, tren penjualan, dan status persediaan usaha Anda."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Ringkasan usaha" }]}
        actions={
          <>
            <Button variant="outline" asChild>
              <Link href="/umkm/inventory">Persediaan</Link>
            </Button>
            <Button asChild>
              <Link href="/umkm/sales/create">
                <Plus /> Catat penjualan
              </Link>
            </Button>
          </>
        }
      />
      {pendingVipInvitationsCount > 0 ? (
        <div role="status" className="mb-6 flex flex-wrap items-center gap-4 rounded-xl bg-lightwarning p-4">
          <Crown className="size-6 text-warning-emphasis" aria-hidden="true" />
          <div className="min-w-0 flex-1">
            <p className="font-semibold text-ink">
              Anda punya {pendingVipInvitationsCount} undangan khusus (VIP) program Pemda.
            </p>
            <p className="text-sm text-ink-muted">Konfirmasi kehadiran sebelum kuota kegiatan penuh.</p>
          </div>
          <Button size="sm" variant="outline" asChild>
            <Link href="/my-invitations">
              Lihat undangan <ArrowRight />
            </Link>
          </Button>
        </div>
      ) : null}
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label="Omzet tercatat"
          value={idr(financials.totalRevenue)}
          hint={`${num(financials.totalSalesCount)} transaksi`}
          icon={Wallet}
        />
        <StatCard label="Varian produk aktif" value={num(counts.active)} icon={Boxes} tone="secondary" />
        <StatCard label="Stok menipis" value={num(counts.low)} icon={AlertTriangle} tone="warning" />
        <StatCard label="Stok habis" value={num(counts.out)} icon={CircleSlash} tone="error" />
      </div>
      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <Card>
          <CardHeader className="flex-row items-center justify-between">
            <CardTitle>Tren penjualan 7 hari</CardTitle>
            <Button variant="link" asChild>
              <Link href="/umkm/sales/report">Laporan & CSV</Link>
            </Button>
          </CardHeader>
          <CardContent>
            <TrendChart
              data={salesTrend.map((t) => ({ label: `${t.day} ${t.date}`, value: t.amount }))}
              seriesLabel="Omzet"
              format={idr}
            />
          </CardContent>
        </Card>
        <Card>
          <CardHeader className="flex-row items-center justify-between">
            <CardTitle>Peringatan stok</CardTitle>
            <Button variant="link" asChild>
              <Link href="/umkm/inventory">Restock</Link>
            </Button>
          </CardHeader>
          <CardContent>
            {lowStockVariants.length ? (
              <ul className="divide-y divide-hairline">
                {lowStockVariants.map((v) => (
                  <li key={v.id} className="flex items-center gap-3 py-3">
                    <div className="min-w-0 flex-1">
                      <p className="truncate font-medium text-ink">{v.product?.name}</p>
                      <p className="text-xs text-ink-muted">
                        {variantLabel(v)} · sisa {v.stock_quantity}
                      </p>
                    </div>
                    <StockBadge status={v.stock_quantity <= 0 ? "out" : "low"} />
                  </li>
                ))}
              </ul>
            ) : (
              <EmptyState title="Semua stok aman" description="Belum ada varian dengan stok rendah atau habis." />
            )}
          </CardContent>
        </Card>
      </div>
    </ShellLayout>
  );
}
