import ShellLayout from "@/layouts/ShellLayout";
import { PemdaDashboard } from "@/modules/monitoring/PemdaDashboard";

export default function Monitoring() {
  return (
    <ShellLayout title="Monitoring Pemda">
      <PemdaDashboard />
    </ShellLayout>
  );
}
