import { Head, useForm } from "@inertiajs/react";
import { Field } from "@/components/koneksa/Field";
import { Button } from "@/components/ui/button";
import AuthLayout from "@/layouts/AuthLayout";
import { PasswordInput } from "@/modules/auth/components/PasswordInput";

/** Konfirmasi ulang password sebelum aksi sensitif (bawaan Laravel). */
export default function ConfirmPassword() {
  const form = useForm({ password: "" });
  return (
    <AuthLayout>
      <Head title="Konfirmasi password" />
      <div className="rounded-2xl bg-card p-6 shadow-card sm:p-8 dark:border dark:border-hairline">
        <h1 className="text-2xl font-bold text-ink">Konfirmasi password</h1>
        <p className="mt-1.5 text-sm text-ink-muted">
          Area ini sensitif. Masukkan password Anda untuk melanjutkan.
        </p>
        <form
          className="mt-7 flex flex-col gap-5"
          onSubmit={(e) => {
            e.preventDefault();
            form.post("/confirm-password", { onFinish: () => form.reset("password") });
          }}
        >
          <Field id="password" label="Password" required error={form.errors.password}>
            <PasswordInput
              id="password"
              autoComplete="current-password"
              value={form.data.password}
              onChange={(e) => form.setData("password", e.target.value)}
            />
          </Field>
          <Button type="submit" size="lg" loading={form.processing}>
            Konfirmasi
          </Button>
        </form>
      </div>
    </AuthLayout>
  );
}
