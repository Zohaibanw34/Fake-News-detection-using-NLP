"""
Fake News Detection using NLP — training entrypoint.

NLP stack: preprocessing (profile-aware), TF–IDF, logistic regression.

Profiles:
  default — data/True.csv + data/Fake.csv (ISOT / Kaggle style).
  pakistan — data/pakistan/Real.csv + data/pakistan/Fake.csv (Urdu–English / Pakistan news–style).
  Fallback: --data merged.csv with text + label.
"""
from __future__ import annotations

import argparse
import json
import pickle
from pathlib import Path

import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, classification_report
from sklearn.model_selection import train_test_split

from nlp_util import Profile, combine_for_model, preprocess_text

_TRAIN_PROFILE: Profile = "default"


def normalize_labels(series: pd.Series) -> pd.Series:
    """Map labels to strings 'fake' and 'real'."""
    out: list[str] = []
    for v in series:
        if isinstance(v, (int, float)) and not isinstance(v, bool):
            out.append("real" if int(v) == 1 else "fake")
            continue
        t = str(v).strip().lower()
        if t in ("1", "true", "real", "reliable", "ham", "legitimate"):
            out.append("real")
        elif t in ("0", "false", "fake", "unreliable", "spam"):
            out.append("fake")
        else:
            out.append("fake" if "fake" in t else "real")
    return pd.Series(out, dtype=str)


def _read_csv(path: Path) -> pd.DataFrame:
    for enc in ("utf-8", "utf-8-sig", "cp1252"):
        try:
            return pd.read_csv(path, encoding=enc, on_bad_lines="skip")
        except UnicodeDecodeError:
            continue
    return pd.read_csv(path, encoding="utf-8", on_bad_lines="skip", errors="replace")


def _cell(r: pd.Series, key: str):
    if key not in r.index:
        return None
    v = r[key]
    if pd.isna(v):
        return None
    return v


def _text_cell(r: pd.Series) -> str | None:
    for key in ("text", "News", "news", "content", "article", "body", "Tweet"):
        v = _cell(r, key)
        if v is not None and str(v).strip():
            return str(v)
    return None


def _row_combined(r: pd.Series) -> str:
    txt = _text_cell(r)
    if txt is None:
        txt = ""
    return combine_for_model(
        text=txt,
        title=_cell(r, "title"),
        subject=_cell(r, "subject") or _cell(r, "category") or _cell(r, "Category"),
        profile=_TRAIN_PROFILE,
    )


def _df_has_body(df: pd.DataFrame) -> bool:
    return any(c in df.columns for c in ("text", "News", "news", "content", "article", "body", "Tweet"))


def load_true_fake(true_path: Path, fake_path: Path) -> tuple[pd.Series, pd.Series]:
    df_real = _read_csv(true_path)
    df_fake = _read_csv(fake_path)
    if len(df_real) == 0 or len(df_fake) == 0:
        raise ValueError("Real or Fake CSV is empty.")
    if not _df_has_body(df_real) or not _df_has_body(df_fake):
        raise ValueError(f"CSV needs a text column: text, content, article, body, … ({true_path} / {fake_path}).")

    X_real = df_real.apply(_row_combined, axis=1)
    X_fake = df_fake.apply(_row_combined, axis=1)
    y_real = pd.Series(["real"] * len(X_real), dtype=str)
    y_fake = pd.Series(["fake"] * len(X_fake), dtype=str)
    X = pd.concat([X_real, X_fake], ignore_index=True)
    y = pd.concat([y_real, y_fake], ignore_index=True)
    mask = X.str.len() >= 3
    dropped = int((~mask).sum())
    if dropped:
        print(f"Dropped {dropped} near-empty rows after combining fields.")
    X = X[mask].reset_index(drop=True)
    y = y[mask].reset_index(drop=True)
    return X, y


def load_single_csv(path: Path) -> tuple[pd.Series, pd.Series]:
    df = _read_csv(path)
    label_col = "label" if "label" in df.columns else df.columns[-1]
    text_col = "text" if "text" in df.columns else df.columns[0]
    if label_col == text_col:
        label_col = df.columns[-1]

    if any(c in df.columns for c in ("title", "subject")) and "text" in df.columns:
        X_raw = df.apply(_row_combined, axis=1)
    else:
        X_raw = df[text_col].fillna("").map(lambda t: preprocess_text(str(t), profile=_TRAIN_PROFILE))

    y = normalize_labels(df[label_col])
    return X_raw, y


