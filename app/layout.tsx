import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "InsightAI — Programmatic SEO at Scale",
  description:
    "Generate thousands of unique, search-optimized pages with AI-powered programmatic SEO. Built for teams scaling content on Vercel and WordPress.",
  metadataBase: new URL("https://insightai-seven.vercel.app"),
  openGraph: {
    title: "InsightAI — Programmatic SEO at Scale",
    description:
      "Generate thousands of unique, search-optimized pages with AI-powered programmatic SEO.",
    url: "https://insightai-seven.vercel.app",
    siteName: "InsightAI",
    type: "website",
  },
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
