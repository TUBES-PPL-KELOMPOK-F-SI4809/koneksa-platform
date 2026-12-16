import { Head } from "@inertiajs/react";
import AuthLayout from "@/layouts/AuthLayout";
import { LoginForm } from "@/modules/auth/LoginForm";

export default function Login() {
  return (
    <AuthLayout>
      <Head title="Masuk" />
      <LoginForm />
    </AuthLayout>
  );
}
