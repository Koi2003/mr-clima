# DESIGN.md — Mister Clima S.L.

> **Design specification for Google Stitch and UI generators.**
> Corporate website, repair service hub, and washing machine catalog for **Mister Clima S.L.** (Almoradí, Alicante, Spain).

---

## 1. Product Vision & Brand Overview

* **Company Name:** Mister Clima S.L.
* **Industry:** Home appliance repair technical service (SAT multimarca) + sale of workshop-reconditioned and brand-new washing machines.
* **Location:** Calle Rafael Alberti, 8 — 03160 Almoradí, Alicante (Vega Baja region, Spain).
* **Core Value Proposition:** 
  1. *Honest & Fast Technical Service:* "We fix your appliance. And if it's not worth repairing, we tell you straight."
  2. *Verified Washing Machines:* Unique reconditioned units inspected piece by piece in our physical workshop, plus new boxed units with manufacturer warranty.
  3. *Zero-Risk Purchase:* Free 48-hour in-store reservation to inspect the machine in person, or instant online checkout (card/cash on delivery) with home delivery across Vega Baja.

---

## 2. Design Principles & Anti-Patterns

* **Authentic & Local:** Looks like an established, trustworthy physical repair shop and appliance store with real technicians, not an anonymous drop-shipping site.
* **Clear & Direct (Inspired by HomeServe):** Fast symptom-based fault selector so someone with an emergency breakdown can request a free callback in under 15 seconds.
* **Structured & Technical (Inspired by Droitek):** Rich product specifications for appliances (drum load kg, spin rpm, energy efficiency letter, warranty months, workshop notes).
* **Anti-Patterns (DO NOT DO):**
  * NO flashy saturated gradients (e.g., violet-to-cyan or orange-to-pink).
  * NO default generic Tailwind palette (`sky-600`, cold `slate-*`).
  * NO excessive bubble radiuses (`rounded-3xl` everywhere).
  * NO fake countdown timers, artificial urgency, or aggressive marketing popups.

---

## 3. Design Tokens & Color Palette

### 3.1 Primary & Brand Colors
* **Brand Orange (`primary`):** `#BC4A1F` (Oscurecido desde el `#E06030` del logo para garantizar contraste de accesibilidad AAA con texto blanco).
* **Primary Hover:** `#9E3B15`
* **Primary Soft / Tint:** `#FCECE6` (Dark mode: `#3A2C27`)
* **Petroleum Green (`accent`):** `#1F5F63` (Para elementos de climatización, certificados y compra con envío).
* **Petroleum Soft:** `#E5F0F1` (Dark mode: `#182C2E`)
* **Success Green:** `#2F7D4F` (Garantías verificadas y stock disponible).

### 3.2 Surfaces & Neutrals — Light Mode (Warm & Human)
* **Background Canvas:** `#FAF7F3` / `#F6F3EE` (Superficie cálida orgánica, nunca blanco puro deslumbrante).
* **Card Surface:** `#FFFFFF`
* **Surface Alt / Zebra:** `#F1ECE4`
* **Borders & Dividers:** `#DFD7CC` (Strong: `#C4B9AA`)
* **Text Primary:** `#1F1B18` (Negro cálido carbón).
* **Text Secondary:** `#544C45`
* **Text Muted:** `#7A7067`

### 3.3 Surfaces & Neutrals — Dark Mode (Refined Charcoal Grey)
* **Background Canvas:** `#141518` (Gris neutro profundo, sin tintes marrones excesivos).
* **Card Surface:** `#1F2124`
* **Surface Alt:** `#18191C`
* **Borders & Dividers:** `#36393E` (Strong: `#4D5157`)
* **Text Primary:** `#ECEDEF`
* **Text Secondary:** `#B6BAC0`
* **Text Muted:** `#888D94`
* **Primary Adapted:** `#E8825A`
* **Accent Adapted:** `#5FA8AC`

---

## 4. Typography System

* **Primary Font Family:** `Plus Jakarta Sans`, system-ui, -apple-system, sans-serif.
* **Weights:** 
  * `400` (Regular body copy)
  * `500` (Labels and metadata)
  * `600` (Navigation and badges)
  * `700` (Section headings and button labels)
  * `800` (Hero titles and key metrics)
