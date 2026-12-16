import { Head } from "@inertiajs/react";
import AuthLayout from "@/layouts/AuthLayout";
import { RegisterForm } from "@/modules/auth/RegisterForm";

export default function Register({ defaultRole }: { defaultRole: "umkm" | "mitra" }) {
  return (
    <AuthLayout>
      <Head title="Daftar" />
      <RegisterForm key={defaultRole} defaultRole={defaultRole} />
    </AuthLayout>
  );
}
