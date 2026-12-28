import { useState, type FormEvent } from "react";
import { Link, router } from "@inertiajs/react";
import {
  CalendarDays,
  ChevronDown,
  ChevronUp,
  Eye,
  EyeOff,
  FileEdit,
  Lock,
  MoreHorizontal,
  Plus,
  Search,
  Trash2,
  Unlock,
  Users,
} from "lucide-react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/components/koneksa/ConfirmDialog";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Input } from "@/components/ui/input";
import { Progress } from "@/components/ui/progress";
import { Select } from "@/components/ui/select";
import ShellLayout from "@/layouts/ShellLayout";
import { visit, type Paginated } from "@/lib/laravel";
import { programStatus, quotaPercent, shortDate, TARGET_LABEL, wib } from "@/lib/programs";
import { ProgramForm, type ProgramFull } from "./Partials/ProgramForm";

type P = ProgramFull & { applications_count: number };
type Props = {
  programs: Paginated<P>;
  summary: { total: number; published: number; closed: number; draft: number; open_registration: number };
  filters: { search: string; status: string; target: string; category: string };
  categories: string[];
  targetOptions: { value: string; label: string }[];
};

function ProgramRow({ p, onEdit }: { p: P; onEdit: () => void }) {
  const [open, setOpen] = useState(false);
  const st = programStatus(p);
  const setStatus = (status: string, msg: string) =>
    visit("patch", `/pemda/programs/${p.id}/status`, { status })
      .then(() => toast.success(msg))
      .catch((e: Error) => toast.error(e.message));

  return (
    <Card>
      <CardContent className="space-y-3">
        <div className="flex flex-wrap items-start gap-3">
          <div className="min-w-0 flex-1 space-y-1.5">
            <div className="flex flex-wrap gap-2">
              <StatusBadge tone={st.tone}>{st.label}</StatusBadge>
              <StatusBadge tone="primary" dot={false}>
                {p.category ?? "Umum"}
              </StatusBadge>
              <StatusBadge tone="secondary" dot={false}>
                {TARGET_LABEL[p.target_participant]}
              </StatusBadge>
            </div>
            <h3 className="text-lg font-semibold text-ink">{p.title}</h3>
            <p className="text-sm text-ink-muted">
              Pendaftaran {shortDate(p.registration_opens_at)} – {shortDate(p.registration_closes_at)} · Kegiatan{" "}
              {shortDate(p.starts_at)} – {shortDate(p.ends_at)}
            </p>
          </div>
          <div className="flex items-center gap-2">
            <Button size="sm" asChild>
              <Link href={`/pemda/programs/${p.id}/applicants`}>
                <Users /> Peserta ({p.applications_count})
              </Link>
            </Button>
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button size="icon" variant="outline" aria-label={`Aksi program ${p.title}`}>
                  <MoreHorizontal />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem onSelect={onEdit}>
                  <FileEdit /> Edit program
                </DropdownMenuItem>
                {p.status !== "published" ? (
                  <DropdownMenuItem onSelect={() => setStatus("published", "Program dipublikasikan.")}>
                    {p.status === "draft" ? <Eye /> : <Unlock />}
                    {p.status === "draft" ? "Publikasikan & buka" : "Buka pendaftaran"}
                  </DropdownMenuItem>
                ) : (
                  <DropdownMenuItem onSelect={() => setStatus("closed", "Pendaftaran ditutup.")}>
                    <Lock /> Tutup pendaftaran
                  </DropdownMenuItem>
                )}
                {p.status !== "draft" ? (
                  <DropdownMenuItem onSelect={() => setStatus("draft", "Program dikembalikan ke draf.")}>
                    <EyeOff /> Kembalikan ke draf
                  </DropdownMenuItem>
                ) : null}
                {p.applications_count === 0 ? (
                  <>
                    <DropdownMenuSeparator />
                    <ConfirmDialog
                      trigger={
                        <DropdownMenuItem onSelect={(e) => e.preventDefault()} className="text-error">
                          <Trash2 /> Hapus program
                        </DropdownMenuItem>
                      }
                      title={`Hapus ${p.title}?`}
                      description="Program dihapus permanen karena belum memiliki pendaftar."
                      confirmLabel="Hapus"
                      tone="destructive"
                      onConfirm={() =>
                        visit("delete", `/pemda/programs/${p.id}`)
                          .then(() => toast.success("Program dihapus."))
                          .catch((e: Error) => {
                            toast.error(e.message);
                            throw e;
                          })
                      }
                    />
                  </>
                ) : null}
              </DropdownMenuContent>
            </DropdownMenu>
          </div>
        </div>
        <div>
          <div className="mb-1 flex justify-between text-xs text-ink-muted">
            <span>
              Kuota terisi {p.accepted_count}/{p.quota}
            </span>
            <span>Sisa {p.remaining_quota}</span>
          </div>
          <Progress value={quotaPercent(p)} aria-label="Kuota terisi" />
        </div>
        <Button variant="ghost" size="sm" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
          Rincian {open ? <ChevronUp /> : <ChevronDown />}
        </Button>
        {open ? (
          <div className="grid gap-4 rounded-lg bg-muted/60 p-4 text-sm md:grid-cols-2">
            <div className="md:col-span-2">
              <p className="font-semibold text-ink">Deskripsi</p>
              <p className="whitespace-pre-line text-ink-muted">{p.description}</p>
            </div>
            <div className="md:col-span-2">
              <p className="font-semibold text-ink">Persyaratan</p>
              <p className="whitespace-pre-line text-ink-muted">{p.requirements || "Tidak ada persyaratan khusus."}</p>
            </div>
            <p>
              <span className="font-semibold text-ink">Lokasi: </span>
              {p.location || "Belum ditentukan"}
            </p>
            <p>
              <span className="font-semibold text-ink">Dibuat oleh: </span>
              {p.creator_name || "Petugas Pemda"}
            </p>
            <p>
              <span className="font-semibold text-ink">Pendaftaran: </span>
              {wib(p.registration_opens_at)} s.d. {wib(p.registration_closes_at)}
            </p>
            <p>
              <span className="font-semibold text-ink">Kegiatan: </span>
              {wib(p.starts_at)} s.d. {wib(p.ends_at)}
            </p>
          </div>
        ) : null}
      </CardContent>
    </Card>
  );
}

