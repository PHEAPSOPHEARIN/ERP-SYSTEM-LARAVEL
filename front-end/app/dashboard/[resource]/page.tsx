'use client';

import { useParams } from 'next/navigation';
import ResourcePage from '@/components/ResourcePage';
import { RESOURCES, can } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

export default function Page() {
  const { resource: key } = useParams<{ resource: string }>();
  const role = useAuthStore((s) => s.user?.role);
  const resource = RESOURCES[key];

  if (!resource) return <p>រកមិនឃើញទំព័រ Page not found.</p>;
  if (!can(role, resource.read)) return <p>អ្នកមិនមានសិទ្ធិចូលទំព័រនេះទេ។</p>;

  return <ResourcePage key={key} resource={resource} />;
}
