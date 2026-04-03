"""
System tests: NLP utilities, trained model (if present), FastAPI routes.
Run from project root: python -m unittest discover -s tests -v
"""
from __future__ import annotations

import json
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
if str(ROOT) not in sys.path:
    sys.path.insert(0, str(ROOT))

from nlp_util import combine_for_model, preprocess_text  # noqa: E402


class TestNlpUtil(unittest.TestCase):
    def test_preprocess_default_lowercases(self):
        self.assertEqual(preprocess_text("Hello   WORLD", "default"), "hello world")

    def test_combine_order_subject_title_body(self):
        c = combine_for_model("body", title="T", subject="S", profile="default")
        self.assertEqual(c, "s t body")

    def test_pakistan_profile_nfkc(self):
        s = preprocess_text("ＮＢＣ", "pakistan")  # fullwidth
        self.assertEqual(s, "nbc")


class TestModelArtifacts(unittest.TestCase):
    """Skipped if user has not trained yet."""

    def setUp(self):
        self.model_p = ROOT / "model.pkl"
        self.vec_p = ROOT / "vectorizer.pkl"

    @unittest.skipUnless((ROOT / "model.pkl").is_file(), "model.pkl missing")
    def test_pickles_load(self):
        import pickle

        with open(self.model_p, "rb") as f:
            m = pickle.load(f)
        with open(self.vec_p, "rb") as f:
            v = pickle.load(f)
        self.assertTrue(hasattr(m, "predict_proba"))
        self.assertTrue(hasattr(v, "transform"))


class TestFastAPI(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        from fastapi.testclient import TestClient

        from api.main import app

        cls.client = TestClient(app)

    def test_health(self):
        r = self.client.get("/health")
        self.assertEqual(r.status_code, 200, r.text)
        data = r.json()
        self.assertIn("model_ready", data)
        self.assertIn("nlp_profile", data)

    def test_model_info(self):
        r = self.client.get("/model/info")
        self.assertEqual(r.status_code, 200, r.text)
        data = r.json()
        self.assertIn("labels", data)
        self.assertIn("nlp_profile", data)

    @unittest.skipUnless((ROOT / "model.pkl").is_file(), "model.pkl missing")
    def test_predict_long_body(self):
        body = " ".join(f"w{i}" for i in range(45))
        r = self.client.post("/predict", json={"text": body, "title": "Headline"})
        self.assertEqual(r.status_code, 200, r.text)
        data = r.json()
        for key in (
            "label",
            "confidence",
            "probabilities",
            "probability_margin",
            "reliability",
            "nlp_profile",
            "model_version",
        ):
            self.assertIn(key, data, data)
        self.assertAlmostEqual(sum(data["probabilities"].values()), 1.0, places=5)

    def test_predict_empty_after_preprocess_400(self):
        r = self.client.post("/predict", json={"text": "   \n\t  "})
        self.assertIn(r.status_code, (400, 422))


class TestModelMeta(unittest.TestCase):
    def test_meta_json_if_present(self):
        p = ROOT / "model_meta.json"
        if not p.is_file():
            self.skipTest("no model_meta.json")
        meta = json.loads(p.read_text(encoding="utf-8"))
        self.assertIn("profile", meta)


if __name__ == "__main__":
    unittest.main()
