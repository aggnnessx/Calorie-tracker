import type { Metadata } from "next";
import { Bebas_Neue, DM_Sans } from "next/font/google";
import { Shell } from "@/components/shell";
import "./globals.css";

const display = Bebas_Neue({ weight: "400", subsets: ["latin"], variable: "--font-display-file" });
const sans = DM_Sans({ subsets: ["latin"], variable: "--font-body-file" });

export const metadata: Metadata = {
  title: "UCA Calorie Tracker",
  description: "Campus cafeteria menu, diary, and a plate that fits today's calories.",
};

export const dynamic = "force-dynamic";

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body className={`${display.variable} ${sans.variable}`} style={{ fontFamily: "var(--font-body-file), var(--font-body)" }}>
        <Shell>{children}</Shell>
      </body>
    </html>
  );
}
