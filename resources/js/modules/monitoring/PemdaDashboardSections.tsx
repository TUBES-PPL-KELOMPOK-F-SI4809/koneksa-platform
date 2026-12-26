import { Link } from "@inertiajs/react";
import {
  AlertTriangle,
  ArrowRight,
  BadgeCheck,
  Building2,
  CalendarDays,
  ChevronRight,
  ClipboardCheck,
  FileText,
  Handshake,
  LifeBuoy,
  Store,
  Trophy,
  UserPlus,
  Users,
} from "lucide-react";
import { DonutChart, HBarChart, Legend, TrendChart, type Slice } from "@/components/koneksa/charts";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import {
  ACCOUNT_STAGES,
  ACCOUNT_STAGE_LABEL,
  ACCOUNT_STAGE_TONE,
  COLLAB_TYPE_LABEL,
  PROPOSAL_STATUSES,
  PROPOSAL_TONE,
  STALLED_DAYS,
  proposalLabel,
} from "@/lib/domain";
import { formatRupiahCompact, timeAgo } from "@/lib/format";
import type { MonitoringSummaryData } from "@/lib/types";
import { PartnershipRow } from "@/modules/partnership/PartnershipRow";

function dashOr<T extends string | number>(ready: boolean, value: T): T | string {
  return ready ? value : "–";
}

export function PemdaKpiGrids({
  data,
  ongoing,
  proposalTotal,
}: {
  data: MonitoringSummaryData | undefined;
  ongoing: number;
  proposalTotal: number;
}) {
  const ready = Boolean(data);

  return (
    <>
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-3 2xl:grid-cols-6">
        <StatCard
          tone="primary"
          icon={Store}
          label="UMKM terdaftar"
          value={dashOr(ready, data?.orgs.umkmTotal ?? 0)}
          hint={data ? `${data.orgs.umkmPublished} terpublikasi` : undefined}
          href="/pemda/pelaku-usaha?role=umkm"
        />
        <StatCard
          tone="info"
          icon={BadgeCheck}
          label="Terverifikasi"
          value={dashOr(ready, (data?.orgs.umkmVerified ?? 0) + (data?.orgs.mitraVerified ?? 0))}
          hint={data ? `${data.orgs.umkmVerified} UMKM · ${data.orgs.mitraVerified} Mitra` : undefined}
        />
        <StatCard
          tone="secondary"
          icon={Building2}
          label="Mitra Industri"
          value={dashOr(ready, data?.orgs.mitraTotal ?? 0)}
          href="/pemda/pelaku-usaha?role=mitra"
        />
        <StatCard tone="warning" icon={FileText} label="Proposal" value={dashOr(ready, proposalTotal)} />
        <StatCard
          tone="success"
          icon={Handshake}
          label="Kemitraan berjalan"
          value={dashOr(ready, ongoing)}
          href="/pemda/kemitraan?status=ongoing"
        />
        <StatCard
          tone="error"
          icon={AlertTriangle}
          label={`Macet > ${STALLED_DAYS} hari`}
          value={dashOr(ready, data?.partnerships.stalledCount ?? 0)}
          href="/pemda/kemitraan?stalled=1"
        />
      </div>

      {/* FR-19 (Jira): verifikasi administratif, program & peserta, mediasi. */}
      <div className="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard
          tone="warning"
          icon={ClipboardCheck}
          label="Verifikasi menunggu"
          value={dashOr(ready, data?.verifications.pending ?? 0)}
          hint={
            data
              ? `${data.verifications.approved} disetujui · ${data.verifications.rejected} ditolak`
              : undefined
          }
          href="/pemda/verifications?status=pending"
        />
        <StatCard
          tone="secondary"
          icon={CalendarDays}
          label="Program dipublikasikan"
          value={dashOr(ready, data?.programs.published ?? 0)}
          hint={data ? `dari ${data.programs.total} program` : undefined}
          href="/pemda/programs"
        />
        <StatCard
          tone="success"
          icon={Users}
          label="Peserta program"
          value={dashOr(ready, data?.programs.participants ?? 0)}
          hint={data ? `${data.programs.applications} pendaftar · ${data.programs.pending} menunggu` : undefined}
          href="/pemda/programs"
        />
        <StatCard
          tone="info"
          icon={LifeBuoy}
          label="Mediasi terbuka"
          value={dashOr(ready, data?.mediationsOpen ?? 0)}
          href="/pemda/mediation"
        />
      </div>
    </>
  );
}

