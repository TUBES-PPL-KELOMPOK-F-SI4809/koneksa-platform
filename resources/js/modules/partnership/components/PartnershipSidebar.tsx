import { OrgAvatar } from "@/components/koneksa/OrgAvatar";
import { Card, CardContent } from "@/components/ui/card";
import { formatDateId } from "@/lib/format";
import type { RouterOutputs } from "@/lib/types-router";
import { Row } from "./parts";

type PartnershipData = RouterOutputs["partnership"]["get"];

/** Panel samping profil pihak bermitra dan metadata tanggal/versi kesepakatan. */
export function PartnershipSidebar({ p }: { p: PartnershipData }) {
  const parties = [
    { label: "UMKM", org: p.umkm, id: p.umkmOrgId },
    { label: "Mitra Industri", org: p.mitra, id: p.mitraOrgId },
  ];

  return (
    <aside className="flex flex-col gap-4">
      {parties.map(({ label, org, id: oid }) => (
        <Card key={label}>
          <CardContent className="flex items-center gap-3">
            <OrgAvatar name={org?.name ?? "?"} logoUrl={org?.logoUrl} size="lg" />
            <div className="min-w-0">
              <p className="text-xs font-semibold text-ink-subtle uppercase">
                {label}
                {p.viewer.orgId === oid ? " · Anda" : ""}
              </p>
              <p className="truncate font-semibold text-ink">{org?.name}</p>
              <p className="text-sm text-ink-muted">{org?.city}</p>
            </div>
          </CardContent>
        </Card>
      ))}
      <Card>
        <CardContent className="flex flex-col gap-3 text-sm">
          <Row label="Dibuat" value={formatDateId(p.createdAt)} />
          {p.startedAt ? <Row label="Mulai berjalan" value={formatDateId(p.startedAt)} /> : null}
          {p.completedAt ? <Row label="Selesai" value={formatDateId(p.completedAt)} /> : null}
          {p.cancelledAt ? <Row label="Dibatalkan" value={formatDateId(p.cancelledAt)} /> : null}
          <Row
            label="Versi kesepakatan"
            value={p.currentVersion ? `v${p.currentVersion}` : "—"}
          />
        </CardContent>
      </Card>
    </aside>
  );
}
