import ShellLayout from "@/layouts/ShellLayout";
import { ProfileView } from "@/modules/organization/ProfileView";

export default function Profile() {
  return (
    <ShellLayout title="Profil organisasi">
      <ProfileView />
    </ShellLayout>
  );
}
