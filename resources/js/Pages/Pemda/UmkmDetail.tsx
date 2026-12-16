import ShellLayout from "@/layouts/ShellLayout";
import type { UmkmProfile } from "@/lib/types";
import { UmkmProfileView } from "@/modules/organization/UmkmProfileView";

/** Profil UMKM di dalam area Pemda (read-only) agar sidebar & breadcrumb tetap di /pemda. */
export default function UmkmDetail({ org }: { org: UmkmProfile }) {
  return (
    <ShellLayout title={org.name}>
      <UmkmProfileView
        org={org}
        crumbs={[
          { label: "Monitoring", href: "/pemda" },
          { label: "Direktori UMKM", href: "/pemda/direktori" },
          { label: org.name },
        ]}
      />
    </ShellLayout>
  );
}
