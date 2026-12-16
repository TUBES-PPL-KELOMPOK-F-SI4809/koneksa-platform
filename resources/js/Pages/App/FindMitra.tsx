import ShellLayout from "@/layouts/ShellLayout";
import { OrgTypeGate } from "@/lib/me";
import { MitraSearchView } from "@/modules/proposal/MitraSearchView";

export default function FindMitra() {
  return (
    <ShellLayout title="Cari Mitra">
      <OrgTypeGate type="umkm">
        <MitraSearchView />
      </OrgTypeGate>
    </ShellLayout>
  );
}
