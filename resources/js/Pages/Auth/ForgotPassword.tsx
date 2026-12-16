import { Head } from "@inertiajs/react";
import AuthLayout from "@/layouts/AuthLayout";
import { ForgotPasswordForm } from "@/modules/auth/ForgotPasswordForm";

export default function ForgotPassword() {
  return (
    <AuthLayout>
      <Head title="Lupa password" />
      <ForgotPasswordForm />
    </AuthLayout>
  );
}
