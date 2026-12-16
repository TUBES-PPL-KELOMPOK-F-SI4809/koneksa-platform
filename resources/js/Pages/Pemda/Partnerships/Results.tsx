import { useState, type FormEvent } from "react";
import { Link, router } from "@inertiajs/react";
import { ChevronDown, ChevronUp, ClipboardCheck, FileText, Handshake, Search, Target } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import ShellLayout from "@/layouts/ShellLayout";
import type { Tone } from "@/lib/domain";
import type { Paginated } from "@/lib/laravel";

type Result = {
  result_summary: string;
  activity_realization: string;
  target_achievement: string;
  achievement_status: string;
  achievement_label: string;
  achievement_tone: string;
  achievement_percentage: number | null;
  evaluation_note: string | null;
  recorder?: { name: string; role_label: string } | null;
  recorded_at_formatted?: string | null;
};
type Row = {
  id: number;
  title: string;
  status: string;
  status_label: string;
  status_tone: string;
  cooperation_type: { id: number; name: string } | null;
  business: { name: string; district: string | null } | null;
  partner: { organization_name: string } | null;
  target_goals: string | null;
  period_start: string | null;
  period_end: string | null;
  updates_count: number;
  result: Result | null;
};
type Props = {
  partnerships: Paginated<Row>;
  counts: {
    total_official_partnerships: number;
    ongoing_partnerships: number;
    recorded_results: number;
    achieved_results: number;
    partial_results: number;
    not_achieved_results: number;
    completed_partnerships: number;
  };
  cooperation_summary: { name: string; total_partnerships: number; recorded_results: number; achieved_results: number }[];
  cooperation_types: { id: number; name: string }[];
  filters: { achievement_status: string; partnership_status: string; cooperation_type_id: string; search: string };
};

/** Nada lama (danger) dipetakan ke token design system referensi. */
const tone = (t: string): Tone => (t === "danger" ? "error" : (["primary", "secondary", "success", "warning", "info", "neutral"].includes(t) ? t : "neutral") as Tone);

function ResultRow({ item }: { item: Row }) {
  const [open, setOpen] = useState(false);
  return (
    <li className="py-4">
      <div className="flex flex-wrap items-start gap-3">
        <div className="min-w-0 flex-1 space-y-1.5">
          <div className="flex flex-wrap gap-2">
            <StatusBadge tone={tone(item.status_tone)}>{item.status_label}</StatusBadge>
            {item.result ? (
              <StatusBadge tone={tone(item.result.achievement_tone)}>
                {item.result.achievement_label}
                {item.result.achievement_percentage !== null ? ` (${item.result.achievement_percentage}%)` : ""}
              </StatusBadge>
            ) : (
              <StatusBadge tone="neutral">Belum dicatat</StatusBadge>
            )}
            {item.cooperation_type ? (
              <StatusBadge tone="secondary" dot={false}>
                {item.cooperation_type.name}
              </StatusBadge>
            ) : null}
          </div>
          <h3 className="font-semibold text-ink">
            <Link href={`/pemda/kemitraan/${item.id}`} className="hover:text-primary">
              {item.title}
            </Link>
          </h3>
          <p className="text-sm text-ink-muted">
            UMKM <strong className="text-ink">{item.business?.name ?? "-"}</strong>
            {item.business?.district ? ` · ${item.business.district}` : ""} · Mitra{" "}
            <strong className="text-ink">{item.partner?.organization_name ?? "-"}</strong>
          </p>
          {item.period_start || item.period_end ? (
            <p className="text-xs text-ink-subtle">
              Periode {item.period_start ?? "-"} s.d. {item.period_end ?? "-"}
            </p>
          ) : null}
          {item.result ? (
            <p className="text-sm text-ink">
              <strong>Ringkasan hasil:</strong> {item.result.result_summary}
            </p>
          ) : null}
        </div>
        <Button variant="ghost" size="sm" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
          Rincian {open ? <ChevronUp /> : <ChevronDown />}
        </Button>
      </div>
      {open ? (
        <div className="mt-3 grid gap-3 rounded-lg bg-muted/60 p-4 text-sm md:grid-cols-2">
          {item.target_goals ? (
            <div>
              <p className="font-semibold text-ink">Target kerja sama</p>
              <p className="whitespace-pre-line text-ink-muted">{item.target_goals}</p>
            </div>
          ) : null}
          {item.result ? (
            <>
              <div>
                <p className="font-semibold text-ink">Realisasi kegiatan</p>
                <p className="whitespace-pre-line text-ink-muted">{item.result.activity_realization}</p>
              </div>
              <div>
                <p className="font-semibold text-ink">Pencapaian target</p>
                <p className="whitespace-pre-line text-ink-muted">{item.result.target_achievement}</p>
              </div>
              {item.result.evaluation_note ? (
                <div>
                  <p className="font-semibold text-ink">Catatan evaluasi</p>
                  <p className="whitespace-pre-line text-ink-muted">{item.result.evaluation_note}</p>
                </div>
              ) : null}
              {item.result.recorder ? (
                <p className="text-xs text-ink-subtle md:col-span-2">
                  Dicatat oleh {item.result.recorder.name} ({item.result.recorder.role_label})
                  {item.result.recorded_at_formatted ? ` · ${item.result.recorded_at_formatted}` : ""}
                </p>
              ) : null}
            </>
          ) : null}
          <Link href={`/pemda/kemitraan/${item.id}`} className="text-sm font-medium text-primary hover:underline md:col-span-2">
            Lihat linimasa progres ({item.updates_count})
          </Link>
        </div>
      ) : null}
    </li>
  );
}

