import { Head } from "@inertiajs/react";
import PublicLayout from "@/layouts/PublicLayout";
import { LandingPage, type LandingProps } from "@/modules/landing/LandingPage";

export default function Landing(props: LandingProps) {
  return (
    <PublicLayout>
      <Head title="" />
      <LandingPage {...props} />
    </PublicLayout>
  );
}