/** FR-13 / KSA-199: kelola program Pemda; aksi dikumpulkan dalam dropdown. */
export default function PemdaPrograms({ programs, summary, filters, categories, targetOptions }: Props) {
  const [f, setF] = useState(filters);
  const [editing, setEditing] = useState<P | null | undefined>(undefined);
  const go = (v: typeof f) =>
    router.get(
      "/pemda/programs",
      Object.fromEntries(Object.entries(v).filter(([, x]) => x && x !== "all")),
      { preserveState: true, preserveScroll: true, replace: true },
    );
  const set = (k: keyof typeof f, v: string) => {
    const next = { ...f, [k]: v };
    setF(next);
    if (k !== "search") go(next);
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    go(f);
  };
  const filtered = Boolean(f.search) || [f.status, f.target, f.category].some((x) => x && x !== "all");
  const renderEmptyAction = () => {
    if (filtered) {
      return (
        <Button
          variant="outline"
          onClick={() => {
            const empty = { search: "", status: "all", target: "all", category: "all" };
            setF(empty);
            go(empty);
          }}
        >
          Reset filter
        </Button>
      );
    }

    if (!summary.total) {
      return (
        <Button onClick={() => setEditing(null)}>
          <Plus /> Program baru
        </Button>
      );
    }

    return undefined;
  };

  return (
    <ShellLayout title="Program Pemda">
      <PageHeader
        title="Program & event"
        description="Publikasikan program pemberdayaan, atur kuota, dan kelola seleksi peserta."
        crumbs={[{ label: "Monitoring", href: "/pemda" }, { label: "Program" }]}
        icon={CalendarDays}
        actions={
          <Button onClick={() => setEditing(null)}>
            <Plus /> Program baru
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total program" value={summary.total} icon={CalendarDays} />
        <StatCard label="Dipublikasikan" value={summary.published} icon={Eye} tone="success" />
        <StatCard label="Pendaftaran dibuka" value={summary.open_registration} icon={Unlock} tone="secondary" />
        <StatCard label="Ditutup & draf" value={summary.closed + summary.draft} hint={`${summary.closed} ditutup · ${summary.draft} draf`} icon={Lock} />
      </div>
      <form onSubmit={submit} className="mb-4 grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_200px_200px]">
        <div className="relative">
          <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
          <Input
            type="search"
            value={f.search}
            onChange={(e) => set("search", e.target.value)}
            placeholder="Cari judul, kategori, atau lokasi"
            className="pl-9"
            aria-label="Cari program"
          />
        </div>
        <Select
          aria-label="Status"
          value={f.status || "all"}
          onValueChange={(v) => set("status", v)}
          options={[
            { value: "all", label: "Semua status" },
            { value: "draft", label: "Draf" },
            { value: "published", label: "Dipublikasikan" },
            { value: "closed", label: "Ditutup" },
          ]}
        />
        <Select
          aria-label="Sasaran"
          value={f.target || "all"}
          onValueChange={(v) => set("target", v)}
          options={[{ value: "all", label: "Semua sasaran" }, ...targetOptions]}
        />
        <Select
          aria-label="Kategori"
          value={f.category || "all"}
          onValueChange={(v) => set("category", v)}
          options={[{ value: "all", label: "Semua kategori" }, ...categories.map((c) => ({ value: c, label: c }))]}
        />
      </form>
      {programs.data.length ? (
        <>
          <div className="space-y-4">
            {programs.data.map((p) => (
              <ProgramRow key={p.id} p={p} onEdit={() => setEditing(p)} />
            ))}
          </div>
          <Pagination page={programs} className="mt-6" />
        </>
      ) : (
        <EmptyState
          icon={CalendarDays}
          title={summary.total ? "Program tidak ditemukan" : "Belum ada program"}
          description={summary.total ? "Ubah kata kunci atau filter." : "Buat program pertama untuk dipublikasikan ke UMKM dan Mitra."}
          action={renderEmptyAction()}
        />
      )}
      <Dialog open={editing !== undefined} onOpenChange={(o) => !o && setEditing(undefined)}>
        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
          <DialogHeader>
            <DialogTitle>{editing ? "Edit program" : "Program baru"}</DialogTitle>
            <DialogDescription>Isi informasi program, sasaran, kuota, dan jadwal dalam WIB.</DialogDescription>
          </DialogHeader>
          {editing !== undefined ? (
            <ProgramForm
              key={editing?.id ?? "new"}
              program={editing}
              categories={categories}
              targetOptions={targetOptions}
              onDone={() => setEditing(undefined)}
            />
          ) : null}
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
