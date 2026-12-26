import { Link } from "@inertiajs/react";
import { ArrowRight } from "lucide-react";
import { type Slice } from "@/components/koneksa/charts";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Button } from "@/components/ui/button";
import {
  ACCOUNT_STAGES,
  PARTNERSHIP_CHART_COLOR,
  PARTNERSHIP_STATUSES,
  partnershipLabel,
} from "@/lib/domain";
import { monthLabel } from "@/lib/format";
import { useHydratedQuery } from "@/lib/hydration";
import { useTRPC } from "@/lib/trpc/client";
import {
  BreakdownChartsRow,
  LatestRegistrationsCard,
  PartnershipChartsRow,
  PemdaKpiGrids,
  RegistrationFunnelCard,
  StalledPartnershipsCard,
} from "./PemdaDashboardSections";

function buildLastSixMonths(): string[] {
  return Array.from({ length: 6 }).map((_, i) => {
    const dt = new Date();
    dt.setDate(1);
    dt.setMonth(dt.getMonth() - (5 - i));
    return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, "0")}`;
  });
}

/** FR-19: ringkasan agregat. Isi proposal tidak pernah ditampilkan, hanya hitungan. */
export function PemdaDashboard() {
  const trpc = useTRPC();
  // Disegarkan berkala: akun baru & aktivitas UMKM/Mitra langsung terlihat di sini.
  const q = useHydratedQuery({
    ...trpc.monitoring.summary.queryOptions(),
    refetchInterval: 20_000,
  });
  const d = q.data;

  const count = (s: string) => d?.partnerships.byStatus.find((x) => x.status === s)?.count ?? 0;
  const slices: Slice[] = PARTNERSHIP_STATUSES.map((s) => ({
    key: s,
    label: partnershipLabel(s),
    value: count(s),
    color: PARTNERSHIP_CHART_COLOR[s],
  }));
  const ongoing = count("ongoing") + count("completion_requested");
  const proposalTotal = d?.proposals.reduce((a, r) => a + r.count, 0) ?? 0;
  const stageCount = (role: "umkm" | "mitra", stage: string) =>
    d?.accounts.byStage.find((r) => r.role === role && r.stage === stage)?.count ?? 0;
  const accountsTotal = d?.accounts.byStage.reduce((a, r) => a + r.count, 0) ?? 0;
  const funnelMax = Math.max(
    1,
    ...ACCOUNT_STAGES.map((s) => stageCount("umkm", s) + stageCount("mitra", s))
  );

  // Lengkapi 6 bulan terakhir agar grafik tren tidak bolong.
  const trend = buildLastSixMonths().map((m) => ({
    label: monthLabel(m),
    value: d?.partnerships.monthly.find((x) => x.month === m)?.count ?? 0,
  }));

  return (
    <>
      <PageHeader
        title="Monitoring Kemitraan Daerah"
        description="Melihat kemitraan mana yang benar-benar berjalan. Data agregat; Pemda tidak dapat mengubah kemitraan."
        crumbs={[{ label: "Pemerintah Daerah" }, { label: "Dashboard" }]}
        actions={
          <Button asChild>
            <Link href="/pemda/kemitraan">
              Daftar kemitraan <ArrowRight />
            </Link>
          </Button>
        }
      />

      <PemdaKpiGrids data={d} ongoing={ongoing} proposalTotal={proposalTotal} />

      <div className="mt-6 grid gap-6 xl:grid-cols-[3fr_2fr]">
        <RegistrationFunnelCard
          isLoading={q.isLoading}
          accountsTotal={accountsTotal}
          newLast7Days={d?.accounts.newLast7Days}
          funnelMax={funnelMax}
          stageCount={stageCount}
        />
        <LatestRegistrationsCard isLoading={q.isLoading} accounts={d?.accounts.latest ?? []} />
      </div>

      <PartnershipChartsRow isLoading={q.isLoading} data={d} trend={trend} slices={slices} />

      <BreakdownChartsRow data={d} proposalTotal={proposalTotal} />

      <StalledPartnershipsCard isLoading={q.isLoading} stalled={d?.stalled ?? []} />
    </>
  );
}
