import { useState, type FormEvent } from "react";
import { Link, router, useForm } from "@inertiajs/react";
import { Archive, FileClock, Lightbulb, MoreHorizontal, Pencil, Plus, Search, Send, Sparkles } from "lucide-react";
import { ConfirmDialog } from "@/components/koneksa/ConfirmDialog";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { Input, Textarea } from "@/components/ui/input";
import { Switch } from "@/components/ui/switch";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import ShellLayout from "@/layouts/ShellLayout";
import type { Paginated } from "@/lib/laravel";

type Offering = { id: number; title: string; description: string; status: "published" | "draft" | "archived" };
type Props = {
  offerings: Paginated<Offering>;
  counts: { published?: number; draft?: number; archived?: number };
  filters: { search?: string; status?: string };
  hasPartnerProfile: boolean;
};

const STATUS = {
  published: { tone: "success", label: "Dipublikasikan" },
  draft: { tone: "warning", label: "Draf" },
  archived: { tone: "neutral", label: "Diarsipkan" },
} as const;

/** FR-18.1: Mitra mempublikasikan penawaran solusi digital untuk UMKM. */
export default function MitraOfferings({ offerings, counts, filters, hasPartnerProfile }: Props) {
  const [search, setSearch] = useState(filters.search ?? "");
  const status = filters.status ?? "all";
  const [editing, setEditing] = useState<Offering | null>(null);
  const [open, setOpen] = useState(false);
  const form = useForm({ title: "", description: "", publish_now: true });

  const apply = (next: { status?: string } = {}) => {
    const s = next.status ?? status;
    router.get(
      "/mitra/offerings",
      { search: search.trim() || undefined, status: s !== "all" ? s : undefined },
      { preserveState: true, preserveScroll: true, replace: true },
    );
  };
  const openForm = (o: Offering | null) => {
    setEditing(o);
    form.clearErrors();
    form.setData({ title: o?.title ?? "", description: o?.description ?? "", publish_now: o ? o.status === "published" : true });
    setOpen(true);
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    const opts = { preserveScroll: true, onSuccess: () => setOpen(false) };
    if (editing) form.put(`/mitra/offerings/${editing.id}`, opts);
    else form.post("/mitra/offerings", opts);
  };
  const action = (url: string) =>
    new Promise<void>((resolve) => router.post(url, {}, { preserveScroll: true, onFinish: () => resolve() }));

  const total = (counts.published ?? 0) + (counts.draft ?? 0) + (counts.archived ?? 0);

  return (
    <ShellLayout title="Solusi digital">
      <PageHeader
        title="Solusi digital"
        description="Publikasikan penawaran layanan digital atau pendampingan untuk UMKM."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Solusi digital" }]}
        icon={Lightbulb}
        actions={
          <Button disabled={!hasPartnerProfile} onClick={() => openForm(null)}>
            <Plus /> Tambah penawaran
          </Button>
        }
      />
      {!hasPartnerProfile ? (
        <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-lightwarning p-4 text-sm">
          <span>Lengkapi profil organisasi terlebih dahulu untuk mempublikasikan solusi digital.</span>
          <Button size="sm" variant="outline" asChild>
            <Link href="/app/profil">Lengkapi profil</Link>
          </Button>
        </div>
      ) : null}
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Total penawaran" value={total} icon={Sparkles} />
        <StatCard label="Dipublikasikan" value={counts.published ?? 0} icon={Send} tone="success" />
        <StatCard label="Draf / arsip" value={(counts.draft ?? 0) + (counts.archived ?? 0)} icon={FileClock} tone="warning" />
      </div>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <Tabs value={status} onValueChange={(v) => apply({ status: v })}>
          <TabsList>
            <TabsTrigger value="all">Semua</TabsTrigger>
            <TabsTrigger value="published">Publik</TabsTrigger>
            <TabsTrigger value="draft">Draf</TabsTrigger>
            <TabsTrigger value="archived">Arsip</TabsTrigger>
          </TabsList>
        </Tabs>
        <div className="relative w-full sm:w-72">
          <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
          <Input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => e.key === "Enter" && apply()}
            placeholder="Cari penawaran"
            className="pl-9"
            aria-label="Cari penawaran"
          />
        </div>
      </div>
      {offerings.data.length ? (
        <>
          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {offerings.data.map((o) => (
              <Card key={o.id}>
                <CardContent className="space-y-3">
                  <div className="flex items-start justify-between gap-2">
                    <StatusBadge tone={STATUS[o.status].tone}>{STATUS[o.status].label}</StatusBadge>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button size="icon-sm" variant="ghost" aria-label={`Aksi ${o.title}`}>
                          <MoreHorizontal />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent align="end">
                        <DropdownMenuItem onSelect={() => openForm(o)}>
                          <Pencil /> Edit
                        </DropdownMenuItem>
                        {o.status !== "archived" ? (
                          <DropdownMenuItem onSelect={() => action(`/mitra/offerings/${o.id}/publish`)}>
                            <Send /> {o.status === "published" ? "Jadikan draf" : "Publikasikan"}
                          </DropdownMenuItem>
                        ) : null}
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </div>
                  <h3 className="text-lg font-semibold text-ink">{o.title}</h3>
                  <p className="line-clamp-4 text-sm text-ink-muted">{o.description}</p>
                  {o.status !== "archived" ? (
                    <ConfirmDialog
                      trigger={
                        <Button size="sm" variant="soft-error">
                          <Archive /> Arsipkan
                        </Button>
                      }
                      title={`Arsipkan ${o.title}?`}
                      description="Penawaran yang diarsipkan tidak tampil lagi di katalog UMKM."
                      confirmLabel="Arsipkan"
                      tone="destructive"
                      onConfirm={() => action(`/mitra/offerings/${o.id}/archive`)}
                    />
                  ) : null}
                </CardContent>
              </Card>
            ))}
          </div>
          <Pagination page={offerings} className="mt-6" />
        </>
      ) : (
        <EmptyState title="Belum ada penawaran solusi digital" description="Buat penawaran pertama Anda untuk membantu UMKM bertransformasi." />
      )}

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <form onSubmit={submit} className="space-y-4">
            <DialogHeader>
              <DialogTitle>{editing ? "Edit solusi digital" : "Tambah solusi digital"}</DialogTitle>
            </DialogHeader>
            <Field id="offering-title" label="Judul penawaran" required error={form.errors.title}>
              <Input id="offering-title" required value={form.data.title} onChange={(e) => form.setData("title", e.target.value)} />
            </Field>
            <Field id="offering-desc" label="Deskripsi & cakupan solusi" required error={form.errors.description}>
              <Textarea
                id="offering-desc"
                rows={5}
                required
                value={form.data.description}
                onChange={(e) => form.setData("description", e.target.value)}
              />
            </Field>
            <label className="flex items-center gap-3 text-sm text-ink">
              <Switch checked={form.data.publish_now} onCheckedChange={(v) => form.setData("publish_now", v)} />
              Publikasikan langsung ke katalog UMKM
            </label>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                Batal
              </Button>
              <Button type="submit" disabled={form.processing}>
                Simpan
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