/** FR-30.2: rekap hasil kemitraan (non-keuangan, hanya-baca) sebagai bahan evaluasi Pemda. */
export default function PartnershipResults({ partnerships, counts, cooperation_summary, cooperation_types, filters }: Props) {
  const [f, setF] = useState(filters);
  const go = (v: typeof f) =>
    router.get(
      "/pemda/partnership-results",
      {
        achievement_status: v.achievement_status !== "all" ? v.achievement_status : undefined,
        partnership_status: v.partnership_status !== "all" ? v.partnership_status : undefined,
        cooperation_type_id: v.cooperation_type_id || undefined,
        search: v.search.trim() || undefined,
      },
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

  return (
    <ShellLayout title="Rekap hasil kemitraan">
      <PageHeader
        title="Rekap hasil kemitraan"
        description="Evaluasi pemberdayaan UMKM dari realisasi kegiatan dan capaian target. Data keuangan privat tidak ditampilkan."
        crumbs={[{ label: "Monitoring", href: "/pemda" }, { label: "Rekap hasil" }]}
        actions={
          <Button variant="outline" asChild>
            <Link href="/pemda/kemitraan">Daftar kemitraan</Link>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label="Kemitraan resmi"
          value={counts.total_official_partnerships}
          hint={`${counts.ongoing_partnerships} sedang berjalan`}
          icon={Handshake}
        />
        <StatCard
          label="Hasil tercatat"
          value={counts.recorded_results}
          hint={`dari ${counts.total_official_partnerships} kemitraan`}
          icon={FileText}
          tone="secondary"
        />
        <StatCard
          label="Target tercapai"
          value={counts.achieved_results}
          hint={`${counts.partial_results} sebagian · ${counts.not_achieved_results} belum`}
          icon={Target}
          tone="success"
        />
        <StatCard label="Kemitraan selesai" value={counts.completed_partnerships} icon={ClipboardCheck} tone="info" />
      </div>
      {cooperation_summary.length ? (
        <Card className="mb-6">
          <CardHeader>
            <CardTitle>Menurut jenis kerja sama</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            {cooperation_summary.map((r) => (
              <div key={r.name} className="rounded-xl border border-hairline p-4">
                <p className="font-semibold text-ink">{r.name}</p>
                <p className="mt-1 text-sm text-ink-muted">
                  Kemitraan <strong className="text-ink">{r.total_partnerships}</strong> · tercatat{" "}
                  <strong className="text-ink">{r.recorded_results}</strong> · tercapai{" "}
                  <strong className="text-ink">{r.achieved_results}</strong>
                </p>
              </div>
            ))}
          </CardContent>
        </Card>
      ) : null}
      <Card>
        <CardContent>
          <form onSubmit={submit} className="mb-2 grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_200px_200px_200px_auto]">
            <div className="relative">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                value={f.search}
                onChange={(e) => set("search", e.target.value)}
                placeholder="Cari judul, UMKM, kecamatan, atau Mitra"
                className="pl-9"
                aria-label="Cari rekap kemitraan"
              />
            </div>
            <Select
              aria-label="Pencapaian target"
              value={f.achievement_status}
              onValueChange={(v) => set("achievement_status", v)}
              options={[
                { value: "all", label: "Semua capaian" },
                { value: "recorded", label: "Sudah ada hasil" },
                { value: "achieved", label: "Target tercapai" },
                { value: "partial", label: "Tercapai sebagian" },
                { value: "not_achieved", label: "Belum tercapai" },
                { value: "unrecorded", label: "Belum dicatat" },
              ]}
            />
            <Select
              aria-label="Status kemitraan"
              value={f.partnership_status}
              onValueChange={(v) => set("partnership_status", v)}
              options={[
                { value: "all", label: "Semua status resmi" },
                { value: "ongoing", label: "Sedang berjalan" },
                { value: "completed", label: "Selesai" },
                { value: "accepted", label: "Diterima (siap mulai)" },
                { value: "terminated", label: "Dihentikan" },
              ]}
            />
            <Select
              aria-label="Jenis kerja sama"
              value={f.cooperation_type_id}
              onValueChange={(v) => set("cooperation_type_id", v)}
              options={[{ value: "", label: "Semua jenis" }, ...cooperation_types.map((c) => ({ value: String(c.id), label: c.name }))]}
            />
            <Button type="submit" variant="outline">
              Cari
            </Button>
          </form>
          {partnerships.data.length ? (
            <>
              <ul className="divide-y divide-hairline">
                {partnerships.data.map((p) => (
                  <ResultRow key={p.id} item={p} />
                ))}
              </ul>
              <Pagination page={partnerships} className="mt-4" />
            </>
          ) : (
            <EmptyState title="Belum ada rekap hasil" description="Tidak ada kemitraan resmi yang sesuai dengan filter." />
          )}
        </CardContent>
      </Card>
    </ShellLayout>
  );
}
