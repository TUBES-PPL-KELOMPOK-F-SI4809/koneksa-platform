import { useMemo, useState, type FormEvent } from "react";
import { Link, router, useForm } from "@inertiajs/react";
import { ArrowLeft, Check, ChevronDown, ChevronUp, Crown, Search, Users, X } from "lucide-react";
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
import { Progress } from "@/components/ui/progress";
import { Select } from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import ShellLayout from "@/layouts/ShellLayout";
import type { Tone } from "@/lib/domain";
import type { Paginated } from "@/lib/laravel";
import { TARGET_LABEL, wib, type ProgramTarget } from "@/lib/programs";
import { InviteVipDialog, type Candidate } from "./Partials/InviteVipDialog";

type AppStatus = "pending" | "accepted" | "confirmed" | "rejected";
type Application = {
  id: number;
  status: AppStatus;
  entry_type: "application" | "vip_invitation";
  entry_type_label?: string;
  is_vip?: boolean;
  can_decide?: boolean;
  invited_by_name?: string | null;
  participant_type: "umkm" | "mitra";
  participant_type_label: string;
  organization_name: string;
  sector_or_industry: string | null;
  location_or_website: string | null;
  is_verified: boolean;
  application_note: string | null;
  contact_name: string | null;
  contact_email: string | null;
  contact_phone: string | null;
  review_note: string | null;
  reviewer_name: string | null;
  reviewed_at: string | null;
  created_at: string;
  status_label?: string;
  attendance_label?: string;
};
type Props = {
  program: {
    id: number;
    title: string;
    category: string | null;
    target_participant: ProgramTarget;
    requirements: string | null;
    quota: number;
    remaining_quota: number;
  };
  applications: Paginated<Application>;
  attendanceRoster: Application[];
  summary: { registered: number; total: number; pending: number; accepted_only: number; confirmed: number; occupied_quota: number; rejected: number; quota: number; remaining_quota: number };
  inviteCandidates: { umkm?: Candidate[]; mitra?: Candidate[] };
  filters: { search: string; participant_type: string; entry_type: string; status: string; view?: string };
  activeView: "selection" | "attendance";
};

const STATUS: Record<AppStatus, { label: string; tone: Tone }> = {
  pending: { label: "Menunggu seleksi", tone: "warning" },
  accepted: { label: "Diterima", tone: "success" },
  confirmed: { label: "Hadir (VIP)", tone: "success" },
  rejected: { label: "Ditolak", tone: "error" },
};

const VIP_STATUS: Record<AppStatus, { label: string; tone: Tone }> = {
  pending: { label: "Menunggu konfirmasi (RSVP)", tone: "warning" },
  accepted: { label: "Hadir (VIP)", tone: "success" },
  confirmed: { label: "Hadir (VIP)", tone: "success" },
  rejected: { label: "Menolak undangan", tone: "error" },
};

function isVipApplication(a: Pick<Application, "entry_type" | "is_vip">): boolean {
  return a.is_vip ?? a.entry_type === "vip_invitation";
}

function isSelectableApplication(a: Pick<Application, "entry_type" | "status" | "is_vip" | "can_decide">): boolean {
  if (typeof a.can_decide === "boolean") {
    return a.can_decide;
  }

  return !isVipApplication(a) && a.status !== "confirmed";
}

function applicationStatusMeta(a: Pick<Application, "entry_type" | "status" | "is_vip" | "status_label">): { label: string; tone: Tone } {
  const base = isVipApplication(a) ? VIP_STATUS[a.status] : STATUS[a.status];

  return a.status_label ? { label: a.status_label, tone: base.tone } : base;
}

