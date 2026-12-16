import { useState, type FormEvent } from "react";
import { Link, router } from "@inertiajs/react";
import { CalendarDays, MapPin, Megaphone, Search } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Progress } from "@/components/ui/progress";
import { Select } from "@/components/ui/select";
import AdaptiveLayout from "@/layouts/AdaptiveLayout";
import type { Paginated } from "@/lib/laravel";
import { applicationStatus, programStatus, quotaPercent, shortDate, TARGET_LABEL, type ProgramCard } from "@/lib/programs";

type Props = {
  programs: Paginated<ProgramCard>;
  summary: { total_published: number; open_now: number };
  filters: { search?: string; category?: string; target?: string; availability?: string };
  categories: string[];
  targetOptions: { value: string; label: string }[];
  userContext: { can_apply_role: boolean; has_profile: boolean; profile_route: string | null };
};

/** FR-13.2/FR-14: katalog program & event Pemda yang dipublikasikan. */
export default function ProgramsIndex({ programs, summary, filters, categories, targetOptions, userContext }: Props) {
  const [search, setSearch] = useState(filters.search ?? "");
  const [category, setCategory] = useState(filters.category ?? "all");
  const [target, setTarget] = useState(filters.target ?? "all");
  const [availability, setAvailability] = useState(filters.availability ?? "all");
  const hasFilter = search.trim() !== "" || category !== "all" || target !== "all" || availability !== "all";

  const apply = (next: Partial<Record<"category" | "target" | "availability", string>> = {}, e?: FormEvent) => {
    e?.preventDefault();
    const v = { category, target, availability, ...next };
    router.get(
      "/programs",
      {
        search: search || undefined,
        category: v.category !== "all" ? v.category : undefined,
        target: v.target !== "all" ? v.target : undefined,
        availability: v.availability !== "all" ? v.availability : undefined,
      },
      { preserveState: true, preserveScroll: true, replace: true },
    );
  };
  const reset = () => {
    setSearch("");
    setCategory("all");
    setTarget("all");
    setAvailability("all");
    router.get("/programs", {}, { preserveScroll: true, replace: true });
  };

  return (
    <AdaptiveLayout title="Program Pemda">
      <PageHeader
        title="Program & event Pemerintah Daerah"
        description="Pelatihan, inkubasi, sertifikasi, dan temu bisnis untuk UMKM dan Mitra Industri."
        crumbs={[{ label: "Beranda", href: "/" }, { label: "Program Pemda" }]}
        icon={Megaphone}
        actions={
          userContext.can_apply_role ? (
            <Button variant="outline" asChild>
              <Link href="/my-programs">Pendaftaran saya</Link>
            </Button>
          ) : undefined
        }
      />
      <div className="mb-4 flex flex-wrap gap-3 text-sm text-ink-muted">
        <StatusBadge tone="primary">{summary.total_published} program terpublikasi</StatusBadge>
        <StatusBadge tone="success">{summary.open_now} pendaftaran dibuka</StatusBadge>
      </div>
      <Card className="mb-6">
        <CardContent>
          <form role="search" onSubmit={(e) => apply({}, e)} className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_200px_200px_200px_auto]">
            <div className="relative">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                maxLength={150}
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Cari judul, kategori, atau lokasi"
                className="pl-9"
                aria-label="Cari program"
              />
            </div>
            <Select
              aria-label="Filter kategori"
              value={category}
              onValueChange={(v) => {
                setCategory(v);
                apply({ category: v });
              }}
              options={[{ value: "all", label: "Semua kategori" }, ...categories.map((c) => ({ value: c, label: c }))]}
            />
            <Select
              aria-label="Filter sasaran"
              value={target}
              onValueChange={(v) => {
                setTarget(v);
                apply({ target: v });
              }}
              options={[{ value: "all", label: "Semua sasaran" }, ...targetOptions]}
            />
            <Select
              aria-label="Filter status pendaftaran"
              value={availability}
              onValueChange={(v) => {
                setAvailability(v);
                apply({ availability: v });
              }}
              options={[
                { value: "all", label: "Semua status" },
                { value: "open", label: "Pendaftaran dibuka" },
                { value: "closed", label: "Pendaftaran ditutup" },
              ]}
            />
            <Button type="submit">Cari</Button>
          </form>
          {hasFilter ? (
            <Button variant="link" className="mt-2" onClick={reset}>
              Reset semua filter
            </Button>
          ) : null}
        </CardContent>
      </Card>
      {userContext.can_apply_role && !userContext.has_profile ? (
        <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-lightwarning p-4 text-sm">
          <span>Lengkapi profil organisasi agar dapat mendaftar program yang sesuai.</span>
          <Button size="sm" variant="outline" asChild>
            <Link href="/app/profil">Lengkapi profil</Link>
          </Button>
        </div>
      ) : null}
      {programs.data.length ? (
        <>
          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {programs.data.map((p) => {
              const st = programStatus(p);
              return (
                <Card key={p.id} className="flex flex-col">
                  <CardContent className="flex flex-1 flex-col gap-3">
                    <div className="flex flex-wrap gap-2">
                      <StatusBadge tone="primary" dot={false}>
                        {p.category || "Umum"}
                      </StatusBadge>
                      <StatusBadge tone={st.tone}>{st.label}</StatusBadge>
                    </div>
                    <h2 className="text-lg font-semibold text-ink">
                      <Link href={`/programs/${p.id}`} className="hover:text-primary">
                        {p.title}
                      </Link>
                    </h2>
                    <p className="line-clamp-3 text-sm text-ink-muted">{p.description}</p>
                    <div className="flex flex-wrap gap-2">
                      <StatusBadge tone="secondary" dot={false}>
                        Sasaran: {TARGET_LABEL[p.target_participant]}
                      </StatusBadge>
                      {p.my_application ? (
                        <StatusBadge tone={applicationStatus(p.my_application.status).tone}>
                          Terdaftar · {applicationStatus(p.my_application.status).label}
                        </StatusBadge>
                      ) : null}
                    </div>
                    <dl className="space-y-1 text-sm text-ink-muted">
                      <div className="flex items-center gap-2">
                        <CalendarDays className="size-4" aria-hidden="true" />
                        <dt className="sr-only">Pendaftaran</dt>
                        <dd>
                          {shortDate(p.registration_opens_at)} – {shortDate(p.registration_closes_at)}
                        </dd>
                      </div>
                      <div className="flex items-center gap-2">
                        <MapPin className="size-4" aria-hidden="true" />
                        <dt className="sr-only">Lokasi</dt>
                        <dd>{p.location || "Akan diinformasikan"}</dd>
                      </div>
                    </dl>
                    <div className="mt-auto space-y-1.5">
                      <div className="flex justify-between text-xs text-ink-muted">
                        <span>Kuota terisi</span>
                        <span className="tabular-nums">
                          {p.accepted_count} / {p.quota} ({p.remaining_quota} tersisa)
                        </span>
                      </div>
                      <Progress value={quotaPercent(p)} aria-label="Kuota terisi" />
                    </div>
                    <Button asChild>
                      <Link href={`/programs/${p.id}`}>Lihat detail & daftar</Link>
                    </Button>
                  </CardContent>
                </Card>
              );
            })}
          </div>
          <Pagination page={programs} className="mt-6" />
        </>
      ) : (
        <EmptyState
          icon={Megaphone}
          title={summary.total_published ? "Program tidak ditemukan" : "Belum ada program yang dipublikasikan"}
          description={
            summary.total_published
              ? "Ubah kata kunci pencarian atau pilih filter lainnya."
              : "Pemerintah Daerah belum mempublikasikan program atau event baru."
          }
          action={
            hasFilter ? (
              <Button variant="outline" onClick={reset}>
                Reset filter
              </Button>
            ) : undefined
          }
        />
      )}
    </AdaptiveLayout>
  );
}
