import { useState, type FormEvent } from "react";
import { Link, router, useForm } from "@inertiajs/react";
import { toast } from "sonner";
import { Building2, Handshake, Lightbulb, Search, Send, Sparkles } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input, Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import ShellLayout from "@/layouts/ShellLayout";
import type { Paginated } from "@/lib/laravel";

type CoopType = { id: number; name: string; slug: string | null };
type Offering = {
  id: number;
  title: string;
  description: string;
  partner: {
    id: number;
    organization_name: string;
    industry: string | null;
    website_url: string | null;
    cooperation_types?: CoopType[];
  } | null;
};
type Props = {
  offerings: Paginated<Offering>;
  cooperationTypes: CoopType[];
  entityCategories: string[];
  hasBusiness: boolean;
  filters: { search?: string; cooperation_type_id?: number | string | null; industry?: string };
  stats: { published_offerings: number; active_partners: number; my_interests_count: number };
};

/** FR-18.2: UMKM menelusuri solusi digital Mitra dan mengajukan minat kolaborasi. */
export default function UmkmOfferings({ offerings, cooperationTypes, entityCategories, hasBusiness, filters, stats }: Props) {
  const [search, setSearch] = useState(filters.search ?? "");
  const [type, setType] = useState(String(filters.cooperation_type_id ?? ""));
  const [industry, setIndustry] = useState(filters.industry ?? "");
  const [selected, setSelected] = useState<Offering | null>(null);
  // Minat dikirim lewat alur proposal yang sama dengan halaman Cari Mitra (notifikasi + audit).
  const form = useForm({ receiverOrgId: "", digitalOfferingId: "", type: "", title: "", message: "" });
  const typeOptions = cooperationTypes.filter((c) => c.slug).map((c) => ({ value: c.slug as string, label: c.name }));

  const apply = (next: Partial<{ search: string; type: string; industry: string }> = {}) => {
    const v = { search, type, industry, ...next };
    router.get(
      "/umkm/offerings",
      { search: v.search.trim() || undefined, cooperation_type_id: v.type || undefined, industry: v.industry || undefined },
      { preserveState: true, preserveScroll: true, replace: true },
    );
  };
  const open = (o: Offering) => {
    if (!hasBusiness || !o.partner) return;
    setSelected(o);
    form.clearErrors();
    form.setData({
      receiverOrgId: `m${o.partner.id}`,
      digitalOfferingId: String(o.id),
      type: o.partner.cooperation_types?.find((c) => c.slug)?.slug ?? typeOptions[0]?.value ?? "lainnya",
      title: `Minat kolaborasi: ${o.title}`.slice(0, 140),
      message: "",
    });
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post("/app/proposal", {
      preserveScroll: true,
      onSuccess: (page) => {
        const err = (page.props as { flash?: { error?: string | null } }).flash?.error;
        if (err) return;
        setSelected(null);
        toast.success("Minat kolaborasi terkirim sebagai proposal.");
      },
    });
  };

  return (
    <ShellLayout title="Solusi digital">
      <PageHeader
        title="Katalog solusi digital"
        description="Temukan penawaran solusi digital dari Mitra Industri dan ajukan minat kolaborasi."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Solusi digital" }]}
        icon={Lightbulb}
        actions={
          <Button variant="outline" asChild>
            <Link href="/app/proposal?box=outbox">Proposal terkirim</Link>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Solusi tersedia" value={stats.published_offerings ?? 0} icon={Sparkles} />
        <StatCard label="Mitra aktif" value={stats.active_partners ?? 0} icon={Building2} tone="info" />
        <StatCard label="Minat saya" value={stats.my_interests_count ?? 0} icon={Handshake} tone="success" />
      </div>
      <Card className="mb-6">
        <CardContent className="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_220px_auto]">
          <div className="relative">
            <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
            <Input
              type="search"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              onKeyDown={(e) => e.key === "Enter" && apply()}
              placeholder="Cari judul solusi atau nama mitra"
              className="pl-9"
              aria-label="Cari solusi"
            />
          </div>
          <Select
            aria-label="Jenis dukungan"
            value={type}
            onValueChange={(v) => {
              setType(v);
              apply({ type: v });
            }}
            options={[{ value: "", label: "Semua dukungan" }, ...cooperationTypes.map((c) => ({ value: String(c.id), label: c.name }))]}
          />
          <Select
            aria-label="Sektor"
            value={industry}
            onValueChange={(v) => {
              setIndustry(v);
              apply({ industry: v });
            }}
            options={[{ value: "", label: "Semua sektor" }, ...entityCategories.map((c) => ({ value: c, label: c }))]}
          />
          <Button onClick={() => apply()}>Cari</Button>
        </CardContent>
      </Card>
      {offerings.data.length ? (
        <>
          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {offerings.data.map((o) => (
              <Card key={o.id} className="flex flex-col">
                <CardContent className="flex flex-1 flex-col gap-3">
                  <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-sm font-medium text-ink-muted">{o.partner?.organization_name ?? "Mitra Industri"}</p>
                    <StatusBadge tone="info">{o.partner?.industry ?? "Industri"}</StatusBadge>
                  </div>
                  <h3 className="text-lg font-semibold text-ink">{o.title}</h3>
                  <p className="line-clamp-4 flex-1 text-sm text-ink-muted">{o.description}</p>
                  <Button disabled={!hasBusiness} onClick={() => open(o)}>
                    <Send /> Ajukan minat
                  </Button>
                </CardContent>
              </Card>
            ))}
          </div>
          <Pagination page={offerings} className="mt-6" />
        </>
      ) : (
        <EmptyState title="Belum ada penawaran solusi digital" description="Coba ubah filter untuk melihat katalog lainnya." />
      )}

      <Dialog open={Boolean(selected)} onOpenChange={(o) => !o && setSelected(null)}>
        <DialogContent>
          <form onSubmit={submit} className="space-y-4">
            <DialogHeader>
              <DialogTitle>Ajukan minat kolaborasi</DialogTitle>
              <DialogDescription>Ditujukan ke {selected?.partner?.organization_name}</DialogDescription>
            </DialogHeader>
            <Field id="interest-title" label="Judul proposal" required error={form.errors.title}>
              <Input id="interest-title" required value={form.data.title} onChange={(e) => form.setData("title", e.target.value)} />
            </Field>
            <Field id="interest-type" label="Jenis kerja sama" required error={form.errors.type}>
              <Select
                id="interest-type"
                value={form.data.type}
                onValueChange={(v) => form.setData("type", v)}
                options={typeOptions}
              />
            </Field>
            <Field id="interest-desc" label="Pesan & kebutuhan UMKM" required error={form.errors.message || form.errors.receiverOrgId || form.errors.digitalOfferingId}>
              <Textarea
                id="interest-desc"
                rows={4}
                required
                value={form.data.message}
                onChange={(e) => form.setData("message", e.target.value)}
              />
            </Field>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setSelected(null)}>
                Batal
              </Button>
              <Button type="submit" disabled={form.processing}>
                Kirim minat
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