/** Dialog keputusan tunggal / massal (FR-15, KSA-127). */
function DecisionDialog({
  target,
  onClose,
  url,
  ids,
}: {
  target: { status: "accepted" | "rejected"; label: string; note?: string | null } | null;
  onClose: () => void;
  url: string;
  ids?: number[];
}) {
  const form = useForm({ status: "accepted", review_note: "", application_ids: [] as number[] });
  const [lastKey, setLastKey] = useState<string | null>(null);
  const key = target ? `${target.status}:${target.label}` : null;
  if (key !== lastKey) {
    setLastKey(key);
    if (target) form.setData({ status: target.status, review_note: target.note ?? "", application_ids: ids ?? [] });
  }
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.transform((d) => (ids ? d : { status: d.status, review_note: d.review_note }));
    form.patch(url, { preserveScroll: true, onSuccess: onClose });
  };
  const errors = form.errors as Record<string, string | undefined>;
  return (
    <Dialog open={Boolean(target)} onOpenChange={(o) => !o && !form.processing && onClose()}>
      <DialogContent>
        <form onSubmit={submit} className="flex flex-col gap-4">
          <DialogHeader>
            <DialogTitle>{target?.status === "accepted" ? "Terima peserta" : "Tolak peserta"}</DialogTitle>
            <DialogDescription>{target?.label}</DialogDescription>
          </DialogHeader>
          <Field
            id="review-note"
            label="Catatan peninjauan"
            hint="Opsional"
            error={errors.review_note || errors.status || errors.decision || errors.application_ids || errors.quota}
          >
            <Textarea id="review-note" rows={3} value={form.data.review_note} onChange={(e) => form.setData("review_note", e.target.value)} />
          </Field>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={onClose} disabled={form.processing}>
              Batal
            </Button>
            <Button type="submit" variant={target?.status === "rejected" ? "destructive" : "default"} disabled={form.processing}>
              Konfirmasi
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

function ApplicationCard({
  a,
  selected,
  onSelect,
  onDecide,
}: {
  a: Application;
  selected: boolean;
  onSelect: (v: boolean) => void;
  onDecide: (s: "accepted" | "rejected") => void;
}) {
  const [open, setOpen] = useState(false);
  const isVip = isVipApplication(a);
  const statusMeta = applicationStatusMeta(a);
  const canDecide = isSelectableApplication(a);
  const timestampPrefix = isVip ? "Diundang" : "Mendaftar";
  const emptyNoteText = isVip ? "Tidak ada pesan undangan." : "Tidak ada catatan pendaftaran.";
  const responseFallbackActor = isVip ? a.organization_name : "Petugas Pemda";
  return (
    <li className="py-4">
      <div className="flex flex-wrap items-start gap-3">
        {canDecide ? (
          <input
            type="checkbox"
            className="mt-1.5 size-4 accent-primary"
            checked={selected}
            onChange={(e) => onSelect(e.target.checked)}
            aria-label={`Pilih ${a.organization_name}`}
          />
        ) : (
          <span className="w-4" />
        )}
        <div className="min-w-0 flex-1 space-y-1">
          <div className="flex flex-wrap items-center gap-2">
            <h3 className="font-semibold text-ink">{a.organization_name}</h3>
            <StatusBadge tone="neutral" dot={false}>
              {a.participant_type_label}
            </StatusBadge>
            {a.is_verified ? <StatusBadge tone="success">Terverifikasi</StatusBadge> : null}
            {a.entry_type === "vip_invitation" ? (
              <StatusBadge tone="info" dot={false}>
                <Crown className="size-3" /> Undangan VIP
              </StatusBadge>
            ) : null}
          </div>
          {a.sector_or_industry ? <p className="text-sm text-ink-muted">{a.sector_or_industry}</p> : null}
          <p className="text-xs text-ink-subtle">
            {timestampPrefix} {wib(a.created_at)}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <StatusBadge tone={statusMeta.tone}>{statusMeta.label}</StatusBadge>
          {canDecide && a.status !== "accepted" ? (
            <Button size="sm" variant="success" onClick={() => onDecide("accepted")}>
              <Check /> Terima
            </Button>
          ) : null}
          {canDecide && a.status !== "rejected" ? (
            <Button size="sm" variant="soft-error" onClick={() => onDecide("rejected")}>
              <X /> Tolak
            </Button>
          ) : null}
          <Button size="icon" variant="ghost" aria-label="Rincian" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
            {open ? <ChevronUp /> : <ChevronDown />}
          </Button>
        </div>
      </div>
      {open ? (
        <div className="mt-3 ml-7 space-y-2 rounded-lg bg-muted/60 p-4 text-sm">
          <p className="text-ink">{a.application_note || emptyNoteText}</p>
          <p className="text-ink-muted">
            Penanggung jawab <strong className="text-ink">{a.contact_name ?? "-"}</strong> · {a.contact_email ?? "-"} ·{" "}
            {a.contact_phone ?? "-"}
          </p>
          {a.location_or_website ? (
            <p className="text-ink-muted">
              {a.participant_type === "umkm" ? "Wilayah" : "Situs web"}: {a.location_or_website}
            </p>
          ) : null}
          {a.reviewed_at || a.review_note ? (
            <p className="border-t border-hairline pt-2 text-xs text-ink-muted">
              {a.review_note || "Tidak ada catatan."}
              {a.reviewed_at ? ` — ${a.reviewer_name ?? responseFallbackActor}, ${wib(a.reviewed_at)}` : ""}
            </p>
          ) : null}
        </div>
      ) : null}
    </li>
  );
}

function AttendanceTable({ roster, quota }: { roster: Application[]; quota: number }) {
  const [entry, setEntry] = useState("all");
  const [type, setType] = useState("all");
  const rows = roster.filter((r) => (entry === "all" || r.entry_type === entry) && (type === "all" || r.participant_type === type));
  return (
    <Card>
      <CardContent className="space-y-4">
        <div className="flex flex-wrap items-center gap-2">
          <StatusBadge tone="success">{roster.filter((r) => r.status === "accepted").length} diterima (umum)</StatusBadge>
          <StatusBadge tone="secondary">{roster.filter((r) => r.status === "confirmed").length} terkonfirmasi (VIP)</StatusBadge>
          <StatusBadge tone="primary">
            Siap hadir {roster.length}/{quota}
          </StatusBadge>
          <div className="ml-auto flex gap-2">
            <Select
              aria-label="Jalur masuk"
              className="w-44"
              value={entry}
              onValueChange={setEntry}
              options={[
                { value: "all", label: "Semua jalur" },
                { value: "application", label: "Pendaftaran umum" },
                { value: "vip_invitation", label: "Undangan VIP" },
              ]}
            />
            <Select
              aria-label="Jenis peserta"
              className="w-40"
              value={type}
              onValueChange={setType}
              options={[
                { value: "all", label: "Semua jenis" },
                { value: "umkm", label: "UMKM" },
                { value: "mitra", label: "Mitra Industri" },
              ]}
            />
          </div>
        </div>
        {rows.length ? (
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>#</TableHead>
                <TableHead>Peserta</TableHead>
                <TableHead>Jenis</TableHead>
                <TableHead>Jalur</TableHead>
                <TableHead>Kontak</TableHead>
                <TableHead>Kehadiran</TableHead>
                <TableHead>Ditetapkan</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.map((r, i) => (
                <TableRow key={r.id}>
                  <TableCell>{i + 1}</TableCell>
                  <TableCell>
                    <p className="font-medium text-ink">{r.organization_name}</p>
                    <p className="text-xs text-ink-muted">
                      {r.sector_or_industry ?? "-"}
                      {r.location_or_website ? ` · ${r.location_or_website}` : ""}
                    </p>
                  </TableCell>
                  <TableCell>{r.participant_type_label}</TableCell>
                  <TableCell>{r.entry_type_label ?? (r.entry_type === "vip_invitation" ? "Undangan VIP" : "Pendaftaran umum")}</TableCell>
                  <TableCell>
                    <p>{r.contact_name ?? "-"}</p>
                    <p className="text-xs text-ink-muted">{r.contact_email ?? "-"}</p>
                    {r.contact_phone ? <p className="text-xs text-ink-muted">{r.contact_phone}</p> : null}
                  </TableCell>
                  <TableCell>
                    <StatusBadge tone="success">{r.attendance_label ?? applicationStatusMeta(r).label}</StatusBadge>
                  </TableCell>
                  <TableCell className="text-xs">{wib(r.reviewed_at || r.created_at)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        ) : (
          <EmptyState
            title={roster.length ? "Tidak ada peserta yang cocok" : "Belum ada peserta siap hadir"}
            description="Peserta diterima dan undangan VIP yang dikonfirmasi tampil di sini."
          />
        )}
      </CardContent>
    </Card>
  );
}

/** FR-15 / FR-27: seleksi pendaftar & daftar hadir terpadu. */
export default function ProgramApplicants({ program, applications, attendanceRoster, summary, inviteCandidates, filters, activeView }: Props) {
  const base = `/pemda/programs/${program.id}/applicants`;
  const [view, setView] = useState(activeView);
  const [f, setF] = useState({
    search: filters.search ?? "",
    participant_type: filters.participant_type ?? "all",
    entry_type: filters.entry_type ?? "all",
    status: filters.status ?? "all",
  });
  const [selected, setSelected] = useState<number[]>([]);
  const [single, setSingle] = useState<{ app: Application; status: "accepted" | "rejected" } | null>(null);
  const [bulk, setBulk] = useState<"accepted" | "rejected" | null>(null);
  const [inviting, setInviting] = useState(false);
  const selectable = useMemo(() => applications.data.filter(isSelectableApplication).map((a) => a.id), [applications.data]);
  const selectedSelectable = useMemo(() => selected.filter((id) => selectable.includes(id)), [selected, selectable]);

  const go = (v: typeof f) =>
    router.get(
      base,
      { ...Object.fromEntries(Object.entries(v).filter(([, x]) => x && x !== "all")), view: view !== "selection" ? view : undefined },
      { preserveState: true, preserveScroll: true, replace: true },
    );
  const set = (k: keyof typeof f, v: string) => {
    const next = { ...f, [k]: v };
    setF(next);
    if (k !== "search") go(next);
  };
  const full = summary.remaining_quota <= 0;

  return (
    <ShellLayout title={`Peserta · ${program.title}`}>
      <PageHeader
        title={program.title}
        description={`${program.category ?? "Umum"} · sasaran ${TARGET_LABEL[program.target_participant]}`}
        crumbs={[{ label: "Program", href: "/pemda/programs" }, { label: "Peserta & seleksi" }]}
        actions={
          <>
            <Button variant="outline" asChild>
              <Link href="/pemda/programs">
                <ArrowLeft /> Program
              </Link>
            </Button>
            <Button onClick={() => setInviting(true)} disabled={full}>
              <Crown /> Undang VIP
            </Button>
          </>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Pendaftar" value={summary.registered ?? summary.total} icon={Users} />
        <StatCard label="Menunggu seleksi" value={summary.pending} icon={Search} tone="warning" />
        <StatCard label="Siap hadir" value={attendanceRoster.length} hint={`${summary.accepted_only} diterima · ${summary.confirmed} VIP`} icon={Check} tone="success" />
        <Card>
          <CardContent className="space-y-2">
            <p className="text-sm text-ink-muted">Kuota terisi</p>
            <p className="text-2xl font-bold text-ink">
              {summary.occupied_quota}/{summary.quota}
            </p>
            <Progress value={summary.quota ? Math.min(100, (summary.occupied_quota / summary.quota) * 100) : 0} aria-label="Kuota terisi" />
            <p className={full ? "text-xs font-medium text-error" : "text-xs text-ink-muted"}>
              {full ? "Kuota penuh" : `Sisa ${summary.remaining_quota} kursi`}
            </p>
          </CardContent>
        </Card>
      </div>
      {program.requirements ? (
        <Card className="mb-6">
          <CardContent className="text-sm">
            <p className="font-semibold text-ink">Persyaratan</p>
            <p className="whitespace-pre-line text-ink-muted">{program.requirements}</p>
          </CardContent>
        </Card>
      ) : null}

      <Tabs value={view} onValueChange={(v) => setView(v as typeof view)}>
        <TabsList>
          <TabsTrigger value="selection">Seleksi pendaftar ({summary.registered ?? summary.total})</TabsTrigger>
          <TabsTrigger value="attendance">Daftar hadir ({attendanceRoster.length})</TabsTrigger>
        </TabsList>
        <TabsContent value="selection">
          <Card>
            <CardContent>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  go(f);
                }}
                className="mb-2 grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_180px_200px]"
              >
                <div className="relative">
                  <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
                  <Input
                    type="search"
                    value={f.search}
                    onChange={(e) => set("search", e.target.value)}
                    placeholder="Cari nama usaha / organisasi"
                    className="pl-9"
                    aria-label="Cari pendaftar"
                  />
                </div>
                <Select
                  aria-label="Jalur masuk"
                  value={f.entry_type}
                  onValueChange={(v) => set("entry_type", v)}
                  options={[
                    { value: "all", label: "Semua jalur" },
                    { value: "application", label: "Pendaftaran umum" },
                    { value: "vip_invitation", label: "Undangan VIP" },
                  ]}
                />
                <Select
                  aria-label="Jenis peserta"
                  value={f.participant_type}
                  onValueChange={(v) => set("participant_type", v)}
                  options={[
                    { value: "all", label: "Semua jenis" },
                    { value: "umkm", label: "UMKM" },
                    { value: "mitra", label: "Mitra Industri" },
                  ]}
                />
                <Select
                  aria-label="Status"
                  value={f.status}
                  onValueChange={(v) => set("status", v)}
                  options={[
                    { value: "all", label: "Semua status" },
                    { value: "pending", label: "Menunggu seleksi / RSVP" },
                    { value: "attending", label: "Siap hadir" },
                    { value: "accepted", label: "Diterima" },
                    { value: "confirmed", label: "Hadir (VIP)" },
                    { value: "rejected", label: "Ditolak" },
                  ]}
                />
              </form>
              {applications.data.length ? (
                <>
                  {selectable.length ? (
                    <div className="flex flex-wrap items-center gap-3 border-b border-hairline py-3 text-sm">
                      <label className="flex items-center gap-2">
                        <input
                          type="checkbox"
                          className="size-4 accent-primary"
                          checked={selectable.every((id) => selectedSelectable.includes(id))}
                          onChange={(e) => setSelected(e.target.checked ? selectable : [])}
                        />
                        Pilih semua ({selectable.length})
                      </label>
                      {selectedSelectable.length ? (
                        <div className="ml-auto flex items-center gap-2">
                          <span className="text-ink-muted">{selectedSelectable.length} dipilih</span>
                          <Button size="sm" variant="success" onClick={() => setBulk("accepted")}>
                            Terima
                          </Button>
                          <Button size="sm" variant="soft-error" onClick={() => setBulk("rejected")}>
                            Tolak
                          </Button>
                        </div>
                      ) : null}
                    </div>
                  ) : null}
                  <ul className="divide-y divide-hairline">
                    {applications.data.map((a) => (
                      <ApplicationCard
                        key={a.id}
                        a={a}
                        selected={selectedSelectable.includes(a.id)}
                        onSelect={(v) => setSelected((s) => (v ? [...s, a.id] : s.filter((x) => x !== a.id)))}
                        onDecide={(status) => setSingle({ app: a, status })}
                      />
                    ))}
                  </ul>
                  <Pagination page={applications} className="mt-4" />
                </>
              ) : (
                <EmptyState
                  icon={Users}
                  title={summary.total ? "Pendaftar tidak ditemukan" : "Belum ada pendaftar"}
                  description={summary.total ? "Ubah kata kunci atau filter." : "Pendaftar akan tampil setelah program dipublikasikan."}
                />
              )}
            </CardContent>
          </Card>
        </TabsContent>
        <TabsContent value="attendance">
          <AttendanceTable roster={attendanceRoster} quota={summary.quota} />
        </TabsContent>
      </Tabs>

      <DecisionDialog
        target={single ? { status: single.status, label: single.app.organization_name, note: single.app.review_note } : null}
        url={single ? `/pemda/programs/${program.id}/applicants/${single.app.id}` : base}
        onClose={() => setSingle(null)}
      />
      <DecisionDialog
        target={bulk ? { status: bulk, label: `${selectedSelectable.length} pendaftar dipilih` } : null}
        url={`/pemda/programs/${program.id}/applicants-bulk`}
        ids={selectedSelectable}
        onClose={() => {
          setBulk(null);
          setSelected([]);
        }}
      />
      <InviteVipDialog open={inviting} onOpenChange={setInviting} program={program} candidates={inviteCandidates} />
    </ShellLayout>
  );
}