export function RegistrationFunnelCard({
  isLoading,
  accountsTotal,
  newLast7Days,
  funnelMax,
  stageCount,
}: {
  isLoading: boolean;
  accountsTotal: number;
  newLast7Days: number | undefined;
  funnelMax: number;
  stageCount: (role: "umkm" | "mitra", stage: string) => number;
}) {
  return (
    <Card>
      <CardHeader>
        <div>
          <CardTitle className="flex items-center gap-2">
            <Users className="size-5 text-primary" aria-hidden="true" /> Pendaftaran pelaku usaha
          </CardTitle>
          <CardDescription>
            {newLast7Days !== undefined
              ? `${accountsTotal} akun · ${newLast7Days} baru dalam 7 hari`
              : "Akun UMKM & Mitra dari registrasi hingga terverifikasi"}
          </CardDescription>
        </div>
        <Button variant="ghost" size="sm" asChild>
          <Link href="/pemda/pelaku-usaha">
            Lihat semua <ArrowRight />
          </Link>
        </Button>
      </CardHeader>
      <CardContent className="flex flex-col gap-4">
        {isLoading ? (
          <Skeleton className="h-44 rounded-xl" />
        ) : (
          ACCOUNT_STAGES.map((s) => {
            const u = stageCount("umkm", s);
            const m = stageCount("mitra", s);
            return (
              <Link
                key={s}
                href={`/pemda/pelaku-usaha?stage=${s}`}
                className="group flex items-center gap-3 rounded-lg focus-visible:ring-[3px] focus-visible:ring-primary/25 focus-visible:outline-none"
              >
                <StatusBadge
                  tone={ACCOUNT_STAGE_TONE[s]}
                  className="w-32 justify-start transition group-hover:ring-2 group-hover:ring-primary/20"
                >
                  {ACCOUNT_STAGE_LABEL[s]}
                </StatusBadge>
                <div className="flex h-2.5 flex-1 overflow-hidden rounded-full bg-muted">
                  <div
                    className="h-full bg-primary transition-all"
                    style={{ width: `${(u / funnelMax) * 100}%` }}
                    title={`UMKM: ${u}`}
                  />
                  <div
                    className="h-full bg-secondary transition-all"
                    style={{ width: `${(m / funnelMax) * 100}%` }}
                    title={`Mitra: ${m}`}
                  />
                </div>
                <span className="w-28 text-right text-xs text-ink-muted tabular-nums">
                  {u} UMKM · {m} Mitra
                </span>
              </Link>
            );
          })
        )}
        <div className="flex gap-4 text-xs text-ink-muted">
          <span className="flex items-center gap-1.5">
            <span className="size-2.5 rounded-full bg-primary" /> UMKM
          </span>
          <span className="flex items-center gap-1.5">
            <span className="size-2.5 rounded-full bg-secondary" /> Mitra Industri
          </span>
        </div>
      </CardContent>
    </Card>
  );
}