def write_model_meta(model_dir: Path, profile: str, notes: str) -> None:
    model_version = "pakistan-nlp-tfidf-lr-1.0" if profile == "pakistan" else "isot-nlp-tfidf-lr-2.0"
    meta = {
        "profile": profile,
        "model_version": model_version,
        "description": notes,
        "preprocess": "nfkc_casefold" if profile == "pakistan" else "lower_ws",
    }
    (model_dir / "model_meta.json").write_text(json.dumps(meta, indent=2), encoding="utf-8")
    print(f"Wrote model_meta.json — set Laravel .env NLP_TEXT_PROFILE={profile} when serving this build.")


def resolve_dataset(args: argparse.Namespace) -> tuple[pd.Series, pd.Series]:
    global _TRAIN_PROFILE
    _TRAIN_PROFILE = "pakistan" if args.profile == "pakistan" else "default"

    if args.data is not None:
        return load_single_csv(Path(args.data))

    true_p = Path(args.true_csv)
    fake_p = Path(args.fake_csv)
    if true_p.is_file() and fake_p.is_file():
        return load_true_fake(true_p, fake_p)

    sample = Path("data/sample_fake_news.csv")
    if sample.is_file():
        print("Using data/sample_fake_news.csv (no True/Fake pair at configured paths).")
        return load_single_csv(sample)

    raise FileNotFoundError(
        "No dataset found. For Pakistan run with --profile pakistan and place "
        "data/pakistan/Real.csv + data/pakistan/Fake.csv, or pass --true-csv / --fake-csv."
    )


def main() -> None:
    p = argparse.ArgumentParser()
    p.add_argument(
        "--profile",
        choices=("default", "pakistan"),
        default="default",
        help="pakistan: Unicode-aware prep + data/pakistan/ Real/Fake CSVs by default",
    )
    p.add_argument("--data", type=Path, default=None, help="Single CSV with text + label")
    p.add_argument("--true-csv", type=Path, default=None, help="Real-news CSV path")
    p.add_argument("--fake-csv", type=Path, default=None, help="Fake-news CSV path")
    p.add_argument("--model-dir", type=Path, default=Path("."), help="Where to save pkl + model_meta.json")
    args = p.parse_args()

    if args.profile == "pakistan":
        args.true_csv = args.true_csv or Path("data/pakistan/Real.csv")
        args.fake_csv = args.fake_csv or Path("data/pakistan/Fake.csv")
    else:
        args.true_csv = args.true_csv or Path("data/True.csv")
        args.fake_csv = args.fake_csv or Path("data/Fake.csv")

    X_raw, y = resolve_dataset(args)
    n = len(X_raw)
    print("Rows:", n, "| Real:", int((y == "real").sum()), "| Fake:", int((y == "fake").sum()))
    print("Profile:", _TRAIN_PROFILE)

    min_df = 1 if (n < 800 or _TRAIN_PROFILE == "pakistan") else 2
    max_feat = 50_000 if n < 1_500 else 75_000

    stop = "english" if _TRAIN_PROFILE == "default" else None
    if _TRAIN_PROFILE == "pakistan":
        print("Pakistan profile: English stop-words disabled (better for Urdu + code-mixed text).")

    # Case / script normalized in combine_for_model; do not double-lowercase in vectorizer.
    vectorizer = TfidfVectorizer(
        stop_words=stop,
        lowercase=False,
        max_features=max_feat,
        ngram_range=(1, 2),
        min_df=min_df,
        sublinear_tf=True,
        token_pattern=r"(?u)\b\w\w+\b",
    )
    X = vectorizer.fit_transform(X_raw)

    strat = y if n >= 40 and y.value_counts().min() >= 2 else None
    if strat is None and n >= 10:
        print("Note: train/test split without stratify (small or imbalanced classes).")
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42, stratify=strat
    )

    model = LogisticRegression(max_iter=3000, class_weight="balanced", random_state=42)
    model.fit(X_train, y_train)

    pred = model.predict(X_test)
    print("Hold-out accuracy:", round(accuracy_score(y_test, pred), 4))
    print(classification_report(y_test, pred, zero_division=0))

    args.model_dir.mkdir(parents=True, exist_ok=True)
    with open(args.model_dir / "model.pkl", "wb") as f:
        pickle.dump(model, f)
    with open(args.model_dir / "vectorizer.pkl", "wb") as f:
        pickle.dump(vectorizer, f)

    note = (
        "Pakistan / Urdu–English news style (replace seed CSVs with larger local datasets e.g. BET / Urdu fake-news corpora)."
        if _TRAIN_PROFILE == "pakistan"
        else "ISOT-style US/English news (True.csv / Fake.csv)."
    )
    write_model_meta(args.model_dir, _TRAIN_PROFILE, note)

    print("Saved model.pkl, vectorizer.pkl — classes:", list(model.classes_))


if __name__ == "__main__":
    main()
