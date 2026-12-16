import { useMemo, useState } from "react";
import { Link, router } from "@inertiajs/react";
import { History, Minus, Plus, Search, ShoppingCart, Trash2 } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, Textarea } from "@/components/ui/input";
import ShellLayout from "@/layouts/ShellLayout";
import { idr, variantLabel } from "@/lib/laravel";

type Variant = {
  id: number;
  variant_key: string;
  sku: string | null;
  selling_price: string;
  stock_quantity: number;
  product: { id: number; name: string; unit: string } | null;
};
type Line = { variant: Variant; quantity: number };

export default function SalesCreate({ variants, hasBusiness }: { variants: Variant[]; hasBusiness: boolean }) {
  const [q, setQ] = useState("");
  const [cart, setCart] = useState<Line[]>([]);
  const [notes, setNotes] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [saving, setSaving] = useState(false);

  const filtered = useMemo(() => {
    const s = q.trim().toLocaleLowerCase("id-ID");
    return variants.filter((v) =>
      [v.product?.name, v.variant_key, v.sku].some((x) => x?.toLocaleLowerCase("id-ID").includes(s)),
    );
  }, [q, variants]);
  const total = cart.reduce((a, l) => a + Number(l.variant.selling_price) * l.quantity, 0);
  const count = cart.reduce((a, l) => a + l.quantity, 0);

  const setQty = (id: number, qty: number) =>
    setCart((c) =>
      c.map((l) =>
        l.variant.id === id ? { ...l, quantity: Math.min(Math.max(1, qty || 1), l.variant.stock_quantity) } : l,
      ),
    );
  const add = (v: Variant) =>
    setCart((c) => {
      const found = c.find((l) => l.variant.id === v.id);
      if (found) return c.map((l) => (l === found ? { ...l, quantity: Math.min(l.quantity + 1, v.stock_quantity) } : l));
      return v.stock_quantity > 0 ? [...c, { variant: v, quantity: 1 }] : c;
    });
  const clear = () => {
    setCart([]);
    setNotes("");
  };
  const submit = () => {
    if (!cart.length) return;
    router.post(
      "/umkm/sales",
      { items: cart.map((l) => ({ product_variant_id: l.variant.id, quantity: l.quantity })), notes: notes || null },
      {
        preserveScroll: true,
        onStart: () => setSaving(true),
        onFinish: () => setSaving(false),
        onError: (e) => setErrors(e as Record<string, string>),
        onSuccess: () => {
          setErrors({});
          clear();
        },
      },
    );
  };

  return (
    <ShellLayout title="Catat penjualan">
      <PageHeader
        title="Catat penjualan (kasir)"
        description="Pilih produk, atur jumlah di keranjang, lalu simpan transaksi. Stok berkurang otomatis."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Catat penjualan" }]}
        actions={
          <Button variant="outline" asChild>
            <Link href="/umkm/sales">
              <History /> Riwayat penjualan
            </Link>
          </Button>
        }
      />
      {!hasBusiness ? (
        <EmptyState
          title="Profil usaha belum lengkap"
          description="Lengkapi profil usaha untuk mulai mencatat penjualan."
          action={
            <Button asChild>
              <Link href="/app/profil">Lengkapi profil</Link>
            </Button>
          }
        />
      ) : (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
          <Card>
            <CardHeader className="gap-3 sm:flex-row sm:items-center sm:justify-between">
              <CardTitle>Pilih produk</CardTitle>
              <div className="relative sm:w-72">
                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
                <Input
                  type="search"
                  value={q}
                  onChange={(e) => setQ(e.target.value)}
                  placeholder="Cari produk atau SKU"
                  className="pl-9"
                  aria-label="Cari produk"
                />
              </div>
            </CardHeader>
            <CardContent>
              {filtered.length ? (
                <div className="grid gap-3 sm:grid-cols-2">
                  {filtered.map((v) => (
                    <div key={v.id} className="flex flex-col justify-between gap-3 rounded-xl border border-hairline p-4">
                      <div>
                        <div className="flex items-start justify-between gap-2">
                          <p className="font-semibold text-ink">{v.product?.name}</p>
                          <StatusBadge tone={v.stock_quantity > 0 ? "success" : "error"}>Stok {v.stock_quantity}</StatusBadge>
                        </div>
                        <p className="text-xs text-ink-muted">{variantLabel(v)}</p>
                        <p className="mt-1 font-semibold text-primary tabular-nums">{idr(v.selling_price)}</p>
                      </div>
                      <Button size="sm" variant="soft" disabled={v.stock_quantity <= 0} onClick={() => add(v)}>
                        <Plus /> Tambah
                      </Button>
                    </div>
                  ))}
                </div>
              ) : (
                <EmptyState
                  title="Produk tidak tersedia"
                  description="Tambahkan produk atau restock persediaan terlebih dahulu."
                />
              )}
            </CardContent>
          </Card>

          <Card className="h-fit lg:sticky lg:top-20">
            <CardHeader className="flex-row items-center justify-between">
              <CardTitle className="flex items-center gap-2">
                <ShoppingCart className="size-5 text-primary" /> Keranjang ({count})
              </CardTitle>
              {cart.length ? (
                <Button variant="ghost" size="sm" onClick={clear}>
                  Kosongkan
                </Button>
              ) : null}
            </CardHeader>
            <CardContent className="space-y-4">
              {errors.items || errors.stock ? (
                <p role="alert" className="rounded-lg bg-lighterror px-3 py-2 text-sm text-error-emphasis">
                  {errors.items || errors.stock}
                </p>
              ) : null}
              {cart.length ? (
                <ul className="space-y-3">
                  {cart.map((l) => (
                    <li key={l.variant.id} className="flex items-center gap-2">
                      <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-ink">{l.variant.product?.name}</p>
                        <p className="text-xs text-ink-muted">
                          {variantLabel(l.variant)} · {idr(l.variant.selling_price)}
                        </p>
                      </div>
                      <Button size="icon-sm" variant="outline" aria-label="Kurangi" onClick={() => setQty(l.variant.id, l.quantity - 1)}>
                        <Minus />
                      </Button>
                      <Input
                        type="number"
                        min={1}
                        max={l.variant.stock_quantity}
                        value={l.quantity}
                        onChange={(e) => setQty(l.variant.id, parseInt(e.target.value, 10))}
                        className="h-8 w-14 px-2 text-center"
                        aria-label={`Jumlah ${l.variant.product?.name ?? ""}`}
                      />
                      <Button size="icon-sm" variant="outline" aria-label="Tambah" onClick={() => setQty(l.variant.id, l.quantity + 1)}>
                        <Plus />
                      </Button>
                      <Button
                        size="icon-sm"
                        variant="ghost"
                        aria-label="Hapus item"
                        onClick={() => setCart((c) => c.filter((x) => x.variant.id !== l.variant.id))}
                      >
                        <Trash2 />
                      </Button>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="py-4 text-center text-sm text-ink-muted">Keranjang masih kosong.</p>
              )}
              <div className="space-y-1.5">
                <label htmlFor="sale-notes" className="text-sm font-medium text-ink">
                  Catatan transaksi (opsional)
                </label>
                <Textarea
                  id="sale-notes"
                  rows={2}
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  placeholder="Catatan pembeli atau metode pembayaran"
                />
              </div>
              <div className="flex items-center justify-between border-t border-hairline pt-4">
                <span className="text-sm text-ink-muted">Total tagihan</span>
                <span className="text-xl font-bold text-ink tabular-nums">{idr(total)}</span>
              </div>
              <Button className="w-full" disabled={!cart.length || saving} onClick={submit}>
                {saving ? "Menyimpan…" : "Simpan penjualan"}
              </Button>
            </CardContent>
          </Card>
        </div>
      )}
    </ShellLayout>
  );
}
