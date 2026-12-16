import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Card, CardContent } from "@/components/ui/card";
import { COLLAB_TYPE_LABEL, PARTNERSHIP_TONE, partnershipLabel } from "@/lib/domain";
import { daysSince, timeAgo } from "@/lib/format";
import type { RouterOutputs } from "@/lib/types-router";
import { MediationDialog } from "./MediationDialog";
import { PartnershipActionPanel } from "./PartnershipActionPanel";
import { Stepper } from "./parts";

type PartnershipData = RouterOutputs["partnership"]["get"];

/** Kartu ringkasan status kemitraan, tahapan, panel aksi, dan tombol mediasi (FR-28.1). */
export function PartnershipStatusCard({ p }: { p: PartnershipData }) {
  const canShowMediation = !p.viewer.readOnly && p.status !== "completed" && p.status !== "cancelled";

  return (
    <Card>
      <CardContent className="flex flex-col gap-6">
        <div className="flex flex-wrap items-center gap-2">
          <StatusBadge tone={PARTNERSHIP_TONE[p.status]}>
            {partnershipLabel(p.status)}
          </StatusBadge>
          <span className="rounded-full bg-lightprimary px-2.5 py-1 text-xs font-semibold text-primary">
            {COLLAB_TYPE_LABEL[p.type]}
          </span>
          {p.stalled ? (
            <StatusBadge tone="error">Macet {daysSince(p.lastActivityAt)} hari</StatusBadge>
          ) : null}
          <span className="ml-auto text-xs text-ink-subtle">
            Aktivitas terakhir {timeAgo(p.lastActivityAt)}
          </span>
        </div>
        <Stepper status={p.status} />
        <PartnershipActionPanel p={p} />
        {canShowMediation ? (
          <div className="flex justify-end">
            <MediationDialog partnershipId={p.id} />
          </div>
        ) : null}
      </CardContent>
    </Card>
  );
}
