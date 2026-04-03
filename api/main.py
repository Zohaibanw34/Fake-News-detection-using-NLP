import hashlib
import json
import pickle
import time
from pathlib import Path
from typing import cast

from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field

from nlp_util import Profile, combine_for_model

BASE = Path(__file__).resolve().parent.parent
DEFAULT_MODEL_VERSION = "nlp-tfidf-lr"

_meta: dict = {}
_model = None
_vectorizer = None


def _refresh_meta() -> None:
    global _meta
    p = BASE / "model_meta.json"
    if p.is_file():
        _meta = json.loads(p.read_text(encoding="utf-8"))
    else:
        _meta = {
            "profile": "default",
            "model_version": DEFAULT_MODEL_VERSION,
            "description": "No model_meta.json — assuming default ISOT-style English preprocessing.",
        }


def nlp_profile() -> Profile:
    return cast(Profile, str(_meta.get("profile", "default")))


def published_model_version() -> str:
    return str(_meta.get("model_version", DEFAULT_MODEL_VERSION))


class PredictRequest(BaseModel):
    text: str = Field(..., min_length=1, max_length=100_000, description="News body text for NLP classification")
    title: str | None = Field(
        None, max_length=2_000, description="Optional headline (title column from your training CSVs)"
    )
    subject: str | None = Field(None, max_length=500, description="Optional topic / section (subject column)")


class PredictResponse(BaseModel):
    label: str
    confidence: float
    probabilities: dict[str, float]
    probability_margin: float = Field(
        ...,
        description="Top probability minus second; near 0 ⇒ model is unsure (common on short or out-of-domain text).",
    )
    reliability: str = Field(
        ...,
        description="high | medium | low NLP signal strength for real-time UX (not the same as fake vs real).",
    )
    inference_ms: float
    word_count: int
    char_count: int
    content_hash: str
    verdict_strength: str
    model_version: str
    nlp_profile: str


class ModelInfoResponse(BaseModel):
    model_version: str
    nlp_profile: str
    labels: list[str]
    backend: str
    training_note: str


app = FastAPI(
    title="Fake News Detection using NLP",
    version="2.1.0",
    description=(
        "REST API for NLP fake-news classification (TF–IDF + logistic regression). "
        "Training profile (default vs pakistan) is stored in model_meta.json next to the pickles."
    ),
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


def load_artifacts():
    global _model, _vectorizer
    if _model is not None:
        return
    model_path = BASE / "model.pkl"
    vec_path = BASE / "vectorizer.pkl"
    if not model_path.is_file() or not vec_path.is_file():
        raise RuntimeError(
            "model.pkl and vectorizer.pkl not found. Run: python train_model.py [--profile pakistan]"
        )
    with open(model_path, "rb") as f:
        _model = pickle.load(f)
    with open(vec_path, "rb") as f:
        _vectorizer = pickle.load(f)
    _refresh_meta()


@app.on_event("startup")
def startup():
    load_artifacts()


def verdict_strength(confidence: float, margin: float) -> str:
    if margin < 0.12:
        return "uncertain"
    if confidence >= 0.85:
        return "strong"
    if confidence >= 0.65:
        return "moderate"
    return "uncertain"


def reliability_tier(confidence: float, margin: float) -> str:
    if confidence >= 0.72 and margin >= 0.35:
        return "high"
    if confidence >= 0.58 and margin >= 0.18:
        return "medium"
    return "low"


@app.get("/health")
def health():
    try:
        load_artifacts()
        ready = _model is not None and _vectorizer is not None
    except RuntimeError:
        ready = False
    _refresh_meta()
    return {
        "status": "ok" if ready else "degraded",
        "model_ready": ready,
        "nlp_profile": nlp_profile(),
        "model_version": published_model_version(),
    }


@app.get("/model/info", response_model=ModelInfoResponse)
def model_info():
    load_artifacts()
    _refresh_meta()
    note = str(
        _meta.get(
            "description",
            "TF–IDF + logistic regression; see model_meta.json for dataset notes.",
        )
    )
    return ModelInfoResponse(
        model_version=published_model_version(),
        nlp_profile=nlp_profile(),
        labels=[str(c) for c in _model.classes_],
        backend="scikit-learn NLP pipeline (TfidfVectorizer + LogisticRegression)",
        training_note=note,
    )


def _strip_opt(s: str | None) -> str | None:
    if s is None:
        return None
    s = s.strip()
    return s if s else None


@app.post("/predict", response_model=PredictResponse)
def predict(body: PredictRequest):
    load_artifacts()
    t0 = time.perf_counter()
    prof = nlp_profile()
    combined = combine_for_model(
        text=body.text.strip(),
        title=_strip_opt(body.title),
        subject=_strip_opt(body.subject),
        profile=prof,
    )
    if not combined:
        raise HTTPException(status_code=400, detail="Empty text after preprocessing")

    X = _vectorizer.transform([combined])
    proba = _model.predict_proba(X)[0]
    classes = list(_model.classes_)
    probs = {str(c): float(proba[i]) for i, c in enumerate(classes)}
    preds_sorted = sorted(float(x) for x in proba)
    margin = preds_sorted[-1] - preds_sorted[-2]
    best_i = int(proba.argmax())
    label = str(classes[best_i])
    confidence = float(proba[best_i])
    inference_ms = round((time.perf_counter() - t0) * 1000.0, 3)
    word_count = len(combined.split())
    char_count = len(combined)
    content_hash = hashlib.sha256(combined.encode("utf-8")).hexdigest()
    rel = reliability_tier(confidence, margin)
    v = verdict_strength(confidence, margin)
    mv = published_model_version()

    return PredictResponse(
        label=label,
        confidence=confidence,
        probabilities=probs,
        probability_margin=round(margin, 6),
        reliability=rel,
        inference_ms=inference_ms,
        word_count=word_count,
        char_count=char_count,
        content_hash=content_hash,
        verdict_strength=v,
        model_version=mv,
        nlp_profile=str(prof),
    )