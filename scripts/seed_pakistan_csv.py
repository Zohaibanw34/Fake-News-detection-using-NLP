"""Create starter Pakistan-context CSVs (English + sample Urdu). Replace with full BET / Urdu corpora."""
from __future__ import annotations

from pathlib import Path

import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "data" / "pakistan"


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)

    real_rows = [
        {
            "title": "IMF board concludes Article IV consultation with Pakistan",
            "text": "The IMF noted ongoing fiscal consolidation in Pakistan and stressed structural reforms in energy and tax administration. Officials in Islamabad said Gwadar port activities continue under revised timelines. Economists in Lahore expect inflation to moderate if global commodity prices remain stable.",
            "subject": "economy",
            "date": "2024-01-15",
        },
        {
            "title": "Karachi traffic police announce new signal timings on Shahrah-e-Faisal",
            "text": "Citizens coming from Gulistan-e-Jauhar toward Saddar should expect adjusted green phases during evening rush hour. The Sindh government asked commuters to use public buses where possible.",
            "subject": "city",
            "date": "2024-02-01",
        },
        {
            "title": "Punjab Health Department opens vaccination desk in Rawalpindi teaching hospital",
            "text": "Parents from Chakwal and Attock may walk in for routine immunization on listed weekdays. Hospital administration clarified that NIC is required for child registration.",
            "subject": "health",
            "date": "2024-02-10",
        },
        {
            "title": "وزیر اعظم کا دورہ لاہور، میٹرو بس منصوبے کا جائزہ",
            "text": "وزیر اعظم نے لاہور میں میٹرو بس سروس کے اندراجات کا معائنہ کیا اور حکام کو ٹائم لائن کی سختی سے پابندی کرنے کی ہدایت کی۔",
            "subject": "urdu",
            "date": "2024-03-01",
        },
        {
            "title": "ICC announces schedule patch; Pakistan venues under floodlights review",
            "text": "Hosts confirmed Lahore and Rawalpindi strips will be monitored for dew factor. Ticket refunds for rained-out sessions will follow PCB policy published online.",
            "subject": "sports",
            "date": "2024-03-12",
        },
    ]

    fake_rows = [
        {
            "title": "SHOCKING: Karachi airport to close forever next week (Army insider leaked)",
            "text": "A viral WhatsApp forward claims the federal government will shut Jinnah International permanently with no official letter. Experts call the message recycled from 2018 hoaxes; no ministry notification exists.",
            "subject": "hoax",
            "date": "2024-01-20",
        },
        {
            "title": "Scientists in Islamabad cured diabetes with one kitchen spice — doctors hate this trick",
            "text": "The article promises overnight reversal of Type-2 using secret masala. Health ministry spokespersons reiterated that such posts mislead patients and delay real treatment.",
            "subject": "health-fake",
            "date": "2024-02-05",
        },
        {
            "title": "کراچی میں اجنبی جہاز گر کر تباہ، تمام اخبارات چھپا رہے ہیں",
            "text": "ایک جعلی ویب سائٹ نے لکھا کہ ہوائی اڈے کے قریب غیر ملکی طیارہ گر گیا حالانکہ کوئی ایوی ایشن اتھارٹی کی تصدیق نہیں۔ صارفین سے کہا گیا ہے کہ سرکاری ذرائع چیک کریں۔",
            "subject": "urdu-fake",
            "date": "2024-02-18",
        },
        {
            "title": "PTI leader secretly joined rival party at midnight — EXCLUSIVE blurred photo",
            "text": "The story relies on an anonymous Facebook page and pixelated image. No mainstream bureau carried the claim; digital forensics groups flagged the photo as older stock imagery.",
            "subject": "politics",
            "date": "2024-03-05",
        },
    ]

    # Duplicate / paraphrase to reach ~24+ rows each for minimal stratify (bootstrap only)
    def bump(xs, label, target=28):
        out = list(xs)
        i = 0
        while len(out) < target:
            base = xs[i % len(xs)].copy()
            base["text"] = base["text"] + f" Paragraph addendum {len(out)} for local vocabulary variety."
            base["title"] = base["title"] + f" ({label}{len(out)})"
            out.append(base)
            i += 1
        return out[:target]

    real_full = bump(real_rows, "R")
    fake_full = bump(fake_rows, "F")

    pd.DataFrame(real_full).to_csv(OUT / "Real.csv", index=False, encoding="utf-8")
    pd.DataFrame(fake_full).to_csv(OUT / "Fake.csv", index=False, encoding="utf-8")
    print("Wrote", OUT / "Real.csv", "and", OUT / "Fake.csv", "— replace with larger Pakistan/Urdu datasets.")


if __name__ == "__main__":
    main()
