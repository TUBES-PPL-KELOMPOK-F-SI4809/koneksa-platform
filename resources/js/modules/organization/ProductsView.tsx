import type { RouterOutputs } from "@/lib/types-router";
import { useState } from "react";
import { useMutation, useQueryClient } from "@/lib/query";
import { Archive, ArchiveRestore, Package, Pencil, Plus } from "lucide-react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/components/koneksa/ConfirmDialog";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { ImageInput } from "@/modules/media/ImageInput";
import { StockBadge } from "@/components/koneksa/StockBadge";
import { ProductFacts } from "./TradeDetails";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Input, Textarea } from "@/components/ui/input";
import { Skeleton } from "@/components/ui/skeleton";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { errorMessage, fieldErrors } from "@/lib/errors";
import { formatRupiah } from "@/lib/format";
import { useTRPC } from "@/lib/trpc/client";
import { useHydratedQuery } from "@/lib/hydration";

type Product = RouterOutputs["product"]["list"][number];

// Kirim input asli ke validator server; jangan mengubah tanda, huruf, atau nilai kosong.
const optionalNumber = (s: string) => s.trim() === "" ? null : s;

function ProductDialog({
  product,
  open,
  onOpenChange,
}: {
  product: Product | null;
  open: boolean;
  onOpenChange: (o: boolean) => void;
}) {
  const trpc = useTRPC();
  const qc = useQueryClient();
  const [v, setV] = useState({
    name: product?.name ?? "",
    priceIdr: product ? String(product.priceIdr) : "",
    unit: product?.unit ?? "pcs",
    description: product?.description ?? "",
    imageUrl: product?.imageUrl ?? "",
    minOrderQty: product?.minOrderQty != null ? String(product.minOrderQty) : "",
    wholesalePriceIdr: product?.wholesalePriceIdr != null ? String(product.wholesalePriceIdr) : "",
    netContent: product?.netContent ?? "",
    shelfLife: product?.shelfLife ?? "",
    leadTimeDays: product?.leadTimeDays != null ? String(product.leadTimeDays) : "",
  });
  const [variants, setVariants] = useState(() => product?.variants?.map((x) => ({
    variant_key: x.variant_key, selling_price: x.selling_price,
    low_stock_threshold: String(x.low_stock_threshold), sku: x.sku ?? "", size: x.size ?? "", color: x.color ?? "",
  })) ?? [{ variant_key: "default", selling_price: "", low_stock_threshold: "0", sku: "", size: "", color: "" }]);
  const changeVariant = (index: number, field: keyof typeof variants[number], value: string) =>
    setVariants((rows) => rows.map((row, i) => i === index ? { ...row, [field]: value } : row));
  const [errors, setErrors] = useState<Record<string, string>>({});
  const opts = {
    onSuccess: () => {
      toast.success(product ? "Produk diperbarui." : "Produk ditambahkan.");
      qc.invalidateQueries({ queryKey: trpc.product.pathKey() });
      onOpenChange(false);
    },
    onError: (err: unknown) => {
      setErrors(fieldErrors(err));
      toast.error(errorMessage(err));
    },
  };
  const create = useMutation(trpc.product.create.mutationOptions(opts));
  const update = useMutation(trpc.product.update.mutationOptions(opts));
  const pending = create.isPending || update.isPending;

  function submit(e: React.FormEvent) {
    e.preventDefault();
    setErrors({});
    const data = {
      name: v.name,
      priceIdr: v.priceIdr,
      variants: variants.map((row, i) => ({ ...row, selling_price: i === 0 ? v.priceIdr : row.selling_price })),
      unit: v.unit || "pcs",
      description: v.description,
      imageUrl: v.imageUrl || null,
      minOrderQty: optionalNumber(v.minOrderQty),
      wholesalePriceIdr: optionalNumber(v.wholesalePriceIdr),
      netContent: v.netContent || null,
      shelfLife: v.shelfLife || null,
      leadTimeDays: optionalNumber(v.leadTimeDays),
    };
    if (product) update.mutate({ id: product.id, data });
    else create.mutate(data);
  }

  return (
    <Dialog open={open} onOpenChange={(o) => !pending && onOpenChange(o)}>
      <DialogContent className="max-h-[90dvh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{product ? "Ubah produk" : "Tambah produk"}</DialogTitle>
          <DialogDescription>
            Produk aktif tampil di profil publik Anda. Saldo stok ditambah melalui Persediaan.
          </DialogDescription>
        </DialogHeader>
        <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
          <Field id="pr-name" label="Nama produk" required error={errors.name}>
            <Input
              id="pr-name"
              value={v.name}
              onChange={(e) => setV({ ...v, name: e.target.value })}
              maxLength={100}
              aria-invalid={!!errors.name}
            />
          </Field>
          <div className="grid grid-cols-[1fr_120px] gap-3">
            <Field id="pr-price" label="Harga (Rp)" required hint="Tanpa pemisah ribuan, contoh: 18000. Gunakan titik untuk maksimal dua angka desimal." error={errors.priceIdr}>
              <Input
                id="pr-price"
                inputMode="decimal"
                value={v.priceIdr}
                onChange={(e) => setV({ ...v, priceIdr: e.target.value })}
                placeholder="18000"
                aria-invalid={!!errors.priceIdr}
              />
            </Field>
            <Field id="pr-unit" label="Satuan" error={errors.unit}>
              <Input
                id="pr-unit"
                value={v.unit}
                onChange={(e) => setV({ ...v, unit: e.target.value })}
                maxLength={20}
              />
            </Field>
          </div>
          <fieldset className="grid gap-4 rounded-xl border border-hairline p-4 sm:grid-cols-2">
            <legend className="px-1 text-sm font-semibold text-ink">
              Info untuk calon Mitra (opsional, disarankan)
            </legend>
            <Field
              id="pr-moq"
              label="Minimal order"
              error={errors.minOrderQty}
              hint={`Jumlah minimum per pesanan (dalam ${v.unit || "satuan"}).`}
            >
              <Input
                id="pr-moq"
                inputMode="numeric"
                value={v.minOrderQty}
                onChange={(e) => setV({ ...v, minOrderQty: e.target.value })}
                placeholder="Contoh: 50"
              />
            </Field>
            <Field
              id="pr-wholesale"
              label="Harga grosir (Rp)"
              error={errors.wholesalePriceIdr}
              hint="Harga untuk Mitra, maksimal sama dengan harga eceran."
            >
              <Input
                id="pr-wholesale"
                inputMode="numeric"
                value={v.wholesalePriceIdr}
                onChange={(e) => setV({ ...v, wholesalePriceIdr: e.target.value })}
                placeholder="Contoh: 14000"
              />
            </Field>
            <Field id="pr-net" label="Netto / ukuran" error={errors.netContent}>
              <Input
                id="pr-net"
                value={v.netContent}
                onChange={(e) => setV({ ...v, netContent: e.target.value })}
                placeholder="Contoh: 200 g"
                maxLength={40}
              />
            </Field>
            <Field id="pr-shelf" label="Masa simpan" error={errors.shelfLife}>
              <Input
                id="pr-shelf"
                value={v.shelfLife}
                onChange={(e) => setV({ ...v, shelfLife: e.target.value })}
                placeholder="Contoh: 6 bulan"
                maxLength={40}
              />
            </Field>
            <Field
              id="pr-lead"
              label="Lead time (hari)"
              error={errors.leadTimeDays}
              hint="Waktu dari pesanan sampai siap kirim. Isi 0 bila siap kirim."
              className="sm:col-span-2"
            >
              <Input
                id="pr-lead"
                inputMode="numeric"
                value={v.leadTimeDays}
                onChange={(e) => setV({ ...v, leadTimeDays: e.target.value })}
                placeholder="Contoh: 3"
              />
            </Field>
          </fieldset>
          <fieldset className="grid gap-4 rounded-xl border border-hairline p-4">
            <legend className="px-1 text-sm font-semibold">Varian dan peringatan stok</legend>
            <p className="text-xs text-ink-muted">Ambang memberi peringatan saat stok sama dengan atau di bawah nilai ini. Varian baru mulai dari stok nol; varian tersimpan tidak dapat dihapus atau diganti namanya.</p>
            {errors.variants ? <p role="alert" className="text-sm text-error">{errors.variants}</p> : null}
            {variants.map((row, i) => (
              <div key={i} className="grid gap-3 rounded-lg border border-hairline p-3 sm:grid-cols-2">
                <Field id={`variant-${i}-key`} label="Nama varian" required error={errors[`variants.${i}.variant_key`]}>
                  <Input id={`variant-${i}-key`} value={row.variant_key} disabled={i < (product?.variants?.length ?? 0)} onChange={(e) => changeVariant(i, "variant_key", e.target.value)} />
                </Field>
                <Field id={`variant-${i}-threshold`} label="Ambang stok rendah" required error={errors[`variants.${i}.low_stock_threshold`]}>
                  <Input id={`variant-${i}-threshold`} inputMode="numeric" value={row.low_stock_threshold} onChange={(e) => changeVariant(i, "low_stock_threshold", e.target.value)} />
                </Field>
                {i > 0 ? <Field id={`variant-${i}-price`} label="Harga varian (Rp)" required error={errors[`variants.${i}.selling_price`]}>
                  <Input id={`variant-${i}-price`} inputMode="decimal" value={row.selling_price} onChange={(e) => changeVariant(i, "selling_price", e.target.value)} />
                </Field> : null}
                {(["sku", "size", "color"] as const).map((field) => (
                  <Field key={field} id={`variant-${i}-${field}`} label={{ sku: "SKU", size: "Ukuran", color: "Warna" }[field]} error={errors[`variants.${i}.${field}`]}>
                    <Input id={`variant-${i}-${field}`} value={row[field]} onChange={(e) => changeVariant(i, field, e.target.value)} />
                  </Field>
                ))}
                {i >= (product?.variants?.length ?? 1) ? <Button type="button" variant="outline" onClick={() => setVariants((rows) => rows.filter((_, j) => j !== i))}>Hapus varian baru</Button> : null}
              </div>
            ))}
            <Button type="button" variant="outline" disabled={variants.length >= 50} onClick={() => setVariants((rows) => [...rows, { variant_key: "", selling_price: "", low_stock_threshold: "0", sku: "", size: "", color: "" }])}>Tambah varian</Button>
          </fieldset>
          <Field id="pr-desc" label="Deskripsi" error={errors.description}>
            <Textarea
              id="pr-desc"
              rows={3}
              value={v.description}
              onChange={(e) => setV({ ...v, description: e.target.value })}
              maxLength={1000}
            />
          </Field>
          <Field
            id="pr-img"
            label="Foto produk"
            hint="Opsional. Tempel URL https:// atau unggah file."
            error={errors.imageUrl}
          >
            <ImageInput
              id="pr-img"
              value={v.imageUrl}
              onChange={(x) => setV({ ...v, imageUrl: x })}
              invalid={!!errors.imageUrl}
            />
          </Field>
          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              onClick={() => onOpenChange(false)}
              disabled={pending}
            >
              Batal
            </Button>
            <Button type="submit" loading={pending}>
              {product ? "Simpan perubahan" : "Tambah produk"}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export function ProductsView() {
  const trpc = useTRPC();
  const qc = useQueryClient();
  const [tab, setTab] = useState<"active" | "archived">("active");
  const [editing, setEditing] = useState<Product | null>(null);
  const [dialogKey, setDialogKey] = useState(0);
  const [open, setOpen] = useState(false);
  const list = useHydratedQuery(trpc.product.list.queryOptions({ status: tab }));
  // Optimistic: produk langsung pindah dari tab aktif/arsip; dikembalikan bila server menolak.
  // Pengarsipan bisa diurungkan dari toast.
  const listKey = trpc.product.list.queryKey({ status: tab });
  const archive = useMutation(
    trpc.product.setArchived.mutationOptions({
      onMutate: async ({ id }) => {
        await qc.cancelQueries({ queryKey: listKey });
        const previous = qc.getQueryData(listKey);
        qc.setQueryData(listKey, (old?: { id: string }[]) => old?.filter((p) => p.id !== id));
        return { previous };
      },
      onError: (err, _vars, ctx) => {
        qc.setQueryData(listKey, ctx?.previous);
        toast.error(errorMessage(err));
      },
      onSuccess: (r, vars) => {
        if (r.archivedAt) {
          toast.success("Produk diarsipkan.", {
            action: {
              label: "Urungkan",
              onClick: () => archive.mutate({ id: vars.id, archived: false }),
            },
          });
        } else {
          toast.success("Produk diaktifkan kembali.");
        }
      },
      onSettled: () => qc.invalidateQueries({ queryKey: trpc.product.pathKey() }),
    })
  );

  const openDialog = (p: Product | null) => {
    setEditing(p);
    setDialogKey((k) => k + 1);
    setOpen(true);
  };

  function renderList() {
    if (list.isLoading) {
      return (
        <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          {Array.from({ length: 3 }).map((_, i) => (
            <Skeleton key={i} className="h-64 rounded-xl" />
          ))}
        </div>
      );
    }

    if (list.data?.length) {
      return (
        <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          {list.data.map((p) => (
            <article
              key={p.id}
              className="group flex flex-col overflow-hidden rounded-xl bg-card shadow-card transition hover:-translate-y-1 hover:shadow-raised dark:border dark:border-hairline"
            >
              <div className="relative flex h-40 items-center justify-center bg-lightprimary">
                {p.imageUrl ? (
                  // eslint-disable-next-line @next/next/no-img-element -- URL foto milik pengguna
                  <img src={p.imageUrl} alt="" className="size-full object-cover" />
                ) : (
                  <Package className="size-12 text-primary/60" aria-hidden="true" />
                )}
              </div>
              <div className="flex flex-1 flex-col p-5">
                <h3 className="font-semibold text-ink">{p.name}</h3>
                <p className="mt-1 text-lg font-bold text-primary">
                  {formatRupiah(p.priceIdr)}{" "}
                  <span className="text-sm font-normal text-ink-subtle">/ {p.unit}</span>
                </p>
                {p.description ? (
                  <p className="mt-2 line-clamp-2 text-sm text-ink-muted">{p.description}</p>
                ) : null}
                <ProductFacts p={p} />
                {!p.archivedAt && (p.variants ?? []).some((v) => v.stock_status === "out" || v.stock_status === "low") ? (
                  <div className="mt-3"><StockBadge status={(p.variants ?? []).some((v) => v.stock_status === "out") ? "out" : "low"} /></div>
                ) : null}
                <details className="mt-3 text-sm">
                  <summary className="cursor-pointer font-medium">Rincian stok varian</summary>
                  <ul className="mt-2 space-y-2">{(p.variants ?? []).map((v) => <li key={v.id} className="flex flex-wrap items-center gap-2">
                    <span>{v.variant_key}: {v.stock_quantity} {p.unit} · ambang {v.low_stock_threshold}</span>
                    {v.stock_status !== "archived" ? <StockBadge status={v.stock_status} /> : <span>Diarsipkan</span>}
                  </li>)}</ul>
                </details>
                {p.minOrderQty == null && p.wholesalePriceIdr == null && !p.archivedAt ? (
                  <p className="mt-2 text-xs text-ink-subtle">
                    Lengkapi minimal order dan harga grosir agar Mitra lebih mudah menilai.
                  </p>
                ) : null}
                <div className="mt-auto flex gap-2 pt-4">
                  {!p.archivedAt ? <Button variant="soft" size="sm" onClick={() => openDialog(p)}>
                    <Pencil /> Ubah
                  </Button> : null}
                  {p.archivedAt ? (
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => archive.mutate({ id: p.id, archived: false })}
                    >
                      <ArchiveRestore /> Aktifkan
                    </Button>
                  ) : (
                    <ConfirmDialog
                      title="Arsipkan produk?"
                      description={`"${p.name}" tidak akan tampil di profil publik. Anda bisa mengaktifkannya kembali kapan saja.`}
                      confirmLabel="Arsipkan"
                      tone="destructive"
                      onConfirm={async () => archive.mutate({ id: p.id, archived: true })}
                      trigger={
                        <Button variant="soft-error" size="sm">
                          <Archive /> Arsipkan
                        </Button>
                      }
                    />
                  )}
                </div>
              </div>
            </article>
          ))}
        </div>
      );
    }

    return (
      <EmptyState
        icon={Package}
        title={tab === "active" ? "Belum ada produk aktif" : "Tidak ada produk diarsipkan"}
        description={
          tab === "active"
            ? "Tambahkan minimal satu produk agar profil usaha dapat dipublikasikan ke direktori."
            : "Produk yang Anda arsipkan akan muncul di sini."
        }
        action={
          tab === "active" ? (
            <Button onClick={() => openDialog(null)}>
              <Plus /> Tambah produk pertama
            </Button>
          ) : undefined
        }
      />
    );
  }

  return (
    <>
      <PageHeader
        title="Produk"
        description="Katalog ringkas agar Mitra mengetahui apa yang Anda produksi."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Produk" }]}
        actions={
          <Button onClick={() => openDialog(null)}>
            <Plus /> Tambah produk
          </Button>
        }
      />
      <Tabs value={tab} onValueChange={(v) => setTab(v as typeof tab)} className="mb-5">
        <TabsList>
          <TabsTrigger value="active">Aktif</TabsTrigger>
          <TabsTrigger value="archived">Diarsipkan</TabsTrigger>
        </TabsList>
      </Tabs>

      {renderList()}
      <ProductDialog key={dialogKey} product={editing} open={open} onOpenChange={setOpen} />
    </>
  );
}
