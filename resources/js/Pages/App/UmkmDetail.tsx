import ShellLayout from "@/layouts/ShellLayout";
import { OrgTypeGate } from "@/lib/me";
import type { UmkmProfile } from "@/lib/types";
import { UmkmProfileView } from "@/modules/organization/UmkmProfileView";
import { ProposalCta } from "@/modules/proposal/ProposalCta";

/** Profil UMKM di dalam panel Mitra: melihat profil & mengirim proposal tanpa keluar panel. */
export default function UmkmDetail({ org }: { org: UmkmProfile }) {
  return (
    <ShellLayout title={org.name}>
      <OrgTypeGate type="mitra">
        <UmkmProfileView
          org={org}
          cta={
            <ProposalCta
              receiver={{ id: org.id, name: org.name }}
              needs={org.needs.map((n) => ({
                id: n.id,
                type: n.type,
                title: n.title,
                region: n.region,
                volume: n.volume,
              }))}
            />
          }
          crumbs={[
            { label: "Dashboard", href: "/app" },
            { label: "Cari UMKM", href: "/app/cari" },
            { label: org.name },
          ]}
        />
      </OrgTypeGate>
    </ShellLayout>
  );
}