function LatestRegistrationsContent({
  isLoading,
  accounts,
}: {
  isLoading: boolean;
  accounts: MonitoringSummaryData["accounts"]["latest"];
}) {
  if (isLoading) {
    return <Skeleton className="h-44 rounded-xl" />;
  }
  if (!accounts.length) {
    return (
      <EmptyState
        icon={UserPlus}
        title="Belum ada pendaftar"
        description="Akun UMKM dan Mitra baru akan muncul di sini begitu mendaftar."
      />
    );
  }

  return (
    <ul className="-mx-3 flex flex-col divide-y divide-hairline">
      {accounts.map((a) => (
        <li key={a.userId}>
          <Link
            href={`/pemda/pelaku-usaha/${a.userId}`}
            className="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 transition-[background-color,box-shadow,transform] duration-200 ease-out hover:-translate-y-px hover:bg-accent/70 hover:shadow-sm focus-visible:bg-accent/70 focus-visible:ring-[3px] focus-visible:ring-primary/25 focus-visible:outline-none active:translate-y-0 motion-reduce:transition-none motion-reduce:hover:translate-y-0"
          >
            <span
              aria-hidden="true"
              className="absolute inset-y-2 left-0 w-0.5 origin-center scale-y-0 rounded-full bg-primary transition-transform duration-200 ease-out group-hover:scale-y-100 group-focus-visible:scale-y-100"
            />
            <span className="min-w-0 flex-1 transition-transform duration-200 ease-out group-hover:translate-x-1 motion-reduce:transition-none motion-reduce:group-hover:translate-x-0">
              <span className="block truncate text-sm font-semibold text-ink transition-colors group-hover:text-primary">
                {a.orgName ?? a.name}
              </span>
              <span className="text-xs text-ink-subtle">
                {a.role === "umkm" ? "UMKM" : "Mitra Industri"} · {timeAgo(a.registeredAt)}
              </span>
            </span>
            <StatusBadge tone={ACCOUNT_STAGE_TONE[a.stage]}>{ACCOUNT_STAGE_LABEL[a.stage]}</StatusBadge>
            <ChevronRight
              aria-hidden="true"
              className="-ml-1 size-4 shrink-0 text-primary opacity-0 transition-[opacity,transform] duration-200 ease-out group-hover:translate-x-0.5 group-hover:opacity-100 group-focus-visible:opacity-100 motion-reduce:transition-none"
            />
          </Link>
        </li>
      ))}
    </ul>
  );
}

export function LatestRegistrationsCard({
  isLoading,
  accounts,
}: {
  isLoading: boolean;
  accounts: MonitoringSummaryData["accounts"]["latest"];
}) {
  return (
    <Card>
      <CardHeader>
        <div>
          <CardTitle className="flex items-center gap-2">
            <UserPlus className="size-5 text-primary" aria-hidden="true" /> Pendaftar terbaru
          </CardTitle>
          <CardDescription>Langsung tercatat saat registrasi</CardDescription>
        </div>
      </CardHeader>
      <CardContent>
        <LatestRegistrationsContent isLoading={isLoading} accounts={accounts} />
      </CardContent>
    </Card>
  );
}

export function PartnershipChartsRow({
  isLoading,
  data,
  trend,
  slices,
}: {
  isLoading: boolean;
  data: MonitoringSummaryData | undefined;
  trend: Array<{ label: string; value: number }>;
  slices: Slice[];
}) {
  return (
    <div className="mt-6 grid gap-6 xl:grid-cols-[2fr_1fr]">
      <Card>
        <CardHeader>
          <div>
            <CardTitle>Kemitraan baru per bulan</CardTitle>
            <CardDescription>6 bulan terakhir</CardDescription>
          </div>
          {data ? (
            <div className="flex gap-6">
              <div>
                <p className="text-xs text-ink-muted">Selesai</p>
                <p className="text-lg font-bold text-ink">{data.partnerships.completedCount}</p>
              </div>
              <div>
                <p className="text-xs text-ink-muted">Nilai deklaratif</p>
                <p className="text-lg font-bold text-ink">
                  {formatRupiahCompact(data.partnerships.declaredValueIdr)}
                </p>
              </div>
            </div>
          ) : null}
        </CardHeader>
        <CardContent>
          {isLoading ? <Skeleton className="h-64 rounded-xl" /> : <TrendChart data={trend} />}
        </CardContent>
      </Card>
      <Card>
        <CardHeader>
          <div>
            <CardTitle>Kemitraan per status</CardTitle>
            <CardDescription>Seluruh kemitraan tercatat</CardDescription>
          </div>
        </CardHeader>
        <CardContent className="flex flex-col gap-5">
          {isLoading ? (
            <Skeleton className="mx-auto size-48 rounded-full" />
          ) : (
            <DonutChart data={slices} centerLabel="Kemitraan" />
          )}
          <Legend data={slices} />
        </CardContent>
      </Card>
    </div>
  );
}

