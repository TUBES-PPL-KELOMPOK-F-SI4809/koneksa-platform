import { useEffect, useMemo, useRef, useState, type FormEvent } from "react";
import { useForm } from "@inertiajs/react";
import { AlertTriangle, ArrowLeftRight, Boxes, Plus, Search } from "lucide-react";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { StockBadge, stockStatus } from "@/components/koneksa/StockBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import ShellLayout from "@/layouts/ShellLayout";
import { dateTime, num, variantLabel, type Paginated } from "@/lib/laravel";

type Variant = {
  id: number;
  variant_key: string;
  sku: string | null;
  size?: string | null;
  color?: string | null;
  stock_quantity: number;
  low_stock_threshold: number | null;
  product: { id: number; name: string; unit: string } | null;
};
type Movement = {
  id: number;
  movement_type: string;
  quantity_delta: number;
  notes: string | null;
  created_at: string;
  variant: (Variant & { product: Variant["product"] }) | null;
};

const MOVEMENT: Record<string, string> = {
  opening: "Stok awal",
  restock: "Restock",
  sale: "Penjualan",
  sale_reversal: "Pembatalan penjualan",
  adjustment: "Penyesuaian",
};

export default function InventoryIndex({ variants, movements }: { variants: Paginated<Variant>; movements: Paginated<Movement> }) {
  const [q, setQ] = useState("");
  const [selected, setSelected] = useState<Variant | null>(null);
  const search = useRef<HTMLInputElement>(null);
  const form = useForm({ quantity: "", notes: "" });

  const filtered = useMemo(() => {
    const s = q.trim().toLocaleLowerCase("id-ID");
    return variants.data.filter((v) =>
      [v.product?.name, v.variant_key, v.sku, v.size, v.color].some((x) => x?.toLocaleLowerCase("id-ID").includes(s)),
    );
  }, [q, variants.data]);
  const lowCount = variants.data.filter((v) => stockStatus(v) === "low").length;

  // Pintasan "/" memfokuskan pencarian (kecuali saat mengetik di field lain).
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      const t = e.target as HTMLElement | null;
      if (e.key === "/" && !e.ctrlKey && !e.metaKey && !t?.matches("input, textarea, select, [contenteditable='true']")) {
        e.preventDefault();
        search.current?.focus();
      }
    };
    document.addEventListener("keydown", onKey);
    return () => document.removeEventListener("keydown", onKey);
  }, []);

  const close = () => {
    setSelected(null);
    form.reset();
    form.clearErrors();
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (!selected) return;
    form.post(`/umkm/inventory/${selected.id}/restocks?stock_page=${variants.current_page}&history_page=1`, {
      preserveScroll: true,
      onSuccess: close,
    });
  };

  return (
    <ShellLayout title="Persediaan & restock">
      <PageHeader
        title="Persediaan & restock"
        description="Catat barang masuk, perbarui stok, dan telusuri riwayat mutasi persediaan."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Persediaan" }]}
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Total varian terdaftar" value={num(variants.total)} icon={Boxes} />
        <StatCard label="Varian stok menipis" value={num(lowCount)} icon={AlertTriangle} tone="warning" />
        <StatCard label="Mutasi tercatat" value={num(movements.total)} icon={ArrowLeftRight} tone="info" />
      </div>
      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <Card>
          <CardHeader className="gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <CardTitle>Stok per varian</CardTitle>
              <p className="text-sm text-ink-muted">Pilih Tambah stok untuk mencatat barang masuk.</p>
            </div>
            <div className="relative sm:w-64">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                ref={search}
                type="search"
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder="Cari produk atau SKU (/)"
                className="pl-9"
                aria-label="Cari varian"
              />
            </div>
          </CardHeader>
          <CardContent>
            {filtered.length ? (
              <ul className="divide-y divide-hairline">
                {filtered.map((v) => (
                  <li key={v.id} className="flex flex-wrap items-center gap-3 py-3">
                    <div className="min-w-0 flex-1">
                      <p className="font-semibold text-ink">{v.product?.name}</p>
                      <p className="text-xs text-ink-muted">
                        {variantLabel(v)}
                        {v.sku ? ` · ${v.sku}` : ""}
                      </p>
                    </div>
                    <StockBadge status={stockStatus(v)} />
                    <span className="w-24 text-right font-semibold tabular-nums">
                      {num(v.stock_quantity)} {v.product?.unit}
                    </span>
                    <Button id={`restock-${v.id}`} size="sm" onClick={() => setSelected(v)}>
                      <Plus /> Tambah stok
                    </Button>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="py-6 text-center text-sm text-ink-muted">Tidak ada varian yang cocok.</p>
            )}
            <Pagination page={variants} className="mt-4" />
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>Riwayat pergerakan stok</CardTitle>
          </CardHeader>
          <CardContent>
            {movements.data.length ? (
              <ul className="divide-y divide-hairline">
                {movements.data.map((m) => (
                  <li key={m.id} className="flex items-center gap-3 py-3">
                    <div className="min-w-0 flex-1">
                      <p className="truncate text-sm font-medium text-ink">
                        {m.variant?.product?.name ?? "Produk"} · {m.variant ? variantLabel(m.variant) : ""}
                      </p>
                      <p className="text-xs text-ink-muted">
                        {dateTime(m.created_at)}
                        {m.notes ? ` · ${m.notes}` : ""}
                      </p>
                    </div>
                    <StatusBadge tone={m.quantity_delta >= 0 ? "success" : "warning"}>
                      {MOVEMENT[m.movement_type] ?? m.movement_type}
                    </StatusBadge>
                    <span
                      className={`w-12 text-right font-semibold tabular-nums ${m.quantity_delta >= 0 ? "text-success-emphasis" : "text-error-emphasis"}`}
                    >
                      {m.quantity_delta >= 0 ? `+${m.quantity_delta}` : m.quantity_delta}
                    </span>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="py-6 text-center text-sm text-ink-muted">Belum ada mutasi stok tercatat.</p>
            )}
            <Pagination page={movements} className="mt-4" />
          </CardContent>
        </Card>
      </div>

      <Dialog open={Boolean(selected)} onOpenChange={(o) => !o && close()}>
        <DialogContent>
          <form onSubmit={submit} className="space-y-4">
            <DialogHeader>
              <DialogTitle>Tambah stok masuk</DialogTitle>
              <DialogDescription>
                {selected?.product?.name} · {selected ? variantLabel(selected) : ""} (stok saat ini: {selected?.stock_quantity})
              </DialogDescription>
            </DialogHeader>
            <Field id="restock-qty" label="Jumlah masuk" required error={form.errors.quantity}>
              <Input
                id="restock-qty"
                type="number"
                min={1}
                autoFocus
                required
                value={form.data.quantity}
                onChange={(e) => form.setData("quantity", e.target.value)}
              />
            </Field>
            <Field id="restock-notes" label="Catatan (opsional)" error={form.errors.notes}>
              <Input
                id="restock-notes"
                value={form.data.notes}
                onChange={(e) => form.setData("notes", e.target.value)}
                placeholder="Contoh: produksi batch pagi"
              />
            </Field>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={close}>
                Batal
              </Button>
              <Button type="submit" disabled={form.processing}>
                Simpan restock
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
