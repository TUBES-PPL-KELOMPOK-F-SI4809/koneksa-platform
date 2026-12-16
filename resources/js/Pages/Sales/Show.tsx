import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import ShellLayout from "@/layouts/ShellLayout";
import { dateTime, idr, num } from "@/lib/laravel";
import type { Sale } from "./Index";

export default function SaleShow({ sale }: { sale: Sale }) {
  return (
    <ShellLayout title={`Penjualan ${sale.invoice_number}`}>
      <PageHeader
        title={sale.invoice_number}
        description={dateTime(sale.sold_at)}
        crumbs={[
          { label: "Dashboard", href: "/app" },
          { label: "Riwayat penjualan", href: "/umkm/sales" },
          { label: sale.invoice_number },
        ]}
        actions={
          <Button variant="outline" asChild>
            <Link href="/umkm/sales">
              <ArrowLeft /> Kembali
            </Link>
          </Button>
        }
      />
      <Card>
        <CardContent className="space-y-4">
          <div className="flex items-center justify-between gap-3">
            <StatusBadge tone={sale.status === "recorded" ? "success" : "neutral"}>
              {sale.status === "recorded" ? "Tercatat" : sale.status}
            </StatusBadge>
            {sale.notes ? <p className="text-sm text-ink-muted">{sale.notes}</p> : null}
          </div>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Produk</TableHead>
                <TableHead>Varian</TableHead>
                <TableHead className="text-right">Qty</TableHead>
                <TableHead className="text-right">Harga satuan</TableHead>
                <TableHead className="text-right">Subtotal</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {sale.items.map((it) => (
                <TableRow key={it.id}>
                  <TableCell className="font-medium">{it.product_name_snapshot}</TableCell>
                  <TableCell>{it.variant_label_snapshot === "default" ? "Varian standar" : it.variant_label_snapshot}</TableCell>
                  <TableCell className="text-right tabular-nums">
                    {num(it.quantity)} {it.unit_snapshot}
                  </TableCell>
                  <TableCell className="text-right tabular-nums">{idr(it.unit_price)}</TableCell>
                  <TableCell className="text-right tabular-nums">{idr(Number(it.unit_price) * it.quantity)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
          <div className="flex items-center justify-between border-t border-hairline pt-4">
            <span className="text-sm font-semibold text-ink-muted">Total penjualan</span>
            <span className="text-xl font-bold text-ink tabular-nums">{idr(sale.total_amount)}</span>
          </div>
        </CardContent>
      </Card>
    </ShellLayout>
  );
}
