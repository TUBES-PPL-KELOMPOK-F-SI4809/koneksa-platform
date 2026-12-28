import { useState, type FormEvent } from "react";
import { Link, router } from "@inertiajs/react";
import { ChevronDown, ChevronUp, ClipboardList, Clock, Search, ThumbsUp, XCircle } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import ShellLayout from "@/layouts/ShellLayout";
import type { Paginated } from "@/lib/laravel";
import { applicationStatus, wib, type ProgramCard } from "@/lib/programs";

type Application = {
  id: number;
  status: string;
  entry_type: "application" | "vip_invitation";
  created_at: string;
  reviewed_at: string | null;
  application_note: string | null;
  review_note: string | null;
  program: (ProgramCard & { starts_at: string | null }) | null;
};
type Props = {
  applications: Paginated<Application>;
  summary: { total: number; pending: number; accepted: number; rejected: number };
  filters: { search?: string; status?: string };
  hasProfile: boolean;
  organizationName: string;
};

function ApplicationRow({ item }: { item: Application }) {
  const [open, setOpen] = useState(false);
  const st = applicationStatus(item.status);
  return (
    <li className="py-4">
      <div className="flex flex-wrap items-start gap-3">
        <div className="min-w-0 flex-1 space-y-1.5">
          <h3 className="font-semibold text-ink">
            {item.program ? (
              <Link href={`/programs/${item.program.id}`} className="hover:text-primary">
                {item.program.title}
              </Link>
            ) : (
              "Program dihapus"
            )}
          </h3>
          <div className="flex flex-wrap gap-2">
            <StatusBadge tone="primary" dot={false}>
              {item.program?.category || "Umum"}
            </StatusBadge>
            <StatusBadge tone="secondary" dot={false}>
              {item.entry_type === "vip_invitation" ? "Undangan VIP" : "Pendaftaran umum"}
            </StatusBadge>
          </div>
          <p className="text-xs text-ink-muted">
            Diajukan {wib(item.created_at)}
            {item.program ? ` · pelaksanaan ${wib(item.program.starts_at)}` : ""}
          </p>
        </div>
        <StatusBadge tone={st.tone}>{st.label}</StatusBadge>
        <Button variant="ghost" size="sm" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
          Rincian {open ? <ChevronUp /> : <ChevronDown />}
        </Button>
      </div>
      {open ? (
        <div className="mt-3 grid gap-3 rounded-lg bg-muted/60 p-4 text-sm sm:grid-cols-2">
          <div>
            <p className="font-semibold text-ink">Catatan pendaftaran Anda</p>
            <p className="text-ink-muted">{item.application_note || "Tidak ada catatan pendaftaran."}</p>
          </div>
          <div>
            <p className="font-semibold text-ink">Keputusan & catatan Pemda</p>
            <p className="text-ink-muted">{item.review_note || "Belum ada catatan peninjauan."}</p>
            {item.reviewed_at ? <p className="text-xs text-ink-subtle">Ditinjau {wib(item.reviewed_at)}</p> : null}
          </div>
          {item.program ? (
            <p className="text-ink-muted sm:col-span-2">
              Lokasi: {item.program.location || "Akan diinformasikan"} ·{" "}
              <Link href={`/programs/${item.program.id}`} className="font-medium text-primary hover:underline">
                Buka detail program
              </Link>
            </p>
          ) : null}
        </div>
      ) : null}
    </li>
  );
}

function MyApplicationsContent({
  hasProfile,
  applications,
  totalSummary,
  hasFilter,
}: {
  hasProfile: boolean;
  applications: Paginated<Application>;
  totalSummary: number;
  hasFilter: boolean;
}) {
  if (!hasProfile) {
    return (
      <EmptyState
        title="Profil organisasi belum dilengkapi"
        description="Lengkapi profil terlebih dahulu sebelum mendaftar program pemerintah."
        action={
          <Button asChild>
            <Link href="/app/profil">Lengkapi profil</Link>
          </Button>
        }
      />
    );
  }

  if (!applications.data.length) {
    return (
      <EmptyState
        title={totalSummary ? "Pendaftaran tidak ditemukan" : "Belum ada pendaftaran program"}
        description={
          totalSummary ? "Coba kata kunci atau status lainnya." : "Anda belum mendaftar program atau event pemerintah mana pun."
        }
        action={
          hasFilter ? undefined : (
            <Button asChild>
              <Link href="/programs">Lihat program terbuka</Link>
            </Button>
          )
        }
      />
    );
  }

  return (
    <>
      <ul className="divide-y divide-hairline">
        {applications.data.map((a) => (
          <ApplicationRow key={a.id} item={a} />
        ))}
      </ul>
      <Pagination page={applications} className="mt-4" />
    </>
  );
}

/** FR-14.2: riwayat pendaftaran program milik UMKM/Mitra. */
export default function MyApplications({ applications, summary, filters, hasProfile, organizationName }: Props) {
  const [search, setSearch] = useState(filters.search ?? "");
  const [status, setStatus] = useState(filters.status ?? "all");
  const apply = (s = status, e?: FormEvent) => {
    e?.preventDefault();
    router.get(
      "/my-programs",
      { search: search || undefined, status: s !== "all" ? s : undefined },
      { preserveState: true, preserveScroll: true, replace: true },
    );
  };
  const hasFilter = Boolean(search) || status !== "all";

  return (
    <ShellLayout title="Pendaftaran program">
      <PageHeader
        title="Pendaftaran program"
        description={`Pantau status pendaftaran kegiatan pemerintah untuk ${organizationName}.`}
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Pendaftaran program" }]}
        actions={
          <Button asChild>
            <Link href="/programs">Jelajahi program</Link>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total pendaftaran" value={summary.total} icon={ClipboardList} />
        <StatCard label="Menunggu review" value={summary.pending} icon={Clock} tone="warning" />
        <StatCard label="Diterima / terkonfirmasi" value={summary.accepted} icon={ThumbsUp} tone="success" />
        <StatCard label="Ditolak" value={summary.rejected} icon={XCircle} tone="error" />
      </div>
      <Card>
        <CardContent>
          <form role="search" onSubmit={(e) => apply(status, e)} className="mb-2 grid gap-3 sm:grid-cols-[minmax(0,1fr)_220px_auto]">
            <div className="relative">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                maxLength={150}
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Cari judul program"
                className="pl-9"
                aria-label="Cari nama program"
              />
            </div>
            <Select
              aria-label="Filter status"
              value={status}
              onValueChange={(v) => {
                setStatus(v);
                apply(v);
              }}
              options={[
                { value: "all", label: "Semua status" },
                { value: "pending", label: "Menunggu review" },
                { value: "accepted", label: "Diterima" },
                { value: "confirmed", label: "Terkonfirmasi" },
                { value: "rejected", label: "Ditolak" },
              ]}
            />
            <Button type="submit" variant="outline">
              Cari
            </Button>
          </form>
          <MyApplicationsContent
            hasProfile={hasProfile}
            applications={applications}
            totalSummary={summary.total}
            hasFilter={hasFilter}
          />
        </CardContent>
      </Card>
    </ShellLayout>
  );
}
