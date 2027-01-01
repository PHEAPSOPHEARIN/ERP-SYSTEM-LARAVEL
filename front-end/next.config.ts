import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  reactStrictMode: true,
  // The dev-only badge sat on top of the Logout button.
  devIndicators: { appIsrStatus: false },
};

export default nextConfig;
