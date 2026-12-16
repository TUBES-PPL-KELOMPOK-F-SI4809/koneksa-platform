import { useState } from "react";
import { Link } from "@inertiajs/react";
import { ChevronDown, ChevronUp, Plus, Receipt } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import ShellLayout from "@/layouts/ShellLayout";
import { dateTime, idr, num, type Paginated } from "@/lib/laravel";

export type SaleItem = {
  id: number;
  product_name_snapshot: string;
  variant_label_snapshot: string;
  unit_snapshot: string;
  quantity: number;
  unit_price: string;
};
export type Sale = {
  id: number;
  invoice_number: string;
  sold_at: string;
  status: string;
  total_amount: string;
  notes: string | null;
  items: SaleItem[];
};

export function SaleRow({ sale, href }: { sale: Sale; href?: string }) {
  const [open, setOpen] = useState(false);
  return (
    <li className="py-3">
      <div className="flex flex-wrap items-center gap-3">
        <div className="min-w-0 flex-1">
          {href ? (
            <Link href={href} className="font-semibold text-ink hover:text-primary">
              {sale.invoice_number}
            </Link>
          ) : (
            <p className="font-semibold text-ink">{sale.invoice_number}</p>
          )}
          <p className="text-xs text-ink-muted">{dateTime(sale.sold_at)}</p>
        </div>
        <StatusBadge tone={sale.status === "recorded" ? "success" : "neutral"}>
          {sale.status === "recorded" ? "Tercatat" : sale.status}
        </StatusBadge>
        <p className="w-32 text-right font-semibold text-ink tabular-nums">{idr(sale.total_amount)}</p>
        <Button variant="ghost" size="sm" onClick={() => setOpen((o) => !o)} aria-expanded={open}>
          Rincian {open ? <ChevronUp /> : <ChevronDown />}
        </Button>
      </div>
      {open ? (
        <div className="mt-3 space-y-1.5 rounded-lg bg-muted/60 p-3 text-sm">
          {sale.notes ? (
            <p className="text-ink-muted">
              <strong className="text-ink">Catatan:</strong> {sale.notes}
            </p>
          ) : null}
          {sale.items.map((it) => (
            <div key={it.id} className="flex justify-between gap-3">
              <span>
                {it.product_name_snapshot} ({it.quantity} {it.unit_snapshot})
              </span>
              <span className="tabular-nums">{idr(Number(it.unit_price) * it.quantity)}</span>
            </div>
          ))}
        </div>
      ) : null}
    </li>
  );
}

export default function SalesIndex({ sales }: { sales: Paginated<Sale> }) {
  const create = (
    <Button asChild>
      <Link href="/umkm/sales/create">
        <Plus /> Catat penjualan
      </Link>
    </Button>
  );
  return (
    <ShellLayout title="Riwayat penjualan">
      <PageHeader
        title="Riwayat penjualan"
        description="Telusuri seluruh transaksi penjualan yang telah tercatat."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Riwayat penjualan" }]}
        actions={create}
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Total transaksi tercatat" value={num(sales.total)} icon={Receipt} />
      </div>
      {sales.data.length ? (
        <Card>
          <CardContent>
            <ul className="divide-y divide-hairline">
              {sales.data.map((s) => (
                <SaleRow key={s.id} sale={s} href={`/umkm/sales/${s.id}`} />
              ))}
            </ul>
            <Pagination page={sales} className="mt-4" />
          </CardContent>
        </Card>
      ) : (
        <EmptyState
          icon={Receipt}
          title="Belum ada transaksi penjualan"
          description="Mulai catat transaksi penjualan pertama Anda melalui halaman kasir."
          action={create}
        />
      )}
    </ShellLayout>
  );
}
