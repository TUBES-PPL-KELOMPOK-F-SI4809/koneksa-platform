import { Head } from "@inertiajs/react";
import AuthLayout from "@/layouts/AuthLayout";
import { ResetPasswordForm } from "@/modules/auth/ResetPasswordForm";

export default function ResetPassword() {
  return (
    <AuthLayout>
      <Head title="Atur ulang password" />
      <ResetPasswordForm />
    </AuthLayout>
  );
}
