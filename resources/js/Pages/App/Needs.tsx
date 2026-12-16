import ShellLayout from "@/layouts/ShellLayout";
import { OrgTypeGate } from "@/lib/me";
import { NeedsView } from "@/modules/organization/NeedsView";

export default function Needs() {
  return (
    <ShellLayout title="Kebutuhan kerja sama">
      <OrgTypeGate type="umkm">
        <NeedsView />
      </OrgTypeGate>
    </ShellLayout>
  );
}
