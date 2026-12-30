import AppLayout from "@/src/components/layouts/AppLayout";
import PenjagaHalamanAdmin from "@/src/components/layouts/PenjagaHalamanAdmin";

export default function DashboardLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <AppLayout>
      <PenjagaHalamanAdmin>{children}</PenjagaHalamanAdmin>
    </AppLayout>
  );
}
