import { useState, type FormEvent } from "react";
import { Link, router } from "@inertiajs/react";
import { Download, Package, Plus, Receipt, Wallet } from "lucide-react";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import ShellLayout from "@/layouts/ShellLayout";
import { idr, num, type Paginated } from "@/lib/laravel";
import { SaleRow, type Sale } from "./Index";

type Props = {
  sales: Paginated<Sale>;
  summary: { totalRevenue: number; totalSalesCount: number; totalItemsSold: number };
  filters: { start_date: string; end_date: string };
};

export default function SalesReport({ sales, summary, filters }: Props) {
  const [start, setStart] = useState(filters.start_date ?? "");
  const [end, setEnd] = useState(filters.end_date ?? "");
  const apply = (e?: FormEvent) => {
    e?.preventDefault();
    router.get("/umkm/sales/report", { start_date: start, end_date: end }, { preserveState: true, preserveScroll: true });
  };
  const reset = () => {
    setStart("");
    setEnd("");
    router.get("/umkm/sales/report", {}, { preserveState: true, preserveScroll: true });
  };
  const exportHref = `/umkm/sales/report/export?${new URLSearchParams({
    start_date: start || filters.start_date,
    end_date: end || filters.end_date,
  }).toString()}`;

  return (
    <ShellLayout title="Rekap & ekspor penjualan">
      <PageHeader
        title="Rekap & ekspor penjualan"
        description="Analisis riwayat penjualan berdasarkan periode dan unduh laporan CSV."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Rekap penjualan" }]}
        actions={
          <>
            <Button variant="outline" asChild>
              <a href={exportHref}>
                <Download /> Ekspor CSV
              </a>
            </Button>
            <Button asChild>
              <Link href="/umkm/sales/create">
                <Plus /> Catat penjualan
              </Link>
            </Button>
          </>
        }
      />
      <Card className="mb-6">
        <CardContent>
          <form onSubmit={apply} className="grid items-end gap-4 sm:grid-cols-[1fr_1fr_auto]">
            <Field id="start-date" label="Dari tanggal">
              <Input id="start-date" type="date" value={start} onChange={(e) => setStart(e.target.value)} />
            </Field>
            <Field id="end-date" label="Sampai tanggal">
              <Input id="end-date" type="date" value={end} onChange={(e) => setEnd(e.target.value)} />
            </Field>
            <div className="flex gap-2">
              <Button type="submit">Terapkan</Button>
              <Button type="button" variant="outline" onClick={reset}>
                Reset
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Omzet periode ini" value={idr(summary.totalRevenue)} icon={Wallet} />
        <StatCard label="Jumlah transaksi" value={num(summary.totalSalesCount)} icon={Receipt} tone="secondary" />
        <StatCard label="Total item terjual" value={num(summary.totalItemsSold)} icon={Package} tone="success" />
      </div>
      <Card>
        <CardHeader className="flex-row items-center justify-between">
          <div>
            <CardTitle>Transaksi periode ini</CardTitle>
            <p className="text-sm text-ink-muted">
              {filters.start_date} s.d. {filters.end_date}
            </p>
          </div>
          <StatusBadge tone="primary">{num(sales.total)} transaksi</StatusBadge>
        </CardHeader>
        <CardContent>
          {sales.data.length ? (
            <ul className="divide-y divide-hairline">
              {sales.data.map((s) => (
                <SaleRow key={s.id} sale={s} href={`/umkm/sales/${s.id}`} />
              ))}
            </ul>
          ) : (
            <p className="py-6 text-center text-sm text-ink-muted">Tidak ada transaksi pada rentang tanggal ini.</p>
          )}
          <Pagination page={sales} className="mt-4" />
        </CardContent>
      </Card>
    </ShellLayout>
  );
}
