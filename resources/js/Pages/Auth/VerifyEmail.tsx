import { Head } from "@inertiajs/react";
import AuthLayout from "@/layouts/AuthLayout";
import { VerifyEmailView } from "@/modules/auth/VerifyEmailView";

export default function VerifyEmail() {
  return (
    <AuthLayout>
      <Head title="Verifikasi email" />
      <VerifyEmailView />
    </AuthLayout>
  );
}
