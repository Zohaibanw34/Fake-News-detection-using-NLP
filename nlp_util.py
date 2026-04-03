"""
Fake News Detection using NLP — shared preprocessing for training and inference.

Profiles:
  - default: ISOT / US-style news (lower + whitespace).
  - pakistan: NFKC Unicode norm + lower + whitespace (better for Urdu script + Roman Urdu + English mix).
"""
from __future__ import annotations

import re
import unicodedata
from typing import Literal, Optional

_NON_WS = re.compile(r"\s+")

Profile = Literal["default", "pakistan"]


def preprocess_text(s: str, profile: Profile = "default") -> str:
    s = str(s)
    if profile == "pakistan":
        s = unicodedata.normalize("NFKC", s)
    # Latin folds case; Urdu / Arabic script largely unchanged by .lower() (OK for sklearn tokens)
    s = s.casefold() if profile == "pakistan" else s.lower()
    s = _NON_WS.sub(" ", s).strip()
    return s


def combine_for_model(
    text: str,
    title: Optional[str] = None,
    subject: Optional[str] = None,
    profile: Profile = "default",
) -> str:
    parts: list[str] = []
    for p in (subject, title, text):
        if p is None:
            continue
        p = str(p).strip()
        if p:
            parts.append(p)
    raw = " ".join(parts)
    return preprocess_text(raw, profile=profile)