* **Scale:**
  * Hero Display: `clamp(1.9rem, 3.4vw, 2.75rem)`, `letter-spacing: -0.025em`, `line-height: 1.15`.
  * Section Titles: `clamp(1.4rem, 2.4vw, 2.0rem)`, `font-weight: 800`.
  * Card Titles: `1.05rem` – `1.25rem`, `font-weight: 800`.
  * Body Text: `0.92rem` – `1.0rem`, `line-height: 1.55`.
  * Meta & Specs: `0.75rem` – `0.82rem`, `font-weight: 600`.

---

## 5. Layout & Key Screen Architecture

### 5.1 Sticky Header & Utility Bar
* **Top Utility Bar:** Taller físico en `C/ Rafael Alberti, 8 (Almoradí)` · Desplazamiento en toda la Vega Baja · Garantía por escrito.
* **Main Header:**
  * Left: Brand Logo (`Mr. Clima SL`) with subtle vertical divider + tagline *"Servicio Técnico Multimarcas y Tienda · Almoradí"*.
  * Center: Direct navigation (`Pedir Técnico`, `Lavadoras con Garantía`, `Cómo trabajamos`, `Preguntas Frecuentes`).
  * Right: Direct emergency phone badge (`📞 965 70 09 47`) and WhatsApp button (`WhatsApp 685 94 94 86`).

### 5.2 Hero Section — Dual Conversion Paths
* **Approach A (HomeServe focus):** Interactive diagnostic fault selector:
  1. Quick appliance selector (`Lavadora/Secadora`, `Aire Acondicionado`, `Frigorífico`, `Caldera/Termo`).
  2. Common symptom pills (*"No desagua"*, *"Ruido al centrifugar"*, *"No enfría split"*).
  3. Direct free callback card (*"¿Te llamamos gratis desde el taller en 5 min?"*).
* **Approach B (Hybrid Split Hero 50/50):**
  * Left Column (50%): Urgent repair service with direct callback form.
  * Right Column (50%): Showcase of available washing machines with immediate stock previews and 48h reservation.

### 5.3 Washing Machine Catalog (E-Commerce & Showroom)
* **Categorization / Condition Filter:**
  * `Reacondicionadas en Taller`: Inspected, replacement parts installed, 6-12 months workshop warranty, savings up to 45%.
  * `Nuevas de Fábrica`: Factory sealed, 36 months manufacturer warranty, Class A efficiency.
* **Product Card Anatomy:**
  * Machine illustration / actual photo.
  * Condition badge (`REACONDICIONADA` vs `NUEVA`) + EU Energy Efficiency Class (`A`, `B`, `C`, `D`).
  * Brand and Model (`Bosch Serie 4 WAN28281ES`, `Balay 3TS883BE`, `LG Direct Drive`, etc.).
  * Technical Chips: Load Capacity (e.g., `8 KG`, `9 KG`), Spin Speed (`1400 RPM`), Warranty.
  * Workshop diagnostic note (*"Rodamientos nuevos. Probada en 4 ciclos completos"*).
  * Price with savings badge (*"Antes 429 € · Ahorras 179 €"*).
  * Dual Action CTA:
    1. `Reservar 48h gratis`: Free hold in store for 48 hours without upfront payment.
    2. `Comprar con entrega`: Checkout for home delivery across Vega Baja (Stripe card payment or Cash on Delivery).

### 5.4 Transparency & Trust Comparison Table
* Table comparing Mister Clima vs Home Insurance Call Centers:
  * Direct phone communication with actual technicians vs automated scripts.
  * Honest repair assessment vs forced repair attempts.
  * Physical walk-in shop in Almoradí vs anonymous web forms.

### 5.5 FAQs & Local Contact Footer
* Interactive accordion for common questions (service area in Vega Baja: Orihuela, Torrevieja, Guardamar, Dolores, Catral, etc.).
* Footer with legal business data (Mister Clima S.L., CIF B53870739, physical address, map, phone, email).
