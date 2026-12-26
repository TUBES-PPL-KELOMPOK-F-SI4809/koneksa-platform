import { useQuery } from "@/lib/query";
import { AlertTriangle } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { COLLAB_TYPE_LABEL, PARTNERSHIP_TONE, partnershipLabel } from "@/lib/domain";
import { timeAgo } from "@/lib/format";
import { useTRPC } from "@/lib/trpc/client";
import { usePartnershipSummary, type PartnershipSummary } from "./queries";
import { PartnershipSidebar } from "./components/PartnershipSidebar";
import { PartnershipStatusCard } from "./components/PartnershipStatusCard";
import { PartnershipTabs } from "./components/PartnershipTabs";
import { Stepper } from "./components/parts";

const CRUMBS_BY_BASE: Record<"/app" | "/pemda", { label: string; href?: string }[]> = {
  "/pemda": [
    { label: "Monitoring", href: "/pemda" },
    { label: "Daftar Kemitraan", href: "/pemda/kemitraan" },
  ],
  "/app": [
    { label: "Dashboard", href: "/app" },
    { label: "Kemitraan", href: "/app/kemitraan" },
  ],
};

/**
 * Ringkasan yang sudah ada di cache daftar/dashboard ditampilkan seketika (judul, status,
 * tahapan) sementara detail lengkap (kesepakatan, progres, riwayat) masih dimuat.
 * Panel aksi sengaja tidak ditampilkan sampai data lengkap tiba agar tombol selalu akurat.
 */
function DetailPreview({
  p,
  crumbs,
}: {
  p: PartnershipSummary;
  crumbs: { label: string; href?: string }[];
}) {
  return (
    <>
      <PageHeader title={p.title} crumbs={[...crumbs, { label: p.title }]} />
      <div className="grid gap-6 xl:grid-cols-[1fr_340px]" aria-busy="true">
        <div className="flex min-w-0 flex-col gap-6">
          <Card>
            <CardContent className="flex flex-col gap-6">
              <div className="flex flex-wrap items-center gap-2">
                <StatusBadge tone={PARTNERSHIP_TONE[p.status]}>
                  {partnershipLabel(p.status)}
                </StatusBadge>
                <span className="rounded-full bg-lightprimary px-2.5 py-1 text-xs font-semibold text-primary">
                  {COLLAB_TYPE_LABEL[p.type]}
                </span>
                <span className="ml-auto text-xs text-ink-subtle">
                  Aktivitas terakhir {timeAgo(p.lastActivityAt)}
                </span>
              </div>
              <Stepper status={p.status} />
              <Skeleton className="h-24 rounded-xl" />
            </CardContent>
          </Card>
          <Skeleton className="h-72 rounded-xl" />
        </div>
        <Skeleton className="h-64 rounded-xl" />
      </div>
    </>
  );
}

function DetailSkeleton() {
  return (
    <div className="flex flex-col gap-6">
      <Skeleton className="h-24 rounded-xl" />
      <Skeleton className="h-48 rounded-xl" />
      <Skeleton className="h-72 rounded-xl" />
    </div>
  );
}

export function PartnershipDetail({ id, basePath }: { id: string; basePath: "/app" | "/pemda" }) {
  const trpc = useTRPC();
  const q = useQuery(trpc.partnership.get.queryOptions({ id }));
  const summary = usePartnershipSummary(id);
  const crumbsBase = CRUMBS_BY_BASE[basePath];

  if (q.isLoading) {
    if (summary) return <DetailPreview p={summary} crumbs={crumbsBase} />;
    return <DetailSkeleton />;
  }

  if (q.error || !q.data) {
    return (
      <EmptyState
        icon={AlertTriangle}
        title="Kemitraan tidak ditemukan"
        description="Kemitraan ini tidak ada atau Anda bukan pihak yang terlibat."
      />
    );
  }

  const p = q.data;

  return (
    <>
      <PageHeader title={p.title} crumbs={[...crumbsBase, { label: p.title }]} />

      <div className="grid gap-6 xl:grid-cols-[1fr_340px]">
        <div className="flex min-w-0 flex-col gap-6">
          <PartnershipStatusCard p={p} />
          <PartnershipTabs p={p} />
        </div>

        <PartnershipSidebar p={p} />
      </div>
    </>
  );
}