export function BreakdownChartsRow({
  data,
  proposalTotal,
}: {
  data: MonitoringSummaryData | undefined;
  proposalTotal: number;
}) {
  const byType = data?.partnerships.byType ?? [];
  const byCategory = data?.orgs.umkmByCategory ?? [];
  const proposals = data?.proposals ?? [];

  return (
    <div className="mt-6 grid gap-6 lg:grid-cols-3">
      <Card>
        <CardHeader>
          <CardTitle>Jenis kerja sama</CardTitle>
        </CardHeader>
        <CardContent>
          {byType.length ? (
            <HBarChart
              data={byType.map((t) => ({
                label: COLLAB_TYPE_LABEL[t.type],
                value: t.count,
              }))}
              height={220}
              color="var(--primary)"
            />
          ) : (
            <Skeleton className="h-52 rounded-xl" />
          )}
        </CardContent>
      </Card>
      <Card>
        <CardHeader>
          <CardTitle>UMKM per kategori</CardTitle>
        </CardHeader>
        <CardContent>
          {byCategory.length ? (
            <HBarChart
              data={byCategory.map((c) => ({ label: c.category, value: c.count }))}
              height={220}
            />
          ) : (
            <Skeleton className="h-52 rounded-xl" />
          )}
        </CardContent>
      </Card>
      <Card>
        <CardHeader>
          <CardTitle>Proposal per status</CardTitle>
        </CardHeader>
        <CardContent className="flex flex-col gap-3">
          {PROPOSAL_STATUSES.map((s) => {
            const n = proposals.find((r) => r.status === s)?.count ?? 0;
            const pct = proposalTotal ? Math.round((n / proposalTotal) * 100) : 0;
            return (
              <div key={s} className="flex items-center gap-3">
                <StatusBadge tone={PROPOSAL_TONE[s]} className="w-36 justify-start">
                  {proposalLabel(s)}
                </StatusBadge>
                <div className="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                  <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${pct}%` }} />
                </div>
                <span className="w-8 text-right text-sm font-semibold text-ink tabular-nums">{n}</span>
              </div>
            );
          })}
        </CardContent>
      </Card>
    </div>
  );
}

function StalledPartnershipsContent({
  isLoading,
  stalled,
}: {
  isLoading: boolean;
  stalled: MonitoringSummaryData["stalled"];
}) {
  if (isLoading) {
    return <Skeleton className="h-20 rounded-xl" />;
  }
  if (!stalled.length) {
    return (
      <EmptyState
        icon={Trophy}
        title="Tidak ada kemitraan macet"
        description="Semua kemitraan yang berjalan memiliki aktivitas dalam 14 hari terakhir."
      />
    );
  }

  return stalled.map((p) => <PartnershipRow key={p.id} p={p} href={`/pemda/kemitraan/${p.id}`} />);
}

export function StalledPartnershipsCard({
  isLoading,
  stalled,
}: {
  isLoading: boolean;
  stalled: MonitoringSummaryData["stalled"];
}) {
  return (
    <Card className="mt-6">
      <CardHeader>
        <div>
          <CardTitle className="flex items-center gap-2">
            <AlertTriangle className="size-5 text-warning" aria-hidden="true" /> Kemitraan macet
          </CardTitle>
          <CardDescription>
            Berjalan tetapi tanpa aktivitas lebih dari {STALLED_DAYS} hari — kandidat tindak lanjut pembinaan.
          </CardDescription>
        </div>
        <Button variant="ghost" size="sm" asChild>
          <Link href="/pemda/kemitraan?stalled=1">
            Lihat semua <ArrowRight />
          </Link>
        </Button>
      </CardHeader>
      <CardContent className="flex flex-col gap-3">
        <StalledPartnershipsContent isLoading={isLoading} stalled={stalled} />
      </CardContent>
    </Card>
  );
}
