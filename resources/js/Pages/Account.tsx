import ShellLayout from "@/layouts/ShellLayout";
import { AccountSettings } from "@/modules/auth/AccountSettings";

export default function Account({ dashboardHref }: { dashboardHref: string }) {
  return (
    <ShellLayout title="Pengaturan akun">
      <AccountSettings dashboardHref={dashboardHref} />
    </ShellLayout>
  );
}
